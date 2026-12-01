<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ResortAccessPolicy;
use App\Models\ResortModel;
use App\Models\ActivityLogModel;
use App\Models\NotifikasiModel;
use App\Models\SuratKeluarModel;
use App\Models\UserModel;
use App\Services\UploadRetryService;
use CodeIgniter\API\ResponseTrait;

class SuratKeluarController extends BaseController
{
    use ResponseTrait;

    protected SuratKeluarModel $suratModel;
    protected ActivityLogModel $activityLogModel;
    protected NotifikasiModel $notifikasiModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->suratModel = new SuratKeluarModel();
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
            'modul' => 'surat_keluar',
            'referensi_id' => $referensiId,
            'deskripsi' => $deskripsi,
            'ip_address' => $this->request->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function notifyKepalaSeksi(
        string $pesan,
        string $tipe
    ): void {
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

    private function isValidDate(string $date): bool
    {
        $dateObject = \DateTime::createFromFormat(
            'Y-m-d',
            $date
        );

        return $dateObject &&
            $dateObject->format('Y-m-d') === $date;
    }

    public function index()
    {
        $user = $this->currentAccessUser();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak terautentikasi.'], 401);
        }
        ResortAccessPolicy::scopeQuery($this->suratModel, 'surat_keluar', $user);

        $search = trim(
            (string) $this->request->getGet('search')
        );

        $klasifikasi = trim(
            (string) $this->request->getGet('klasifikasi')
        );

        $perPage = (int) (
            $this->request->getGet('per_page') ?? 20
        );

        if ($perPage < 1) {
            $perPage = 20;
        }

        if ($perPage > 50) {
            $perPage = 50;
        }

        $this->suratModel
            ->select(
                'surat_keluar.*, users.name AS created_by_name'
            )
            ->join(
                'users',
                'users.id = surat_keluar.created_by',
                'left'
            );

        if ($search !== '') {
            $this->suratModel
                ->groupStart()
                ->like(
                    'surat_keluar.no_agenda',
                    $search
                )
                ->orLike(
                    'surat_keluar.no_surat',
                    $search
                )
                ->orLike(
                    'surat_keluar.tujuan',
                    $search
                )
                ->orLike(
                    'surat_keluar.perihal',
                    $search
                )
                ->groupEnd();
        }

        if ($klasifikasi !== '') {
            $this->suratModel
                ->where(
                    'surat_keluar.klasifikasi',
                    $klasifikasi
                );
        }

        $data = $this->suratModel
            ->orderBy(
                'surat_keluar.id',
                'DESC'
            )
            ->paginate($perPage);

        return $this->respond([
            'status' => true,
            'message' =>
                'Data surat keluar berhasil diambil.',

            'data' => $data,

            'pagination' => [
                'current_page' =>
                    $this->suratModel
                        ->pager
                        ->getCurrentPage(),

                'per_page' => $perPage,

                'total' =>
                    $this->suratModel
                        ->pager
                        ->getTotal(),

                'last_page' =>
                    $this->suratModel
                        ->pager
                        ->getPageCount(),
            ],
        ]);
    }

