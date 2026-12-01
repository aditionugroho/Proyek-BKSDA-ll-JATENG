/* ============================================
   PROFIL ADMIN (READ-ONLY) — E-Office SKSDA
   Data dibaca dari API profil

   ============================================ */

/* Profil Admin dari API pengguna yang sedang login. */
let PROFILE = null;
let AKSES = [];
let AKTIVITAS = [];
let LOGIN_INFO = [];

function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function emptyProfile() {
  return {
    nama: "Belum tersedia",
    jabatan: "Belum tersedia",
    statusPill: "Tidak tersedia",
    roleOtoritas: "Belum tersedia",
    terakhirLogin: "Belum tersedia",
    terakhirDiperbarui: "Belum tersedia",
    meta: [],
    info: [],
    akses: [],
    aktivitas: [],
    loginInfo: []
  };
}

async function loadProfil() {
  if (!window.EOfficeAPI?.config?.LIVE) {
    throw new Error("Profil Admin memerlukan API aktif.");
  }

  const response = await EOfficeAPI.getAdminProfil();

  if (
    response?.status !== true ||
    !response.data ||
    typeof response.data !== "object" ||
    Array.isArray(response.data)
  ) {
    throw new Error(
      response?.message || "Format respons profil tidak valid."
    );
  }

  const p = response.data;

  if (p.role !== "admin") {
    throw new Error("Akun ini tidak memiliki role Administrator.");
  }

  const display = (value) =>
    escapeHtml(value == null || value === "" ? "Belum tersedia" : value);

  const meta = [];

  if (p.email) {
    meta.push({ icon: "mail", text: display(p.email) });
  }

  if (p.telepon) {
    meta.push({ icon: "phone", text: display(p.telepon) });
  }

  return {
    nama: display(p.nama),
    avatarAvailable: p.avatar_available === true,
    jabatan: display(p.jabatan),
    statusPill: Number(p.status) === 1 ? "Aktif" : "Nonaktif",
    roleOtoritas: "Administrator",
    terakhirLogin: display(p.last_login),
    terakhirDiperbarui: display(p.updated_at),
    meta,
    info: [
      { label: "ID Pengguna", value: display(p.id), mono: true },
      { label: "Username", value: display(p.username) },
      { label: "Nama", value: display(p.nama) },
      { label: "Jabatan", value: display(p.jabatan) },
      { label: "Email", value: display(p.email) },
      { label: "Nomor WhatsApp", value: display(p.telepon) },
      { label: "Status Akun", value: Number(p.status) === 1 ? "Aktif" : "Nonaktif" }
    ],
    akses: ["Role terautentikasi: Administrator (rincian izin belum tersedia)"],
    aktivitas: p.admin_details_available === true && Array.isArray(p.recent_activities)
      ? p.recent_activities.slice(0, 10).map(a => ({
          icon: "checkCircle", tone: "blue",
          title: display(a.aktivitas), time: display(a.created_at),
          detail: display(a.modul), badge: { tone: "blue", text: "Tercatat" }
        })) : [],
    loginInfo: p.admin_details_available === true && Array.isArray(p.recent_logins)
      ? p.recent_logins.slice(0, 5).flatMap((row, i) => [
          { label: "Login #" + (i + 1), value: display(row.login_at) },
          { label: "Logout #" + (i + 1), value: row.logout_at ? display(row.logout_at) : "Belum tercatat" }
        ]) : []
  };
}

/* ===== IKON SVG INLINE ===== */
const ICONS = {
  shield: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>',
  check: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
  checkCircle: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
  building: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"></rect><line x1="9" y1="22" x2="9" y2="18"></line><line x1="15" y1="22" x2="15" y2="18"></line><line x1="9" y1="6" x2="9" y2="10"></line><line x1="15" y1="6" x2="15" y2="10"></line></svg>',
  mail: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>',
  phone: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>',
  logIn: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>',
  export: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>',
  database: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>',
  user: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>',
  laptop: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>'
};

