<?= $this->extend('layouts/kepala-seksi') ?>

<?= $this->section('title') ?>
Profil Saya - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/ks-profil.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- ===== 1. HEADER ===== -->
    <nav class="pf-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= base_url('kepala-seksi/dashboard') ?>">Dashboard</a>
      <span aria-hidden="true">&gt;</span>
      <span class="pf-breadcrumb-current">Profil</span>
    </nav>

    <section class="pf-head">
      <div>
        <h1 class="pf-title">Profil Saya</h1>
        <p class="pf-desc">Informasi akun dan profil pengguna resmi aparatur sipil negara.</p>
      </div>
    </section>

    <!-- ===== 2. CARD PROFIL ATAS ===== -->
    <section class="pf-top-card">
      <div class="pf-top-left">
        <span class="pf-avatar">
          <span id="pf-avatar-text">?</span>
          <span class="pf-avatar-check" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
          </span>
        </span>
        <div>
          <div class="pf-name-row">
            <h2 class="pf-name" id="pf-name">Memuat profil...</h2>
            <span class="pf-status-badge"><span class="dot"></span>Aktif</span>
          </div>
          <p class="pf-role">Kepala Seksi</p>
          <p class="pf-meta">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2"></rect><line x1="9" y1="22" x2="9" y2="18"></line><line x1="15" y1="22" x2="15" y2="18"></line><line x1="9" y1="6" x2="9" y2="10"></line><line x1="15" y1="6" x2="15" y2="10"></line></svg>
            Seksi Konservasi Sumber Daya Alam Jawa Tengah
          </p>
        </div>
      </div>
      <div class="pf-top-actions">
        <button type="button" class="pf-btn pf-btn--primary" id="btn-edit">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.828 2.828 0 0 1 3 3L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
          <span id="btn-edit-label">Edit Profil</span>
        </button>
        <button type="button" class="pf-btn pf-btn--outline" id="btn-cancel" hidden>Batal</button>
      </div>
    </section>

    <!-- ===== 3. CARD INFORMASI PROFIL ===== -->
    <section class="pf-card">
      <div class="pf-card-head">
        <div class="pf-card-head-left">
          <span class="pf-card-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"></rect><circle cx="8.5" cy="10.5" r="2.5"></circle><line x1="14" y1="9" x2="19" y2="9"></line><line x1="14" y1="13" x2="19" y2="13"></line></svg>
          </span>
          <h2 class="pf-card-title">Informasi Profil</h2>
        </div>
        <span class="pf-verified-badge">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
          ID Akun Terverifikasi
        </span>
      </div>

      <div class="pf-grid">
        <!-- KIRI -->
        <div>
          <div class="pf-field">
            <div class="pf-label-row">
              <label class="pf-label" for="pf-nama">Nama Lengkap</label>
            </div>
            <div class="pf-input-wrap">
              <input type="text" id="pf-nama" data-editable readonly />
              <span class="pf-input-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span>
            </div>
            <p class="pf-error" id="pf-nama-error" hidden>Wajib diisi</p>
          </div>

          <div class="pf-field">
            <div class="pf-label-row">
              <label class="pf-label" for="pf-jabatan">Jabatan Struktural</label>
              <span class="pf-locked-badge">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Terkunci
              </span>
            </div>
            <div class="pf-input-wrap">
              <input type="text" id="pf-jabatan" data-locked readonly />
              <span class="pf-input-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></span>
            </div>
          </div>

          <div class="pf-field">
            <div class="pf-label-row">
              <label class="pf-label" for="pf-email">Email Kedinasan</label>
            </div>
            <div class="pf-input-wrap">
              <input type="email" id="pf-email" data-editable readonly />
              <span class="pf-input-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg></span>
            </div>
            <p class="pf-error" id="pf-email-error" hidden></p>
          </div>
        </div>

        <!-- KANAN -->
        <div>
          <div class="pf-field">
            <div class="pf-label-row">
              <label class="pf-label" for="pf-nip">Nomor Induk Pegawai (NIP)</label>
              <span class="pf-locked-badge">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Terkunci
              </span>
            </div>
            <div class="pf-input-wrap">
              <input type="text" id="pf-nip" data-locked readonly />
              <span class="pf-input-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span>
            </div>
          </div>

          <div class="pf-field">
            <div class="pf-label-row">
              <label class="pf-label" for="pf-unit">Unit Kerja Kedinasan</label>
              <span class="pf-locked-badge">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Terkunci
              </span>
            </div>
            <div class="pf-input-wrap">
              <input type="text" id="pf-unit" data-locked readonly />
              <span class="pf-input-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"></rect><line x1="9" y1="22" x2="9" y2="18"></line><line x1="15" y1="22" x2="15" y2="18"></line><line x1="9" y1="6" x2="9" y2="10"></line><line x1="15" y1="6" x2="15" y2="10"></line></svg></span>
            </div>
          </div>

          <div class="pf-field">
            <div class="pf-label-row">
              <label class="pf-label" for="pf-telepon">Nomor Telepon / WhatsApp</label>
            </div>
            <div class="pf-input-wrap">
              <input type="tel" id="pf-telepon" data-editable readonly />
              <span class="pf-input-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== 4. CARD KEAMANAN AKUN ===== -->
    <section class="pf-card">
      <div class="pf-card-head">
        <div class="pf-card-head-left">
          <span class="pf-card-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
          </span>
          <h2 class="pf-card-title">Keamanan Akun</h2>
        </div>
      </div>

      <div class="pf-password-box">
        <div>
          <p class="pf-password-title">Kata Sandi Akun <span class="pf-password-dots">&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;</span></p>
          <p class="pf-password-meta">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            Waktu perubahan terakhir belum tersedia
          </p>
        </div>
        <button type="button" class="pf-btn pf-btn--outline pf-btn--blue" id="btn-password">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path></svg>
          Ubah Password
        </button>
      </div>
    </section>

    <!-- ===== 5. CARD KELUAR SESI ===== -->
    <section class="pf-card pf-logout-card">
      <div class="pf-logout-left">
        <span class="pf-logout-icon" aria-hidden="true">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
        </span>
        <div>
          <p class="pf-logout-title">Keluar dari Sesi Sistem</p>
          <p class="pf-logout-desc">Akhiri sesi login akun Anda secara aman pada perangkat komputer ini.</p>
        </div>
      </div>
      <button type="button" class="pf-btn pf-btn--danger" id="btn-logout">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path><line x1="12" y1="2" x2="12" y2="12"></line></svg>
        Keluar
      </button>
    </section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module" src="<?= base_url('assets/js/pages/profil.js') ?>"></script>
<?= $this->endSection() ?>
