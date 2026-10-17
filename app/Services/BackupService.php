<?php

namespace App\Services;

use App\Services\GoogleDriveService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Encrypted (AES-256-GCM, PBKDF2) system backups: database dump + uploaded
 * files. The archive layout is unchanged from the original system, so backups
 * taken by either version can be restored by the other. Archive entries named
 * "storage/<folder>" map to storage/app/<folder> here.
 */
class BackupService {
    private const PREFIX = 'daris-backup-';
    private const ROLLBACK_PREFIX = 'daris-rollback-';
    private const STORAGE_FOLDERS = ['storage/evidence', 'storage/profile_pics', 'storage/outbound_emails'];

    /** Live folder for an archive entry such as "storage/evidence". */
    private static function liveFolder(string $relative): string {
        return FileUploadService::storagePath($relative);
    }

    /** Connection settings for the dump/import tools, from config/database.php. */
    public static function databaseConfig(): array {
        $connection = config('database.connections.' . config('database.default'));

        return [
            'host' => (string) ($connection['host'] ?? '127.0.0.1'),
            'port' => (int) ($connection['port'] ?? 3306),
            'username' => (string) ($connection['username'] ?? 'root'),
            'password' => (string) ($connection['password'] ?? ''),
            'database' => (string) ($connection['database'] ?? ''),
        ];
    }

