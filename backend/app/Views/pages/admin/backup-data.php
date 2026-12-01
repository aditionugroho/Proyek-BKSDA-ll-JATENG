<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>
Backup Data - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/admin-backup.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- ===== 1. HEADER ===== -->
    <section class="page-head">
      <div class="page-head-text">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= base_url('admin/dashboard') ?>" class="breadcrumb-link">Dashboard</a>
          <span class="breadcrumb-sep" aria-hidden="true">&gt;</span>
          <span class="breadcrumb-current">Backup Data</span>
        </nav>
        <h1 class="page-title">Backup Data</h1>
        <p class="page-desc">Kelola cadangan database SQL. File dokumen fisik tidak termasuk.</p>
      </div>
      <div class="head-tools">
        <div class="tab-pills"><button type="button" class="tab-pill" id="refresh-backup">Perbarui</button></div>
        <button type="button" class="btn btn--primary" id="btn-backup">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"></path></svg>
          + Backup Sekarang
        </button>
      </div>
    </section>

    <!-- ===== 2. BARIS STAT CARD (render via JS) ===== -->
    <section class="stats-grid" id="stats-grid" aria-label="Ringkasan backup"></section>

    <!-- ===== 3. GRID DUA KOLOM ===== -->
    <section class="backup-columns">

      <!-- ===== KIRI ===== -->
      <div class="column-left">

        <!-- Card: status backup sistem -->
        <div class="panel">
          <div class="panel-head">
            <div>
              <h2 class="panel-title">Status Backup Sistem</h2>
              <p class="panel-sub">Status pencadangan komponen utama sistem.</p>
            </div>
            <span>Lingkup database</span>
          </div>

          <!-- Grid 2x2 modul (render via JS) -->
          <div class="module-grid" id="module-grid"></div>
        </div>

        <!-- Card: riwayat backup -->
        <div class="panel">
          <div class="panel-head">
            <div>
              <h2 class="panel-title">Riwayat Backup Terbaru</h2>
              <p class="panel-sub">Daftar file cadangan yang tersedia.</p>
            </div>

          </div>

          <div class="table-scroll">
            <table class="backup-table">
              <thead>
                <tr>
                  <th>Backup ID</th>
                  <th>Tanggal &amp; Waktu</th>
                  <th>Jenis</th>
                  <th>Ukuran</th>
                  <th>Status</th>
                  <th>Dibuat Oleh</th>
                  <th class="th-actions">Aksi</th>
                </tr>
              </thead>
              <tbody id="history-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== KANAN: tumpukan 4 kartu ===== -->
      <div class="column-right">

        <!-- Kartu 1: penyimpanan -->
        <div class="side-card">
          <div class="side-card-head">
            <h3 class="side-card-title">Penyimpanan Backup</h3>

          </div>

          <p id="storage-summary">Belum dimuat.</p>
          <p>Kapasitas disk dan lokasi sekunder belum terverifikasi.</p>
        </div>

        <!-- Kartu 2: detail backup terakhir (diisi ulang via JS) -->
        <div class="side-card" id="detail-card">
          <div class="side-card-head">
            <h3 class="side-card-title">Detail Backup</h3>
            <span class="status-badge" id="d-status">—</span>
          </div>

          <div class="kv-list">
            <div class="kv-row"><span class="kv-label">Backup ID</span><span class="kv-value mono" id="d-id">—</span></div>
            <div class="kv-row"><span class="kv-label">Tipe Arsip</span><span class="kv-value"><span class="badge badge--blue" id="d-tipe">—</span></span></div>
            <div class="kv-row"><span class="kv-label">Tanggal &amp; Waktu</span><span class="kv-value" id="d-waktu">—</span></div>
            <div class="kv-row"><span class="kv-label">Durasi Proses</span><span class="kv-value" id="d-durasi">—</span></div>
            <div class="kv-row"><span class="kv-label">Total Ukuran</span><span class="kv-value kv-value--bold" id="d-ukuran">—</span></div>
            <div class="kv-row"><span class="kv-label">Eksekutor</span><span class="kv-value" id="d-eksekutor">—</span></div>
          </div>


        </div>

        <!-- Kartu 3: jadwal otomatis -->
        <div class="side-card">
          <div class="side-card-head">
            <div class="side-card-head-left">
              <span class="side-card-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
              </span>
              <h3 class="side-card-title">Jadwal Backup Otomatis</h3>
            </div>
            <span>Belum terverifikasi</span>
          </div>

          <div class="note-box">Aktivasi scheduler belum terverifikasi. Restore dinonaktifkan.</div>
        </div>

        <!-- Kartu 4: keamanan backup -->
        <div class="side-card">
          <div class="side-card-head">
            <div class="side-card-head-left">
              <span class="side-card-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
              </span>
              <h3 class="side-card-title">Keamanan Backup</h3>
            </div>
          </div>

          <ul class="secure-list"><li>Akses API dibatasi untuk admin.</li><li>Enkripsi, penyimpanan sekunder dan recoverability belum terverifikasi.</li><li>Backup manual tidak menghapus arsip lama.</li></ul>
        </div>

      </div>
    </section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module" src="<?= base_url('assets/js/pages/admin-backup.js') ?>"></script>
<?= $this->endSection() ?>
