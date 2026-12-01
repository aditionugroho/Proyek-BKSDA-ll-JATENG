<?php

namespace App\Services;

use RuntimeException;

class BackupService
{
    protected array $dbConfig;

    protected string $mysqldumpPath;
    protected string $mysqlPath;
    protected string $backupDirectory;

    protected int $retentionDays;

    protected ?string $serverVersion = null;

    public function __construct()
    {
        $databaseConfig = config('Database');

        $this->dbConfig =
            $databaseConfig->default;

        $this->mysqldumpPath =
            (string) env(
                'backup.mysqldumpPath',
                'mysqldump'
            );

        $this->mysqlPath =
            (string) env(
                'backup.mysqlPath',
                'mysql'
            );

        $this->backupDirectory =
            rtrim(
                (string) env(
                    'backup.directory',
                    ''
                ),
                '/\\'
            );

        $this->retentionDays =
            (int) env(
                'backup.retentionDays',
                30
            );

        if ($this->backupDirectory === '') {
            throw new RuntimeException(
                'Direktori backup belum dikonfigurasi.'
            );
        }

        $this->ensureBackupDirectory();
        $real = realpath($this->backupDirectory);
        $public = realpath(FCPATH);
        if ($real === false || $public === false || is_link($this->backupDirectory)) {
            throw new RuntimeException('Direktori backup tidak valid.');
        }
        $normalize = static fn($p) => strtolower(str_replace('\\', '/', $p));
        if (str_starts_with($normalize($real).'/', $normalize($public).'/')) {
            throw new RuntimeException('Direktori backup tidak boleh publik.');
        }
        $this->backupDirectory = $real;
        if (DIRECTORY_SEPARATOR === '/' && (fileperms($real) & 0077) !== 0) {
            throw new RuntimeException('Izin direktori backup tidak privat.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ENSURE BACKUP DIRECTORY
    |--------------------------------------------------------------------------
    */

    protected function ensureBackupDirectory(): void
    {
        if (is_dir($this->backupDirectory)) {
            return;
        }

        if (
            !mkdir(
                $this->backupDirectory,
                0700,
                true
            ) &&
            !is_dir($this->backupDirectory)
        ) {
            throw new RuntimeException(
                'Gagal membuat direktori backup.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DATABASE INFO
    |--------------------------------------------------------------------------
    */

    protected function getDatabaseInfo(): array
    {
        return [
            'host' =>
                $this->dbConfig['hostname']
                ?? '127.0.0.1',

            'port' =>
                (string) (
                    $this->dbConfig['port']
                    ?? 3306
                ),

            'username' =>
                $this->dbConfig['username']
                ?? '',

            'password' =>
                $this->dbConfig['password']
                ?? '',

            'database' =>
                $this->dbConfig['database']
                ?? '',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SERVER FLAVOR
    |--------------------------------------------------------------------------
    */

    protected function serverVersion(): string
    {
        if ($this->serverVersion === null) {
            $this->serverVersion = (string) (
                db_connect()
                    ->query('SELECT VERSION() AS version')
                    ->getRowArray()['version'] ?? ''
            );
        }

        return $this->serverVersion;
    }

    protected function isMariaDb(): bool
    {
        return str_contains(
            strtolower($this->serverVersion()),
            'mariadb'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROCESS ENVIRONMENT
    |--------------------------------------------------------------------------
    */

    protected function getProcessEnvironment(
        string $password
    ): array {
        $environment = getenv();

        if (!is_array($environment)) {
            $environment = [];
        }

        /*
         * Password tidak ditaruh di command argument.
         */

        $environment['MYSQL_PWD'] =
            $password;

        return $environment;
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE BACKUP
    |--------------------------------------------------------------------------
    */

    public function createBackup(
        string $type = 'manual'
    ): array {
        $database =
            $this->getDatabaseInfo();

        if ($database['database'] === '') {
            throw new RuntimeException(
                'Nama database tidak ditemukan.'
            );
        }

        if (!in_array($type, ['manual', 'auto', 'pre_restore'], true)) {
            throw new RuntimeException('Jenis backup tidak valid.');
        }
        $safeType =
            preg_replace(
                '/[^a-zA-Z0-9_-]/',
                '',
                $type
            );

        if ($safeType === '') {
            $safeType = 'manual';
        }

        $safeDatabase =
            preg_replace(
                '/[^a-zA-Z0-9_-]/',
                '',
                $database['database']
            );

        $filename =
            $safeDatabase
            . '_'
            . $safeType
            . '_'
            . date('Ymd_His')
            . '_' . bin2hex(random_bytes(16))
            . '.sql';

        $filePath =
            $this->backupDirectory
            . DIRECTORY_SEPARATOR
            . $filename;

        $lock = fopen($this->backupDirectory . DIRECTORY_SEPARATOR . '.backup.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            throw new RuntimeException('Backup sedang berjalan.');
        }
        $temp = $filePath . '.part';
        try {
        $handle = fopen($temp, 'x');
        if (!$handle) throw new RuntimeException('File sementara gagal dibuat.');
        fclose($handle);
        if (DIRECTORY_SEPARATOR === '/' && !chmod($temp, 0600)) {
            throw new RuntimeException('Izin file backup gagal diatur.');
        }
        $command = [
            $this->mysqldumpPath,

            '--host=' .
                $database['host'],

            '--port=' .
                $database['port'],

            '--user=' .
                $database['username'],

            '--protocol=TCP',

            '--default-character-set=utf8mb4',

            '--single-transaction',

            '--quick',

            '--routines',

            '--triggers',

            '--events',

            '--no-tablespaces',

            '--result-file=' .
                $temp,

            $database['database'],
        ];

        /*
         * Opsi ini hanya ada pada mysqldump dari MySQL;
         * mysqldump MariaDB gagal jika menerima flag ini.
         */

        if (!$this->isMariaDb()) {
            $command[] = '--set-gtid-purged=OFF';

            /*
             * mysqldump MySQL 8.0 mengaktifkan column statistics
             * secara default dan gagal saat server lebih lama
             * tidak memiliki sys.column_statistics.
             */

            if (
                version_compare(
                    $this->serverVersion(),
                    '8.0',
                    '<'
                )
            ) {
                $command[] =
                    '--column-statistics=0';
            }
        }

        $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $process = proc_open($command, [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']], $pipes, null, $this->getProcessEnvironment($database['password']), ['bypass_shell' => true]);
        if (!is_resource($process)) throw new RuntimeException('Proses backup gagal dimulai.');
        $deadline = hrtime(true) + 300 * 1000000000;
        $exitCode = -1;
        try {
            do {
                $status = proc_get_status($process);
                if (!$status['running']) { $exitCode = $status['exitcode']; break; }
                if (hrtime(true) >= $deadline) {
                    proc_terminate($process, 9);
                    throw new RuntimeException('Proses backup melewati batas waktu.');
                }
                usleep(100000);
            } while (true);
        } finally { proc_close($process); }
        clearstatcache(true, $temp);
        if ($exitCode !== 0 || !is_file($temp) || is_link($temp) || filesize($temp) <= 0) {
            throw new RuntimeException('Backup database gagal atau kosong.');
        }
        if (file_exists($filePath) || !rename($temp, $filePath)) {
            throw new RuntimeException('Publikasi backup gagal.');
        }
        $deletedFiles = $type === 'auto' ? $this->cleanupOldBackups() : [];
        return [
            'filename' =>
                $filename,

            'path' =>
                $filePath,

            'size' =>
                (int) filesize($filePath),

            'created_at' =>
                date(
                    'Y-m-d H:i:s',
                    filemtime($filePath)
                ),

            'type' =>
                $safeType,

            'deleted_old_backups' =>
                $deletedFiles,
        ];
        } finally {
            if (is_file($temp) && !is_link($temp)) @unlink($temp);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LIST BACKUPS
    |--------------------------------------------------------------------------
    */

    public function listBackups(): array
    {
        $files =
            glob(
                $this->backupDirectory
                . DIRECTORY_SEPARATOR
                . '*.sql'
            );

        if ($files === false) {
            throw new RuntimeException('Daftar backup tidak dapat dibaca.');
        }

        $result = [];

        foreach ($files as $file) {

            try { $file = $this->getBackupPath(basename($file)); }
            catch (RuntimeException $e) { continue; }

            $result[] = [
                'filename' =>
                    basename($file),

                'size' =>
                    (int) filesize($file),

                'created_at' =>
                    date(
                        'Y-m-d H:i:s',
                        filemtime($file)
                    ),
            ];
        }

        usort(
            $result,
            static function (
                array $a,
                array $b
            ): int {
                return strcmp(
                    $b['created_at'],
                    $a['created_at']
                );
            }
        );

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | GET BACKUP PATH
    |--------------------------------------------------------------------------
    */

    public function getBackupPath(
        string $filename
    ): string {
        if (!preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9._-]*\.sql$/D', $filename)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }
        $path = $this->backupDirectory . DIRECTORY_SEPARATOR . $filename;
        $real = realpath($path);
        if ($real === false || is_link($path) || dirname($real) !== $this->backupDirectory || !is_file($real) || !is_readable($real) || filesize($real) <= 0) {
            throw new RuntimeException('File backup tidak valid.');
        }
        return $real;
    }

    /*
    |--------------------------------------------------------------------------
    | RESTORE DATABASE
    |--------------------------------------------------------------------------
    */

    public function restore(string $filePath): void
    {
        throw new RuntimeException('Restore dinonaktifkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | CLEANUP BACKUP LAMA
    |--------------------------------------------------------------------------
    */

    private function cleanupOldBackups(): array
    {
        // Retention only for newly generated automatic files, under create lock.
        if ($this->retentionDays < 1 || $this->retentionDays > 3650) return [];
        $rows = $this->listBackups();
        $deleted = [];
        $db = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($this->dbConfig['database'] ?? ''));
        if ($db === '') return [];
        $pattern = '/^' . preg_quote($db, '/') . '_auto_[0-9]{8}_[0-9]{6}_[a-f0-9]{32}\.sql$/D';
        $keptAuto = false;
        foreach ($rows as $row) {
            if (!preg_match($pattern, $row['filename'])) continue;
            if (!$keptAuto) { $keptAuto = true; continue; }
            try { $path = $this->getBackupPath($row['filename']); }
            catch (RuntimeException $e) { continue; }
            $mtime = filemtime($path);
            if ($mtime !== false && $mtime < time() - $this->retentionDays * 86400 && @unlink($path)) $deleted[] = $row['filename'];
        }
        return $deleted;
    }

    /*
    |--------------------------------------------------------------------------
    | BACKUP DIRECTORY
    |--------------------------------------------------------------------------
    */

    public function getBackupDirectory(): string
    {
        return $this->backupDirectory;
    }
}