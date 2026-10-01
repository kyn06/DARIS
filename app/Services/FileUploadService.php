<?php

namespace App\Services;

use Exception;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Validation and storage of evidence/attachment uploads.
 *
 * Rules (unchanged from the original system): PDF, JPG/JPEG, PNG or DOCX,
 * checked by extension AND sniffed content type, 5 MB each.
 *
 * Files go to the uploader's Google Drive when it is connected, otherwise to
 * the private evidence folder. Paths are recorded in the database in their
 * original relative form ("storage/evidence/<file>") and resolved with
 * storagePath(), which maps them under storage/app/.
 */
class FileUploadService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'docx'];
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** Absolute path for a stored relative path such as "storage/evidence/x.pdf". */
    public static function storagePath(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if (str_starts_with($relativePath, 'storage/')) {
            $relativePath = substr($relativePath, strlen('storage/'));
        }

        return storage_path('app' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    }

    /** Deletes a stored file by its recorded relative path (only inside storage/app). */
    public static function deleteStoredFile(string $relativePath): void
    {
        $path = realpath(self::storagePath($relativePath));
        $root = realpath(storage_path('app'));
        if ($path !== false && $root !== false && str_starts_with(strtolower($path), strtolower($root . DIRECTORY_SEPARATOR)) && is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Flattens whatever $request->file() returned (a single file, a list, or
     * nested lists) into a list of UploadedFile objects.
     *
     * @return UploadedFile[]
     */
    public static function normalizeUploadedFiles($files): array
    {
        if ($files instanceof UploadedFile) {
            return [$files];
        }
        if (!is_array($files)) {
            return [];
        }

        $normalized = [];
        array_walk_recursive($files, function ($file) use (&$normalized) {
            if ($file instanceof UploadedFile) {
                $normalized[] = $file;
            }
        });

        return $normalized;
    }

    public static function validateFiles($files): array
    {
        $errors = [];

        foreach (self::normalizeUploadedFiles($files) as $file) {
            $name = (string) $file->getClientOriginalName();
            if ($name === '') {
                continue;
            }
            if ($file->getError() !== UPLOAD_ERR_OK) {
                $errors[] = $name . ' could not be uploaded.';
                continue;
            }
            if (!$file->isValid()) {
                $errors[] = $name . ' is not a valid uploaded file.';
                continue;
            }
            if ((int) $file->getSize() > self::MAX_BYTES) {
                $errors[] = $name . ' exceeds the 5MB file limit.';
                continue;
            }
            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
                $errors[] = $name . ' has an invalid file type.';
                continue;
            }
            if (!in_array(mime_content_type($file->getRealPath()), self::ALLOWED_MIME_TYPES, true)) {
                $errors[] = $name . ' has an invalid file content type.';
            }
        }

        return $errors;
    }

    /** Stores evidence uploads and returns the metadata rows to record. */
    public static function saveToEvidence($files, $accountId = 0): array
    {
        $savedFiles = [];
        $uploadDir = self::storagePath('storage/evidence');
        $drive = new GoogleDriveService(null, (int) $accountId);
        $driveEnabled = $drive->isAvailable();

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new Exception('Unable to create the evidence directory.');
        }

        try {
            foreach (self::normalizeUploadedFiles($files) as $file) {
                $name = (string) $file->getClientOriginalName();
                if ($name === '') {
                    continue;
                }
                if ($file->getError() !== UPLOAD_ERR_OK) {
                    throw new Exception('The uploaded file could not be read.');
                }
                if ((int) $file->getSize() > self::MAX_BYTES) {
                    throw new Exception('The uploaded file exceeds the 5MB file limit.');
                }

                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                    throw new Exception('The uploaded file has an invalid file type.');
                }
                if (!$file->isValid()) {
                    throw new Exception('Invalid uploaded file.');
                }

                $tmpName = $file->getRealPath();
                $mimeType = mime_content_type($tmpName);
                if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
                    throw new Exception('The uploaded file has an invalid file content type.');
                }

                if ($driveEnabled) {
                    $driveFile = $drive->upload($tmpName, basename($name), $mimeType);
                    if ($driveFile) {
                        $savedFiles[] = [
                            'original_filename' => basename($name),
                            'stored_filename' => '',
                            'file_path' => '',
                            'mime_type' => $mimeType,
                            'file_size' => (int) $file->getSize(),
                            'storage_provider' => 'google_drive',
                            'drive_file_id' => $driveFile['drive_file_id'],
                            'drive_web_view_link' => $driveFile['drive_web_view_link'],
                        ];
                        continue;
                    }
                }

                $storedFilename = now()->format('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
                $file->move($uploadDir, $storedFilename);
                $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedFilename;

                $savedFiles[] = [
                    'original_filename' => basename($name),
                    'stored_filename' => $storedFilename,
                    'file_path' => 'storage/evidence/' . $storedFilename,
                    'mime_type' => mime_content_type($destination),
                    'file_size' => (int) filesize($destination),
                    'storage_provider' => 'local',
                    'drive_file_id' => null,
                    'drive_web_view_link' => null,
                ];
            }
        } catch (Throwable $exception) {
            self::removeSavedFiles($savedFiles);
            throw $exception;
        }

        return $savedFiles;
    }

    private static function evidenceFilePath($relativePath): ?string
    {
        $relativePath = trim((string) $relativePath);
        if ($relativePath === '') return null;

        $base = realpath(self::storagePath('storage/evidence'));
        $path = realpath(self::storagePath($relativePath));
        if ($base === false || $path === false) return null;

        $basePrefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos(strtolower($path), strtolower($basePrefix)) !== 0) return null;

        return $path;
    }

    /** Re-validates files saved earlier (e.g. held in an approval request) before use. */
    public static function validateStoredFiles(array $files): array
    {
        $validated = [];
        foreach ($files as $file) {
            if (!is_array($file)) throw new Exception('Invalid stored upload metadata.');

            $metadataPath = trim((string) ($file['file_path'] ?? ''));
            $path = self::evidenceFilePath($metadataPath);
            if ($path === null || !is_file($path)) throw new Exception('The approved upload is no longer available.');

            $storedFilename = basename($path);
            if ($storedFilename === '' || $storedFilename !== basename((string) ($file['stored_filename'] ?? $storedFilename))) {
                throw new Exception('The approved upload path does not match the stored file metadata.');
            }

            $expectedRelativePath = 'storage/evidence/' . $storedFilename;
            if (str_replace('\\', '/', $metadataPath) !== $expectedRelativePath) {
                throw new Exception('The approved upload path is invalid.');
            }

            $originalFilename = basename((string) ($file['original_filename'] ?? $storedFilename));
            if ($originalFilename === '' || $originalFilename !== basename($originalFilename)) {
                throw new Exception('The approved upload has an invalid original filename.');
            }
            if (!in_array(strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
                throw new Exception('The approved upload has an invalid file type.');
            }

            $mimeType = mime_content_type($path);
            if ($mimeType === false || !in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
                throw new Exception('The approved upload has an invalid file content type.');
            }
            if (array_key_exists('mime_type', $file) && trim((string) $file['mime_type']) !== '' && strcasecmp((string) $file['mime_type'], $mimeType) !== 0) {
                throw new Exception('The approved upload metadata does not match the stored file.');
            }

            $actualSize = (int) filesize($path);
            if (array_key_exists('file_size', $file) && (int) $file['file_size'] !== $actualSize) {
                throw new Exception('The approved upload file size does not match the stored file.');
            }

            $validated[] = [
                'original_filename' => $originalFilename,
                'stored_filename' => $storedFilename,
                'file_path' => $expectedRelativePath,
                'mime_type' => $mimeType,
                'file_size' => $actualSize,
            ];
        }

        return $validated;
    }

    public static function removeSavedFiles(array $files): void
    {
        foreach ($files as $file) {
            if (is_array($file) && array_key_exists('file_path', $file)) {
                $path = self::evidenceFilePath($file['file_path']);
                if ($path !== null && is_file($path)) @unlink($path);
                continue;
            }
            if (is_array($file)) self::removeSavedFiles($file);
        }
    }
}