    public function show($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (
            !$id ||
            !ctype_digit((string) $id)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'ID surat keluar tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel
            ->select(
                'surat_keluar.*, users.name AS created_by_name'
            )
            ->join(
                'users',
                'users.id = surat_keluar.created_by',
                'left'
            )
            ->where(
                'surat_keluar.id',
                $id
            )
            ->first();

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat keluar tidak ditemukan.',
            ], 404);
        }

        return $this->respond([
            'status' => true,
            'message' =>
                'Detail surat keluar berhasil diambil.',
            'data' => $surat,
        ]);
    }


    // FIX ADM-02.3 — Workflow Surat Keluar.

    public function penandatangan()
    {
        $actor = $this->currentAccessUser();

        if (!$actor || $actor['role'] !== 'admin') {
            return $this->respond([
                'status' => false,
                'message' => 'Akses tidak diizinkan.',
            ], 403);
        }

        $data = (new UserModel())
            ->select('id, name, jabatan')
            ->where('role', 'kepala_seksi')
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->orderBy('name', 'ASC')
            ->findAll();

        return $this->respond([
            'status' => true,
            'message' => 'Daftar penandatangan berhasil diambil.',
            'data' => $data,
        ]);
    }

    private function hasWorkflowFields(array $data): bool
    {
        return array_key_exists('isi_surat', $data)
            || array_key_exists('sifat_surat', $data)
            || array_key_exists('penandatangan_id', $data)
            || array_key_exists('penandatangan_nama', $data)
            || array_key_exists('penandatangan_jabatan', $data);
    }

    private function validateWorkflowFields(array $data): array
    {
        $result = [];

        if (array_key_exists('isi_surat', $data)) {
            if (!is_string($data['isi_surat'])) {
                throw new \InvalidArgumentException(
                    'Isi surat harus berupa teks.'
                );
            }

            $isi = trim($data['isi_surat']);

            if ($isi === '' || mb_strlen($isi) > 100000) {
                throw new \InvalidArgumentException(
                    'Isi surat wajib diisi, maksimal 100.000 karakter.'
                );
            }

            $result['isi_surat'] = $isi;
        }

        if (array_key_exists('sifat_surat', $data)) {
            if (!is_string($data['sifat_surat'])) {
                throw new \InvalidArgumentException(
                    'Sifat surat tidak valid.'
                );
            }

            $sifat = strtolower(trim($data['sifat_surat']));

            if (!in_array(
                $sifat,
                ['biasa', 'penting', 'segera', 'rahasia'],
                true
            )) {
                throw new \InvalidArgumentException(
                    'Sifat surat tidak valid.'
                );
            }

            $result['sifat_surat'] = $sifat;
        }

        if (array_key_exists('penandatangan_id', $data)) {
            $rawId = $data['penandatangan_id'];

            if (
                (!is_int($rawId) && !is_string($rawId)) ||
                !ctype_digit((string) $rawId) ||
                (int) $rawId < 1
            ) {
                throw new \InvalidArgumentException(
                    'ID penandatangan tidak valid.'
                );
            }

            $signerId = (int) $rawId;

            $signer = (new UserModel())
                ->select('id, name, jabatan')
                ->where('id', $signerId)
                ->where('role', 'kepala_seksi')
                ->where('status', 1)
                ->where('approval_status', 'approved')
                ->first();

            if (!$signer) {
                throw new \InvalidArgumentException(
                    'Penandatangan tidak aktif atau tidak berwenang.'
                );
            }

            $result['penandatangan_id'] = $signer['id'];
            $result['penandatangan_nama'] = $signer['name'];
            $result['penandatangan_jabatan'] = $signer['jabatan'];
        }

        return $result;
    }

    public function create()
    {
        $userId = $this->getCurrentUserId();

        if (!$userId) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'User tidak terautentikasi.',
            ], 401);
        }

        $data = $this->request
            ->getJSON(true);

        if (!$data) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Request harus menggunakan format JSON.',
            ], 400);
        }

        $noAgenda = trim(
            $data['no_agenda'] ?? ''
        );

        $noSurat = trim(
            $data['no_surat'] ?? ''
        );

        $tanggal = trim(
            $data['tanggal'] ?? ''
        );

        $tujuan = trim(
            $data['tujuan'] ?? ''
        );

        $perihal = trim(
            $data['perihal'] ?? ''
        );

        $klasifikasi = trim(
            $data['klasifikasi'] ?? ''
        );

        if (
            $noAgenda === '' ||
            $noSurat === '' ||
            $tanggal === '' ||
            $tujuan === '' ||
            $perihal === ''
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'No agenda, no surat, tanggal, tujuan, dan perihal wajib diisi.',
            ], 422);
        }

        if (!$this->isValidDate($tanggal)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Format tanggal harus YYYY-MM-DD.',
            ], 422);
        }

        $duplicate = $this->suratModel
            ->where(
                'no_agenda',
                $noAgenda
            )
            ->first();

        if ($duplicate) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Nomor agenda sudah digunakan.',
            ], 409);
        }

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

        $workflowData = [];

        if ($this->hasWorkflowFields($data)) {
            if ($actor['role'] !== 'admin' && !($actor['role'] === 'staf' && !$this->hasWorkflowFields(array_diff_key($data, ['isi_surat' => true])))) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Field workflow hanya dapat diisi Admin.',
                ], 403);
            }

            try {
                $workflowData = $this->validateWorkflowFields($data);
            } catch (\InvalidArgumentException $e) {
                return $this->respond([
                    'status' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        try {
        $id = $this->suratModel->insert(array_merge([
            'created_by' => $userId,
            'resort_id' => $chosenResortId,
            'no_agenda' => $noAgenda,
            'no_surat' => $noSurat,
            'tanggal' => $tanggal,
            'tujuan' => $tujuan,
            'perihal' => $perihal,
            'klasifikasi' =>
                $klasifikasi !== ''
                    ? $klasifikasi
                    : null,
            'file_path' => null,
        ], $workflowData), true);

        } catch (\Throwable $e) {
            if ((int) $e->getCode() === 1062) {
                return $this->respond(['status' => false, 'message' => 'Nomor unik surat sudah digunakan.'], 409);
            }
            throw $e;
        }

        if (!$id) {
            $error = db_connect()->error();
            if ((int) ($error['code'] ?? 0) === 1062) {
                return $this->respond(['status' => false, 'message' => 'Nomor unik surat sudah digunakan.'], 409);
            }
            return $this->respond([
                'status' => false,
                'message' =>
                    'Gagal menambahkan surat keluar.',
            ], 500);
        }

        $this->logActivity(
            'create',
            (int) $id,
            'Menambahkan surat keluar nomor agenda ' .
            $noAgenda
        );

        $this->notifyKepalaSeksi(
            'Surat keluar baru dibuat dengan nomor agenda "' .
            $noAgenda .
            '" dan perihal "' .
            $perihal .
            '".',
            'surat_keluar_baru'
        );

        return $this->respondCreated([
            'status' => true,
            'message' =>
                'Surat keluar berhasil ditambahkan.',
            'data' =>
                $this->suratModel
                    ->find($id),
        ]);
    }

    public function update($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (
            !$id ||
            !ctype_digit((string) $id)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'ID surat keluar tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel
            ->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat keluar tidak ditemukan.',
            ], 404);
        }

        $data = $this->request
            ->getJSON(true);

        if (!$data) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Request harus menggunakan format JSON.',
            ], 400);
        }

        $allowedFields = [
            'no_agenda',
            'no_surat',
            'tanggal',
            'tujuan',
            'perihal',
            'klasifikasi',
        ];

        $updateData = [];

        foreach ($allowedFields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            if (!is_string($data[$field])) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        $field .
                        ' harus berupa teks.',
                ], 422);
            }

            $updateData[$field] =
                trim($data[$field]);
        }

        if ($this->hasWorkflowFields($data)) {
            $actor = $this->currentAccessUser();

            if (!$actor || $actor['role'] !== 'admin') {
                return $this->respond([
                    'status' => false,
                    'message' => 'Field workflow hanya dapat diubah Admin.',
                ], 403);
            }

            try {
                $updateData = array_merge(
                    $updateData,
                    $this->validateWorkflowFields($data)
                );
            } catch (\InvalidArgumentException $e) {
                return $this->respond([
                    'status' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        if (!$updateData) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Tidak ada data yang dapat diperbarui.',
            ], 422);
        }

        $requiredFields = [
            'no_agenda',
            'no_surat',
            'tanggal',
            'tujuan',
            'perihal',
        ];

        foreach ($requiredFields as $field) {
            if (
                array_key_exists(
                    $field,
                    $updateData
                ) &&
                $updateData[$field] === ''
            ) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        $field .
                        ' tidak boleh kosong.',
                ], 422);
            }
        }

        if (
            isset($updateData['tanggal']) &&
            !$this->isValidDate(
                $updateData['tanggal']
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Format tanggal harus YYYY-MM-DD.',
            ], 422);
        }

        if (
            isset(
                $updateData['no_agenda']
            )
        ) {
            $duplicate = $this->suratModel
                ->where(
                    'no_agenda',
                    $updateData['no_agenda']
                )
                ->where(
                    'id !=',
                    $id
                )
                ->first();

            if ($duplicate) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        'Nomor agenda sudah digunakan.',
                ], 409);
            }
        }

        if (
            array_key_exists(
                'klasifikasi',
                $updateData
            ) &&
            $updateData['klasifikasi'] === ''
        ) {
            $updateData['klasifikasi'] =
                null;
        }

        if (!$this->suratModel->update(
            $id,
            $updateData
        )) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal memperbarui surat keluar.',
            ], 500);
        }

        $this->logActivity(
            'update',
            (int) $id,
            'Memperbarui data surat keluar.'
        );

        return $this->respond([
            'status' => true,
            'message' =>
                'Surat keluar berhasil diperbarui.',
            'data' =>
                $this->suratModel
                    ->find($id),
        ]);
    }

    public function uploadFile($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (
            !$id ||
            !ctype_digit((string) $id)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'ID surat keluar tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel
            ->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat keluar tidak ditemukan.',
            ], 404);
        }

        // E14: Setiap percobaan ulang upload menggunakan key yang sama.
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
                'message' =>
                    'Idempotency-Key wajib diisi (maksimal 100 karakter, huruf, angka, _ atau -).',
            ], 400);
        }

        $userId = $this->getCurrentUserId();

        if (!$userId) {
            return $this->respond([
                'status' => false,
                'message' => 'Pengguna tidak terautentikasi.',
            ], 401);
        }

        $file = $this->request
            ->getFile('file');

        if (
            !$file ||
            !$file->isValid() ||
            $file->hasMoved()
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'File tidak valid atau tidak ditemukan.',
            ], 422);
        }

        if (
            $file->getSize() >
            (10 * 1024 * 1024)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Ukuran file maksimal 10 MB.',
            ], 422);
        }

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

        $extension = strtolower(
            $file->getClientExtension()
        );

        if (
            !array_key_exists(
                $extension,
                $allowedFileTypes
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Format file harus PDF, DOCX, JPG/JPEG, atau PNG.',
            ], 422);
        }

        $mimeType = strtolower(
            (string) $file->getMimeType()
        );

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
        if ($extension === 'docx') {
            if (!class_exists(\ZipArchive::class)) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Ekstensi PHP ZipArchive belum aktif pada server.',
                ], 500);
            }

            $zip = new \ZipArchive();

            $zipResult = $zip->open(
                $file->getTempName()
            );

            if ($zipResult !== true) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        'File DOCX tidak valid.',
                ], 422);
            }

            $hasContentTypes =
                $zip->locateName(
                    '[Content_Types].xml'
                ) !== false;

            $hasWordDocument =
                $zip->locateName(
                    'word/document.xml'
                ) !== false;

            $zip->close();

            if (
                !$hasContentTypes ||
                !$hasWordDocument
            ) {
                return $this->respond([
                    'status' => false,
                    'message' =>
                        'File bukan dokumen DOCX yang valid.',
                ], 422);
            }
        }

        // E14: Hitung hash file sebelum melakukan reservasi.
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
            'surat_keluar',
            (int) $id,
            $idempotencyKey,
            $fileHash
        );

        // Retry upload yang telah selesai.
        if ($retryResult['status'] === 'completed') {
            return $this->respond([
                'status' => true,
                'message' => $retryResult['message'],
                'data' => [
                    'file_path' => $retryResult['file_path'],
                ],
            ], 200);
        }

        // Cegah upload ganda atau penggunaan key untuk file berbeda.
        if ($retryResult['status'] !== 'reserved') {
            return $this->respond([
                'status' => false,
                'message' => $retryResult['message'],
            ], $retryResult['http_code']);
        }

        $uploadRequestId = (int) $retryResult['request_id'];


        // E14: Simpan file fisik dan selesaikan upload
        // melalui transaksi metadata dan surat keluar.
        $uploadDirectory = WRITEPATH . 'uploads/surat_keluar';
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

            $filePath = 'surat_keluar/' . $newName;

            if (!$uploadRetryService->completeUploadTransaction(
                (int) $uploadRequestId,
                'surat_keluar',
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
                        ('surat_keluar/' . basename($newFileAbsolutePath));
                }
            } catch (\Throwable $lookupException) {
                log_message(
                    'error',
                    'E14 gagal memverifikasi lampiran aktif surat keluar: ' .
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
                'E14 surat keluar gagal: ' . $e->getMessage()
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
                'Mengunggah lampiran surat keluar.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'E14 gagal mencatat aktivitas upload: ' . $e->getMessage());
        }

        return $this->respond([
            'status' => true,
            'message' =>
                'File surat keluar berhasil diunggah.',
            'data' => [
                'file_path' =>
                    $filePath,
            ],
        ]);
    }

    public function downloadFile($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (
            !$id ||
            !ctype_digit((string) $id)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'ID surat keluar tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel
            ->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat keluar tidak ditemukan.',
            ], 404);
        }

        if (
            empty($surat['file_path'])
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat belum memiliki lampiran.',
            ], 404);
        }

        $filePath =
            WRITEPATH .
            'uploads/' .
            $surat['file_path'];

        if (!is_file($filePath)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'File tidak ditemukan di server.',
            ], 404);
        }

        $this->logActivity(
            'download_file',
            (int) $id,
            'Mengunduh lampiran surat keluar.'
        );

        return $this->response
            ->download(
                $filePath,
                null
            );
    }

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
            'message' => 'ID surat keluar tidak valid.',
        ], 400);
    }

    $surat = $this->suratModel->find($id);

    if (!$surat) {
        return $this->respond([
            'status' => false,
            'message' => 'Surat keluar tidak ditemukan.',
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

    if (!preg_match(
        '#^surat_keluar/[A-Za-z0-9._-]+$#D',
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
        WRITEPATH . 'uploads/surat_keluar'
    );

    $filePath = realpath(
        WRITEPATH . 'uploads/' . $relativePath
    );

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
        'Melihat preview surat keluar.'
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

    public function delete($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardDocumentAccess($id);
            if ($denied !== null) {
                return $denied;
            }
        }

        if (
            !$id ||
            !ctype_digit((string) $id)
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'ID surat keluar tidak valid.',
            ], 400);
        }

        $surat = $this->suratModel
            ->find($id);

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat keluar tidak ditemukan.',
            ], 404);
        }

        // Hapus baris database lebih dulu; file lampiran
        // hanya dihapus bila penghapusan berhasil.

        if (!$this->suratModel->delete($id)) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Gagal menghapus surat keluar.',
            ], 500);
        }

        if (
            !empty($surat['file_path'])
        ) {
            $filePath =
                WRITEPATH .
                'uploads/' .
                $surat['file_path'];

            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->logActivity(
            'delete',
            (int) $id,
            'Menghapus surat keluar nomor agenda ' .
            $surat['no_agenda']
        );

        return $this->respond([
            'status' => true,
            'message' =>
                'Surat keluar berhasil dihapus.',
        ]);
    }
}