    /**
     * Build an encrypted, compressed backup. The archive is ALWAYS written to
     * the local backups/ directory first; an optional Google Drive copy is
     * best-effort so a Drive outage can never lose a backup.
     */
    public static function createEncryptedBackup(string $password, array $databaseConfig, $drive = null, bool $isRollback = false): array {
        if (strlen($password) < 12) throw new RuntimeException('Backup password must be at least 12 characters.');
        if (!class_exists('ZipArchive')) throw new RuntimeException('PHP ZipArchive is required for backups.');
        if (!function_exists('openssl_encrypt')) throw new RuntimeException('PHP OpenSSL is required for backups.');

        $work = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'daris_backup_' . bin2hex(random_bytes(8));
        $source = $work . DIRECTORY_SEPARATOR . 'source';
        $archive = $work . '.zip';
        if (!mkdir($source, 0700, true)) throw new RuntimeException('Unable to create the backup workspace.');

        try {
            self::databaseDump($databaseConfig, $source . DIRECTORY_SEPARATOR . 'database.sql');
            foreach (self::STORAGE_FOLDERS as $relative) {
                self::copyTree(self::liveFolder($relative), $source . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
            }
            $geoip = (string) config('daris.geoip_database');
            if (is_file($geoip)) copy($geoip, $source . DIRECTORY_SEPARATOR . 'GeoLite2-City.mmdb');
            file_put_contents($source . DIRECTORY_SEPARATOR . 'manifest.json', json_encode([
                'format' => 'daris-backup-v1', 'created_at' => date(DATE_ATOM), 'files' => self::fileCount($source),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);

            $zip = new ZipArchive();
            if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Unable to create backup archive.');
            self::addTree($zip, $source, '');
            $zip->close();

            $encryptedBytes = self::encrypt((string) file_get_contents($archive), $password);
            $prefix = $isRollback ? self::ROLLBACK_PREFIX : self::PREFIX;
            $filename = $prefix . date('Y-m-d_H-i-s') . '-' . bin2hex(random_bytes(4)) . '.darisbak';

            $stored = self::storeLocalBackup($encryptedBytes, $filename);

            $result = [
                'filename'         => $filename,
                'local_size'       => $stored['size'],
                'local_size_label' => self::humanSize($stored['size']),
                'drive_file_id'    => null,
                'drive_error'      => '',
            ];

            if ($drive instanceof GoogleDriveService && $drive->isAvailable()) {
                $uploaded = $drive->upload($stored['path'], $filename, 'application/octet-stream');

                if ($uploaded) {
                    $result['drive_file_id'] = $uploaded['drive_file_id'];
                    $result['drive_web_view_link'] = $uploaded['drive_web_view_link'] ?? '';
                } else {
                    $reason = method_exists($drive, 'lastError') ? trim((string) $drive->lastError()) : '';
                    $result['drive_error'] = 'Google Drive copy failed' . ($reason !== '' ? ': ' . $reason : '.');
                }
            } elseif ($drive instanceof GoogleDriveService) {
                $result['drive_error'] = 'Google Drive is not connected, so no copy was uploaded.';
            }

            return $result;
        } finally {
            self::removeTree($source);
            @unlink($archive); @rmdir($work);
        }
    }

    public static function backupDirectory() {
        return rtrim((string) config('daris.backup_path'), '\\/');
    }

    /** Newest first. */
    public static function listLocalBackups(int $limit = 10): array {
        $directory = self::backupDirectory();

        if (!is_dir($directory)) {
            return [];
        }

        $found = array_merge(
            glob($directory . DIRECTORY_SEPARATOR . self::PREFIX . '*.darisbak') ?: [],
            glob($directory . DIRECTORY_SEPARATOR . self::ROLLBACK_PREFIX . '*.darisbak') ?: []
        );
        rsort($found);

        $backups = [];
        $paths = $limit > 0 ? array_slice($found, 0, $limit) : $found;
        foreach ($paths as $path) {
            $backups[] = [
                'filename' => basename($path),
                'size'      => (int) filesize($path),
                'size_label' => self::humanSize((int) filesize($path)),
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($path)),
                'is_rollback' => str_starts_with(basename($path), self::ROLLBACK_PREFIX)
                    || is_file($path . '.rollback'),
            ];
        }

        return $backups;
    }

    /** Resolve a requested filename to a real path inside backups/, or null. */
    public static function resolveLocalBackup(string $filename) {
        $filename = basename(trim($filename));

        if ($filename === '' || !preg_match('/^daris-(?:backup|rollback)-[A-Za-z0-9_\-]+\.darisbak$/', $filename)) {
            return null;
        }

        $path = self::backupDirectory() . DIRECTORY_SEPARATOR . $filename;

        return is_file($path) ? $path : null;
    }

    private static function storeLocalBackup(string $bytes, string $filename): array {
        $directory = self::backupDirectory();

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the local backup directory at ' . $directory . '.');
        }

        $path = $directory . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($path, $bytes, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the encrypted backup to ' . $directory . '. Check that the folder is writable.');
        }

        @chmod($path, 0600);

        return ['path' => $path, 'size' => strlen($bytes)];
    }

    private static function humanSize(int $bytes): string {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    /**
     * Restore a backup archive over the live system.
     *
     * The archive password is verified (AES-256-GCM authentication tag) BEFORE
     * anything is modified, and an encrypted pre-restore snapshot of the
     * current state is always taken first so the restore can be rolled back.
     */
    public static function restoreEncryptedBackup(string $sourcePath, string $password, array $databaseConfig): array {
        if (!is_file($sourcePath)) {
            throw new RuntimeException('The selected backup file could not be found.');
        }

        if ($password === '') {
            throw new RuntimeException('Enter the password for this backup.');
        }

        $work = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'daris_restore_' . bin2hex(random_bytes(8));
        $extract = $work . DIRECTORY_SEPARATOR . 'extracted';

        if (!mkdir($extract, 0700, true) && !is_dir($extract)) {
            throw new RuntimeException('Unable to create the restore workspace.');
        }

        try {
            $zipPath = self::decryptArchive($sourcePath, $password, $work);

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new RuntimeException('The decrypted backup archive could not be opened.');
            }

            self::extractSafely($zip, $extract);
            $zip->close();

            $sqlFile = $extract . DIRECTORY_SEPARATOR . 'database.sql';
            if (!is_file($sqlFile)) {
                throw new RuntimeException('This archive does not contain a database.sql file, so it cannot be restored.');
            }

            // Everything below this line modifies the live system.
            $rollback = self::createEncryptedBackup($password, $databaseConfig, null, true);
            $manifest = self::readManifest($extract);

            self::importDatabase($databaseConfig, $sqlFile);
            $restoredFiles = self::restoreStorage($extract);

            return [
                'restored_at'      => date('Y-m-d H:i:s'),
                'tables'           => self::tableCount($databaseConfig),
                'restored_files'   => $restoredFiles,
                'archive_created'  => $manifest['created_at'] ?? 'unknown',
                'rollback_backup'  => $rollback['filename'],
            ];
        } finally {
            self::removeTree($work);
            @rmdir($work);
        }
    }

    private static function decryptArchive(string $sourcePath, string $password, string $work): string {
        $raw = (string) file_get_contents($sourcePath);

        if (strlen($raw) < 53 || substr($raw, 0, 9) !== 'DARISBAK1') {
            throw new RuntimeException('This file is not a DARIS backup archive.');
        }

        $salt = substr($raw, 9, 16);
        $iv = substr($raw, 25, 12);
        $tag = substr($raw, 37, 16);
        $key = hash_pbkdf2('sha256', $password, $salt, 150000, 32, true);

        $plain = openssl_decrypt(substr($raw, 53), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plain === false) {
            throw new RuntimeException('Incorrect password, or the backup file is damaged.');
        }

        $zipPath = $work . DIRECTORY_SEPARATOR . 'archive.zip';
        file_put_contents($zipPath, $plain, LOCK_EX);

        return $zipPath;
    }

    /** Extract while refusing any entry that would escape the target folder. */
    private static function extractSafely(ZipArchive $zip, string $target): void {
        $realTarget = realpath($target);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || $name === '' || str_ends_with($name, '/')) {
                continue;
            }

            $normalized = str_replace('\\', '/', $name);

            if (str_contains($normalized, '../') || str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized)) {
                throw new RuntimeException('The backup archive contains an unsafe file path and was rejected.');
            }

