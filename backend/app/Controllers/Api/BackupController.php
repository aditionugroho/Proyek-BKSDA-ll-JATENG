<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AuthTokenModel;
use App\Services\BackupService;
use CodeIgniter\API\ResponseTrait;
use Throwable;

class BackupController extends BaseController
{
    use ResponseTrait;

    protected BackupService $backupService;
    protected AuthTokenModel $tokenModel;

    protected $db;

    public function __construct()
    {
        $this->backupService =
            new BackupService();

        $this->tokenModel =
            new AuthTokenModel();

        $this->db =
            db_connect();
    }

    /*
    |--------------------------------------------------------------------------
    | CURRENT USER
    |--------------------------------------------------------------------------
    */

    private function currentUserId(): ?int
    {
        $authHeader =
            $this->request
                ->getHeaderLine(
                    'Authorization'
                );

        if (
            !$authHeader ||
            !preg_match(
                '/^Bearer\s+(\S+)$/i',
                $authHeader,
                $matches
            )
        ) {
            return null;
        }

        $tokenHash =
            hash(
                'sha256',
                $matches[1]
            );

        $token =
            $this->tokenModel
                ->where(
                    'token_hash',
                    $tokenHash
                )
                ->where(
                    'revoked_at',
                    null
                )
                ->first();

        if (!$token) {
            return null;
        }

        return (int) $token['user_id'];
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVITY LOG
    |--------------------------------------------------------------------------
    */

    private function activityLog(
        string $aktivitas,
        string $deskripsi
    ): void {
        try {
        $userId =
            $this->currentUserId();

        if ($userId !== null) {

            $userExists =
                $this->db
                    ->table('users')
                    ->where(
                        'id',
                        $userId
                    )
                    ->countAllResults() > 0;

            if (!$userExists) {
                $userId = null;
            }
        }

            $this->db
                ->table('activity_logs')
                ->insert([
                    'user_id' =>
                        $userId,

                    'aktivitas' =>
                        $aktivitas,

                    'modul' =>
                        'backup',

                    'referensi_id' =>
                        null,

                    'deskripsi' =>
                        $deskripsi,

                    'ip_address' =>
                        $this->request
                            ->getIPAddress(),

                    'created_at' =>
                        date('Y-m-d H:i:s'),
                ]);

        } catch (Throwable $e) {

            log_message(
                'error',
                'Gagal mencatat activity log backup: '
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LIST BACKUP
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        try {

            $data =
                $this->backupService
                    ->listBackups();

            return $this->respond([
                'status' =>
                    true,

                'message' =>
                    'Daftar backup berhasil diambil.',

                'data' =>
                    $data,
            ]);

        } catch (Throwable $e) {

            log_message(
                'error',
                'List backup gagal: '
            );

            return $this->respond([
                'status' =>
                    false,

                'message' =>
                    'Gagal mengambil daftar backup.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | MANUAL BACKUP
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        try {

            $backup =
                $this->backupService
                    ->createBackup(
                        'manual'
                    );

            $this->activityLog(
                'backup_manual',
                'Membuat backup database manual: '
                . $backup['filename']
            );

            return $this->respond([
                'status' =>
                    true,

                'message' =>
                    'Backup database berhasil dibuat.',

                'data' => [
                    'filename' =>
                        $backup['filename'],

                    'size' =>
                        $backup['size'],

                    'created_at' =>
                        $backup['created_at'],
                ],
            ], 201);

        } catch (Throwable $e) {

            log_message(
                'error',
                'Backup manual gagal: '
            );

            return $this->respond([
                'status' =>
                    false,

                'message' =>
                    'Backup database gagal.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD BACKUP
    |--------------------------------------------------------------------------
    */

    public function download(
        string $filename = ''
    ) {
        try {

            $path =
                $this->backupService
                    ->getBackupPath(
                        $filename
                    );

            $safeFilename =
                basename($path);

            $this->activityLog(
                'download_backup',
                'Mengunduh file backup: '
                . $safeFilename
            );

            return $this->response
                ->download(
                    $path,
                    null
                )
                ->setFileName(
                    $safeFilename
                );

        } catch (Throwable $e) {

            return $this->respond([
                'status' =>
                    false,

                'message' =>
                    'File backup tidak ditemukan atau tidak valid.',
            ], 404);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESTORE DATABASE
    |--------------------------------------------------------------------------
    */

    public function restore()
    {
        return $this->respond(['status' => false, 'message' => 'Restore dinonaktifkan.'], 403);
    }
}
