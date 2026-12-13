<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AuthTokenModel;
use App\Models\LoginLogModel;
use App\Models\PasswordResetOtpModel;
use App\Models\UserModel;
use App\Services\OtpService;
use CodeIgniter\API\ResponseTrait;

class AuthController extends BaseController
{
    use ResponseTrait;

    protected UserModel $userModel;
    protected AuthTokenModel $tokenModel;
    protected PasswordResetOtpModel $otpModel;
    protected OtpService $otpService;
    protected LoginLogModel $loginLogModel;
    protected bool $mobileStaffResetContext = false;
    protected bool $mobileStaffRecoveryContext = false;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->tokenModel = new AuthTokenModel();
        $this->otpModel = new PasswordResetOtpModel();
        $this->otpService = new OtpService();
        $this->loginLogModel = new LoginLogModel();
    }

/**
 * Registrasi mandiri Staff dan pengajuan akun Kepala Seksi.
 * Staff tetap mengikuti alur lama (aktif setelah registrasi).
 * Kepala Seksi dibuat nonaktif agar tidak dapat memperoleh hak istimewa
 * sebelum Admin memeriksa dan mengaktifkan akun melalui manajemen pengguna.
 */
public function register()
{
    $data = $this->request->getJSON(true);

    if (!is_array($data)) {
        return $this->respond(['status' => false, 'message' => 'Body harus berupa JSON.'], 400);
    }

    $ip = $this->request->getIPAddress();
    if (!service('throttler')->check('staff-register-' . hash('sha256', $ip), 5, 3600)) {
        return $this->respond(['status' => false, 'message' => 'Terlalu banyak pendaftaran. Coba lagi nanti.'], 429);
    }

    $name = trim((string) ($data['name'] ?? ''));
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $username = strtolower(trim((string) ($data['username'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $role = strtolower(trim((string) ($data['role'] ?? 'staf')));

    if (!in_array($role, ['staf', 'kepala_seksi'], true)) {
        return $this->respond(['status' => false, 'message' => 'Role pendaftaran tidak diizinkan.'], 422);
    }

    $resortId = null;
    if ($role === 'staf') {
        $resortId = filter_var($data['resort_id'] ?? null, FILTER_VALIDATE_INT);
    }

    if (
        mb_strlen($name) < 3 || mb_strlen($name) > 255 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255 ||
        !preg_match('/^[a-z0-9._-]{3,100}$/', $username) ||
        strlen($password) < 8 || strlen($password) > 128 ||
        ($role === 'staf' && (!$resortId || $resortId < 1))
    ) {
        return $this->respond([
            'status' => false,
            'message' => $role === 'staf'
                ? 'Isi nama, email, username, password minimal 8 karakter, dan resort yang valid.'
                : 'Isi nama, email, username, dan password minimal 8 karakter dengan benar.'
        ], 422);
    }

    if ($role === 'staf') {
        $resort = db_connect()->table('resorts')
            ->where('id', $resortId)->where('status', 1)->get()->getRowArray();
        if (!$resort) {
            return $this->respond(['status' => false, 'message' => 'Resort tidak tersedia.'], 422);
        }
    }

    if (
        $this->userModel->where('email', $email)->first() ||
        $this->userModel->where('username', $username)->first()
    ) {
        return $this->respond(['status' => false, 'message' => 'Email atau username sudah terdaftar.'], 409);
    }

    // Kepala Seksi tidak boleh mengaktifkan hak aksesnya sendiri.
    $isPendingApproval = $role === 'kepala_seksi';

    try {
        $id = $this->userModel->insert([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'jabatan' => $isPendingApproval ? 'Kepala Seksi' : 'Staf',
            'resort_id' => $role === 'staf' ? (int) $resortId : null,
            'status' => $isPendingApproval ? 0 : 1,
        ], true);

        if (!$id) {
            return $this->respond(['status' => false, 'message' => 'Pendaftaran gagal.'], 500);
        }
    } catch (\Throwable $e) {
        log_message('warning', 'Konflik pendaftaran akun: ' . $e->getCode());
        return $this->respond(['status' => false, 'message' => 'Pendaftaran tidak dapat diproses.'], 409);
    }

    return $this->respond([
        'status' => true,
        'message' => $isPendingApproval
            ? 'Pengajuan akun Kepala Seksi berhasil dikirim dan menunggu aktivasi Admin.'
            : 'Akun Staff berhasil dibuat. Silakan login.',
        'data' => [
            'id' => (int) $id,
            'role' => $role,
            'active' => !$isPendingApproval,
            'approval_required' => $isPendingApproval,
        ]
    ], 201);
}


    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    public function login()
    {
        $data = $this->request->getJSON(true);

        if (!$data) {
            return $this->respond([
                'status' => false,
                'message' => 'Request harus menggunakan format JSON.',
            ], 400);
        }

        $username = $data['username'] ?? '';

        $password =
            $data['password'] ?? '';

        if (
            !is_string($username) ||
            !is_string($password)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Username dan password harus berupa teks.',
            ], 422);
        }

        $username = trim($username);

        if (
            $username === '' ||
            $password === ''
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Username dan password wajib diisi.',
            ], 422);
        }

        /*
         * Rate limit:
         * maksimal 5 request / 15 menit
         */

        $ipAddress =
            $this->request->getIPAddress();

        $rateLimitKey =
            'login-' .
            hash(
                'sha256',
                $ipAddress .
                '-' .
                strtolower($username)
            );

        $throttler =
            service('throttler');

        // Sementara: rate limit login dilewati saat mode
        // development agar akun pengujian lokal tidak terkunci.
        if (
            ENVIRONMENT !== 'development' &&
            !$throttler->check(
                $rateLimitKey,
                5,
                900
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Terlalu banyak percobaan login. Coba kembali dalam 15 menit.',
            ], 429);
        }

