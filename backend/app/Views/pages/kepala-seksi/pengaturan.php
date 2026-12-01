<?= $this->extend('layouts/kepala-seksi') ?>

<?= $this->section('title') ?>
Pengaturan - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/ks-pengaturan.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- ===== 1. BREADCRUMB + HEADER ===== -->
    <nav class="st-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= base_url('kepala-seksi/dashboard') ?>">Dashboard</a>
      <span aria-hidden="true">&gt;</span>
      <span class="st-breadcrumb-current">Pengaturan</span>
    </nav>

    <section class="st-head">
      <div>
        <h1 class="st-title">Pengaturan</h1>
        <p class="st-desc">Kelola profil, keamanan akun, dan notifikasi untuk aktivitas seksi Anda.</p>
      </div>
    </section>

    <!-- ===== 2. TABS ===== -->
    <nav class="st-tabs" role="tablist" aria-label="Bagian pengaturan">
      <button type="button" class="st-tab active" id="tab-profil" role="tab" aria-selected="true">Profil akun</button>
      <button type="button" class="st-tab" id="tab-keamanan" role="tab" aria-selected="false">Keamanan akun</button>
    </nav>

    <!-- ===== 3. PANEL: PROFIL AKUN ===== -->
    <section class="st-panel active" id="panel-profil" role="tabpanel">
      <div class="st-card">
        <div class="st-card-head">
          <h2 class="st-card-title">Profil akun</h2>
          <p class="st-card-sub">Informasi pribadi dan identitas pengguna aplikasi.</p>
        </div>

        <div class="st-photo-row">
          <span class="st-avatar" id="st-avatar">?</span>
          <div>
            <p class="st-photo-label">Ubah foto</p>
            <p class="st-photo-hint">JPG, PNG atau WebP. Maksimal 2 MB.</p>
            <label class="st-photo-btn" for="st-photo-input">Pilih Foto</label>
            <input type="file" id="st-photo-input" accept="image/jpeg,image/png,image/webp" hidden />
          </div>
        </div>

        <p id="st-status" role="status">Memuat profil...</p>
        <div class="st-form-grid">
          <div class="st-field">
            <label class="st-label" for="st-nama">Nama lengkap</label>
            <input type="text" id="st-nama" value="" autocomplete="name" />
          </div>
          <div class="st-field">
            <label class="st-label" for="st-username">Nama pengguna</label>
            <input type="text" id="st-username" readonly value="" autocomplete="username" />
          </div>
          <div class="st-field">
            <label class="st-label" for="st-email">Email</label>
            <input type="email" id="st-email" value="" autocomplete="email" />
          </div>
          <div class="st-field">
            <label class="st-label" for="st-telepon">Nomor telepon</label>
            <input type="tel" id="st-telepon" value="" autocomplete="tel" />
          </div>
          <div class="st-field">
            <label class="st-label" for="st-peran">Peran</label>
            <input type="text" id="st-peran" value="" disabled />
          </div>
          <div class="st-field">
            <label class="st-label" for="st-unit">Unit kerja</label>
            <input type="text" id="st-unit" value="" disabled />
          </div>
        </div>

        <p class="st-note">
          <svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          Perubahan peran dan unit kerja dikelola oleh administrator.
        </p>
      </div>
    </section>

    <!-- ===== 4. PANEL: KEAMANAN AKUN ===== -->
    <section class="st-panel" id="panel-keamanan" role="tabpanel" hidden>
      <div class="st-card">
        <div class="st-card-head">
          <h2 class="st-card-title">Keamanan akun</h2>
          <p class="st-card-sub">Perbarui kata sandi untuk melindungi akun Anda.</p>
        </div>

        <div class="st-field">
          <label class="st-label" for="st-pw-lama">Kata sandi saat ini</label>
          <input type="password" id="st-pw-lama" placeholder="Masukkan kata sandi saat ini" autocomplete="current-password" />
        </div>
        <div class="st-field">
          <label class="st-label" for="st-pw-baru">Kata sandi baru</label>
          <input type="password" id="st-pw-baru" placeholder="Masukkan kata sandi baru" autocomplete="new-password" />
        </div>
        <div class="st-field">
          <label class="st-label" for="st-pw-konfirmasi">Konfirmasi kata sandi baru</label>
          <input type="password" id="st-pw-konfirmasi" placeholder="Ulangi kata sandi baru" autocomplete="new-password" />
          <p class="st-hint">Gunakan 8–72 byte. Setelah perubahan, login ulang diperlukan.</p>
          <p class="st-error" id="st-pw-error" hidden></p>
        </div>

        <button type="button" class="st-btn st-btn--primary st-btn--block" id="st-btn-pw">
          <svg width="15" height="15" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          Ubah kata sandi
        </button>
      </div>
    </section>

    <!-- ===== 5. PREFERENSI NOTIFIKASI ===== -->
    <section class="st-card st-notif">
      <div class="st-card-head">
        <h2 class="st-card-title">Preferensi notifikasi</h2>
        <p class="st-card-sub">Pilih pemberitahuan yang ingin Anda terima melalui aplikasi dan email.</p>
      </div>

      <div class="st-table-scroll">
        <table class="st-notif-table">
          <thead>
            <tr>
              <th>Jenis Pemberitahuan</th>
              <th class="st-col-toggle">Aplikasi</th>
              <th class="st-col-toggle">Email</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>
                <p class="st-notif-name">Surat dan disposisi</p>
                <p class="st-notif-desc">Surat masuk baru serta disposisi yang ditujukan kepada Anda.</p>
              </td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="surat-aplikasi" /><span class="st-slider"></span></label></td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="surat-email" /><span class="st-slider"></span></label></td>
            </tr>
            <tr>
              <td>
                <p class="st-notif-name">Persetujuan dan review</p>
                <p class="st-notif-desc">Surat dan laporan yang membutuhkan persetujuan atau review Anda.</p>
              </td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="persetujuan-aplikasi" /><span class="st-slider"></span></label></td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="persetujuan-email" /><span class="st-slider"></span></label></td>
            </tr>
            <tr>
              <td>
                <p class="st-notif-name">Tugas seksi dan tenggat waktu</p>
                <p class="st-notif-desc">Penugasan, pembaruan progres, dan pengingat batas waktu tugas.</p>
              </td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="tugas-aplikasi" /><span class="st-slider"></span></label></td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="tugas-email" /><span class="st-slider"></span></label></td>
            </tr>
            <tr>
              <td>
                <p class="st-notif-name">Jadwal kegiatan</p>
                <p class="st-notif-desc">Undangan, perubahan jadwal, dan pengingat kegiatan seksi.</p>
              </td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="jadwal-aplikasi" /><span class="st-slider"></span></label></td>
              <td class="st-col-toggle"><label class="st-switch"><input type="checkbox" disabled data-pref="jadwal-email" /><span class="st-slider"></span></label></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="st-notif-foot">
        <p class="st-note">
          <svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          Preferensi notifikasi belum didukung backend. Tombol Simpan hanya menyimpan profil.
        </p>
        <div class="st-notif-actions">
          <button type="button" class="st-btn st-btn--outline" id="st-btn-batal">Batal</button>
          <button type="button" class="st-btn st-btn--primary" id="st-btn-simpan">Simpan perubahan</button>
        </div>
      </div>
    </section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>

<script type="module" src="<?= base_url('assets/js/pages/ks-pengaturan.js') ?>"></script>
<?= $this->endSection() ?>
