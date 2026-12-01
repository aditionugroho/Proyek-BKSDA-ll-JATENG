<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>
Export Data &amp; Laporan - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/admin-export.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- ===== 1. HEADER ===== -->
    <section class="page-head">
      <div class="page-head-text">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= base_url('admin/dashboard') ?>" class="breadcrumb-link">Dashboard</a>
          <span class="breadcrumb-sep" aria-hidden="true">&gt;</span>
          <span class="breadcrumb-current">Export Data &amp; Laporan</span>
        </nav>
        <h1 class="page-title">Export Data &amp; Laporan</h1>
        <p class="page-desc">Kelola, tinjau, dan unduh data administrasi e-Office dalam bentuk laporan kedinasan terverifikasi.</p>
      </div>
      <a href="#pilih-data" class="btn btn--primary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Buat Export Baru
      </a>
    </section>

    <!-- ===== 2. BARIS STAT CARD (render via JS) ===== -->
    <section class="stats-grid" id="stats-grid" aria-label="Ringkasan data"></section>

    <!-- ===== 3. SECTION PILIH DATA UNTUK EXPORT ===== -->
    <section class="pick-section" id="pilih-data">
      <div class="section-head">
        <h2 class="section-title">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
          Pilih Data untuk Export
        </h2>
        <p class="section-desc">Pilih kategori data yang ingin Anda olah menjadi format dokumen rekapitulasi.</p>
      </div>

      <!-- Grid 2x2 kartu (render via JS) -->
      <div class="pick-grid" id="pick-grid"></div>
    </section>

    <!-- ===== 4. SECTION LAPORAN TERBARU ===== -->
    <section class="report-card">
      <div class="report-head">
        <div>
          <div class="report-title-row">
            <h2 class="section-title">Laporan Terbaru</h2>
            <span class="count-badge" id="count-badge">0 Berkas</span>
          </div>
          <p class="section-desc">Daftar arsip laporan yang baru saja digenerate dari basis data kearsipan.</p>
        </div>
        <div class="report-tools">
          <div class="tab-pills" id="tab-pills">
            <button type="button" class="tab-pill is-active" data-mode="aktif">Data aktif</button>
            <button type="button" class="tab-pill" data-mode="kosong">Kosong</button>
            <button type="button" class="tab-pill" data-mode="gagal">Gagal</button>
          </div>
          <select id="filter-kategori" class="filter-select" aria-label="Filter kategori">
            <option value="all">Semua Kategori</option>
            <option value="Surat Masuk">Surat Masuk</option>
            <option value="Surat Keluar">Surat Keluar</option>
            <option value="Data Pengguna">Data Pengguna</option>
            <option value="Aktivitas Sistem">Aktivitas Sistem</option>
          </select>
          <button type="button" class="btn btn--outline btn--sm" id="btn-refresh">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
            Segarkan
          </button>
        </div>
      </div>

      <div class="table-scroll">
        <table class="report-table">
          <thead>
            <tr>
              <th>Nama Laporan</th>
              <th>Jenis Data</th>
              <th>Periode</th>
              <th>Format</th>
              <th>Dibuat Oleh</th>
              <th>Tanggal</th>
              <th>Status</th>
              <th class="th-actions">Aksi</th>
            </tr>
          </thead>
          <tbody id="report-tbody"></tbody>
        </table>
      </div>

      <div class="table-foot">
        <p class="foot-secure">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
          File export hanya tersedia bagi Administrator yang terautentikasi.
        </p>
        <span class="foot-sync mono" id="sync-text">Data belum disinkronkan</span>
      </div>
    </section>

    <!-- ===== 5. SECTION FORMAT LAPORAN ===== -->
    <section class="format-section">
      <div class="format-grid">
        <div class="format-card">
          <span class="format-icon format-icon--red">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
          </span>
          <h3 class="format-title">Portable Document (PDF)</h3>
          <p class="format-desc">Untuk rekapitulasi PDF. File belum ditandatangani secara elektronik.</p>
        </div>
        <div class="format-card">
          <span class="format-icon format-icon--green">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="3" y1="15" x2="21" y2="15"></line><line x1="12" y1="3" x2="12" y2="21"></line></svg>
          </span>
          <h3 class="format-title">Microsoft Excel (.xlsx)</h3>
          <p class="format-desc">Untuk pengolahan data lanjutan, kompilasi statistik, dan analisis kuantitatif kearsipan.</p>
        </div>
        <div class="format-card">
          <span class="format-icon format-icon--blue">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
          </span>
          <h3 class="format-title">CSV Tabular</h3>
          <p class="format-desc">Untuk data tabular murni, migrasi arsip pangkalan data, dan integrasi antar sistem KLHK.</p>
        </div>
      </div>
    </section>

    <!-- ===== 6. INFO BOX KETENTUAN ===== -->
    <section class="terms-box">
      <span class="terms-icon" aria-hidden="true">i</span>
      <div>
        <h2 class="terms-title">Ketentuan &amp; Akuntabilitas Ekspor Kearsipan</h2>
        <p class="terms-text">Data yang diekspor akan mengikuti hak akses dan data yang tersedia bagi Administrator SKSDA Jawa Tengah.</p>
        <p class="terms-text">Riwayat export dicatat dalam database sistem.</p>
      </div>
    </section>

    <!-- ===== MODAL EXPORT ===== -->
    <div id="modal-backdrop" class="modal-backdrop" inert>
      <section class="modal-card"
               role="dialog"
               aria-modal="true"
               aria-labelledby="modal-title">
        <h2 id="modal-title" class="modal-title">Export Data</h2>
        <p class="modal-desc">
          Pilih format dokumen yang ingin diunduh.
        </p>

        <div class="format-options">
          <label class="format-option">
            <input type="radio" name="format" value="PDF" checked />
            <span class="format-icon format-icon--red">PDF</span>
            <span>
              <span class="format-option-title">Portable Document (PDF)</span>
              <span class="format-option-sub">Dokumen laporan siap dibaca dan dicetak.</span>
            </span>
          </label>

          <label class="format-option">
            <input type="radio" name="format" value="XLSX" />
            <span class="format-icon format-icon--green">XLSX</span>
            <span>
              <span class="format-option-title">Microsoft Excel (.xlsx)</span>
              <span class="format-option-sub">Pengolahan dan analisis data.</span>
            </span>
          </label>

          <label class="format-option">
            <input type="radio" name="format" value="CSV" />
            <span class="format-icon format-icon--blue">CSV</span>
            <span>
              <span class="format-option-title">CSV Tabular</span>
              <span class="format-option-sub">Data tabular untuk integrasi sistem.</span>
            </span>
          </label>
        </div>

        <div class="modal-actions">
          <button type="button"
                  id="modal-cancel"
                  class="btn btn--outline">Batal</button>
          <button type="button"
                  id="modal-generate"
                  class="btn btn--primary">Generate &amp; Unduh</button>
        </div>
      </section>
    </div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module" src="<?= base_url('assets/js/pages/admin-export.js') ?>"></script>
<?= $this->endSection() ?>
