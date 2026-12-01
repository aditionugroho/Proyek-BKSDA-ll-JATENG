<?= $this->extend('layouts/public') ?>

<?= $this->section('title') ?>
Masuk  E-Office SKSDA Wilayah II Pemalang
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<meta name="description" content="Masuk ke portal E-Office SKSDA Wilayah II Pemalang." />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= base_url('assets/css/pages/login.css') ?>" />
<style>
  #session-banner[hidden] {
    display: none !important;
  }
  .remember-row {
    margin: 2px 0 14px;
  }
  .remember-label {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 12px;
    font-weight: 500;
    color: #64748b;
    cursor: pointer;
  }
  .remember-label input {
    width: 15px;
    height: 15px;
    accent-color: #2563eb;
    cursor: pointer;
  }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<main class="login-page">

    <!-- ===== PANEL KIRI : BRANDING ===== -->
    <section class="panel-left">
      <a href="<?= base_url('/') ?>" class="brand">
        <img src="<?= base_url('assets/js/images/logokehutanan.jpeg') ?>" alt="Logo SKSDA" class="brand-logo" />
        <span class="brand-text">
          <span class="brand-name">SKSDA WILAYAH II PEMALANG</span>
          <span class="brand-sub">Seksi Konservasi Sumber Daya Alam</span>
        </span>
      </a>

      <div class="hero">
        <h2 class="hero-title">Portal Resmi<br />E-Office SKSDA</h2>
        <p class="hero-desc">Satu pintu layanan digital untuk pengelolaan surat, disposisi, tugas, dan arsip sekretariat.</p>

        <ul class="hero-list">
          <li>
            <span class="hero-check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
            <span>Manajemen surat masuk &amp; keluar</span>
          </li>
          <li>
            <span class="hero-check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
            <span>Disposisi &amp; penugasan staf</span>
          </li>
          <li>
            <span class="hero-check"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
            <span>Arsip dokumen terpusat &amp; aman</span>
          </li>
        </ul>
      </div>

      <p class="panel-left-copy">&copy; 2026 SKSDA Wilayah II Pemalang. Seluruh hak cipta dilindungi undang-undang.</p>
    </section>

    <!-- ===== PANEL KANAN : KARTU LOGIN ===== -->
    <section class="panel-right">
      <div class="login-card">
        <img src="<?= base_url('assets/js/images/logokehutanan.jpeg') ?>" alt="Logo SKSDA" class="card-logo" />
        <div class="session-banner" id="session-banner" hidden>
          <span><span data-i18n="login.already">Anda sudah masuk sebagai</span> <strong data-banner-role></strong>.</span>
          <a href="#" data-banner-link><span data-i18n="login.continue">Lanjut ke Dashboard</span> &rarr;</a>
        </div>
        <h1 class="login-title" data-i18n="login.title">Selamat Datang Kembali</h1>
        <p class="login-subtitle" data-i18n="login.subtitle">Akses aman ke ruang kerja resmi Anda</p>

        <form class="login-form" id="login-form" novalidate>

          <div class="form-field">
            <label class="form-label" for="user-id" data-i18n="login.userId">ID Pengguna <span class="req">*</span></label>
            <div class="input-wrap">
              <span class="input-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
              <input type="text" id="user-id" name="user-id" placeholder="Masukkan ID resmi Anda" data-i18n-placeholder="login.userId.ph" autocomplete="username" />
            </div>
            <p class="form-error" id="user-id-error" data-i18n="login.error">Wajib diisi</p>
          </div>

          <div class="form-field">
            <label class="form-label" for="password" data-i18n="login.password">Kata Sandi <span class="req">*</span></label>
            <div class="input-wrap">
              <span class="input-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
              <input type="password" id="password" name="password" placeholder="Masukkan kata sandi Anda" data-i18n-placeholder="login.password.ph" autocomplete="current-password" />
              <button type="button" class="pw-toggle" id="toggle-password" aria-label="Tampilkan kata sandi">
                <svg id="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg id="icon-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>
            <p class="form-error" id="password-error" data-i18n="login.error">Wajib diisi</p>
          </div>

          <div class="form-field">
            <label class="form-label" for="role" data-i18n="login.role">Role</label>
            <select id="role" name="role">
              <option value="admin" selected>Admin</option>
              <option value="kepala-seksi">Kepala Seksi</option>
              <option value="pegawai">Staff</option>
            </select>
          </div>

          <div class="remember-row">
  <label class="remember-label" for="remember">
    <input type="checkbox" id="remember" name="remember" />
    <span>Ingat saya di perangkat ini</span>
  </label>
