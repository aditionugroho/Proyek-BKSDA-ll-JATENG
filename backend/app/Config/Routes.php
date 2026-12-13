<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

/*
|--------------------------------------------------------------------------
| CORS PREFLIGHT
|--------------------------------------------------------------------------
| Menangani OPTIONS untuk endpoint API.
| Header CORS tetap diatur oleh Cors.php dan Filters.php.
*/

// Daftar staf aktif untuk pembuatan disposisi oleh Kepala Seksi
$routes->get(
    'api/disposisi/staf-tujuan',
    'Api\\DisposisiController::stafTujuan',
    ['filter' => 'role:kepala_seksi']
);


$routes->options(
    'api/(:any)',
    static fn () => service('response')->setStatusCode(204)
);

/*
|--------------------------------------------------------------------------
| DEFAULT
|--------------------------------------------------------------------------
*/

$routes->get('/', 'Pages::index');


/*
|--------------------------------------------------------------------------
| HALAMAN WEB (VIEW STATIS)
|--------------------------------------------------------------------------
| Halaman frontend hasil migrasi dari folder frontend/.
| Autentikasi tetap ditangani auth.js di sisi klien dan
| filter role pada endpoint API di bawah.
*/

$routes->get('login', 'Pages::login');
$routes->get('registrasi', 'Pages::registrasi');
$routes->get('lupa-password', 'Pages::lupaPassword');
$routes->get('pencarian', 'Pages::pencarian');

$routes->group('admin', static function ($routes) {
    $routes->get('backup-data', 'Admin::backupData');
    $routes->get('dashboard', 'Admin::dashboard');
    $routes->get('data-pengguna', 'Admin::dataPengguna');
    $routes->get('detail-surat-admin', 'Admin::detailSuratAdmin');
    $routes->get('edit-profil-admin', 'Admin::editProfilAdmin');
    $routes->get('export-data', 'Admin::exportData');
    $routes->get('form-surat-keluar', 'Admin::formSuratKeluar');
    $routes->get('form-surat-masuk', 'Admin::formSuratMasuk');
    $routes->get('input-surat', 'Admin::inputSurat');
    $routes->get('notifikasi', 'Admin::notifikasi');
    $routes->get('panduan-input-surat', 'Admin::panduanInputSurat');
    $routes->get('pengumuman', 'Admin::pengumuman');
    $routes->get('profil-admin', 'Admin::profilAdmin');
    $routes->get('tambah-pengguna', 'Admin::tambahPengguna');
});

$routes->group('kepala-seksi', static function ($routes) {
    $routes->get('arsip', 'KepalaSeksi::arsip');
    $routes->get('buat-tugas', 'KepalaSeksi::buatTugas');
    $routes->get('dashboard', 'KepalaSeksi::dashboard');
    $routes->get('detail-arsip', 'KepalaSeksi::detailArsip');
    $routes->get('detail-surat-keluar', 'KepalaSeksi::detailSuratKeluar');
    $routes->get('detail-surat-masuk', 'KepalaSeksi::detailSuratMasuk');
    $routes->get('detail-tugas', 'KepalaSeksi::detailTugas');
    $routes->get('direktori-staf', 'KepalaSeksi::direktoriStaf');
    $routes->get('disposisi', 'KepalaSeksi::disposisi');
    $routes->get('jadwal', 'KepalaSeksi::jadwal');
    $routes->get('laporan', 'KepalaSeksi::laporan');
    $routes->get('notifikasi', 'KepalaSeksi::notifikasi');
    $routes->get('patroli', 'KepalaSeksi::patroli');
    $routes->get('pengaturan', 'KepalaSeksi::pengaturan');
    $routes->get('profil', 'KepalaSeksi::profil');
    $routes->get('surat-keluar', 'KepalaSeksi::suratKeluar');
    $routes->get('surat-masuk', 'KepalaSeksi::suratMasuk');
    $routes->get('tugas-seksi', 'KepalaSeksi::tugasSeksi');
});