/* ===== RENDER: hero profil ===== */
function renderHero() {
  const meta = PROFILE.meta.map(
    (m, i) => `
      ${i > 0 ? '<span class="hero-meta-sep" aria-hidden="true"></span>' : ""}
      <span class="hero-meta-item">${ICONS[m.icon]}${m.text}</span>`
  ).join("");

  document.getElementById("profil-hero").innerHTML = `
    <div class="hero-left">
      <span class="hero-avatar" id="admin-profile-avatar">
        ${ICONS.shield}
        <span class="hero-avatar-check" aria-hidden="true">${ICONS.check}</span>
      </span>
      <div>
        <div class="hero-name-row">
          <h1 class="hero-name">${PROFILE.nama}</h1>
          <span class="active-pill"><span class="dot"></span>${PROFILE.statusPill}</span>
        </div>
        <p class="hero-role">${PROFILE.jabatan}</p>
        <div class="hero-meta">${meta}</div>
      </div>
    </div>
    <div class="hero-right">
      <div class="hero-box">
        <p class="hero-box-label">ROLE OTORITAS</p>
        <p class="hero-box-value">${PROFILE.roleOtoritas}</p>
      </div>
      <div class="hero-box">
        <p class="hero-box-label">TERAKHIR LOGIN</p>
        <p class="hero-box-value hero-box-value--dark">${PROFILE.terakhirLogin}</p>
      </div>
    </div>`;
}

async function applyAdminProfileAvatar() {
  const host = document.getElementById("admin-profile-avatar");
  if (!host || !PROFILE?.avatarAvailable ||
      typeof EOfficeAPI.getAvatar !== "function") return;

  try {
    const blob = await EOfficeAPI.getAvatar();
    const url = URL.createObjectURL(blob);
    const image = document.createElement("img");
    image.src = url;
    image.alt = "Foto profil Administrator";
    image.className = "hero-profile-image";
    image.addEventListener("error", () => URL.revokeObjectURL(url), { once: true });
    host.prepend(image);
    host.querySelector("svg")?.remove();
    window.addEventListener("pagehide", () => URL.revokeObjectURL(url), { once: true });
  } catch {
    // Ikon fallback tetap tampil jika foto tidak dapat dimuat.
  }
}

/* ===== RENDER: grid informasi akun ===== */
function renderInfo() {
  document.getElementById("info-grid").innerHTML = PROFILE.info
    .map((item) => {
      const toneClass = item.tone === "blue" ? " info-value--blue" : item.tone === "green" ? " info-value--green" : "";
      const monoClass = item.mono ? " mono" : "";
      const dot = item.dot ? '<span class="dot"></span>' : "";
      return `
        <div class="info-item">
          <p class="info-label">${item.label}</p>
          <p class="info-value${toneClass}${monoClass}">${dot}${item.value}</p>
        </div>`;
    })
    .join("");

  document.getElementById("info-updated").textContent = PROFILE.terakhirDiperbarui;
}

/* ===== RENDER: grid hak akses ===== */
function renderAkses() {
  if (!AKSES.length) {
    document.getElementById("akses-grid").textContent =
      "Data rincian hak akses belum tersedia.";
    return;
  }
  document.getElementById("akses-grid").innerHTML = AKSES.map(
    (a) => `
      <div class="akses-item">
        ${ICONS.checkCircle}
        <span>${a}</span>
      </div>`
  ).join("");
}

/* ===== RENDER: list aktivitas ===== */
function renderAktivitas() {
  if (!AKTIVITAS.length) {
    document.getElementById("aktivitas-list").textContent =
      "Riwayat aktivitas belum tersedia.";
    return;
  }
  document.getElementById("aktivitas-list").innerHTML = AKTIVITAS.map(
    (a) => `
      <div class="aktivitas-item">
        <span class="aktivitas-icon aktivitas-icon--${a.tone}">${ICONS[a.icon]}</span>
        <div class="aktivitas-body">
          <div class="aktivitas-top">
            <p class="aktivitas-title">${a.title}</p>
            <span class="aktivitas-meta">
              <span class="aktivitas-time">${a.time}</span>
              <span class="badge badge--${a.badge.tone}">${a.badge.text}</span>
            </span>
          </div>
          <p class="aktivitas-detail">${a.detail}</p>
        </div>
      </div>`
  ).join("");
}