/*
 * Satu query mencocokkan ketiga identitas: username, email,
 * dan nama. Kecocokan username/email diutamakan karena
 * bersifat unik; jika hanya cocok nama pada lebih dari satu
 * akun, minta pengguna login dengan username.
 */

$identifier = strtolower($username);

$matchingUsers = $this->userModel
    ->where('username', $username)
    ->orWhere('email', $identifier)
    ->orWhere('name', $username)
    ->findAll();

$user = null;

foreach ($matchingUsers as $row) {
    $rowEmail = strtolower((string) ($row['email'] ?? ''));

    if (
        strcasecmp((string) $row['username'], $username) === 0 ||
        ($rowEmail !== '' && $rowEmail === $identifier)
    ) {
        $user = $row;

        break;
    }
}

if (
    !$user &&
    count($matchingUsers) > 1
) {
    return $this->respond([
        'status' => false,
        'message' => 'Nama pengguna digunakan oleh beberapa akun. Silakan login menggunakan username.',
    ], 409);
}

if (!$user) {
    $user = $matchingUsers[0] ?? null;
}


        if (
            !$user ||
            (int) $user['status'] !== 1 ||
            !password_verify(
                $password,
                $user['password']
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Username atau password salah.',
            ], 401);
        }

        /*
         * Generate Bearer Token
         */

        $plainToken =
            bin2hex(
                random_bytes(32)
            );

        $tokenHash =
            hash(
                'sha256',
                $plainToken
            );

        $expiresAt =
            date(
                'Y-m-d H:i:s',
                time() + (8 * 60 * 60)
            );

        $userAgent =
            $this->request
                ->getUserAgent()
                ->getAgentString();

        /*
         * Simpan token autentikasi
         */

        $this->tokenModel->insert([
            'user_id' =>
                $user['id'],

            'token_hash' =>
                $tokenHash,

            'ip_address' =>
                $ipAddress,

            'user_agent' =>
                substr(
                    $userAgent,
                    0,
                    255
                ),

            'last_used_at' =>
                date('Y-m-d H:i:s'),

            'expires_at' =>
                $expiresAt,

            'revoked_at' =>
                null,
        ]);

        /*
         * Catat riwayat login
         */

        $this->loginLogModel->insert([
            'user_id' =>
                (int) $user['id'],

            'ip_address' =>
                $ipAddress,

            'login_at' =>
                date('Y-m-d H:i:s'),

            'logout_at' =>
                null,
        ]);

        return $this->respond([
            'status' => true,

            'message' =>
                'Login berhasil.',

            'data' => [

                'token' =>
                    $plainToken,

                'token_type' =>
                    'Bearer',

                'expires_at' =>
                    $expiresAt,

                'user' => [

                    'id' =>
                        $user['id'],

                    'name' =>
                        $user['name'],

                    'username' =>
                        $user['username'],

                    'email' =>
                        $user['email'] ?? null,

                    'no_whatsapp' =>
                        $user['no_whatsapp'] ?? null,

                    'role' =>
                        $user['role'],

                    'jabatan' =>
                        $user['jabatan'],

                    'resort_id' =>
                        isset($user['resort_id']) && $user['resort_id'] !== null
                            ? (int) $user['resort_id']
                            : null,
                ],
            ],
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    public function logout()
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
            return $this->respond([
                'status' => false,
                'message' =>
                    'Token autentikasi tidak ditemukan.',
            ], 401);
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
            return $this->respond([
                'status' => false,
                'message' =>
                    'Token tidak valid atau sudah tidak aktif.',
            ], 401);
        }

        /*
         * Cari riwayat login aktif
         * milik user dari IP yang sama.
         */

        $loginLog =
            $this->loginLogModel
                ->where(
                    'user_id',
                    $token['user_id']
                )
                ->where(
                    'ip_address',
                    $token['ip_address']
                )
                ->where(
                    'logout_at',
                    null
                )
                ->orderBy(
                    'id',
                    'DESC'
                )
                ->first();

        /*
         * Revoke token
         */

        $this->tokenModel->update(
            $token['id'],
            [
                'revoked_at' =>
                    date('Y-m-d H:i:s'),
            ]
        );

        /*
         * Catat waktu logout
         */

        if ($loginLog) {
            $this->loginLogModel->update(
                $loginLog['id'],
                [
                    'logout_at' =>
                        date('Y-m-d H:i:s'),
                ]
            );
        }

        return $this->respond([
            'status' => true,
            'message' =>
                'Logout berhasil.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MOBILE STAFF PASSWORD RECOVERY BOUNDARY
    |--------------------------------------------------------------------------
    | Mobile-only wrappers enforce Staff role server-side and delegate to
    | existing handlers. OTP storage, expiry, throttling and email remain shared.
    */

    private function isMobileStaff(array $user, string $email): bool
    {
        return strtolower(trim((string) ($user['role'] ?? ''))) === 'staf'
            && (int) ($user['status'] ?? 0) === 1
            && strtolower(trim((string) ($user['email'] ?? ''))) === $email;
    }

    public function mobileForgotPassword()
    {
        $this->mobileStaffRecoveryContext = true;
        try { return $this->forgotPassword(); }
        finally { $this->mobileStaffRecoveryContext = false; }
    }

    public function mobileVerifyOtp()
    {
        $this->mobileStaffRecoveryContext = true;
        try { return $this->verifyOtp(); }
        finally { $this->mobileStaffRecoveryContext = false; }
    }

    public function mobileResetPassword()
    {
        $data = $this->request->getJSON(true);
        $resetToken = trim((string) (($data['reset_token'] ?? '')));

        if ($resetToken === '') {
            return $this->respond([
                'status' => false,
                'message' => 'Reset token tidak valid.',
            ], 400);
        }

        $otpRecord = db_connect()->table('password_reset_otps')
            ->select('user_id')
            ->where('reset_token_hash', hash('sha256', $resetToken))
            ->get()
            ->getRowArray();

        if (!$otpRecord) {
            return $this->respond([
                'status' => false,
                'message' => 'Reset token tidak valid.',
            ], 400);
        }

        $user = $this->userModel
            ->where('id', (int) $otpRecord['user_id'])
            ->where('status', 1)
            ->first();

        if (!$user || strtolower(trim((string) ($user['role'] ?? ''))) !== 'staf') {
            return $this->respond([
                'status' => false,
                'message' => 'Reset token tidak valid.',
            ], 400);
        }

        $this->mobileStaffResetContext = true;
        try { return $this->resetPassword(); }
        finally { $this->mobileStaffResetContext = false; }
    }

    /*
    |--------------------------------------------------------------------------
    | FORGOT PASSWORD
    |--------------------------------------------------------------------------
    */

    public function forgotPassword()
    {
        $data =
            $this->request->getJSON(true);

        $genericResponse = [
            'status' => true,
            'message' =>
                'Jika akun ditemukan, kode OTP akan dikirim ke email yang terdaftar.',
        ];

        if (!$data) {
            return $this->respond(
                $genericResponse
            );
        }

        $email =
            strtolower(
                trim(
                    $data['email'] ?? ''
                )
            );

        /*
         * Jangan memberitahukan apakah
         * email terdaftar atau tidak.
         */

        if ($email === '') {
            return $this->respond(
                $genericResponse
            );
        }

        /*
         * Rate limit:
         * 3 OTP / 10 menit
         */

        $rateLimitKey =
            'forgot-password-' .
            hash(
                'sha256',
                $this->request
                    ->getIPAddress()
                . '-' .
                $email
            );

        $throttler =
            service('throttler');

        if (
            !$throttler->check(
                $rateLimitKey,
                3,
                600
            )
        ) {
            return $this->respond([
                'status' => false,

                'message' =>
                    'Terlalu banyak permintaan OTP. Coba kembali beberapa menit lagi.',
            ], 429);
        }

        $user =
            $this->userModel
                ->where(
                    'email',
                    $email
                )
                ->where(
                    'status',
                    1
                )
                ->first();

        /*
         * Tetap response generic
         * jika user tidak ditemukan.
         */

        if (!$user || ($this->mobileStaffRecoveryContext && !$this->isMobileStaff($user, $email))) {
            return $this->respond(
                $genericResponse
            );
        }

        /*
         * Generate OTP
         */

        $otp =
            $this->otpService
                ->generateOtp();

        /*
         * Hash OTP.
         * OTP mentah tidak disimpan.
         */

        $otpHash =
            password_hash(
                $otp,
                PASSWORD_BCRYPT
            );

        /*
         * OTP hanya berlaku 5 menit.
         */

        $expiresAt =
            date(
                'Y-m-d H:i:s',
                time() + (5 * 60)
            );

        /*
         * Hapus OTP lama milik user.
         */

        $db = null;
        $transactionStarted = false;
        try {
            $db = db_connect();
            if (!$db->transBegin()) {
                throw new \RuntimeException('OTP_TRANSACTION_BEGIN');
            }
            $transactionStarted = true;
            // Serialize issuance for the same existing user on InnoDB.
             $locked = $db->query('SELECT id, role, status, email FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
            $lockedUser = $locked ? $locked->getRowArray() : null;
            if (!$lockedUser) {
                throw new \RuntimeException('OTP_USER_LOCK_FAILURE');
            }
            if ($this->mobileStaffRecoveryContext && !$this->isMobileStaff($lockedUser, $email)) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond($genericResponse);
            }
            $otpModel = new PasswordResetOtpModel($db);
            if (!$otpModel->where('user_id', $user['id'])->delete()) {
                throw new \RuntimeException('OTP_DELETE_FAILURE');
            }
        $otpId = $otpModel->insert([

            'user_id' =>
                $user['id'],

            'channel' =>
                'email',

            'destination' =>
                $email,

            'otp_hash' =>
                $otpHash,

            'expires_at' =>
                $expiresAt,

            'verified_at' =>
                null,

            'attempt_count' =>
                0,

            'reset_token_hash' =>
                null,

            'reset_token_expires_at' =>
                null,
        ]);

            if (!$otpId || !$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('OTP_PERSISTENCE_FAILURE');
            }
            $transactionStarted = false;
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try { $db->transRollback(); } catch (\Throwable $ignored) {}
            }
            log_message('error', 'OTP_PERSISTENCE_EXCEPTION');
            return $this->respond($genericResponse);
        }

        /*
         * Kirim OTP.
         */

        $sent =
            $this->otpService
                ->sendEmailOtp(
                    $email,
                    $otp
                );

        if (!$sent) {

            log_message(
                'error',
                'Gagal mengirim OTP ke email user ID: ' .
                $user['id']
            );

            /*
             * Jangan memberitahu client
             * detail error SMTP.
             */

            return $this->respond(
                $genericResponse
            );
        }

        return $this->respond(
            $genericResponse
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY OTP
    |--------------------------------------------------------------------------
    */

    public function verifyOtp()
    {
        $data = $this->request->getJSON(true);

        if (!is_array($data)) {
            return $this->respond([
                'status' => false,
                'message' => 'Request tidak valid.',
            ], 400);
        }

        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $otp = trim((string) ($data['otp'] ?? ''));

        if ($email === '' || $otp === '') {
            return $this->respond([
                'status' => false,
                'message' => 'Email dan OTP wajib diisi.',
            ], 422);
        }

        $user = $this->userModel
            ->where('email', $email)
            ->where('status', 1)
            ->first();

        if (!$user || ($this->mobileStaffRecoveryContext && !$this->isMobileStaff($user, $email))) {
            return $this->respond([
                'status' => false,
                'message' => 'OTP tidak valid atau sudah kedaluwarsa.',
            ], 400);
        }

        $db = db_connect();
        $transactionStarted = false;

        try {
            if (!$db->transBegin()) {
                throw new \RuntimeException('OTP_VERIFY_TRANSACTION_BEGIN');
            }
            $transactionStarted = true;

            // Use the same user-row lock as OTP issuance and password reset.
            // This serializes all state transitions for one account.
            $lockedUser = $db->query(
                'SELECT id, role, status, email FROM users WHERE id = ? FOR UPDATE',
                [(int) $user['id']]
            )->getRowArray();

            if (!$lockedUser) {
                throw new \RuntimeException('OTP_VERIFY_USER_LOCK');
            }
            if ($this->mobileStaffRecoveryContext && !$this->isMobileStaff($lockedUser, $email)) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'OTP tidak valid atau sudah kedaluwarsa.',
                ], 400);
            }

            $otpModel = new PasswordResetOtpModel($db);
            $otpRecord = $otpModel
                ->where('user_id', (int) $user['id'])
                ->where('channel', 'email')
                ->orderBy('id', 'DESC')
                ->first();

            if (!$otpRecord) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'OTP tidak valid atau sudah kedaluwarsa.',
                ], 400);
            }

            if (!empty($otpRecord['verified_at'])) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'OTP sudah pernah digunakan.',
                ], 400);
            }

            if (
                empty($otpRecord['expires_at']) ||
                strtotime($otpRecord['expires_at']) < time()
            ) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'OTP sudah kedaluwarsa.',
                ], 400);
            }

            if ((int) $otpRecord['attempt_count'] >= 5) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'Batas percobaan OTP telah tercapai. Silakan minta OTP baru.',
                ], 429);
            }

            if (!password_verify($otp, $otpRecord['otp_hash'])) {
                $updated = $otpModel->update(
                    $otpRecord['id'],
                    [
                        'attempt_count' => (int) $otpRecord['attempt_count'] + 1,
                    ]
                );

                if (!$updated || !$db->transStatus() || !$db->transCommit()) {
                    throw new \RuntimeException('OTP_ATTEMPT_UPDATE_FAILURE');
                }

                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'OTP tidak valid.',
                ], 400);
            }

            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiresAt = date(
                'Y-m-d H:i:s',
                time() + (10 * 60)
            );

            $updated = $otpModel->update(
                $otpRecord['id'],
                [
                    'verified_at' => date('Y-m-d H:i:s'),
                    'reset_token_hash' => hash('sha256', $resetToken),
                    'reset_token_expires_at' => $resetTokenExpiresAt,
                ]
            );

            if (!$updated || !$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('OTP_VERIFY_PERSISTENCE_FAILURE');
            }

            $transactionStarted = false;

            return $this->respond([
                'status' => true,
                'message' => 'OTP berhasil diverifikasi.',
                'data' => [
                    'reset_token' => $resetToken,
                    'expires_at' => $resetTokenExpiresAt,
                ],
            ]);
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    $db->transRollback();
                } catch (\Throwable $ignored) {
                }
            }

            log_message('error', 'OTP_VERIFY_TRANSACTION_EXCEPTION');
            return $this->respond([
                'status' => false,
                'message' => 'Verifikasi OTP tidak dapat diproses. Silakan coba kembali.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD
    |--------------------------------------------------------------------------
    */

    public function resetPassword()
    {
        $data = $this->request->getJSON(true);

        if (!is_array($data)) {
            return $this->respond([
                'status' => false,
                'message' => 'Request tidak valid.',
            ], 400);
        }

        $resetToken = trim((string) ($data['reset_token'] ?? ''));
        $newPassword = (string) ($data['new_password'] ?? '');
        $confirmPassword = (string) ($data['confirm_password'] ?? '');

        if ($resetToken === '' || $newPassword === '' || $confirmPassword === '') {
            return $this->respond([
                'status' => false,
                'message' => 'Semua field wajib diisi.',
            ], 422);
        }

        if ($newPassword !== $confirmPassword) {
            return $this->respond([
                'status' => false,
                'message' => 'Konfirmasi password tidak sama.',
            ], 422);
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 128) {
            return $this->respond([
                'status' => false,
                'message' => 'Password harus terdiri dari 8 sampai 128 karakter.',
            ], 422);
        }

        $resetTokenHash = hash('sha256', $resetToken);
        $db = db_connect();
        $transactionStarted = false;

        try {
            if (!$db->transBegin()) {
                throw new \RuntimeException('PASSWORD_RESET_TRANSACTION_BEGIN');
            }
            $transactionStarted = true;

            // Read user_id first, then acquire locks in the same order as
            // forgotPassword()/verifyOtp(): users row, then OTP row.
            $preliminary = $db->table('password_reset_otps')
                ->select('id, user_id')
                ->where('reset_token_hash', $resetTokenHash)
                ->get()
                ->getRowArray();

            if (!$preliminary) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'Reset token tidak valid.',
                ], 400);
            }

            $lockedUser = $db->query(
                'SELECT id, role, status FROM users WHERE id = ? FOR UPDATE',
                [(int) $preliminary['user_id']]
            )->getRowArray();

            if (!$lockedUser) {
                throw new \RuntimeException('PASSWORD_RESET_USER_LOCK');
            }

            // Mobile Staff role enforcement occurs under the same user-row
            // lock and transaction as the password update.
            if (
                $this->mobileStaffResetContext &&
                (
                    strtolower(trim((string) ($lockedUser['role'] ?? ''))) !== 'staf' ||
                    (int) ($lockedUser['status'] ?? 0) !== 1
                )
            ) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'Reset token tidak valid.',
                ], 400);
            }

            $otpRecord = $db->query(
                'SELECT * FROM password_reset_otps WHERE id = ? AND reset_token_hash = ? FOR UPDATE',
                [(int) $preliminary['id'], $resetTokenHash]
            )->getRowArray();

            if (!$otpRecord) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'Reset token tidak valid atau sudah digunakan.',
                ], 400);
            }

            if (empty($otpRecord['verified_at'])) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'OTP belum diverifikasi.',
                ], 400);
            }

            if (
                empty($otpRecord['reset_token_expires_at']) ||
                strtotime($otpRecord['reset_token_expires_at']) < time()
            ) {
                $db->transRollback();
                $transactionStarted = false;
                return $this->respond([
                    'status' => false,
                    'message' => 'Reset token sudah kedaluwarsa.',
                ], 400);
            }

            $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);
            if ($passwordHash === false) {
                throw new \RuntimeException('PASSWORD_HASH_FAILURE');
            }

            $userUpdated = $db->table('users')
                ->where('id', (int) $otpRecord['user_id'])
                ->update(['password' => $passwordHash]);

            if ($userUpdated === false) {
                throw new \RuntimeException('PASSWORD_UPDATE_FAILURE');
            }

            $tokensUpdated = $db->table('auth_tokens')
                ->where('user_id', (int) $otpRecord['user_id'])
                ->where('revoked_at', null)
                ->update(['revoked_at' => date('Y-m-d H:i:s')]);

            if ($tokensUpdated === false) {
                throw new \RuntimeException('TOKEN_REVOCATION_FAILURE');
            }

            $otpDeleted = $db->table('password_reset_otps')
                ->where('id', (int) $otpRecord['id'])
                ->delete();

            if (!$otpDeleted || !$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('PASSWORD_RESET_COMMIT_FAILURE');
            }

            $transactionStarted = false;

            return $this->respond([
                'status' => true,
                'message' => 'Password berhasil diubah. Silakan login kembali.',
            ]);
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    $db->transRollback();
                } catch (\Throwable $ignored) {
                }
            }

            log_message('error', 'PASSWORD_RESET_TRANSACTION_EXCEPTION');
            return $this->respond([
                'status' => false,
                'message' => 'Reset password tidak dapat diproses. Silakan coba kembali.',
            ], 500);
        }
    }
}
