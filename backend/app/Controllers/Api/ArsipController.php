<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ResortAccessPolicy;
use App\Models\ActivityLogModel;
use App\Models\ArsipModel;
use App\Models\SuratKeluarModel;
use App\Models\SuratMasukModel;
use CodeIgniter\API\ResponseTrait;

class ArsipController extends BaseController
{
    use ResponseTrait;

    protected ArsipModel $arsipModel;
    protected SuratMasukModel $suratMasukModel;
    protected SuratKeluarModel $suratKeluarModel;
    protected ActivityLogModel $activityLogModel;

    public function __construct()
    {
        $this->arsipModel = new ArsipModel();
        $this->suratMasukModel = new SuratMasukModel();
        $this->suratKeluarModel = new SuratKeluarModel();
        $this->activityLogModel = new ActivityLogModel();
    }

    /*
    |--------------------------------------------------------------------------
    | CURRENT USER
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | ACTIVITY LOG
    |--------------------------------------------------------------------------
    */

    private function currentAccessUser(): ?array
    {
        return $this->getCurrentUser();
    }

    private function guardArchiveAccess($id)
    {
        $actor = $this->currentAccessUser();
        if (!$actor) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak terautentikasi.'], 401);
        }
        $arsip = $this->arsipModel->find((int) $id);
        if (!$arsip) {
            return null; // The existing method returns 404.
        }
        if ($arsip['jenis'] === 'surat_masuk') {
            $surat = $this->suratMasukModel->find((int) $arsip['referensi_id']);
        } elseif ($arsip['jenis'] === 'surat_keluar') {
            $surat = $this->suratKeluarModel->find((int) $arsip['referensi_id']);
        } else {
            $surat = null;
        }
        if (!$surat || !ResortAccessPolicy::canAccess(
            $actor,
            isset($surat['resort_id']) ? (int) $surat['resort_id'] : null
        )) {
            return $this->respond(['status' => false, 'message' => 'Arsip tidak ditemukan atau tidak dapat diakses.'], 404);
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
            'modul' => 'arsip',
            'referensi_id' => $referensiId,
            'deskripsi' => $deskripsi,
            'ip_address' => $this->request->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | BASE QUERY
    |--------------------------------------------------------------------------
    */

    private function baseQuery()
    {
        return $this->arsipModel
            ->select("
                arsip.*,

                COALESCE(
                    surat_masuk.no_agenda,
                    surat_keluar.no_agenda
                ) AS no_agenda,

                COALESCE(
                    surat_masuk.no_surat,
                    surat_keluar.no_surat
                ) AS no_surat,

                COALESCE(
                    surat_masuk.tanggal,
                    surat_keluar.tanggal
                ) AS tanggal_surat,

                COALESCE(
                    surat_masuk.perihal,
                    surat_keluar.perihal
                ) AS perihal,

                surat_masuk.asal AS asal,

                surat_keluar.tujuan AS tujuan,

                COALESCE(
                    surat_masuk.klasifikasi,
                    surat_keluar.klasifikasi
                ) AS klasifikasi
            ")
            ->join(
                'surat_masuk',
                "surat_masuk.id = arsip.referensi_id
                AND arsip.jenis = 'surat_masuk'",
                'left'
            )
            ->join(
                'surat_keluar',
                "surat_keluar.id = arsip.referensi_id
                AND arsip.jenis = 'surat_keluar'",
                'left'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | GET ALL
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $actor = $this->currentAccessUser();
        if (!$actor) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak terautentikasi.'], 401);
        }

        $tahun = trim(
            (string) $this->request->getGet('tahun')
        );

        $jenis = trim(
            (string) $this->request->getGet('jenis')
        );

        $kategori = trim(
            (string) $this->request->getGet('kategori')
        );

        $search = trim(
            (string) $this->request->getGet('search')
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

        /*
        |--------------------------------------------------------------------------
        | VALIDASI JENIS
        |--------------------------------------------------------------------------
        */

        if (
            $jenis !== '' &&
            !in_array(
                $jenis,
                [
                    'surat_masuk',
                    'surat_keluar',
                ],
                true
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Jenis arsip tidak valid.',
            ], 422);
        }

                // VALIDASI TAHUN
        if (
            $tahun !== '' &&
            (
                !preg_match('/^[0-9]{4}$/', $tahun) ||
                (int) $tahun < 1000 ||
                (int) $tahun > 9998
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' => 'Tahun harus antara 1000 dan 9998.',
            ], 422);
        }

        $this->baseQuery();
        // Archive access follows the referenced letter's ORIGINAL resort.
        if ($actor['role'] === 'staf') {
            $resortId = (int) ($actor['resort_id'] ?? 0);
            if ($resortId < 1) {
                $this->arsipModel->where('1 = 0', null, false);
            } else {
                $this->arsipModel->groupStart()
                    ->groupStart()
                        ->where('arsip.jenis', 'surat_masuk')
                        ->where('surat_masuk.resort_id', $resortId)
                    ->groupEnd()
                    ->orGroupStart()
                        ->where('arsip.jenis', 'surat_keluar')
                        ->where('surat_keluar.resort_id', $resortId)
                    ->groupEnd()
                ->groupEnd();
            }
        } elseif (!in_array($actor['role'], ['admin', 'kepala_seksi'], true)) {
            $this->arsipModel->where('1 = 0', null, false);
        }


        // FILTER TAHUN ARSIP
        if ($tahun !== '') {
            $tahunBerikutnya = (int) $tahun + 1;

            $this->arsipModel
                ->where(
                    'arsip.tanggal_arsip >=',
                    $tahun . '-01-01 00:00:00'
                )
                ->where(
                    'arsip.tanggal_arsip <',
                    $tahunBerikutnya . '-01-01 00:00:00'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER JENIS
        |--------------------------------------------------------------------------
        */

        if ($jenis !== '') {
            $this->arsipModel
                ->where(
                    'arsip.jenis',
                    $jenis
                );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER KATEGORI
        |--------------------------------------------------------------------------
        */

        if ($kategori !== '') {
            $this->arsipModel
                ->where(
                    'arsip.kategori',
                    $kategori
                );
        }

        /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {
            $this->arsipModel
                ->groupStart()
                ->like(
                    'surat_masuk.no_agenda',
                    $search
                )
                ->orLike(
                    'surat_masuk.no_surat',
                    $search
                )
                ->orLike(
                    'surat_masuk.perihal',
                    $search
                )
                ->orLike(
                    'surat_masuk.asal',
                    $search
                )
                ->orLike(
                    'surat_keluar.no_agenda',
                    $search
                )
                ->orLike(
                    'surat_keluar.no_surat',
                    $search
                )
                ->orLike(
                    'surat_keluar.perihal',
                    $search
                )
                ->orLike(
                    'surat_keluar.tujuan',
                    $search
                )
                ->orLike(
                    'arsip.kategori',
                    $search
                )
                ->groupEnd();
        }

        $data = $this->arsipModel
            ->orderBy(
                'arsip.id',
                'DESC'
            )
            ->paginate($perPage);

        return $this->respond([
            'status' => true,
            'message' =>
                'Data arsip berhasil diambil.',

            'data' => $data,

            'pagination' => [
                'current_page' =>
                    $this->arsipModel
                        ->pager
                        ->getCurrentPage(),

                'per_page' =>
                    $perPage,

                'total' =>
                    $this->arsipModel
                        ->pager
                        ->getTotal(),

                'last_page' =>
                    $this->arsipModel
                        ->pager
                        ->getPageCount(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL
    |--------------------------------------------------------------------------
    */

    public function show($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardArchiveAccess($id);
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
                    'ID arsip tidak valid.',
            ], 400);
        }

        $arsip = $this->baseQuery()
            ->where(
                'arsip.id',
                $id
            )
            ->first();

        if (!$arsip) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Arsip tidak ditemukan.',
            ], 404);
        }

        // Availability metadata is returned only after archive access
        // has been authorized. Existing download security is unchanged.
        if ($arsip['jenis'] === 'surat_masuk') {
            $arsip['attachment_available'] = false;
            $arsip['attachment_previewable'] = false;

            $sourceLetter = $this->suratMasukModel
                ->find($arsip['referensi_id']);

            if ($sourceLetter && !empty($sourceLetter['file_path'])) {
                $relativePath = str_replace(
                    '\\',
                    '/',
                    (string) $sourceLetter['file_path']
                );

                if (preg_match(
                    '#^surat_masuk/[A-Za-z0-9._-]+$#D',
                    $relativePath
                )) {
                    $filePath = $this->resolveFilePath($relativePath);

                    if (
                        $filePath !== null &&
                        is_file($filePath) &&
                        is_readable($filePath) &&
                        filesize($filePath) > 0
                    ) {
                        $arsip['attachment_available'] = true;

                        $extension = strtolower(
                            pathinfo($filePath, PATHINFO_EXTENSION)
                        );

                        $previewMimes = [
                            'pdf' => 'application/pdf',
                            'jpg' => 'image/jpeg',
                            'jpeg' => 'image/jpeg',
                            'png' => 'image/png',
                        ];

                        if (isset($previewMimes[$extension])) {
                            $actualMime = (new \finfo(FILEINFO_MIME_TYPE))
                                ->file($filePath);

                            $arsip['attachment_previewable'] =
                                $actualMime === $previewMimes[$extension];
                        }
                    }
                }
            }
        }

        return $this->respond([
            'status' => true,
            'message' =>
                'Detail arsip berhasil diambil.',
            'data' =>
                $arsip,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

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

        $jenis = trim(
            $data['jenis'] ?? ''
        );

        $referensiId = (int) (
            $data['referensi_id'] ?? 0
        );

        if (isset($data['kategori']) && !is_string($data['kategori'])) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Kategori harus berupa teks.',
            ], 422);
        }

        $kategori = trim(
            $data['kategori'] ?? ''
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI REQUIRED
        |--------------------------------------------------------------------------
        */

        if (
            $jenis === '' ||
            $referensiId <= 0
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Jenis dan referensi surat wajib diisi.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI JENIS
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $jenis,
                [
                    'surat_masuk',
                    'surat_keluar',
                ],
                true
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Jenis arsip harus surat_masuk atau surat_keluar.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | CEK SURAT
        |--------------------------------------------------------------------------
        */

        if ($jenis === 'surat_masuk') {
            $surat = $this->suratMasukModel
                ->find($referensiId);
        } else {
            $surat = $this->suratKeluarModel
                ->find($referensiId);
        }

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat yang akan diarsipkan tidak ditemukan.',
            ], 404);
        }

        $actor = $this->currentAccessUser();
        if (!$actor) {
            return $this->respond(['status' => false, 'message' => 'Akun tidak terautentikasi.'], 401);
        }
        if (!ResortAccessPolicy::canAccess(
            $actor,
            isset($surat['resort_id']) ? (int) $surat['resort_id'] : null
        )) {
            return $this->respond(['status' => false, 'message' => 'Surat tidak ditemukan atau tidak dapat diakses.'], 404);
        }


        /*
        |--------------------------------------------------------------------------
        | CEK DUPLIKAT
        |--------------------------------------------------------------------------
        */

        $existing = $this->arsipModel
            ->where(
                'jenis',
                $jenis
            )
            ->where(
                'referensi_id',
                $referensiId
            )
            ->first();

        if ($existing) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Surat tersebut sudah diarsipkan.',
            ], 409);
        }

        /*
        |--------------------------------------------------------------------------
        | INSERT
        |--------------------------------------------------------------------------
        */

        $id = $this->arsipModel
            ->insert([
                'jenis' =>
                    $jenis,

                'referensi_id' =>
                    $referensiId,

                'kategori' =>
                    $kategori !== ''
                        ? $kategori
                        : null,

                'tanggal_arsip' =>
                    date('Y-m-d H:i:s'),
            ], true);

        if (!$id) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Gagal menambahkan arsip.',
            ], 500);
        }

        $this->logActivity(
            'create',
            (int) $id,
            'Mengarsipkan ' .
            $jenis .
            ' dengan referensi ID ' .
            $referensiId .
            '.'
        );

        return $this->respondCreated([
            'status' => true,
            'message' =>
                'Surat berhasil diarsipkan.',

            'data' =>
                $this->arsipModel
                    ->find($id),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE KATEGORI
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | RESOLVE FILE PATH
    |--------------------------------------------------------------------------
    */

    private function resolveFilePath(
        string $storedPath
    ): ?string {
        $relativePath = str_replace(
            '\\',
            '/',
            trim($storedPath)
        );

        // Hanya izinkan path dari dua folder dokumen.
        if (!preg_match(
            '#^(surat_masuk|surat_keluar)/[A-Za-z0-9._-]+$#D',
            $relativePath,
            $matches
        )) {
            return null;
        }

        $jenis = $matches[1];

        $baseDir = realpath(
            WRITEPATH . 'uploads/' . $jenis
        );

        $filePath = realpath(
            WRITEPATH . 'uploads/' . $relativePath
        );

        if (
            $baseDir === false ||
            $filePath === false ||
            !is_file($filePath)
        ) {
            return null;
        }

        // Cegah path traversal dan symlink keluar folder.
        $basePrefix = rtrim(
            $baseDir,
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR;

        if (strncmp(
            $filePath,
            $basePrefix,
            strlen($basePrefix)
        ) !== 0) {
            return null;
        }

        return $filePath;
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD FILE ARSIP
    |--------------------------------------------------------------------------
    */

    public function downloadFile($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardArchiveAccess($id);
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
                    'ID arsip tidak valid.',
            ], 400);
        }

        $arsip = $this->arsipModel
            ->find($id);

        if (!$arsip) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Arsip tidak ditemukan.',
            ], 404);
        }

        if (
            $arsip['jenis'] ===
            'surat_masuk'
        ) {
            $surat = $this->suratMasukModel
                ->find(
                    $arsip['referensi_id']
                );
        } elseif (
            $arsip['jenis'] ===
            'surat_keluar'
        ) {
            $surat = $this->suratKeluarModel
                ->find(
                    $arsip['referensi_id']
                );
        } else {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Jenis arsip tidak valid.',
            ], 422);
        }

        if (!$surat) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Data surat asal tidak ditemukan.',
            ], 404);
        }

        if (empty($surat['file_path'])) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Dokumen arsip belum memiliki file.',
            ], 404);
        }

        // Normalisasi path file dari database.
        $relativePath = str_replace(
            '\\',
            '/',
            trim((string) $surat['file_path'])
        );

        // Pastikan folder file sesuai dengan jenis arsip.
        $expectedPrefix = $arsip['jenis'] . '/';

        if (!str_starts_with($relativePath, $expectedPrefix)) {
            return $this->respond([
                'status' => false,
                'message' => 'Lokasi file tidak sesuai jenis arsip.',
            ], 422);
        }

        // Resolusi file hanya dari direktori yang diizinkan.
        $filePath = $this->resolveFilePath(
            $relativePath
        );

        if ($filePath === null || !is_file($filePath)) {
            return $this->respond([
                'status' => false,
                'message' => 'File dokumen arsip tidak ditemukan.',
            ], 404);
        }

        // Catat aktivitas unduhan.
        $this->logActivity(
            'download',
            (int) $id,
            'Mengunduh file arsip ' .
            $arsip['jenis'] .
            ' dengan referensi ID ' .
            $arsip['referensi_id'] .
            '.'
        );

        // Kirim file arsip.
        return $this->response
            ->download($filePath, null)
            ->setFileName(basename($filePath));
    }

    public function update($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardArchiveAccess($id);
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
                    'ID arsip tidak valid.',
            ], 400);
        }

        $arsip = $this->arsipModel
            ->find($id);

        if (!$arsip) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Arsip tidak ditemukan.',
            ], 404);
        }

        $data = $this->request
            ->getJSON(true);

        if (
            !$data ||
            !array_key_exists(
                'kategori',
                $data
            )
        ) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Kategori wajib dikirim.',
            ], 422);
        }

        if (isset($data['kategori']) && !is_string($data['kategori'])) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Kategori harus berupa teks.',
            ], 422);
        }

        $kategori = trim(
            $data['kategori'] ?? ''
        );

        $this->arsipModel
            ->update(
                $id,
                [
                    'kategori' =>
                        $kategori !== ''
                            ? $kategori
                            : null,
                ]
            );

        $this->logActivity(
            'update',
            (int) $id,
            'Memperbarui kategori arsip.'
        );

        return $this->respond([
            'status' => true,
            'message' =>
                'Kategori arsip berhasil diperbarui.',

            'data' =>
                $this->arsipModel
                    ->find($id),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    |
    | Menghapus data arsip saja.
    | Surat asli tetap tersimpan.
    |
    */

    public function delete($id = null)
    {
        if ($id !== null && ctype_digit((string) $id)) {
            $denied = $this->guardArchiveAccess($id);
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
                    'ID arsip tidak valid.',
            ], 400);
        }

        $arsip = $this->arsipModel
            ->find($id);

        if (!$arsip) {
            return $this->respond([
                'status' => false,
                'message' =>
                    'Arsip tidak ditemukan.',
            ], 404);
        }

        $this->arsipModel
            ->delete($id);

        $this->logActivity(
            'delete',
            (int) $id,
            'Menghapus data arsip ' .
            $arsip['jenis'] .
            ' dengan referensi ID ' .
            $arsip['referensi_id'] .
            '.'
        );

        return $this->respond([
            'status' => true,
            'message' =>
                'Data arsip berhasil dihapus.',
        ]);
    }
}