</div>
          <button type="submit" class="submit-btn" id="login-btn">
            <span id="login-btn-text" data-i18n="login.submit">Masuk ke Portal</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </button>

          <p class="form-alert" id="login-alert" hidden><svg width="15" height="15" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><span data-i18n="login.pending">Akun Anda sedang menunggu verifikasi Admin.</span></p>

        </form>

        <p class="help-text" style="margin-top:12px"><a href="<?= base_url('lupa-password') ?>" class="help-link" data-i18n="login.forgot">Lupa kata sandi?</a></p>
        <p class="help-text" style="margin-top:14px">Belum punya akun? <a href="<?= base_url('registrasi') ?>" class="help-link">Daftar akun baru</a></p>
        <p class="help-text" style="margin-top:10px"><span data-i18n="login.help">Butuh bantuan teknis?</span> <a href="#" class="help-link" data-i18n="login.helpLink">Hubungi Dukungan IT</a></p>
      </div>

      <p class="panel-right-note">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        <span data-i18n="badge.personel">Hanya untuk Personel Resmi</span>
      </p>
    </section>

  </main>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/api.js') ?>"></script>

<script>
    const ROLE_LABEL = { admin: "Admin", "kepala-seksi": "Kepala Seksi", kepala_seksi: "Kepala Seksi", pegawai: "Staff/Pegawai", staf: "Staff/Pegawai" };
    const ROLE_DEST = {
      admin: "<?= base_url('admin/dashboard') ?>",
      "kepala-seksi": "<?= base_url('kepala-seksi/dashboard') ?>",
      kepala_seksi: "<?= base_url('kepala-seksi/dashboard') ?>",
      pegawai: "<?= base_url('pegawai/dashboard') ?>",
      staf: "<?= base_url('pegawai/dashboard') ?>"
    };

    function t(key, fallback) {
      try {
        const d = I18N[getLang()];
        return d && d[key] !== undefined ? d[key] : fallback;
      } catch (e) { return fallback; }
    }

    // Banner bila sudah ada sesi login
    (function() {
      let s = null;
      try { s = JSON.parse(sessionStorage.getItem("eoffice_session") || localStorage.getItem("eoffice_session") || "null"); } catch (e) {}
      const hasToken = Boolean(sessionStorage.getItem("eoffice_token") || localStorage.getItem("eoffice_token"));
      if (s && s.role && (!EOfficeAPI.config.LIVE || hasToken)) {
        const b = document.getElementById("session-banner");
        b.hidden = false;
        b.querySelector("[data-banner-role]").textContent = ROLE_LABEL[s.role] || s.role;
        b.querySelector("[data-banner-link]").href = ROLE_DEST[s.role] || ROLE_DEST.admin;
      }
    })();

    // Role from URL
    const rp = new URLSearchParams(location.search).get("role");
    if (rp) document.getElementById("role").value = rp;

    // Alert helper
    const alertBox = document.getElementById("login-alert");
    function showAlert(type, key, fallback) {
      const span = alertBox.querySelector("span");
      span.setAttribute("data-i18n", key);
      span.textContent = t(key, fallback);
      alertBox.classList.toggle("danger", type === "danger");
      alertBox.hidden = false;
    }
    function hideAlert() {
      alertBox.hidden = true;
      alertBox.classList.remove("show", "danger");
    }

    // Validation + submit
    document.getElementById("login-form").addEventListener("submit", function(e) {
      e.preventDefault();
      const uid = document.getElementById("user-id");
      const pw = document.getElementById("password");
      let ok = true;

      if (!uid.value.trim()) { uid.classList.add("input-error"); document.getElementById("user-id-error").classList.add("show"); ok = false; }
      else { uid.classList.remove("input-error"); document.getElementById("user-id-error").classList.remove("show"); }

      if (!pw.value) { pw.classList.add("input-error"); document.getElementById("password-error").classList.add("show"); ok = false; }
      else { pw.classList.remove("input-error"); document.getElementById("password-error").classList.remove("show"); }

      if (!ok) return;

      const resetBtn = function() {
        document.getElementById("login-btn").disabled = false;
        document.getElementById("login-btn-text").textContent = "Masuk ke Portal";
      };

      document.getElementById("login-btn").disabled = true;
      document.getElementById("login-btn-text").textContent = "Memproses...";

      // Login lewat lapisan API (mock selama backend belum siap,
      // otomatis pindah ke Laravel saat API_CONFIG.LIVE = true)
      EOfficeAPI.login(uid.value.trim(), pw.value)
        .then(function (res) {
          if (res.status === "rejected") {
            showAlert("danger", "login.rejected", "Pendaftaran akun Anda ditolak Admin.");
            alertBox.classList.add("show");
            resetBtn();
            return;
          }
          if (res.status === "pending") {
            showAlert("warn", "login.pending", "Akun Anda sedang menunggu verifikasi Admin.");
            alertBox.classList.add("show");
            resetBtn();
            return;
          }
          if (res.status === "invalid") {
            showAlert("danger", "login.wrongPw", "ID pengguna atau kata sandi salah.");
            alertBox.classList.add("show");
            pw.classList.add("input-error");
            resetBtn();
            return;
          }
          hideAlert();

          // Mode LIVE:
// Role harus berasal dari backend.
// Pengguna tidak boleh menentukan role sendiri.

const role = res.user && res.user.role;

if (
  EOfficeAPI.config.LIVE &&
  !ROLE_DEST[role]
) {
  showAlert(
    "danger",
    "login.errorServer",
    "Role akun tidak dikenali oleh aplikasi."
  );

  alertBox.classList.add("show");
  resetBtn();
  return;
}

const finalRole =
  role ||
  document.getElementById("role").value;

// Data pengguna dari API backend
const session = {
  userId: res.user?.username || uid.value.trim(),

  id: res.user?.id || null,

  name:
    res.user?.name ||
    res.user?.nama ||
    uid.value.trim(),

  resortId: res.user?.resort_id ?? null,

  role: finalRole,

  loginAt: new Date().toISOString()
};

// Bersihkan sesi sebelumnya
sessionStorage.removeItem("eoffice_session");
localStorage.removeItem("eoffice_session");

// Tentukan lokasi penyimpanan sesi
const remember = document.getElementById("remember");

const targetStorage =
  remember && remember.checked
    ? localStorage
    : sessionStorage;

// Simpan sesi pengguna
targetStorage.setItem(
  "eoffice_session",
  JSON.stringify(session)
);

// Sesuaikan token dengan pilihan Remember Me
if (EOfficeAPI.config.LIVE && res.token) {
  EOfficeAPI.setToken(
    res.token,
    Boolean(remember && remember.checked)
  );
}

// Masuk ke dashboard sesuai role
location.href = ROLE_DEST[finalRole];
        })
        .catch(function (err) {
          let message = "Tidak dapat menghubungi server. Coba beberapa saat lagi.";

          if (err && err.status === 429) {
            message = "Terlalu banyak percobaan login. Tunggu 15 menit sebelum mencoba kembali.";
          } else if (err && err.status === 403) {
            message = err.message || "Akun tidak memiliki izin untuk masuk.";
          } else if (err && err.status >= 500) {
            message = "Server mengalami gangguan. Coba kembali nanti.";
          } else if (err && err.message) {
            message = err.message;
          }

          showAlert("danger", "login.errorServer", message);
          alertBox.querySelector("span").textContent = message;
          alertBox.classList.add("show");
          resetBtn();
        });
    });

    // Toggle lihat sandi
    document.getElementById("toggle-password").addEventListener("click", function() {
      const pw = document.getElementById("password");
      const isHidden = pw.type === "password";
      pw.type = isHidden ? "text" : "password";
      document.getElementById("icon-eye").style.display = isHidden ? "none" : "block";
      document.getElementById("icon-eye-off").style.display = isHidden ? "block" : "none";
    });

    // Clear error on typing + saran role otomatis (bisa ditimpa manual)
    ["user-id", "password"].forEach(function(id) {
      document.getElementById(id).addEventListener("input", function() {
        this.classList.remove("input-error");
        document.getElementById(id + "-error").classList.remove("show");
        hideAlert();
      });
    });
    document.getElementById("user-id").addEventListener("change", function() {
      const v = this.value.trim().toLowerCase();
      if (!v) return;
      try {
        const regs = JSON.parse(localStorage.getItem("eoffice_registrations") || "[]");
        const m = regs.find(function(r) {
          return r.status === "aktif" &&
            (String(r.idAtauEmail).toLowerCase() === v || String(r.nama).toLowerCase() === v);
        });
        if (m && m.role) document.getElementById("role").value = m.role;
      } catch (e) {}
    });
  </script>

<script src="<?= base_url('assets/js/components/i18n.js') ?>"></script>
<?= $this->endSection() ?>
