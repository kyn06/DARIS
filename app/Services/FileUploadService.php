<?php

namespace App\Services;

use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Support\Facades\Schema;

/**
 * Validation and storage of evidence/attachment uploads: the one set of
 * rules every evidence field uses (complaint forms, revisions, migrated
 * cases, case updates, counter-statements, reformation records).
 *
 * Rules: PDF, DOCX, JPG/JPEG or PNG, checked by extension AND sniffed content
 * type, 5 MB each, at most MAX_FILES per submission. Stored files get a random
 * name (random_bytes) with the extension of their actual content; the name
 * the user chose is kept only as original_filename (display metadata).
 *
 * saveToEvidence() keeps files in the Google Drive that
 * GoogleDriveService::forEvidenceUpload() picks for the uploader and case,
 * otherwise in the private evidence folder. Paths are recorded in the database in their
 * original relative form ("storage/evidence/<file>") and resolved with
 * storagePath(), which maps them under storage/app/.
 */
class FileUploadService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'jpg', 'jpeg', 'png'];
    /** Sniffed content type => the extension a stored file gets. */
    public const EXTENSION_BY_MIME = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_MB = 5;
    /** Files per submission (PHP's max_file_uploads is 20; post_max_size bounds the total). */
    public const MAX_FILES = 10;

    /** "PDF, DOCX, JPG, JPEG or PNG" */
    public static function typesLabel(): string
    {
        $types = array_map('strtoupper', self::ALLOWED_EXTENSIONS);
        $last = array_pop($types);

        return implode(', ', $types) . ' or ' . $last;
    }

    /** The accept="" attribute: ".pdf,.docx,.jpg,.jpeg,.png" */
    public static function acceptAttribute(): string
    {
        return implode(',', array_map(fn ($extension) => '.' . $extension, self::ALLOWED_EXTENSIONS));
    }

    /** Total upload size a single form post can carry, in MB (PHP's post_max_size minus room for the form). */
    public static function maxTotalMb(): int
    {
        $postMax = self::iniBytes((string) ini_get('post_max_size'));
        $total = $postMax > 0 ? intdiv($postMax, 1024 * 1024) - 2 : self::MAX_FILES * self::MAX_MB;

        return max(self::MAX_MB, min($total, self::MAX_FILES * self::MAX_MB));
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /** The error for one upload, or null when it may be stored. */
    public static function fileError(UploadedFile $file): ?string
    {
        $name = self::displayName((string) $file->getClientOriginalName());
        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
            return $name . ' is larger than ' . self::MAX_MB . ' MB.';
        }
        if ($file->getError() !== UPLOAD_ERR_OK) return $name . ' could not be uploaded.';
        if (!$file->isValid()) return $name . ' is not a valid uploaded file.';
        if ((int) $file->getSize() > self::MAX_BYTES) return $name . ' is larger than ' . self::MAX_MB . ' MB.';
        if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
            return $name . ' is not an allowed file type. Allowed: ' . self::typesLabel() . '.';
        }
        if (self::detectedExtension($file->getRealPath() ?: $file->getPathname()) === null) {
            return $name . ' does not contain a ' . self::typesLabel() . ' file.';
        }

        return null;
    }

    /**
     * Errors for a whole multi-file field: each file's own error plus the
     * per-submission count and total size limits.
     */
    public static function filesErrors($files): array
    {
        $files = array_values(array_filter(self::normalizeUploadedFiles($files), fn (UploadedFile $file) => (string) $file->getClientOriginalName() !== ''));
        $errors = [];
        if (count($files) > self::MAX_FILES) {
            $errors[] = 'You can attach up to ' . self::MAX_FILES . ' files at a time.';
        }
        $total = array_sum(array_map(fn (UploadedFile $file) => (int) $file->getSize(), $files));
        if ($total > self::maxTotalMb() * 1024 * 1024) {
            $errors[] = 'The selected files add up to more than ' . self::maxTotalMb() . ' MB. Please attach fewer or smaller files.';
        }
        foreach ($files as $file) {
            if ($error = self::fileError($file)) $errors[] = $error;
        }

        return $errors;
    }

    /** The extension matching a file's sniffed content, or null when the content is not allowed. */
    public static function detectedExtension(string $path): ?string
    {
        $mimeType = is_file($path) ? mime_content_type($path) : false;
        if ($mimeType !== false && isset(self::EXTENSION_BY_MIME[$mimeType])) {
            return self::EXTENSION_BY_MIME[$mimeType];
        }

        // DOCX is a ZIP package. Some fileinfo databases identify it only as
        // application/zip or application/octet-stream, so verify its OOXML
        // structure instead of rejecting a valid Word document by MIME label.
        return self::isDocxPackage($path) ? 'docx' : null;
    }

    private static function isDocxPackage(string $path): bool
    {
        if (!is_file($path) || !class_exists(\ZipArchive::class)) return false;

        $archive = new \ZipArchive();
        if ($archive->open($path, \ZipArchive::RDONLY) !== true) return false;

        try {
            if ($archive->locateName('word/document.xml') === false) return false;
            $contentTypes = $archive->getFromName('[Content_Types].xml');
            return is_string($contentTypes)
                && str_contains($contentTypes, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml');
        } finally {
            $archive->close();
        }
    }

    /** A random file name (128 bits from random_bytes) with the given extension. */
    public static function secureFilename(string $extension): string
    {
        return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
    }

    /** The client file name kept as display metadata: no path, no control characters, at most 255 characters. */
    public static function displayName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $name));
        if ($name === '') return 'file';
        if (mb_strlen($name) <= 255) return $name;
        $extension = pathinfo($name, PATHINFO_EXTENSION);

        return mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 254 - mb_strlen($extension)) . '.' . $extension;
    }

    /**
     * Moves a validated upload into the private evidence folder under a
     * random name and returns its metadata row.
     */
    public static function storeLocally(UploadedFile $file, ?string $docType = null): array
    {
        if ($error = self::fileError($file)) {
            throw new Exception($error);
        }
        $uploadDir = self::storagePath('storage/evidence');
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new Exception('Unable to create the evidence directory.');
        }

        $extension = self::detectedExtension($file->getRealPath() ?: $file->getPathname());
        $originalName = self::displayName((string) $file->getClientOriginalName());
        do {
            $storedFilename = self::secureFilename($extension);
        } while (is_file($uploadDir . DIRECTORY_SEPARATOR . $storedFilename));
        $file->move($uploadDir, $storedFilename);
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedFilename;

        return [
            'original_filename' => $originalName,
            'stored_filename' => $storedFilename,
            'file_path' => 'storage/evidence/' . $storedFilename,
            'mime_type' => mime_content_type($destination),
            'file_size' => (int) filesize($destination),
            'doc_type' => $docType,
        ];
    }

    /**
     * Stores several uploads locally; if one fails, the ones already stored are removed.
     *
     * @param UploadedFile[]|UploadedFile|array $files
     * @param callable|string|null $docType a doc_type for every file, or fn (int|string $index): ?string
     */
    public static function storeAllLocally($files, $docType = null): array
    {
        $files = $files instanceof UploadedFile ? [$files] : (array) $files;
        $saved = [];
        try {
            foreach ($files as $index => $file) {
                if (!$file instanceof UploadedFile || (string) $file->getClientOriginalName() === '') continue;
                $saved[] = self::storeLocally($file, is_callable($docType) ? $docType($index) : $docType);
            }
        } catch (Throwable $exception) {
            self::removeSavedFiles($saved);
            throw $exception;
        }

        return $saved;
    }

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
        return self::filesErrors($files);
    }

    /**
     * Stores evidence uploads and returns the metadata rows to record. Files go
     * to the Drive owner GoogleDriveService::forEvidenceUpload() picks for this
     * uploader and case, and to the server's evidence folder when there is none
     * or the upload fails. $docType, when given, is kept on each row.
     * $allowDrive = false keeps the files on the server (uploads that are
     * re-validated from disk later, e.g. files held for Head approval).
     */
    public static function saveToEvidence($files, $accountId = 0, ?int $complaintId = null, ?string $docType = null, bool $allowDrive = true): array
    {
        $savedFiles = [];
        $uploadDir = self::storagePath('storage/evidence');
        $drive = $allowDrive ? GoogleDriveService::forEvidenceUpload((int) $accountId, $complaintId) : null;
        if ($allowDrive && $drive === null && GoogleDriveService::$lastSkipReason !== '' && self::normalizeUploadedFiles($files)) {
            Log::info('DARIS Drive: evidence kept on the server because ' . GoogleDriveService::$lastSkipReason);
        }
        $driveEnabled = $drive !== null && $drive->isAvailable();
        if ($drive !== null && !$driveEnabled) {
            Log::warning('DARIS Drive: evidence owner #' . (int) ($drive->owner()['account_id'] ?? 0) . ' (' . $drive->owner()['connection'] . ') is not reachable; files are kept on the server. ' . $drive->lastError());
        }
        $uploader = (int) $accountId > 0 ? (int) $accountId : null;

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new Exception('Unable to create the evidence directory.');
        }

        try {
            foreach (self::normalizeUploadedFiles($files) as $file) {
                if ((string) $file->getClientOriginalName() === '') {
                    continue;
                }
                if ($error = self::fileError($file)) {
                    throw new Exception($error);
                }

                if ($driveEnabled) {
                    $tmpName = $file->getRealPath();
                    $mimeType = mime_content_type($tmpName);
                    // Drive gets a random name too; the user's file name stays display metadata only.
                    $driveFile = $drive->upload($tmpName, self::secureFilename((string) self::detectedExtension($tmpName)), $mimeType);
                    if ($driveFile) {
                        $savedFiles[] = [
                            'original_filename' => self::displayName((string) $file->getClientOriginalName()),
                            'stored_filename' => '',
                            'file_path' => '',
                            'mime_type' => $mimeType,
                            'file_size' => (int) $file->getSize(),
                            'storage_provider' => 'google_drive',
                            'drive_file_id' => $driveFile['drive_file_id'],
                            'drive_web_view_link' => $driveFile['drive_web_view_link'],
                            'drive_owner_account_id' => $drive->owner()['account_id'],
                            'drive_owner_connection' => $drive->owner()['connection'],
                            'uploaded_by_account_id' => $uploader,
                        ] + ($docType !== null ? ['doc_type' => $docType] : []);
                        continue;
                    }
                    Log::warning('DARIS Drive: upload failed, file kept on the server. ' . $drive->lastError());
                }

                $saved = self::storeLocally($file, $docType);
                if ($docType === null) unset($saved['doc_type']);
                $savedFiles[] = $saved + [
                    'storage_provider' => 'local',
                    'drive_file_id' => null,
                    'drive_web_view_link' => null,
                    'drive_owner_account_id' => null,
                    'drive_owner_connection' => null,
                    'uploaded_by_account_id' => $uploader,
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
            ] + (isset($file['uploaded_by_account_id']) ? ['uploaded_by_account_id' => (int) $file['uploaded_by_account_id']] : []);
        }

        return $validated;
    }

    public static function removeSavedFiles(array $files): void
    {
        foreach ($files as $file) {
            if (is_array($file) && array_key_exists('file_path', $file)) {
                $path = self::evidenceFilePath($file['file_path']);
                if ($path !== null && is_file($path)) @unlink($path);
                // A Drive copy whose record was never saved is removed from the owner's Drive too.
                if (($file['storage_provider'] ?? '') === 'google_drive' && !empty($file['drive_file_id']) && !empty($file['drive_owner_connection'])) {
                    GoogleDriveService::forOwner($file['drive_owner_account_id'] ?? null, (string) $file['drive_owner_connection'])->delete($file['drive_file_id']);
                }
                continue;
            }
            if (is_array($file)) self::removeSavedFiles($file);
        }
    }

    /**
     * Files held on the server for Head approval (already re-validated by
     * validateStoredFiles) are moved to the Drive owner of the account that
     * requested the action, once it is approved. Each file that uploads is
     * removed from the server; any that fail stay on the server unchanged.
     */
    public static function moveApprovedFilesToDrive(array $files, int $requesterAccountId, ?int $complaintId = null): array
    {
        $drive = GoogleDriveService::forEvidenceUpload($requesterAccountId, $complaintId);
        if ($drive === null || !$files) return $files;
        if (!$drive->isAvailable()) {
            Log::warning('DARIS Drive: approved files kept on the server; evidence owner #' . (int) ($drive->owner()['account_id'] ?? 0) . ' is not reachable. ' . $drive->lastError());
            return $files;
        }

        foreach ($files as $index => $file) {
            $path = self::evidenceFilePath($file['file_path'] ?? '');
            if ($path === null || !is_file($path)) continue;
            $driveFile = $drive->upload($path, basename($path), (string) ($file['mime_type'] ?? mime_content_type($path)));
            if (!$driveFile) {
                Log::warning('DARIS Drive: an approved file stayed on the server (upload failed). ' . $drive->lastError());
                continue;
            }
            @unlink($path);
            $files[$index] = [
                'original_filename' => $file['original_filename'],
                'stored_filename' => '',
                'file_path' => '',
                'mime_type' => $file['mime_type'],
                'file_size' => (int) $file['file_size'],
                'storage_provider' => 'google_drive',
                'drive_file_id' => $driveFile['drive_file_id'],
                'drive_web_view_link' => $driveFile['drive_web_view_link'],
                'drive_owner_account_id' => $drive->owner()['account_id'],
                'drive_owner_connection' => $drive->owner()['connection'],
                'uploaded_by_account_id' => $file['uploaded_by_account_id'] ?? ($requesterAccountId ?: null),
            ];
        }

        return $files;
    }

    private static ?bool $hasOwnerColumns = null;

    /**
     * Storage columns for one saved upload, for the complaint_evidence insert:
     * provider, Drive file id, Drive owner and uploader. The owner/uploader
     * columns are included only once their migration has run.
     */
    public static function trackingColumns(array $file): array
    {
        $columns = [
            'storage_provider' => (string) ($file['storage_provider'] ?? 'local'),
            'drive_file_id' => $file['drive_file_id'] ?? null,
            'drive_web_view_link' => $file['drive_web_view_link'] ?? null,
        ];
        try {
            self::$hasOwnerColumns ??= Schema::hasColumn('complaint_evidence', 'drive_owner_account_id');
        } catch (Throwable) {
            self::$hasOwnerColumns = false;
        }
        if (self::$hasOwnerColumns) {
            $columns += [
                'drive_owner_account_id' => $file['drive_owner_account_id'] ?? null,
                'drive_owner_connection' => $file['drive_owner_connection'] ?? null,
                'uploaded_by_account_id' => $file['uploaded_by_account_id'] ?? null,
            ];
        }

        return $columns;
    }
}