/* ===== RENDER: informasi login ===== */
function renderLogin() {
  if (!LOGIN_INFO.length) {
    document.getElementById("login-list").textContent =
      "Informasi login belum tersedia.";
    return;
  }
  document.getElementById("login-list").innerHTML = LOGIN_INFO.map((row) => {
    let value;
    if (row.badge) {
      value = `<span class="badge badge--${row.badge.tone}">${row.badge.text}</span>`;
    } else {
      const icon = row.icon ? ICONS[row.icon] : "";
      const dot = row.dot ? '<span class="kv-dot"></span>' : "";
      const cls = row.bold ? "kv-value kv-value--bold" : row.green ? "kv-value kv-value--green" : "kv-value";
      value = `<span class="${cls}">${dot}${icon}${row.value}</span>`;
    }
    return `
      <div class="kv-row">
        <span class="kv-label">${row.label}</span>
        ${value}
      </div>`;
  }).join("");
}

/* ===== Inisialisasi Profil Admin ===== */
async function init() {
  try {
    PROFILE = await loadProfil();
  } catch (error) {
    console.error("Gagal memuat Profil Admin.");
    PROFILE = emptyProfile();
  }

  AKSES = PROFILE.akses || [];
  AKTIVITAS = PROFILE.aktivitas || [];
  LOGIN_INFO = PROFILE.loginInfo || [];

  renderHero();
  renderInfo();
  renderAkses();
  renderAktivitas();
  renderLogin();
  void applyAdminProfileAvatar();
}

init();


/* ADM08-B: Administrator password change */
(() => {
  const open = document.getElementById("adm08-password-open");
  const dialog = document.getElementById("adm08-password-dialog");
  const form = document.getElementById("adm08-password-form");
  const cancel = document.getElementById("adm08-password-cancel");
  const submit = document.getElementById("adm08-password-submit");
  const message = document.getElementById("adm08-password-message");

  if (!open || !dialog || !form || !cancel || !submit || !message) return;

  let busy = false;
  let changed = false;

  const notify = (text, success = false) => {
    message.textContent = text;
    message.style.color = success ? "#15803d" : "#b91c1c";
  };

  open.addEventListener("click", () => {
    if (busy || changed) return;
    form.reset();
    message.textContent = "";
    dialog.showModal();
  });

  cancel.addEventListener("click", () => {
    if (!busy) dialog.close();
  });

  dialog.addEventListener("cancel", (event) => {
    if (busy) event.preventDefault();
  });

  dialog.addEventListener("close", () => {
    form.reset();
    message.textContent = "";
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (busy || changed) return;

    const oldPassword = form.elements.oldPassword.value;
    const newPassword = form.elements.newPassword.value;
    const confirmation = form.elements.confirmPassword.value;
    const length = new TextEncoder().encode(newPassword).length;

    if (!oldPassword || length < 8 || length > 72 ||
        newPassword.includes("\u0000")) {
      notify("Password baru harus 8-72 byte dan valid.");
      return;
    }

    if (newPassword !== confirmation) {
      notify("Konfirmasi password tidak sesuai.");
      return;
    }

    if (oldPassword === newPassword) {
      notify("Password baru harus berbeda.");
      return;
    }

    if (!window.EOfficeAPI?.config?.LIVE ||
        typeof EOfficeAPI.gantiKataSandi !== "function") {
      notify("Layanan perubahan password tidak tersedia.");
      return;
    }

    if (!window.confirm("Ubah password dan akhiri seluruh sesi login?")) return;

    busy = true;
    submit.disabled = true;
    cancel.disabled = true;
    submit.textContent = "Memproses...";
    message.textContent = "";

    try {
      const result = await EOfficeAPI.gantiKataSandi(
        oldPassword, newPassword
      );

      if (result?.status !== true) {
        notify(result?.message || "Password belum berhasil diubah.");
        return;
      }

      changed = true;
      form.reset();

      for (const name of ["sessionStorage", "localStorage"]) {
        try {
          window[name].removeItem("eoffice_token");
          window[name].removeItem("eoffice_session");
        } catch (_) {
          // Backend has already revoked the authentication tokens.
        }
      }

      notify("Password berhasil diubah. Silakan login kembali.", true);
      window.location.replace("/login");

    } catch (_) {
      notify("Perubahan belum terkonfirmasi. Jangan langsung mengulang. Periksa sesi login.");
    } finally {
      busy = false;
      submit.disabled = changed;
      cancel.disabled = changed;
      submit.textContent = "Simpan Password";
    }
  });
})();