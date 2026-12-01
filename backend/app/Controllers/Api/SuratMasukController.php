<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ResortAccessPolicy;
use App\Models\ResortModel;
use App\Models\ActivityLogModel;
use App\Models\DisposisiModel;
use App\Models\NotifikasiModel;
use App\Models\SuratMasukModel;
use App\Models\UserModel;
use App\Services\UploadRetryService;
use CodeIgniter\API\ResponseTrait;


class SuratMasukController extends BaseController
{
    use ResponseTrait;

    protected SuratMasukModel $suratModel;
    protected DisposisiModel $disposisiModel;
    protected ActivityLogModel $activityLogModel;
    protected NotifikasiModel $notifikasiModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->suratModel = new SuratMasukModel();
        $this->disposisiModel = new DisposisiModel();
        $this->activityLogModel = new ActivityLogModel();
        $this->notifikasiModel = new NotifikasiModel();
        $this->userModel = new UserModel();
    }

    private function currentAccessUser(): ?array
    {
        return $this->getCurrentUser();
    }

    // Fail closed before any detail, write, preview, or file access.
    private function guardDocumentAccess($id)
    {
        $user = $this->currentAccessUser();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak aktif atau tidak terautentikasi.'], 401);
        }
        $surat = $this->suratModel->find((int) $id);
        if ($surat && !ResortAccessPolicy::canAccess(
            $user,
            isset($surat['resort_id']) ? (int) $surat['resort_id'] : null
        )) {
            return $this->respond(['status' => false, 'message' => 'Dokumen tidak ditemukan atau tidak dapat diakses.'], 404);
        }
        return null;
    }

    private function logActivity(
        string $aktivitas,
        ?int $referensiId = null,
        ?string $deskripsi = null
    ): void {
        $this->activityLogModel->insert([
            'user_id' => $this->getCurrentUserId(),
            'aktivitas' => $aktivitas,
            'modul' => 'surat_masuk',
            'referensi_id' => $referensiId,
            'deskripsi' => $deskripsi,
            'ip_address' => $this->request->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function notifyKepalaSeksi(string $pesan, string $tipe): void
    {
        $kepalaList = $this->userModel
            ->where('role', 'kepala_seksi')
            ->where('status', 1)
            ->findAll();

        foreach ($kepalaList as $kepala) {
            $this->notifikasiModel->insert([
                'user_id' => (int) $kepala['id'],
                'pesan' => $pesan,
                'tipe' => $tipe,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * E04: Surat dikunci jika sudah memiliki disposisi.
     */
    private function sudahDidisposisi(int $suratMasukId): bool
    {
        return $this->disposisiModel
            ->where('surat_masuk_id', $suratMasukId)
            ->first() !== null;
    }

    private function isValidDate(string $date): bool
    {
        $dateObject = \DateTime::createFromFormat('!Y-m-d', $date);

        return $dateObject !== false &&
            $dateObject->format('Y-m-d') === $date;
    }

    // ==========================================
    // GET ALL SURAT MASUK
    // ==========================================


    /**
     * ADM-03: Validate incoming mail metadata.
     * Historical metadata may remain null.
     */
    private function validateIncomingMetadata(array $data): array
    {
        $limits = [
            'no_agenda' => 50,
            'no_surat' => 100,
            'asal' => 255,
            'perihal' => 5000,
            'klasifikasi' => 100,
        ];

        foreach ($limits as $field => $limit) {
            if (!isset($data[$field])) {
                continue;
            }

            if (!is_string($data[$field])) {
                throw new \InvalidArgumentException(
                    "$field harus berupa teks."
                );
            }

            if (mb_strlen(trim($data[$field]), 'UTF-8') > $limit) {
                throw new \InvalidArgumentException(
                    "$field maksimal $limit karakter."
                );
            }
        }

        $result = [];

        if (array_key_exists('tanggal_diterima', $data)) {
            $value = $data['tanggal_diterima'];

            if (
                !is_string($value) ||
                !$this->isValidDate(trim($value))
            ) {
                throw new \InvalidArgumentException(
                    'Tanggal diterima harus valid dengan format YYYY-MM-DD.'
                );
            }

            $result['tanggal_diterima'] = trim($value);
        }

        if (
            isset($data['klasifikasi']) &&
            is_string($data['klasifikasi']) &&
            strtolower(trim($data['klasifikasi'])) === 'rahasia'
        ) {
            throw new \InvalidArgumentException(
                'Surat rahasia belum didukung kebijakan akses khusus.'
            );
        }

        if (array_key_exists('sifat_surat', $data)) {
            if (!is_string($data['sifat_surat'])) {
                throw new \InvalidArgumentException(
                    'Sifat surat harus berupa teks.'
                );
            }

            $sifat = strtolower(trim($data['sifat_surat']));

            if ($sifat === 'rahasia') {
                throw new \InvalidArgumentException(
                    'Surat rahasia belum didukung kebijakan akses khusus.'
                );
            }

            if (!in_array(
                $sifat,
                ['biasa', 'penting', 'segera'],
                true
            )) {
                throw new \InvalidArgumentException(
                    'Sifat surat tidak valid.'
                );
            }

            $result['sifat_surat'] = $sifat;
        }

        return $result;
    }

    public function index()
    {
        $user = $this->currentAccessUser();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak terautentikasi.'], 401);
        }
        ResortAccessPolicy::scopeQuery($this->suratModel, 'surat_masuk', $user);

        $search = trim((string) $this->request->getGet('search'));
        $status = trim((string) $this->request->getGet('status'));
        $tanggalMulai = trim((string) $this->request->getGet('tanggal_mulai'));
        $tanggalAkhir = trim((string) $this->request->getGet('tanggal_akhir'));

        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $perPage = max(1, min($perPage, 50));

        $this->suratModel
            ->select('surat_masuk.*, users.name AS created_by_name')
            ->join('users', 'users.id = surat_masuk.created_by', 'left');

        if ($search !== '') {
            $this->suratModel
                ->groupStart()
                ->like('surat_masuk.no_agenda', $search)
                ->orLike('surat_masuk.no_surat', $search)
                ->orLike('surat_masuk.asal', $search)
                ->orLike('surat_masuk.perihal', $search)
                ->orLike('surat_masuk.klasifikasi', $search)
                ->groupEnd();
        }

        if ($status !== '') {
            $this->suratModel->where('surat_masuk.status', $status);
        }

        if ($tanggalMulai !== '') {
            $this->suratModel->where(
                'surat_masuk.tanggal >=',
                $tanggalMulai
            );
        }

        if ($tanggalAkhir !== '') {
            $this->suratModel->where(
                'surat_masuk.tanggal <=',
                $tanggalAkhir
            );
        }

        $data = $this->suratModel
            ->orderBy('surat_masuk.id', 'DESC')
            ->paginate($perPage);

        return $this->respond([
            'status' => true,
            'message' => 'Data surat masuk berhasil diambil.',
            'data' => $data,
            'pagination' => [
                'current_page' => $this->suratModel->pager->getCurrentPage(),
                'per_page' => $perPage,
                'total' => $this->suratModel->pager->getTotal(),
                'last_page' => $this->suratModel->pager->getPageCount(),
            ],
        ]);
    }

    // ==========================================
    // GET DETAIL SURAT MASUK
    // ==========================================

    public function show($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (!$id || !ctype_digit((string) $id)) {
            return $this->respond([
                'status' => false,
                'message' => 'ID surat masuk tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel
            ->select('surat_masuk.*, users.name AS created_by_name')
            ->join('users', 'users.id = surat_masuk.created_by', 'left')
            ->where('surat_masuk.id', $id)
            ->first();

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' => 'Surat masuk tidak ditemukan.',
            ], 404);
        }

        // Memberi informasi status kunci untuk frontend.
        $surat['is_locked'] = $this->sudahDidisposisi((int) $id);

        return $this->respond([
            'status' => true,
            'message' => 'Detail surat masuk berhasil diambil.',
            'data' => $surat,
        ]);
    }

    // ==========================================
    // CREATE SURAT MASUK
    // ==========================================

    public function create()
    {
        $userId = $this->getCurrentUserId();

        if (!$userId) {
            return $this->respond([
                'status' => false,
                'message' => 'User tidak terautentikasi.',
            ], 401);
        }

        $data = $this->request->getJSON(true);

        if (!is_array($data) || !$data) {
            return $this->respond([
                'status' => false,
                'message' => 'Request harus menggunakan format JSON.',
            ], 400);
        }

        $required = [
            'no_agenda',
            'no_surat',
            'tanggal',
            'asal',
            'perihal',
        ];

        foreach ($required as $field) {
            if (
                !isset($data[$field]) ||
                !is_string($data[$field]) ||
                trim($data[$field]) === ''
            ) {
                return $this->respond([
                    'status' => false,
                    'message' => "$field wajib diisi dengan teks yang tidak kosong.",
                ], 422);
            }
        }

        $noAgenda = trim($data['no_agenda']);
        $noSurat = trim($data['no_surat']);
        $tanggal = trim($data['tanggal']);
        $asal = trim($data['asal']);
        $perihal = trim($data['perihal']);

        if (!$this->isValidDate($tanggal)) {
            return $this->respond([
                'status' => false,
                'message' => 'Format tanggal harus YYYY-MM-DD.',
            ], 422);
        }

        if (
            isset($data['klasifikasi']) &&
            !is_string($data['klasifikasi'])
        ) {
            return $this->respond([
                'status' => false,
                'message' => 'Klasifikasi harus berupa teks.',
            ], 422);
        }

        $klasifikasi = trim((string) ($data['klasifikasi'] ?? ''));


        try {
            $metadata = $this->validateIncomingMetadata($data);
        } catch (\InvalidArgumentException $e) {
            return $this->respond([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $duplicate = $this->suratModel
            ->where('no_agenda', $noAgenda)
            ->first();

        if ($duplicate) {
            return $this->respond([
                'status' => false,
                'message' => 'Nomor agenda sudah digunakan.',
            ], 409);
        }

        // Nomor agenda masih manual sambil menunggu SOP BKSDA.
        // Resort is assigned by the server, never trusted from the client for staff.
        $actor = $this->currentAccessUser();
        if (!$actor) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak terautentikasi.'], 401);
        }
        $requestedResortId = $data['resort_id'] ?? null;
        if ($actor['role'] === 'staf') {
            $chosenResortId = (int) ($actor['resort_id'] ?? 0);
            if ($chosenResortId < 1) {
                return $this->respond(['status' => false, 'message' => 'Staf belum ditempatkan pada resort.'], 403);
            }
            if ($requestedResortId !== null &&
                (!ctype_digit((string) $requestedResortId) || (int) $requestedResortId !== $chosenResortId)) {
                return $this->respond(['status' => false, 'message' => 'Tidak dapat membuat surat untuk resort lain.'], 403);
            }
        } elseif (in_array($actor['role'], ['admin', 'kepala_seksi'], true)) {
            if (!ctype_digit((string) $requestedResortId) || (int) $requestedResortId < 1) {
                return $this->respond(['status' => false, 'message' => 'resort_id wajib diisi untuk admin dan kepala seksi.'], 422);
            }
            $chosenResortId = (int) $requestedResortId;
        } else {
            return $this->respond(['status' => false, 'message' => 'Role tidak diizinkan.'], 403);
        }
        $resort = (new ResortModel())->where('id', $chosenResortId)->where('status', 1)->first();
        if (!$resort) {
            return $this->respond(['status' => false, 'message' => 'Resort tidak aktif atau tidak ditemukan.'], 422);
        }

        $id = $this->suratModel->insert([
            'created_by' => $userId,
            'resort_id' => $chosenResortId,
            'no_agenda' => $noAgenda,
            'no_surat' => $noSurat,
            'tanggal' => $tanggal,
            'tanggal_diterima' => $metadata['tanggal_diterima'] ?? null,
            'asal' => $asal,
            'perihal' => $perihal,
            'klasifikasi' => $klasifikasi !== '' ? $klasifikasi : null,
            'sifat_surat' => $metadata['sifat_surat'] ?? null,
            'file_path' => null,
            'status' => 'baru',
        ], true);

        if (!$id) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal menambahkan surat masuk.',
            ], 500);
        }

        $this->logActivity(
            'create',
            (int) $id,
            'Menambahkan surat masuk nomor agenda ' . $noAgenda
        );

        $this->notifyKepalaSeksi(
            'Surat masuk baru diterima dengan nomor agenda "' .
            $noAgenda .
            '" dan perihal "' . $perihal . '".',
            'surat_masuk_baru'
        );

        return $this->respondCreated([
            'status' => true,
            'message' => 'Surat masuk berhasil ditambahkan.',
            'data' => $this->suratModel->find($id),
        ]);
    }

    // ==========================================
    // UPDATE SURAT MASUK
    // ==========================================

    public function update($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (!$id || !ctype_digit((string) $id)) {
            return $this->respond([
                'status' => false,
                'message' => 'ID surat masuk tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' => 'Surat masuk tidak ditemukan.',
            ], 404);
        }

        // ======================================
        // FITUR E04: KUNCI SETELAH DISPOSISI
        // ======================================

        if ($this->sudahDidisposisi((int) $id)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat masuk tidak dapat diubah karena sudah memiliki disposisi.',
            ], 409);
        }

        $data = $this->request->getJSON(true);

        if (!is_array($data) || !$data) {
            return $this->respond([
                'status' => false,
                'message' => 'Request harus menggunakan format JSON.',
            ], 400);
        }

        // Status tidak boleh diubah langsung.
        if (array_key_exists('status', $data)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Status surat tidak dapat diubah langsung. Gunakan alur disposisi.',
            ], 422);
        }

        $allowedFields = [
            'no_agenda',
            'no_surat',
            'tanggal',
            'asal',
            'perihal',
            'klasifikasi',
            'tanggal_diterima',
            'sifat_surat',
        ];

        $updateData = [];

        foreach ($allowedFields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            if (
                $data[$field] !== null &&
                !is_string($data[$field])
            ) {
                return $this->respond([
                    'status' => false,
                    'message' => "$field harus berupa teks.",
                ], 422);
            }

            $updateData[$field] = is_string($data[$field])
                ? trim($data[$field])
                : null;
        }

        if (!$updateData) {
            return $this->respond([
                'status' => false,
                'message' => 'Tidak ada data yang dapat diperbarui.',
            ], 422);
        }

        $requiredFields = [
            'no_agenda',
            'no_surat',
            'tanggal',
            'asal',
            'perihal',
        ];

        foreach ($requiredFields as $field) {
            if (
                array_key_exists($field, $updateData) &&
                (
                    $updateData[$field] === null ||
                    $updateData[$field] === ''
                )
            ) {
                return $this->respond([
                    'status' => false,
                    'message' => "$field tidak boleh kosong.",
                ], 422);
            }
        }

        if (
            isset($updateData['tanggal']) &&
            !$this->isValidDate($updateData['tanggal'])
        ) {
            return $this->respond([
                'status' => false,
                'message' => 'Format tanggal harus YYYY-MM-DD.',
            ], 422);
        }


        try {
            $metadata = $this->validateIncomingMetadata($updateData);
            $updateData = array_replace($updateData, $metadata);
        } catch (\InvalidArgumentException $e) {
            return $this->respond([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        // Cek nomor agenda duplikat.
        if (isset($updateData['no_agenda'])) {
            $duplicate = $this->suratModel
                ->where('no_agenda', $updateData['no_agenda'])
                ->where('id !=', $id)
                ->first();

            if ($duplicate) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Nomor agenda sudah digunakan.',
                ], 409);
            }
        }

        if (
            array_key_exists('klasifikasi', $updateData) &&
            $updateData['klasifikasi'] === ''
        ) {
            $updateData['klasifikasi'] = null;
        }

        // Simpan perubahan.
        if (!$this->suratModel->update($id, $updateData)) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal memperbarui surat masuk.',
            ], 500);
        }

        $this->logActivity(
            'update',
            (int) $id,
            'Memperbarui data surat masuk.'
        );

        return $this->respond([
            'status' => true,
            'message' => 'Surat masuk berhasil diperbarui.',
            'data' => $this->suratModel->find($id),
        ]);
    }

    // ==========================================
    // UPLOAD FILE SURAT MASUK
    // ==========================================

    public function uploadFile($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (!$id || !ctype_digit((string) $id)) {
            return $this->respond([
                'status' => false,
                'message' => 'ID surat masuk tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' => 'Surat masuk tidak ditemukan.',
            ], 404);
        }

        // ======================================
        // E04: KUNCI LAMPIRAN SETELAH DISPOSISI
        // ======================================

        if ($this->sudahDidisposisi((int) $id)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Lampiran tidak dapat diubah karena surat sudah memiliki disposisi.',
            ], 409);
        }


        // E14: Validasi Idempotency-Key untuk upload retry.
        $idempotencyKey = trim(
            $this->request->getHeaderLine('Idempotency-Key')
        );

        if (
            $idempotencyKey === '' ||
            strlen($idempotencyKey) > 100 ||
            !preg_match('/^[A-Za-z0-9_-]+$/D', $idempotencyKey)
        ) {
            return $this->respond([
                'status' => false,
                'message' => 'Idempotency-Key wajib diisi (maksimal 100 karakter, huruf, angka, _ atau -).',
            ], 400);
        }

        $userId = $this->getCurrentUserId();

        if (!$userId) {
            return $this->respond([
                'status' => false,
                'message' => 'Pengguna tidak terautentikasi.',
            ], 401);
        }

        $file = $this->request->getFile('file');

        if (
            !$file ||
            !$file->isValid() ||
            $file->hasMoved()
        ) {
            return $this->respond([
                'status' => false,
                'message' => 'File tidak valid atau tidak ditemukan.',
            ], 422);
        }

        // Maksimal 10 MB.
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->respond([
                'status' => false,
                'message' => 'Ukuran file maksimal 10 MB.',
            ], 422);
        }

        // Format file yang diperbolehkan.
        $allowedFileTypes = [
            'pdf' => [
                'application/pdf',
            ],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
            ],
            'jpg' => [
                'image/jpeg',
            ],
            'jpeg' => [
                'image/jpeg',
            ],
            'png' => [
                'image/png',
            ],
        ];

        $extension = strtolower($file->getClientExtension());

        if (!array_key_exists($extension, $allowedFileTypes)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Format file harus PDF, DOCX, JPG/JPEG, atau PNG.',
            ], 422);
        }

        $mimeType = strtolower((string) $file->getMimeType());

        if (
            !in_array(
                $mimeType,
                $allowedFileTypes[$extension],
                true
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Tipe isi file tidak sesuai dengan format file.',
            ], 422);
        }

        // Validasi dokumen DOCX.
        if ($extension === 'docx') {
            if (!class_exists(\ZipArchive::class)) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        'Ekstensi PHP ZipArchive belum aktif pada server.',
                ], 500);
            }

            $zip = new \ZipArchive();

            if ($zip->open($file->getTempName()) !== true) {
                return $this->respond([
                    'status' => false,
                    'message' => 'File DOCX tidak valid.',
                ], 422);
            }

            $valid =
                $zip->locateName('[Content_Types].xml') !== false &&
                $zip->locateName('word/document.xml') !== false;

            $zip->close();

            if (!$valid) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        'File bukan dokumen DOCX yang valid.',
                ], 422);
            }
        }

        // E14: Catat request upload berdasarkan key dan hash file.
        $fileHash = hash_file('sha256', $file->getTempName());

        if ($fileHash === false) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal menghitung hash file upload.',
            ], 500);
        }

        $uploadRetryService = new UploadRetryService();

        $retryResult = $uploadRetryService->reserveRequest(
            $userId,
            'surat_masuk',
            (int) $id,
            $idempotencyKey,
            $fileHash
        );

        if ($retryResult['status'] === 'completed') {
            return $this->respond([
                'status' => true,
                'message' => $retryResult['message'],
                'data' => [
                    'file_path' => $retryResult['file_path'],
                ],
            ], 200);
        }

        if ($retryResult['status'] !== 'reserved') {
            return $this->respond([
                'status' => false,
                'message' => $retryResult['message'],
            ], $retryResult['http_code']);
        }

        $uploadRequestId = $retryResult['request_id'];


        // E14: Simpan file, lalu selesaikan metadata dan surat
        // dalam satu transaksi database.
        $uploadDirectory = WRITEPATH . 'uploads/surat_masuk';
        $newFileAbsolutePath = null;

        try {
            if (
                !is_dir($uploadDirectory) &&
                !mkdir($uploadDirectory, 0775, true) &&
                !is_dir($uploadDirectory)
            ) {
                throw new \RuntimeException('Folder upload tidak dapat dibuat.');
            }

            $newName = $file->getRandomName();

            if (!$file->move($uploadDirectory, $newName)) {
                throw new \RuntimeException('File gagal dipindahkan.');
            }

            $newFileAbsolutePath = $uploadDirectory .
                DIRECTORY_SEPARATOR . $newName;

            $filePath = 'surat_masuk/' . $newName;

            if (!$uploadRetryService->completeUploadTransaction(
                (int) $uploadRequestId,
                'surat_masuk',
                (int) $id,
                $filePath
            )) {
                throw new \RuntimeException(
                    'Gagal menyelesaikan transaksi upload.'
                );
            }

        } catch (\Throwable $e) {
            // Jangan hapus file ketika status commit tidak dapat dipastikan.
            $safeToDeleteNewFile = false;

            try {
                $currentSurat = $this->suratModel->find($id);

                if ($currentSurat && $newFileAbsolutePath !== null) {
                    $safeToDeleteNewFile =
                        ($currentSurat['file_path'] ?? null) !==
                        ('surat_masuk/' . basename($newFileAbsolutePath));
                }
            } catch (\Throwable $lookupException) {
                log_message(
                    'error',
                    'E14 gagal memverifikasi lampiran aktif surat masuk: ' .
                    $lookupException->getMessage()
                );
            }

            if (
                $safeToDeleteNewFile &&
                $newFileAbsolutePath !== null &&
                is_file($newFileAbsolutePath)
            ) {
                @unlink($newFileAbsolutePath);
            }

            // Hanya request processing yang dapat ditandai failed.
            $uploadRetryService->failRequest((int) $uploadRequestId);

            log_message(
                'error',
                'E14 surat masuk gagal: ' . $e->getMessage()
            );

            return $this->respond([
                'status' => false,
                'message' => 'Upload belum berhasil. Silakan coba lagi.',
            ], 500);
        }


        // E14: File lama tidak dihapus otomatis di sini.
        // Pembersihan file orphan dilakukan terpisah
        // setelah referensi database diverifikasi.
        try {
            $this->logActivity(
                'upload_file',
                (int) $id,
                'Mengunggah lampiran surat masuk.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'E14 gagal mencatat aktivitas upload: ' . $e->getMessage());
        }

        return $this->respond([
            'status' => true,
            'message' => 'File surat masuk berhasil diunggah.',
            'data' => [
                'file_path' => $filePath,
            ],
        ]);
    }

    // ==========================================
    // DOWNLOAD FILE SURAT MASUK
    // ==========================================

    public function downloadFile($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (!$id || !ctype_digit((string) $id)) {
            return $this->respond([
                'status' => false,
                'message' => 'ID surat masuk tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' => 'Surat masuk tidak ditemukan.',
            ], 404);
        }

        if (empty($surat['file_path'])) {
            return $this->respond([
                'status' => false,
                'message' => 'Surat belum memiliki lampiran.',
            ], 404);
        }

        $relativePath = str_replace('\\', '/', (string) $surat['file_path']);
        $uploadDir = realpath(WRITEPATH . 'uploads/surat_masuk');
        $filePath = preg_match('#^surat_masuk/[A-Za-z0-9._-]+$#D', $relativePath)
            ? realpath(WRITEPATH . 'uploads/' . $relativePath)
            : false;

        if ($uploadDir === false || $filePath === false || !is_file($filePath)
            || !str_starts_with($filePath, $uploadDir . DIRECTORY_SEPARATOR)) {
            return $this->respond([
                'status' => false,
                'message' => 'File tidak ditemukan di server.',
            ], 404);
        }

        $this->logActivity(
            'download_file',
            (int) $id,
            'Mengunduh lampiran surat masuk.'
        );

        return $this->response->download($filePath, null);
    }

    // ==========================================
    // PREVIEW FILE SURAT MASUK
    // ==========================================

