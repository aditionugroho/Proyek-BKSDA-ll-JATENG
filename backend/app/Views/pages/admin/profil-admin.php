<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>
Profil Admin - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/admin-profil.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- ===== 1. HEADER ===== -->
    <section class="page-head">
      <div class="page-head-text">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= base_url('admin/dashboard') ?>" class="breadcrumb-link">Dashboard</a>
          <span class="breadcrumb-sep" aria-hidden="true">&gt;</span>
          <span class="breadcrumb-current">Profil Admin</span>
        </nav>
        <h1 class="page-title">Profil Admin</h1>
        <p class="page-desc">Kelola informasi akun dan keamanan Administrator sistem e-Office BKSDA Jawa Tengah.</p>
      </div>
      <a href="<?= base_url('admin/edit-profil-admin') ?>" class="btn btn--primary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
        Edit Profil
      </a>
    </section>

    <!-- ===== 2. HERO CARD PROFIL (render via JS) ===== -->
    <section id="profil-hero" class="hero-card" aria-label="Ringkasan profil"></section>

    <!-- ===== 3. GRID UTAMA ===== -->
    <section class="profil-columns">

      <!-- ===== KOLOM KIRI ===== -->
      <div class="column-left">

        <!-- Card 1: informasi akun -->
        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <span class="panel-icon panel-icon--blue">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"></rect><circle cx="8.5" cy="10.5" r="2.5"></circle><line x1="14" y1="9" x2="19" y2="9"></line><line x1="14" y1="13" x2="19" y2="13"></line></svg>
              </span>
              <div>
                <h2 class="panel-title">Informasi Akun</h2>
                <p class="panel-sub">Rincian identitas dinas administrator yang terdaftar.</p>
              </div>
            </div>
            <span class="readonly-badge">Read-Only</span>
          </div>

          <div class="info-grid" id="info-grid"></div>

          <div class="info-foot">
            <div>
              <p class="foot-label">Terakhir Diperbarui</p>
              <p class="foot-value" id="info-updated">Belum tersedia</p>
            </div>
            <p class="foot-verified">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
              Informasi profil dari API
            </p>
          </div>
        </div>

        <!-- Card 2: hak akses -->
        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <span class="panel-icon panel-icon--green">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
              </span>
              <div>
                <h2 class="panel-title">Hak Akses Administrator</h2>
                <p class="panel-sub">Informasi hak akses berdasarkan role akun.</p>
              </div>
            </div>
            <span class="fullaccess-badge">Role Admin</span>
          </div>

          <div class="akses-grid" id="akses-grid"></div>

          <p class="akses-foot">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            Hak akses ditentukan secara otomatis berdasarkan role Administrator kedinasan.
          </p>
        </div>

        <!-- Card 3: aktivitas terbaru -->
        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <span class="panel-icon panel-icon--orange">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
              </span>
              <div>
                <h2 class="panel-title">Aktivitas Admin Terbaru</h2>
                <p class="panel-sub">Log rekam jejak aktivitas operasional akun administrator.</p>
              </div>
            </div>
            <span>Riwayat lengkap belum tersedia.</span>
          </div>

          <div class="aktivitas-list" id="aktivitas-list"></div>

          <span>Riwayat lengkap belum tersedia.</span>
        </div>
      </div>

      <!-- ===== KOLOM KANAN ===== -->
      <div class="column-right">

        <!-- Card: informasi login -->
        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <span class="panel-icon panel-icon--blue">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
              </span>
              <div>
                <h2 class="panel-title">Informasi Login</h2>
                <p class="panel-sub">Sesi dan perangkat akses aktif.</p>
              </div>
            </div>
          </div>

          <div class="kv-list" id="login-list"></div>

          <div class="note-box">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            Informasi sesi terperinci belum tersedia.
          </div>
        </div>

        <!-- Card: keamanan akun -->
        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <span class="panel-icon panel-icon--blue">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
              </span>
              <div>
                <h2 class="panel-title">Keamanan Akun</h2>
                <p class="panel-sub">Kredensial dan proteksi akun dinas.</p>
              </div>
            </div>
          </div>

          <div class="security-box">
            <div>
              <p class="security-title">Status Password</p>
              <p class="security-sub">Tanggal perubahan password belum tersedia.</p>
            </div>
            <span class="badge">Belum diverifikasi</span>
          </div>

          <button type="button" class="btn btn--muted" id="adm08-password-open">Ubah Password</button>

<dialog id="adm08-password-dialog" style="width:min(420px,90vw);border:1px solid #dbe2ea;border-radius:14px;padding:24px">
  <form id="adm08-password-form" style="display:grid;gap:14px">
    <h2>Ubah Password</h2>
    <p>Setelah berhasil, Anda harus login kembali.</p>

    <label>Password lama
      <input name="oldPassword" type="password"
        autocomplete="current-password" required
        style="display:block;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px">
    </label>

    <label>Password baru
      <input name="newPassword" type="password"
        autocomplete="new-password" required
        style="display:block;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px">
    </label>

    <label>Konfirmasi password baru
      <input name="confirmPassword" type="password"
        autocomplete="new-password" required
        style="display:block;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px">
    </label>

    <small>Gunakan password baru sepanjang 8-72 byte.</small>
    <p id="adm08-password-message" role="status" aria-live="polite"></p>

    <div style="display:flex;justify-content:flex-end;gap:8px">
      <button type="button" class="btn btn--muted" id="adm08-password-cancel">Batal</button>
      <button type="submit" class="btn" id="adm08-password-submit">Simpan Password</button>
    </div>
  </form>
</dialog>
          <button type="button" class="btn btn--muted" disabled>Pengaturan Keamanan — Belum tersedia</button>
        </div>

        <!-- Card: status akun -->
        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <span class="panel-icon panel-icon--green">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
              </span>
              <div>
                <h2 class="panel-title">Status Akun</h2>
                <p class="panel-sub">Kondisi verifikasi dan operasional.</p>
              </div>
            </div>
          </div>

          <p class="status-verified">
            <span class="status-dot"></span>
            Lihat status pada ringkasan profil
          </p>
          <p class="status-text">Hak akses ditentukan oleh otorisasi backend.</p>

          <div class="status-foot">
            <span class="foot-label">Verifikasi Terakhir</span>
            <span class="foot-value">Belum tersedia</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== 4. CARD AKSI CEPAT ===== -->
    <section class="quick-card">
      <div class="quick-left">
        <span class="quick-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>
        </span>
        <div>
          <h2 class="quick-title">Aksi Cepat Pengaturan Akun</h2>
          <p class="quick-sub">Navigasi langsung ke modul pengelolaan profil, keamanan, dan log audit.</p>
        </div>
      </div>
      <div class="quick-actions">
        <a href="<?= base_url('admin/edit-profil-admin') ?>" class="btn btn--primary">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
          Edit Profil
        </a>
        <button type="button" class="btn btn--muted" disabled>Keamanan Akun — Belum tersedia</button>
        <button type="button" class="btn btn--muted" disabled>Lihat Aktivitas — Belum tersedia</button>
      </div>
    </section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module" src="<?= base_url('assets/js/pages/admin-profil.js') ?>"></script>
<?= $this->endSection() ?>