$routes->group('pegawai', static function ($routes) {
    $routes->get('arsip', 'Pegawai::arsip');
    $routes->get('buat-surat', 'Pegawai::buatSurat');
    $routes->get('buat-dokumen', 'Pegawai::buatDokumen');
    $routes->get('dashboard', 'Pegawai::dashboard');
    $routes->get('detail-arsip', 'Pegawai::detailArsip');
    $routes->get('detail-disposisi', 'Pegawai::detailDisposisi');
    $routes->get('detail-dokumen', 'Pegawai::detailDokumen');
    $routes->get('detail-surat', 'Pegawai::detailSurat');
    $routes->get('detail-tugas', 'Pegawai::detailTugas');
    $routes->get('disposisi-saya', 'Pegawai::disposisiSaya');
    $routes->get('dokumen-saya', 'Pegawai::dokumenSaya');
    $routes->get('jadwal', 'Pegawai::jadwal');
    $routes->get('laporan-patroli', 'Pegawai::laporanPatroli');
    $routes->get('notifikasi', 'Pegawai::notifikasi');
    $routes->get('pengaturan', 'Pegawai::pengaturan');
    $routes->get('preview-surat', 'Pegawai::previewSurat');
    $routes->get('profil', 'Pegawai::profil');
    $routes->get('surat', 'Pegawai::surat');
    $routes->get('tugas-saya', 'Pegawai::tugasSaya');
});


/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

$routes->get('api/public/resorts', 'Api\ResortController::publicIndex');

$routes->group(
    'api/auth',
    static function ($routes) {

        $routes->post(
            'register',
            'Api\AuthController::register'
        );

        $routes->post(
            'forgot-password',
            'Api\AuthController::forgotPassword'
        );

        // Mobile-only Staff recovery endpoints. Reuse the existing OTP engine.
        $routes->post('mobile/forgot-password', 'Api\\AuthController::mobileForgotPassword');
        $routes->post('mobile/verify-otp', 'Api\\AuthController::mobileVerifyOtp');
        $routes->post('mobile/reset-password', 'Api\\AuthController::mobileResetPassword');

        $routes->post(
            'verify-otp',
            'Api\AuthController::verifyOtp'
        );

        $routes->post(
            'reset-password',
            'Api\AuthController::resetPassword'
        );

        $routes->post(
            'login',
            'Api\AuthController::login'
        );

        $routes->post(
            'logout',
            'Api\AuthController::logout',
            [
                'filter' => 'auth',
            ]
        );
    }
);


/*
|--------------------------------------------------------------------------
| USER MANAGEMENT
|--------------------------------------------------------------------------
|
| Hanya Admin
|
*/

