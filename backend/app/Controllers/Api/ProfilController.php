<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AuthTokenModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;

class ProfilController extends BaseController
{
    use ResponseTrait;

    private function currentUser(): ?array
    {
        $header = $this->request->getHeaderLine('Authorization');

        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return null;
        }

        $token = (new AuthTokenModel())
            ->where('token_hash', hash('sha256', $matches[1]))
            ->where('revoked_at', null)
            ->first();

        if (!$token ||
            empty($token['expires_at']) ||
            strtotime($token['expires_at']) <= time() ||
            (!empty($token['last_used_at']) &&
             time() - strtotime($token['last_used_at']) > 1800)
        ) {
            return null;
        }

        return (new UserModel())
            ->where('id', $token['user_id'])
            ->where('status', 1)
            ->first();
    }

    private function avatarColumnAvailable(): bool
    {
        try {
            return db_connect()->fieldExists('avatar_path', 'users');
        } catch (\Throwable $error) {
            return false;
        }
    }

    private function safeProfile(array $user): array
    {
        $avatarSupported = $this->avatarColumnAvailable();

        return [
            'id' => (int) $user['id'],
            'nama' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'] ?? '',
            'telepon' => $user['no_whatsapp'] ?? '',
            'jabatan' => $user['jabatan'] ?? '',
            'role' => $user['role'],
            'resort_id' => $user['resort_id'] ?? null,
            'status' => (int) $user['status'],
            'created_at' => $user['created_at'] ?? null,
            'updated_at' => $user['updated_at'] ?? null,
            'nip' => null,
            'unit' => null,
            'avatar_supported' => $avatarSupported,
            'avatar_available' => $avatarSupported && !empty($user['avatar_path']),
        ];
    }

    public function show()
    {
        $user = $this->currentUser();

        if (!$user) {
            return $this->failUnauthorized('Sesi tidak valid.');
        }

        $profile = $this->safeProfile($user);

        if ($user['role'] === 'admin') {
            $db = db_connect();
            $userId = (int) $user['id'];

            $profile['admin_details_available'] = false;
            $profile['recent_logins'] = [];
            $profile['recent_activities'] = [];
            $profile['last_login'] = null;

            try {
                $logins = $db->table('login_logs')
                    ->select('login_at, logout_at')
                    ->where('user_id', $userId)
                    ->orderBy('login_at', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->limit(5)
                    ->get()
                    ->getResultArray();

                $activities = $db->table('activity_logs')
                    ->select('aktivitas, modul, created_at')
                    ->where('user_id', $userId)
                    ->orderBy('created_at', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->limit(10)
                    ->get()
                    ->getResultArray();

                $profile['recent_logins'] = $logins;
                $profile['recent_activities'] = $activities;
                $profile['last_login'] =
                    $logins[0]['login_at'] ?? null;

                $profile['admin_details_available'] = true;
            } catch (\Throwable $error) {
                log_message(
                    'error',
                    'Admin profile details unavailable.'
                );
            }
        }

        return $this->respond([
            'status' => true,
            'message' => 'Profil berhasil diambil.',
            'data' => $profile,
        ]);
    }

    public function update()
    {
        $user = $this->currentUser();

        if (!$user) {
            return $this->failUnauthorized('Sesi tidak valid.');
        }

        $data = $this->request->getJSON(true);

        if (!is_array($data) || !$data) {
            return $this->respond([
                'status' => false,
                'message' => 'Data perubahan wajib diisi.',
            ], 422);
        }

        $allowed = ['nama', 'email', 'telepon'];

        foreach (array_keys($data) as $key) {
            if (!in_array($key, $allowed, true)) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Field tidak boleh diubah: ' . $key,
                ], 422);
            }
        }

        $changes = [];
        $model = new UserModel();

        if (array_key_exists('nama', $data)) {
            if (!is_string($data['nama'])) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Nama harus berupa teks.',
                ], 422);
            }

            $name = trim($data['nama']);

            if ($name === '' || mb_strlen($name) > 150) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Nama harus diisi dan maksimal 150 karakter.',
                ], 422);
            }

            $changes['name'] = $name;
        }

        if (array_key_exists('email', $data)) {
            if (!is_string($data['email'])) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Email harus berupa teks.',
                ], 422);
            }

            $email = strtolower(trim($data['email']));

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Format email tidak valid.',
                ], 422);
            }

            if (strlen($email) > 254) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Email terlalu panjang.',
                ], 422);
            }

            if ($email !== '') {
                $existing = (new UserModel())
                    ->where('email', $email)
                    ->where('id !=', $user['id'])
                    ->first();

                if ($existing) {
                    return $this->respond([
                        'status' => false,
                        'message' => 'Email sudah digunakan.',
                    ], 409);
                }
            }

            $changes['email'] = $email !== '' ? $email : null;
        }

        if (array_key_exists('telepon', $data)) {
            if (!is_string($data['telepon'])) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Nomor telepon harus berupa teks.',
                ], 422);
            }

            $phone = trim($data['telepon']);

            if (strlen($phone) > 20 ||
                ($phone !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone))
            ) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Nomor telepon tidak valid.',
                ], 422);
            }

            if ($phone !== '') {
                $existing = (new UserModel())
                    ->where('no_whatsapp', $phone)
                    ->where('id !=', $user['id'])
                    ->first();

                if ($existing) {
                    return $this->respond([
                        'status' => false,
                        'message' => 'Nomor telepon sudah digunakan.',
                    ], 409);
                }
            }

            $changes['no_whatsapp'] = $phone !== '' ? $phone : null;
        }

        if (!$changes) {
            return $this->respond([
                'status' => false,
                'message' => 'Tidak ada perubahan.',
            ], 422);
        }

        if (!$model->update($user['id'], $changes)) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal memperbarui profil.',
            ], 500);
        }

        $updated = (new UserModel())->find($user['id']);

        return $this->respond([
            'status' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->safeProfile($updated),
        ]);
    }


    /**
     * Menyajikan avatar milik akun yang sedang terautentikasi.
     * File disimpan privat di WRITEPATH dan tidak pernah memakai path dari request.
     */
    public function avatar()
    {
        $user = $this->currentUser();

        if (!$user) {
            return $this->failUnauthorized('Sesi tidak valid.');
        }

        if (!$this->avatarColumnAvailable()) {
            return $this->respond([
                'status' => false,
                'message' => 'Fitur foto profil belum diaktifkan pada database.',
            ], 503);
        }

        $relative = (string) ($user['avatar_path'] ?? '');

        if ($relative === '' ||
            !preg_match('/^avatars\/' . (int) $user['id'] . '-[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $relative)
        ) {
            return $this->failNotFound('Foto profil belum tersedia.');
        }

        $base = realpath(WRITEPATH . 'uploads/avatars');
        $path = realpath(WRITEPATH . 'uploads/' . $relative);

        if ($base === false || $path === false ||
            !str_starts_with($path, $base . DIRECTORY_SEPARATOR) ||
            !is_file($path) || !is_readable($path)
        ) {
            return $this->failNotFound('Foto profil tidak ditemukan.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $allowed = [
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) {
            return $this->failServerError('Berkas foto profil tidak valid.');
        }

        return $this->response
            ->setStatusCode(200)
            ->setContentType($mime)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    /**
     * Upload avatar untuk akun pemilik token.
     * Batas 2 MiB; tipe ditentukan dari MIME hasil inspeksi server.
     */
    public function uploadAvatar()
    {
        $user = $this->currentUser();

        if (!$user) {
            return $this->failUnauthorized('Sesi tidak valid.');
        }

        if (!$this->avatarColumnAvailable()) {
            return $this->respond([
                'status' => false,
                'message' => 'Fitur foto profil belum diaktifkan pada database.',
            ], 503);
        }

        $file = $this->request->getFile('avatar');

        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->respond([
                'status' => false,
                'message' => 'File foto tidak valid.',
            ], 422);
        }

        if ($file->getSize() < 1 || $file->getSize() > 2 * 1024 * 1024) {
            return $this->respond([
                'status' => false,
                'message' => 'Ukuran foto maksimal 2 MB.',
            ], 422);
        }

        $mime = $file->getMimeType();
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($extensions[$mime])) {
            return $this->respond([
                'status' => false,
                'message' => 'Format foto harus JPEG, PNG, atau WebP.',
            ], 422);
        }

        $imageInfo = @getimagesize($file->getTempName());

        if (!$imageInfo ||
            ($imageInfo['mime'] ?? '') !== $mime ||
            (int) ($imageInfo[0] ?? 0) < 1 ||
            (int) ($imageInfo[1] ?? 0) < 1 ||
            (int) ($imageInfo[0] ?? 0) > 5000 ||
            (int) ($imageInfo[1] ?? 0) > 5000
        ) {
            return $this->respond([
                'status' => false,
                'message' => 'Isi berkas foto tidak valid.',
            ], 422);
        }

        $directory = WRITEPATH . 'uploads/avatars';

        if (!is_dir($directory) &&
            !@mkdir($directory, 0700, true) &&
            !is_dir($directory)
        ) {
            return $this->failServerError('Penyimpanan foto tidak tersedia.');
        }

        @chmod($directory, 0700);

        $filename = (int) $user['id'] . '-' . bin2hex(random_bytes(16)) .
            '.' . $extensions[$mime];

        $storedPath = $directory . DIRECTORY_SEPARATOR . $filename;
        $persisted = false;

        try {
            $file->move($directory, $filename, false);
            $newRelative = 'avatars/' . $filename;

            $model = new UserModel();
            if (!$model->update($user['id'], ['avatar_path' => $newRelative])) {
                @unlink($directory . DIRECTORY_SEPARATOR . $filename);

                return $this->failServerError('Foto profil gagal disimpan.');
            }

            $persisted = true;
            $oldRelative = (string) ($user['avatar_path'] ?? '');
            if ($oldRelative !== '' &&
                preg_match('/^avatars\/' . (int) $user['id'] . '-[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $oldRelative)
            ) {
                $oldPath = realpath(WRITEPATH . 'uploads/' . $oldRelative);
                $base = realpath($directory);

                if ($oldPath !== false && $base !== false &&
                    str_starts_with($oldPath, $base . DIRECTORY_SEPARATOR) &&
                    is_file($oldPath)
                ) {
                    @unlink($oldPath);
                }
            }

            $updated = (new UserModel())->find($user['id']);

            return $this->respond([
                'status' => true,
                'message' => 'Foto profil berhasil diperbarui.',
                'data' => $this->safeProfile($updated),
            ]);
        } catch (\Throwable $error) {
            if (!$persisted && is_file($storedPath)) {
                @unlink($storedPath);
            }
            log_message('error', 'Profile avatar upload failed.');
            return $this->failServerError('Foto profil gagal disimpan.');
        }
    }

    /**
     * Menghapus referensi avatar akun aktif dan kembali ke inisial.
     */
    public function deleteAvatar()
    {
        $user = $this->currentUser();

        if (!$user) {
            return $this->failUnauthorized('Sesi tidak valid.');
        }

        if (!$this->avatarColumnAvailable()) {
            return $this->respond([
                'status' => false,
                'message' => 'Fitur foto profil belum diaktifkan pada database.',
            ], 503);
        }

        $oldRelative = (string) ($user['avatar_path'] ?? '');

        if ($oldRelative === '') {
            return $this->respond([
                'status' => true,
                'message' => 'Avatar sudah menggunakan inisial.',
                'data' => $this->safeProfile($user),
            ]);
        }

        if (!preg_match('/^avatars\/' . (int) $user['id'] . '-[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $oldRelative)) {
            return $this->failServerError('Referensi foto profil tidak valid.');
        }

        $model = new UserModel();
        if (!$model->update($user['id'], ['avatar_path' => null])) {
            return $this->failServerError('Foto profil gagal direset.');
        }

        $base = realpath(WRITEPATH . 'uploads/avatars');
        $oldPath = realpath(WRITEPATH . 'uploads/' . $oldRelative);

        if ($oldPath !== false && $base !== false &&
            str_starts_with($oldPath, $base . DIRECTORY_SEPARATOR) &&
            is_file($oldPath)
        ) {
            @unlink($oldPath);
        }

        $updated = (new UserModel())->find($user['id']);

        return $this->respond([
            'status' => true,
            'message' => 'Foto profil direset ke inisial.',
            'data' => $this->safeProfile($updated),
        ]);
    }

    public function changePassword()
    {
        $user = $this->currentUser();

        if (!$user) {
            return $this->failUnauthorized('Sesi tidak valid.');
        }

        $key = 'profile-password-' .
            hash('sha256', (string) $user['id'] . ':' .
                $this->request->getIPAddress());

        if (!service('throttler')->check($key, 5, 900)) {
            return $this->respond([
                'status' => false,
                'message' => 'Terlalu banyak percobaan. Coba lagi nanti.',
            ], 429);
        }

        $data = $this->request->getJSON(true);

        if (!is_array($data)) {
            return $this->respond([
                'status' => false,
                'message' => 'Format request harus JSON.',
            ], 400);
        }

        $old = $data['kata_sandi_lama'] ?? null;
        $new = $data['kata_sandi_baru'] ?? null;

        if (!is_string($old) || !is_string($new) ||
            strlen($new) < 8 || strlen($new) > 72 ||
            strpos($new, chr(0)) !== false) {
            return $this->respond([
                'status' => false,
                'message' => 'Password baru harus 8-72 byte dan tanpa karakter null.',
            ], 422);
        }

        if (!password_verify($old, $user['password'])) {
            return $this->respond([
                'status' => false,
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        if (password_verify($new, $user['password'])) {
            return $this->respond([
                'status' => false,
                'message' => 'Password baru harus berbeda.',
            ], 422);
        }

        $db = null;
        $transactionStarted = false;

        try {
            $hash = password_hash($new, PASSWORD_BCRYPT);

            if (!is_string($hash) || $hash === '') {
                throw new \RuntimeException('Password hashing failed.');
            }

            $db = db_connect();

            $tokenModel = new AuthTokenModel($db);

            if (!$db->transBegin()) {
                throw new \RuntimeException('Transaction start failed.');
            }

            $transactionStarted = true;

            // Guard against overwriting a password changed
            // after the initial authentication check.
            $updated = $db->table('users')
                ->where('id', $user['id'])
                ->where('password', $user['password'])
                ->where('status', 1)
                ->update([
                    'password' => $hash,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if (!$updated || $db->affectedRows() !== 1) {
                throw new \RuntimeException('Password update failed.');
            }

            $tokens = $tokenModel
                ->where('user_id', $user['id'])
                ->where('revoked_at', null)
                ->findAll();

            if (!is_array($tokens) || !$db->transStatus()) {
                throw new \RuntimeException('Token lookup failed.');
            }

            $revokedAt = date('Y-m-d H:i:s');

            foreach ($tokens as $token) {
                if (!$tokenModel->update($token['id'], [
                    'revoked_at' => $revokedAt,
                ])) {
                    throw new \RuntimeException('Token revocation failed.');
                }
            }

            $remaining = $tokenModel
                ->where('user_id', $user['id'])
                ->where('revoked_at', null)
                ->countAllResults();

            if ((int) $remaining !== 0 || !$db->transStatus()) {
                throw new \RuntimeException('Token revocation incomplete.');
            }

            if (!$db->transCommit()) {
                throw new \RuntimeException('Transaction commit failed.');
            }

            $transactionStarted = false;

        } catch (\Throwable $error) {
            if ($transactionStarted && $db !== null) {
                try {
                    if (!$db->transRollback()) {
                        log_message('error', 'Profile password rollback returned false.');
                    }
                } catch (\Throwable $rollbackError) {
                    log_message('error', 'Profile password rollback failed.');
                }
            }

            log_message('error', 'Profile password transaction failed.');

            return $this->respond([
                'status' => false,
                'message' => 'Gagal mengubah password. Silakan coba kembali.',
            ], 500);
        }

        return $this->respond([
            'status' => true,
            'message' => 'Password berhasil diubah. Silakan login kembali.',
        ]);
    }
}