            $destination = $target . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $parent = dirname($destination);

            if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
                throw new RuntimeException('Unable to prepare the restore workspace.');
            }

            $stream = $zip->getStream($name);
            if ($stream === false) {
                throw new RuntimeException('Unable to read "' . $normalized . '" from the backup archive.');
            }

            $out = fopen($destination, 'wb');
            if ($out === false) {
                fclose($stream);
                throw new RuntimeException('Unable to write the restored file "' . $normalized . '".');
            }

            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);
        }
    }

    private static function restoreStorage(string $extract): int {
        $restored = 0;

        foreach (self::STORAGE_FOLDERS as $relative) {
            $source = $extract . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

            if (!is_dir($source)) {
                continue;
            }

            $destination = self::liveFolder($relative);
            $restored += self::countFiles($source);
            self::copyTree($source, $destination);
        }

        return $restored;
    }

    private static function readManifest(string $extract): array {
        $path = $extract . DIRECTORY_SEPARATOR . 'manifest.json';

        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function importDatabase(array $config, string $sqlFile): void {
        $binary = self::resolveMysqlBinary();

        $command = escapeshellarg($binary)
            . ' --default-character-set=utf8mb4'
            . ' -h' . escapeshellarg($config['host'])
            . ' -P' . (int) $config['port']
            . ' -u' . escapeshellarg($config['username'])
            . ' ' . escapeshellarg($config['database']);

        $environment = [
            'MYSQL_PWD' => (string) $config['password'],
            'PATH'      => getenv('PATH') ?: '',
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $environment['SystemRoot'] = getenv('SystemRoot') ?: 'C:\\Windows';
            $environment['PATHEXT']    = getenv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD';
        }

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = @proc_open($command, $descriptors, $pipes, null, $environment);

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to run the mysql client to restore the database.');
        }

        $sql = (string) file_get_contents($sqlFile);
        fwrite($pipes[0], $sql);
        fclose($pipes[0]);

        stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            $reason = trim((string) $errors);
            throw new RuntimeException('The database import failed' . ($reason !== '' ? ': ' . $reason : ' (mysql exit code ' . $exitCode . ')') . '. Nothing was restored.');
        }
    }

    private static function tableCount(array $config): int {
        try {
            DB::reconnect();
            return count(DB::select('SHOW TABLES'));
        } catch (Throwable) {
            return 0;
        }
    }

    private static function countFiles(string $dir): int {
        $count = 0;
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            $count += is_dir($path) ? self::countFiles($path) : 1;
        }
        return $count;
    }

    private static function resolveMysqlBinary(): string {
        return self::resolveBinary('mysql');
    }

    private static function resolveMysqldumpBinary(): string {
        return self::resolveBinary('mysqldump');
    }

    private static function resolveBinary(string $name): string {
        $configured = trim((string) config('daris.mysqldump_path'));

        if ($configured !== '') {
            $candidate = $name === 'mysql'
                ? (preg_match('/\.exe$/i', $configured) ? $configured : dirname($configured) . DIRECTORY_SEPARATOR . 'mysql.exe')
                : $configured;

            if (is_file($candidate)) {
                return $candidate;
            }

            if ($name !== 'mysql') {
                throw new RuntimeException('SICMS_MYSQLDUMP_PATH does not point to a readable mysqldump binary.');
            }
        }

        $directories = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\\xampp\\mysql\\bin',
                'C:\\xampp8\\mysql\\bin',
                'C:\\wamp64\\bin\\mysql',
                'C:\\wamp\\bin\\mysql',
                'C:\\laragon\\bin\\mysql',
            ]
            : ['/usr/bin', '/usr/local/bin', '/opt/homebrew/bin'];

        $suffix = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';

        foreach ($directories as $directory) {
            $candidate = $directory . DIRECTORY_SEPARATOR . $name . $suffix;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return $name;
    }

    private static function databaseDump(array $config, string $targetPath): void {
        $binary = self::resolveMysqldumpBinary();

        $command = escapeshellarg($binary)
            . ' --single-transaction --routines --triggers --skip-lock-tables --no-tablespaces'
            . ' --default-character-set=utf8mb4'
            . ' -h' . escapeshellarg($config['host'])
            . ' -P' . (int) $config['port']
            . ' -u' . escapeshellarg($config['username'])
            . ' ' . escapeshellarg($config['database']);

        $environment = [
            'MYSQL_PWD' => (string) $config['password'],
            'PATH'      => getenv('PATH') ?: '',
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $environment['SystemRoot'] = getenv('SystemRoot') ?: 'C:\\Windows';
            $environment['PATHEXT']    = getenv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD';
        }

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = @proc_open($command, $descriptors, $pipes, null, $environment);

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to run mysqldump. Check that PHP is allowed to start external programs.');
        }

        fclose($pipes[0]);

        $target = @fopen($targetPath, 'wb');
        if (!$target) {
            stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
            throw new RuntimeException('Unable to write the database dump file.');
        }

        stream_copy_to_stream($pipes[1], $target);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        fclose($target);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            @unlink($targetPath);
            $reason = trim((string) $errors);
            throw new RuntimeException('Database backup failed' . ($reason !== '' ? ': ' . $reason : ' (mysqldump exit code ' . $exitCode . ')') . '.');
        }
    }

    private static function encrypt(string $plain, string $password): string {
        $salt = random_bytes(16); $iv = random_bytes(12); $key = hash_pbkdf2('sha256', $password, $salt, 150000, 32, true); $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) throw new RuntimeException('Backup encryption failed.');
        return "DARISBAK1" . $salt . $iv . $tag . $cipher;
    }

    private static function copyTree(string $from, string $to): void { if (!is_dir($from)) return; if (!@mkdir($to, 0700, true) && !is_dir($to)) throw new RuntimeException('Unable to copy backup files.'); foreach (scandir($from) as $item) { if ($item === '.' || $item === '..') continue; $src=$from.DIRECTORY_SEPARATOR.$item; $dst=$to.DIRECTORY_SEPARATOR.$item; is_dir($src) ? self::copyTree($src,$dst) : copy($src,$dst); } }
    private static function addTree(ZipArchive $zip, string $dir, string $prefix): void { foreach (scandir($dir) as $item) { if ($item === '.' || $item === '..') continue; $path=$dir.DIRECTORY_SEPARATOR.$item; $name=$prefix.$item; is_dir($path) ? self::addTree($zip,$path,$name.'/') : $zip->addFile($path,$name); } }
    private static function fileCount(string $dir): int { $count=0; foreach (scandir($dir) as $item) { if ($item==='.'||$item==='..') continue; $path=$dir.DIRECTORY_SEPARATOR.$item; $count += is_dir($path) ? self::fileCount($path) : 1; } return $count; }
    private static function removeTree(string $dir): void { if (!is_dir($dir)) return; foreach (scandir($dir) as $item) { if ($item==='.'||$item==='..') continue; $path=$dir.DIRECTORY_SEPARATOR.$item; is_dir($path) ? self::removeTree($path) : @unlink($path); } @rmdir($dir); }
}