$routes->group(
    'api/users',
    [
        'filter' => 'role:admin',
    ],
    static function ($routes) {

        $routes->get(
            '',
            'Api\UserController::index'
        );

        $routes->get(
            '(:num)',
            'Api\UserController::show/$1'
        );

        $routes->post(
            '',
            'Api\UserController::create'
        );

        $routes->put(
            '(:num)',
            'Api\UserController::update/$1'
        );

        $routes->patch(
            '(:num)',
            'Api\UserController::update/$1'
        );

        $routes->delete(
            '(:num)',
            'Api\UserController::delete/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| SURAT MASUK - READ
|--------------------------------------------------------------------------
*/

$routes->group(
    'api/surat-masuk',
    [
        'filter' => 'role:admin,kepala_seksi,staf',
    ],
    static function ($routes) {

    $routes->get(
    '(:num)/preview',
    'Api\SuratMasukController::previewFile/$1'
);

        $routes->get(
            '',
            'Api\SuratMasukController::index'
        );

        $routes->get(
            '(:num)',
            'Api\SuratMasukController::show/$1'
        );

        $routes->get(
            '(:num)/file',
            'Api\SuratMasukController::downloadFile/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| SURAT MASUK - CREATE / UPDATE / UPLOAD
|--------------------------------------------------------------------------
*/

$routes->group(
    'api/surat-masuk',
    [
        'filter' => 'role:admin,staf',
    ],
    static function ($routes) {

        $routes->post(
            '',
            'Api\SuratMasukController::create'
        );

        $routes->put(
            '(:num)',
            'Api\SuratMasukController::update/$1'
        );

        $routes->patch(
            '(:num)',
            'Api\SuratMasukController::update/$1'
        );

        $routes->post(
            '(:num)/file',
            'Api\SuratMasukController::uploadFile/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| SURAT MASUK - DELETE
|--------------------------------------------------------------------------
*/

$routes->delete(
    'api/surat-masuk/(:num)',
    'Api\SuratMasukController::delete/$1',
    [
        'filter' => 'role:admin',
    ]
);


/*
|--------------------------------------------------------------------------
| SURAT KELUAR - READ
|--------------------------------------------------------------------------
*/


// FIX ADM-02.5 — Draft Surat Keluar Admin.

$routes->group(
    'api/surat-keluar/drafts',
    ['filter' => 'role:admin'],
    static function ($routes) {
        $routes->get(
            '',
            'Api\SuratKeluarDraftController::index'
        );

        $routes->post(
            '',
            'Api\SuratKeluarDraftController::create'
        );

        $routes->get(
            '(:num)',
            'Api\SuratKeluarDraftController::show/$1'
        );

        $routes->patch(
            '(:num)',
            'Api\SuratKeluarDraftController::update/$1'
        );
        // FIX ADM-02.6 — lampiran draft.
        $routes->post('(:num)/file', 'Api\SuratKeluarDraftController::uploadFile/$1');
        $routes->get('(:num)/file', 'Api\SuratKeluarDraftController::downloadFile/$1');
        $routes->get('(:num)/preview', 'Api\SuratKeluarDraftController::previewFile/$1');
        $routes->delete('(:num)/file', 'Api\SuratKeluarDraftController::removeFile/$1');
        // FIX ADM-02.7
        $routes->post('(:num)/finalize', 'Api\SuratKeluarDraftController::finalize/$1');
    }
);

// STAFF — Persistent surat keluar drafts. Separate from Admin draft authorization.
$routes->group(
    'api/staf/surat-keluar/drafts',
    ['filter' => 'role:staf'],
    static function ($routes) {
        $routes->get('', 'Api\StaffSuratKeluarDraftController::index');
        $routes->post('', 'Api\StaffSuratKeluarDraftController::create');
        $routes->get('(:num)', 'Api\StaffSuratKeluarDraftController::show/$1');
        $routes->patch('(:num)', 'Api\StaffSuratKeluarDraftController::update/$1');
        $routes->post('(:num)/file', 'Api\StaffSuratKeluarDraftController::uploadFile/$1');
        $routes->get('(:num)/file', 'Api\StaffSuratKeluarDraftController::downloadFile/$1');
        $routes->get('(:num)/preview', 'Api\StaffSuratKeluarDraftController::previewFile/$1');
        $routes->delete('(:num)/file', 'Api\StaffSuratKeluarDraftController::removeFile/$1');
        $routes->post('(:num)/finalize', 'Api\StaffSuratKeluarDraftController::finalize/$1');
    }
);

// FIX ADM-02.3 — Daftar penandatangan Admin.

$routes->get(
    'api/surat-keluar/penandatangan',
    'Api\SuratKeluarController::penandatangan',
    ['filter' => 'role:admin']
);

$routes->group(
    'api/surat-keluar',
    [
        'filter' => 'role:admin,kepala_seksi,staf',
    ],
    static function ($routes) {


        $routes->get(
    '(:num)/preview',
    'Api\SuratKeluarController::previewFile/$1'
);

        $routes->get(
            '',
            'Api\SuratKeluarController::index'
        );

        $routes->get(
            '(:num)',
            'Api\SuratKeluarController::show/$1'
        );

        $routes->get(
            '(:num)/file',
            'Api\SuratKeluarController::downloadFile/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| SURAT KELUAR - CREATE / UPDATE / UPLOAD
|--------------------------------------------------------------------------
*/

$routes->group(
    'api/surat-keluar',
    [
        'filter' => 'role:admin,staf',
    ],
    static function ($routes) {

        $routes->post(
            '',
            'Api\SuratKeluarController::create'
        );

        $routes->put(
            '(:num)',
            'Api\SuratKeluarController::update/$1'
        );

        $routes->patch(
            '(:num)',
            'Api\SuratKeluarController::update/$1'
        );

        $routes->post(
            '(:num)/file',
            'Api\SuratKeluarController::uploadFile/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| SURAT KELUAR - DELETE
|--------------------------------------------------------------------------
*/

$routes->delete(
    'api/surat-keluar/(:num)',
    'Api\SuratKeluarController::delete/$1',
    [
        'filter' => 'role:admin',
    ]
);


/*
|--------------------------------------------------------------------------
| DISPOSISI - READ
|--------------------------------------------------------------------------
*/

$routes->group(
    'api/disposisi',
    [
        'filter' => 'role:admin,kepala_seksi,staf',
    ],
    static function ($routes) {
        $routes->get(
            '(:num)/timeline',
            'Api\DisposisiController::timeline/$1'
        );

        $routes->get(
            '',
            'Api\DisposisiController::index'
        );

        $routes->get(
            '(:num)',
            'Api\DisposisiController::show/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| DISPOSISI - KEPALA SEKSI
|--------------------------------------------------------------------------
*/

$routes->group(
    'api/disposisi',
    [
        'filter' => 'role:kepala_seksi',
    ],
    static function ($routes) {

        $routes->post(
            '',
            'Api\DisposisiController::create'
        );

        $routes->patch(
            '(:num)/kembalikan',
            'Api\DisposisiController::kembalikan/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| DISPOSISI - STAF
|--------------------------------------------------------------------------
*/

// Mengisi tindak lanjut
$routes->patch(
    'api/disposisi/(:num)/tindak-lanjut',
    'Api\DisposisiController::tindakLanjut/$1',
    [
        'filter' => 'role:staf',
    ]
);

// Menerima disposisi
$routes->patch(
    'api/disposisi/(:num)/terima',
    'Api\DisposisiController::terima/$1',
    [
        'filter' => 'role:staf',
    ]
);

// Meminta klarifikasi kepada Kepala Seksi
$routes->post(
    'api/disposisi/(:num)/klarifikasi',
    'Api\DisposisiController::klarifikasi/$1',
    [
        'filter' => 'role:staf',
    ]
);


/*
|--------------------------------------------------------------------------
| DISPOSISI - SELESAI
|--------------------------------------------------------------------------
*/

$routes->patch(
    'api/disposisi/(:num)/selesai',
    'Api\DisposisiController::selesai/$1',
    [
        'filter' => 'role:kepala_seksi,staf',
    ]
);


/*
|--------------------------------------------------------------------------
| ARSIP - READ
|--------------------------------------------------------------------------
|
| Admin, Kepala Seksi, dan Staf
|
*/

$routes->group(
    'api/arsip',
    [
        'filter' => 'role:admin,kepala_seksi,staf',
    ],
    static function ($routes) {

        $routes->get(
            '',
            'Api\ArsipController::index'
        );

        $routes->get(
            '(:num)',
            'Api\ArsipController::show/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| ARSIP - CREATE / UPDATE
|--------------------------------------------------------------------------
|
| Admin dan Staf
|
*/

$routes->group(
    'api/arsip',
    [
        'filter' => 'role:admin,staf',
    ],
    static function ($routes) {

        $routes->post(
            '',
            'Api\ArsipController::create'
        );

        $routes->put(
            '(:num)',
            'Api\ArsipController::update/$1'
        );

        $routes->patch(
            '(:num)',
            'Api\ArsipController::update/$1'
        );
    }
);


/*
|--------------------------------------------------------------------------
| ARSIP - DELETE
|--------------------------------------------------------------------------
|
| Hanya Admin
|
*/

$routes->delete(
    'api/arsip/(:num)',
    'Api\ArsipController::delete/$1',
    [
        'filter' => 'role:admin',
    ]
);

/*
|--------------------------------------------------------------------------
| NOTIFIKASI
|--------------------------------------------------------------------------
|
| Semua user yang sudah login dapat mengakses notifikasi miliknya sendiri.
|
*/

$routes->group(
    'api/notifikasi',
    [
        'filter' => 'role:admin,kepala_seksi,staf',
    ],
    static function ($routes) {

        // Daftar notifikasi milik user
        $routes->get(
            '',
            'Api\NotifikasiController::index'
        );

        // Jumlah notifikasi belum dibaca
        $routes->get(
            'unread-count',
            'Api\NotifikasiController::unreadCount'
        );

        // Tandai semua sebagai sudah dibaca
        $routes->patch(
            'read-all',
            'Api\NotifikasiController::markAllAsRead'
        );

        // Tandai satu notifikasi sebagai sudah dibaca
        $routes->patch(
            '(:num)/read',
            'Api\NotifikasiController::markAsRead/$1'
        );

        // Hapus notifikasi milik user
        $routes->delete(
            '(:num)',
            'Api\NotifikasiController::delete/$1'
        );
    }
);

/*
|--------------------------------------------------------------------------
| RIWAYAT LOGIN
|--------------------------------------------------------------------------
|
| Hanya Admin yang dapat melihat riwayat login pengguna.
|
*/

$routes->group(
    'api/login-history',
    [
        'filter' => 'role:admin',
    ],
    static function ($routes) {

        // Daftar riwayat login
        $routes->get(
            '',
            'Api\LoginHistoryController::index'
        );

        // Detail riwayat login
        $routes->get(
            '(:num)',
            'Api\LoginHistoryController::show/$1'
        );
    }
);

/*
|--------------------------------------------------------------------------
| DASHBOARD SISTEM
|--------------------------------------------------------------------------
|
| Ringkasan global untuk Admin dan Kepala Seksi; Staff memakai endpoint khusus.
|
*/

$routes->get('api/dashboard/staff', 'Api\TugasController::staffDashboard', ['filter' => 'role:staf']);

$routes->group(
    'api/dashboard',
    [
        'filter' => 'role:admin,kepala_seksi',
    ],
    static function ($routes) {

        // Ringkasan Dashboard
        $routes->get(
            'summary',
            'Api\DashboardController::summary'
        );

        // Grafik tren surat per bulan
        $routes->get(
            'trend',
            'Api\DashboardController::trend'
        );
    }
);

/*
|--------------------------------------------------------------------------
| DASHBOARD KINERJA PEGAWAI
|--------------------------------------------------------------------------
|
| Data monitoring kinerja hanya untuk Admin dan Kepala Seksi.
|
*/

$routes->group(
    'api/dashboard',
    [
        'filter' => 'role:admin,kepala_seksi',
    ],
    static function ($routes) {

        // Daftar kinerja seluruh pegawai
        $routes->get(
            'kinerja',
            'Api\DashboardController::kinerja'
        );

        // Detail kinerja satu pegawai
        $routes->get(
            'kinerja/(:num)',
            'Api\DashboardController::kinerjaDetail/$1'
        );
    }
);

/*
|--------------------------------------------------------------------------
| LAPORAN PDF
|--------------------------------------------------------------------------
|
| Hanya Admin dan Kepala Seksi.
|
*/

$routes->group(
    'api/laporan',
    [
        'filter' => 'role:admin,kepala_seksi',
    ],
    static function ($routes) {

        // Ringkasan laporan per bulan (data aktual, bukan mock).
        $routes->get(
            '',
            'Api\LaporanController::summary'
        );
        // Laporan Surat Masuk
        $routes->get(
            'surat-masuk',
            'Api\LaporanController::suratMasuk'
        );

        // Laporan Surat Keluar
        $routes->get(
            'surat-keluar',
            'Api\LaporanController::suratKeluar'
        );

        // Laporan Disposisi
        $routes->get(
            'disposisi',
            'Api\LaporanController::disposisi'
        );

        // Laporan Kinerja Pegawai
        $routes->get(
            'kinerja',
            'Api\LaporanController::kinerja'
        );
    }
);

/*
|--------------------------------------------------------------------------
| BACKUP & RESTORE DATABASE
|--------------------------------------------------------------------------
|
| Hanya Admin.
|
*/

$routes->group(
    'api/backup',
    [
        'filter' => 'role:admin',
    ],
    static function ($routes) {

        // Daftar backup
        $routes->get(
            '',
            'Api\BackupController::index'
        );

        // Backup manual
        $routes->post(
            '',
            'Api\BackupController::create'
        );

        // Download backup
        $routes->get(
            'download/(:segment)',
            'Api\BackupController::download/$1'
        );

        // Restore database
        $routes->post(
            'restore',
            'Api\BackupController::restore'
        );
    }
);

/*
|--------------------------------------------------------------------------
| ARSIP DOWNLOAD - FINAL AUDIT
|--------------------------------------------------------------------------
*/

$routes->get(
    'api/arsip/(:num)/file',
    'Api\ArsipController::downloadFile/$1',
    [
        'filter' =>
            'role:admin,kepala_seksi,staf',
    ]
);


/*
|--------------------------------------------------------------------------
| E02 - MANAJEMEN RESORT
|--------------------------------------------------------------------------
*/

// Baca resort: semua role terautentikasi
$routes->group(
    'api/resorts',
    [
        'filter' => 'role:admin,kepala_seksi,staf',
    ],
    static function ($routes) {
        $routes->get('', 'Api\ResortController::index');
        $routes->get('(:num)', 'Api\ResortController::show/$1');
    }
);

// Kelola resort: hanya Admin
$routes->group(
    'api/resorts',
    [
        'filter' => 'role:admin',
    ],
    static function ($routes) {
        $routes->post('', 'Api\ResortController::create');
        $routes->put('(:num)', 'Api\ResortController::update/$1');
        $routes->patch('(:num)', 'Api\ResortController::update/$1');
    }
);


/*
|--------------------------------------------------------------------------
| E02 - PENEMPATAN PENGGUNA KE RESORT
|--------------------------------------------------------------------------
| Hanya Admin yang boleh melihat dan mengubah
| penempatan resort pengguna.
*/

$routes->group(
    'api/users',
    [
        'filter' => 'role:admin',
    ],
    static function ($routes) {

        $routes->get(
            '(:num)/resort',
            'Api\UserResortController::show/$1'
        );

        $routes->patch(
            '(:num)/resort',
            'Api\UserResortController::update/$1'
        );

    }
);


// ==========================================================
// IMPORT DATA PEGAWAI CSV
// ==========================================================
// Hanya Admin yang boleh mengimpor data pegawai.

$routes->post(
    'api/users/import',
    'Api\UserImportController::import',
    [
        'filter' => 'role:admin',
    ]
);

// ======================================================
// EKSTRAKSI NOMOR SURAT DARI PDF / GAMBAR / QR
// ======================================================

$routes->post(
    'api/surat-masuk/extract',
    'Api\SuratExtractController::extract',
    [
        'filter' => 'role:admin,staf',
    ]
);

// ==========================================
// E08 - MASTER WILAYAH KONSERVASI
// Issue #38
// ==========================================

// Sementara Admin only sampai scope resort diverifikasi.
// E08 - Master Wilayah Konservasi
$routes->group(
    'api/wilayah-konservasi',
    static function ($routes) {

        // READ: Admin, Kepala Seksi, Staf
        $routes->get(
            '',
            'Api\WilayahKonservasiController::index',
            ['filter' => 'role:admin,kepala_seksi,staf']
        );

        $routes->get(
            '(:num)',
            'Api\WilayahKonservasiController::show/$1',
            ['filter' => 'role:admin,kepala_seksi,staf']
        );

        // WRITE: Admin only
        $routes->post(
            '',
            'Api\WilayahKonservasiController::create',
            ['filter' => 'role:admin']
        );

        $routes->patch(
            '(:num)',
            'Api\WilayahKonservasiController::update/$1',
            ['filter' => 'role:admin']
        );

        $routes->put(
            '(:num)',
            'Api\WilayahKonservasiController::update/$1',
            ['filter' => 'role:admin']
        );
    }
);

// Ringkasan target dan realisasi ditampilkan terpisah; tidak mengasumsikan relasi indikator-kegiatan.
$routes->get(
    'api/target-realisasi',
    'Api\TargetTriwulanController::summary',
    ['filter' => 'role:admin,kepala_seksi,staf']
);
// ==========================================
// E10 - Master Target Kinerja Triwulan
// ==========================================

$routes->group(
    'api/target-triwulan',
    static function ($routes) {

        // READ: Admin, Kepala Seksi, Staf
        $routes->get(
            '',
            'Api\TargetTriwulanController::index',
            ['filter' => 'role:admin,kepala_seksi,staf']
        );

        $routes->get(
            '(:num)',
            'Api\TargetTriwulanController::show/$1',
            ['filter' => 'role:admin,kepala_seksi,staf']
        );

        // WRITE: Admin dan Kepala Seksi
        $routes->post(
            '',
            'Api\TargetTriwulanController::create',
            ['filter' => 'role:admin,kepala_seksi']
        );

        $routes->patch(
            '(:num)',
            'Api\TargetTriwulanController::update/$1',
            ['filter' => 'role:admin,kepala_seksi']
        );

        $routes->put(
            '(:num)',
            'Api\TargetTriwulanController::update/$1',
            ['filter' => 'role:admin,kepala_seksi']
        );
    }
);

// ==========================================
// E10 - Input Realisasi Anggaran
// ==========================================

$routes->group(
    'api/realisasi-anggaran',
    static function ($routes) {

        // READ: Admin, Kepala Seksi, Staf
        $routes->get(
            '',
            'Api\RealisasiAnggaranController::index',
            ['filter' => 'role:admin,kepala_seksi,staf']
        );

        $routes->get(
            '(:num)',
            'Api\RealisasiAnggaranController::show/$1',
            ['filter' => 'role:admin,kepala_seksi,staf']
        );

        // WRITE: Admin dan Kepala Seksi
        $routes->post(
            '',
            'Api\RealisasiAnggaranController::create',
            ['filter' => 'role:admin,kepala_seksi']
        );

        $routes->patch(
            '(:num)',
            'Api\RealisasiAnggaranController::update/$1',
            ['filter' => 'role:admin,kepala_seksi']
        );

        $routes->put(
            '(:num)',
            'Api\RealisasiAnggaranController::update/$1',
            ['filter' => 'role:admin,kepala_seksi']
        );

        // IMPORT CSV: Admin dan Kepala Seksi
        $routes->post(
            'import',
            'Api\RealisasiAnggaranController::import',
            ['filter' => 'role:admin,kepala_seksi']
        );
    }
);

// ==========================================
// E13 - Riwayat Audit Log (Admin Only)
// ==========================================

$routes->group(
    'api/activity-logs',
    ['filter' => 'role:admin'],
    static function ($routes) {
        $routes->get(
            '',
            'Api\ActivityLogController::index'
        );

        $routes->get(
            '(:num)',
            'Api\ActivityLogController::show/$1'
        );
    }
);

// PUT STATUS REVIEW LAPORAN PATROLI (KEPALA SEKSI)
$routes->put(
    'api/laporan-patroli/(:num)/status',
    'Api\LaporanPatroliController::reviewStatus/$1',
    ['filter' => 'role:kepala_seksi']
);

// GET FOTO LAPORAN PATROLI (TERAUTENTIKASI)
$routes->get(
    'api/laporan-patroli/foto/(:num)',
    'Api\LaporanPatroliController::tampilFoto/$1',
    ['filter' => 'role:admin,kepala_seksi,staf']
);

// GET DAFTAR LAPORAN PATROLI
$routes->get(
    'api/laporan-patroli',
    'Api\LaporanPatroliController::index',
    ['filter' => 'role:admin,kepala_seksi,staf']
);

// LAPORAN PATROLI
$routes->group('api/laporan-patroli', [
    'filter' => 'role:admin,staf',
], static function ($routes) {
    $routes->post('', 'Api\LaporanPatroliController::create');
    $routes->post('(:num)/foto', 'Api\LaporanPatroliController::uploadFoto/$1');
});


// Direktori Staf untuk Kepala Seksi
$routes->get(
    'api/staf',
    'Api\\UserController::direktoriStaf',
    ['filter' => 'role:kepala_seksi']
);


// Profil akun yang sedang login.
$routes->group(
    'api/profil',
    ['filter' => 'role:admin,kepala_seksi,staf'],
    static function ($routes) {
        $routes->get('', 'Api\ProfilController::show');
        $routes->put('', 'Api\ProfilController::update');
        $routes->post('password', 'Api\ProfilController::changePassword');
        $routes->get('avatar', 'Api\ProfilController::avatar');
        $routes->post('avatar', 'Api\ProfilController::uploadAvatar');
        $routes->delete('avatar', 'Api\ProfilController::deleteAvatar');
    }
);


// ==========================================
// MODUL TUGAS
// ==========================================

$routes->group(
    'api/tugas',
    ['filter' => 'role:admin,kepala_seksi,staf'],
    static function ($routes) {
        $routes->get(
            '',
            'Api\TugasController::index'
        );

        $routes->get(
            '(:num)',
            'Api\TugasController::show/$1'
        );

        $routes->post(
            '',
            'Api\TugasController::create',
            ['filter' => 'role:admin,kepala_seksi']
        );

        $routes->patch(
            '(:num)/progress',
            'Api\TugasController::updateProgress/$1',
            ['filter' => 'role:staf']
        );

        $routes->patch(
            '(:num)/review',
            'Api\TugasController::review/$1',
            ['filter' => 'role:kepala_seksi']
        );


        // Kolaborasi tugas: komentar, aktivitas, lampiran
        $routes->get(
            '(:num)/komentar',
            'Api\TugasKolaborasiController::comments/$1'
        );

        $routes->post(
            '(:num)/komentar',
            'Api\TugasKolaborasiController::addComment/$1'
        );

        $routes->get(
            '(:num)/aktivitas',
            'Api\TugasKolaborasiController::activities/$1'
        );

        $routes->get(
            '(:num)/lampiran',
            'Api\TugasKolaborasiController::attachments/$1'
        );

        $routes->post(
            '(:num)/lampiran',
            'Api\TugasKolaborasiController::upload/$1'
        );

        $routes->get(
            '(:num)/lampiran/(:num)/download',
            'Api\TugasKolaborasiController::download/$1/$2'
        );


        // Checklist pekerjaan
        $routes->get(
            '(:num)/checklist',
            'Api\TugasChecklistController::index/$1'
        );

        $routes->post(
            '(:num)/checklist',
            'Api\TugasChecklistController::create/$1',
            ['filter' => 'role:kepala_seksi']
        );

        $routes->patch(
            '(:num)/checklist/(:num)',
            'Api\TugasChecklistController::update/$1/$2',
            ['filter' => 'role:staf']
        );

    }
);


// ==========================================
// MODUL JADWAL
// ==========================================

// Agenda seksi: hanya Kepala Seksi dan Admin
$routes->get(
    'api/jadwal',
    'Api\JadwalController::index',
    ['filter' => 'role:admin,kepala_seksi']
);

// Agenda pegawai: agenda seksi + agenda pribadi
$routes->group(
    'api/jadwal-saya',
    ['filter' => 'role:admin,kepala_seksi,staf'],
    static function ($routes) {
        $routes->get(
            '',
            'Api\JadwalController::saya'
        );

        $routes->post(
            '',
            'Api\JadwalController::create'
        );

        $routes->put(
            '(:num)',
            'Api\JadwalController::update/$1'
        );

        $routes->delete(
            '(:num)',
            'Api\JadwalController::delete/$1'
        );
    }
);


$routes->get('api/pengumuman', 'Api\PengumumanController::index', ['filter' => 'role:admin,kepala_seksi,staf']);
$routes->get('api/admin/pengumuman', 'Api\PengumumanController::adminConfig', ['filter' => 'role:admin']);
$routes->put('api/admin/pengumuman', 'Api\PengumumanController::update', ['filter' => 'role:admin']);

// EXPORT DATA ADMIN
$routes->group('api/export', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'Api\ExportController::index');
    $routes->post('', 'Api\ExportController::create');
    $routes->get('(:num)/download', 'Api\ExportController::download/$1');
});


// ==========================================
// DOKUMEN PRIBADI PEGAWAI
// ==========================================

// Daftar, detail, dan pembuatan dokumen milik user login.
$routes->group(
    'api/dokumen-saya',
    ['filter' => 'role:admin,kepala_seksi,staf'],
    static function ($routes) {
        $routes->get('', 'Api\DokumenController::index');
        $routes->get('(:num)', 'Api\DokumenController::show/$1');
        $routes->get('(:num)/file', 'Api\DokumenController::file/$1');
        $routes->post('', 'Api\DokumenController::create');
        $routes->post('(:num)', 'Api\DokumenController::update/$1');
        $routes->put('(:num)', 'Api\DokumenController::update/$1');
        $routes->patch('(:num)', 'Api\DokumenController::update/$1');
        $routes->patch('(:num)/kirim', 'Api\DokumenController::kirim/$1');
        $routes->delete('(:num)', 'Api\DokumenController::delete/$1');
    }
);