public function previewFile($id = null)
{
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

    if (!$id || !ctype_digit((string) $id)) {
        return $this->respond([
            'status' => false,
            'message' => 'ID surat masuk tidak valid.',
        ], 400);
    }

    $surat = $this->suratModel->find($id);

    if (!$surat) {
        return $this->respond([
            'status' => false,
            'message' => 'Surat masuk tidak ditemukan.',
        ], 404);
    }

    if (empty($surat['file_path'])) {
        return $this->respond([
            'status' => false,
            'message' => 'Surat belum memiliki lampiran.',
        ], 404);
    }

    $relativePath = str_replace(
        '\\',
        '/',
        (string) $surat['file_path']
    );

    // Pastikan path berasal dari folder surat masuk.
    if (!preg_match(
        '#^surat_masuk/[A-Za-z0-9._-]+$#D',
        $relativePath
    )) {
        return $this->respond([
            'status' => false,
            'message' => 'Path lampiran tidak valid.',
        ], 404);
    }

    $extension = strtolower(
        pathinfo($relativePath, PATHINFO_EXTENSION)
    );

    $allowedMimes = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
    ];

    if (!isset($allowedMimes[$extension])) {
        return $this->respond([
            'status' => false,
            'message' =>
                'Preview hanya mendukung PDF, JPG/JPEG, dan PNG.',
        ], 415);
    }

    $uploadDir = realpath(
        WRITEPATH . 'uploads/surat_masuk'
    );

    $filePath = realpath(
        WRITEPATH . 'uploads/' . $relativePath
    );

    // Cegah akses file di luar folder upload.
    if (
        $uploadDir === false ||
        $filePath === false ||
        !is_file($filePath) ||
        !str_starts_with(
            $filePath,
            $uploadDir . DIRECTORY_SEPARATOR
        )
    ) {
        return $this->respond([
            'status' => false,
            'message' => 'File tidak ditemukan di server.',
        ], 404);
    }

    // Periksa tipe file sebenarnya.
    $actualMime = (new \finfo(FILEINFO_MIME_TYPE))
        ->file($filePath);

    if ($actualMime !== $allowedMimes[$extension]) {
        return $this->respond([
            'status' => false,
            'message' => 'Tipe isi file tidak valid untuk preview.',
        ], 415);
    }

    $this->logActivity(
        'preview_file',
        (int) $id,
        'Melihat preview surat masuk.'
    );

    return $this->response
        ->download($filePath, null, true)
        ->inline()
        ->setHeader('Content-Type', $actualMime)
        ->setHeader('X-Content-Type-Options', 'nosniff')
        ->setHeader(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
}

    // ==========================================
    // DELETE SURAT MASUK
    // ==========================================

    public function delete($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (!$id || !ctype_digit((string) $id)) {
            return $this->respond([
                'status' => false,
                'message' => 'ID surat masuk tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' => 'Surat masuk tidak ditemukan.',
            ], 404);
        }

        // Tidak boleh hapus surat yang sudah didisposisi.
        if ($this->sudahDidisposisi((int) $id)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat tidak dapat dihapus karena sudah memiliki disposisi.',
            ], 409);
        }

        if (!$this->suratModel->delete($id)) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal menghapus surat masuk.',
            ], 500);
        }

        // Hapus file lampiran.
        if (!empty($surat['file_path'])) {
            $filePath = WRITEPATH . 'uploads/' . $surat['file_path'];

            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->logActivity(
            'delete',
            (int) $id,
            'Menghapus surat masuk nomor agenda ' . $surat['no_agenda']
        );

        return $this->respond([
            'status' => true,
            'message' => 'Surat masuk berhasil dihapus.',
        ]);
    }
}
