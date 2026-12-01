/* ============================================
   EDIT PROFIL ADMIN — E-Office SKSDA
   Validasi, simpan (spinner + toast),
   draf otomatis localStorage, upload foto,
   modal buang perubahan
   ============================================ */

let PROFILE = null;
let sessionContext = null;
let saving = false;
let avatarBusy = false;
let avatarObjectUrl = null;
let previewObjectUrl = null;

function readActiveToken() {
  return sessionStorage.getItem("eoffice_token") ||
    localStorage.getItem("eoffice_token");
}

function getSessionContext() {
  for (const storage of [sessionStorage, localStorage]) {
    const raw = storage.getItem("eoffice_session");
    if (!raw) continue;
    const session = JSON.parse(raw);
    if (session?.role !== "admin") {
      throw new Error("Sesi Administrator tidak valid.");
    }
    const token = readActiveToken();
    if (!token) throw new Error("Token tidak tersedia.");
    return { storage, session, raw, token };
  }
  throw new Error("Sesi tidak tersedia.");
}

function normalizeProfile(response) {
  const p = response?.data;
  if (response?.status !== true ||
      !p || typeof p !== "object" || Array.isArray(p) ||
      p.role !== "admin" || Number(p.status) !== 1 ||
      !Number.isSafeInteger(Number(p.id)) || Number(p.id) <= 0 ||
      typeof p.nama !== "string" ||
      typeof p.username !== "string") {
    throw new Error("Respons profil Administrator tidak valid.");
  }
  return p;
}

function sameSession() {
  try {
    return sessionContext !== null &&
      (sessionStorage.getItem("eoffice_session") ||
       localStorage.getItem("eoffice_session")) ===
        sessionContext.raw &&
      readActiveToken() === sessionContext.token;
  } catch {
    return false;
  }
}

/* ===== Konstanta penyimpanan ===== */
let DRAFT_KEY = null;

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


/* ===== Elemen utama ===== */
const form = document.getElementById("edit-form");
const namaInput = document.getElementById("nama");
const emailInput = document.getElementById("email");
const teleponInput = document.getElementById("telepon");
const saveBtn = document.getElementById("btn-save");
const saveBtnText = document.getElementById("btn-save-text");
const draftBanner = document.getElementById("draft-banner");
const photoAvatar = document.getElementById("photo-avatar");
const photoError = document.getElementById("photo-error");
const fileInput = document.getElementById("file-photo");

/* ===== TOAST ===== */
const toast = document.getElementById("toast");
const toastText = document.getElementById("toast-text");
let toastTimer = null;

function showToast(text) {
  toastText.textContent = text;
  toast.classList.add("is-show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove("is-show"), 3200);
}

/* ===== Nilai awal form (dari mock bersama) ===== */
function fillForm(values) {
  namaInput.value = values.nama ?? "";
  emailInput.value = values.email ?? "";
  teleponInput.value = values.telepon ?? "";
}


function fillLockedFields() {
  const p = PROFILE || {};
  const display = (v) => String(v ?? "Belum tersedia");

  document.getElementById("username").value = display(p.username);
  document.getElementById("jabatan").value = display(p.jabatan);
  document.getElementById("unit").value = display(p.unit);
  document.getElementById("page-id-badge").textContent =
    p.id ? "ID " + p.id : "Belum tersedia";
  document.getElementById("photo-name").textContent = display(p.nama);

  renderAvatar();
}

function renderAvatar() {
  const initials = String(PROFILE?.nama || "")
    .trim().split(/\s+/).filter(Boolean).slice(0, 2)
    .map(part => Array.from(part)[0]).join("").toUpperCase();

  photoAvatar.replaceChildren();
  const src = previewObjectUrl || avatarObjectUrl;
  if (src) {
    const image = document.createElement("img");
    image.src = src;
    image.alt = "Foto profil";
    image.className = "profile-avatar-image";
    photoAvatar.append(image);
  } else {
    photoAvatar.textContent = initials || "—";
  }
}

const photoButton = document.getElementById("btn-photo");
const initialsButton = document.getElementById("link-initials");
const photoFoot = document.querySelector(".photo-foot");

function setAvatarControls(enabled) {
  photoButton.disabled = !enabled || avatarBusy || saving;
  fileInput.disabled = !enabled || avatarBusy || saving;
  initialsButton.disabled = !enabled || avatarBusy || saving ||
    !Boolean(PROFILE?.avatar_available);
}

function setPhotoError(message) {
  photoError.textContent = message || "";
  photoError.hidden = !message;
}

function revokeAvatarUrl(name) {
  if (name === "preview" && previewObjectUrl) {
    URL.revokeObjectURL(previewObjectUrl);
    previewObjectUrl = null;
  }
  if (name === "saved" && avatarObjectUrl) {
    URL.revokeObjectURL(avatarObjectUrl);
    avatarObjectUrl = null;
  }
}

async function refreshSavedAvatar() {
  revokeAvatarUrl("saved");
  if (!PROFILE?.avatar_available) {
    renderAvatar();
    setAvatarControls(Boolean(PROFILE && sameSession()));
    return;
  }

  const blob = await EOfficeAPI.getAvatar();
  if (!sameSession()) throw new Error("Sesi berubah saat memuat foto.");
  avatarObjectUrl = URL.createObjectURL(blob);
  renderAvatar();
  setAvatarControls(true);
}

photoButton.addEventListener("click", () => {
  if (!avatarBusy && PROFILE && sameSession()) fileInput.click();
});

fileInput.addEventListener("change", async () => {
  const file = fileInput.files?.[0];
  fileInput.value = "";
  if (!file || avatarBusy || !PROFILE || !sameSession()) return;

  const allowed = ["image/jpeg", "image/png", "image/webp"];
  if (!allowed.includes(file.type) || file.size < 1 ||
      file.size > 2 * 1024 * 1024) {
    setPhotoError("Pilih JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.");
    return;
  }

  avatarBusy = true;
  setAvatarControls(false);
  setPhotoError("");
  revokeAvatarUrl("preview");
  previewObjectUrl = URL.createObjectURL(file);
  renderAvatar();

  try {
    const response = await EOfficeAPI.uploadAvatar(file);
    const updated = normalizeProfile(response);
    if (String(updated.id) !== String(PROFILE.id) || !sameSession()) {
      throw new Error("Identitas sesi tidak sesuai.");
    }
    PROFILE = updated;
    revokeAvatarUrl("preview");
    await refreshSavedAvatar();
    photoFoot.textContent = "Foto profil tersimpan.";
    showToast("Foto profil berhasil diperbarui.");
  } catch (error) {
    revokeAvatarUrl("preview");
    renderAvatar();
    setPhotoError(error?.message || "Foto profil gagal disimpan.");
  } finally {
    avatarBusy = false;
    setAvatarControls(Boolean(PROFILE && sameSession()));
  }
});

initialsButton.addEventListener("click", async () => {
  if (avatarBusy || !PROFILE || !sameSession() ||
      !PROFILE.avatar_available) return;

  if (!window.confirm("Hapus foto profil dan gunakan inisial default?")) return;

  avatarBusy = true;
  setAvatarControls(false);
  setPhotoError("");

  try {
    const response = await EOfficeAPI.deleteAvatar();
    const updated = normalizeProfile(response);
    if (String(updated.id) !== String(PROFILE.id) || !sameSession()) {
      throw new Error("Identitas sesi tidak sesuai.");
    }
    PROFILE = updated;
    revokeAvatarUrl("saved");
    revokeAvatarUrl("preview");
    renderAvatar();
    photoFoot.textContent = "Avatar menggunakan inisial nama.";
    showToast("Foto profil dihapus.");
  } catch (error) {
    setPhotoError(error?.message || "Foto profil gagal dihapus.");
  } finally {
    avatarBusy = false;
    setAvatarControls(Boolean(PROFILE && sameSession()));
  }
});

window.addEventListener("beforeunload", () => {
  revokeAvatarUrl("saved");
  revokeAvatarUrl("preview");
});

/* ===== VALIDASI ===== */
function setFieldError(input, message) {
  input.closest(".input-wrap").classList.toggle("is-error", Boolean(message));
  const errorEl = document.getElementById(input.id + "-error");
  if (errorEl) {
    errorEl.textContent = message || "Wajib diisi";
    errorEl.hidden = !message;
  }
}

[namaInput, emailInput].forEach((input) => {
  input.addEventListener("input", () => setFieldError(input, ""));
});

function validateForm() {
  let valid = true;

  if (namaInput.value.trim() === "") {
    setFieldError(namaInput, "Wajib diisi");
    valid = false;
  }

  const email = emailInput.value.trim();
  if (email === "") {
    setFieldError(emailInput, "Wajib diisi");
    valid = false;
  } else if (!EMAIL_RE.test(email)) {
    setFieldError(emailInput, "Format email tidak valid");
    valid = false;
  }

  return valid;
}

/* ===== DRAF OTOMATIS (debounce 500ms) ===== */
let draftTimer = null;


function collectValues() {
  return {
    nama: namaInput.value,
    email: emailInput.value,
    telepon: teleponInput.value,
  };
}

function setEditable(enabled) {
  [namaInput, emailInput, teleponInput, saveBtn].forEach(
    element => { element.disabled = !enabled; }
  );
  if (typeof setAvatarControls === "function") {
    setAvatarControls(enabled);
  }
}

function saveDraft() {
  clearTimeout(draftTimer);
  if (!PROFILE || !DRAFT_KEY || saving || !sameSession()) return;

  draftTimer = setTimeout(() => {
    if (!PROFILE || !DRAFT_KEY || saving || !sameSession()) return;
    try {
      localStorage.setItem(DRAFT_KEY, JSON.stringify({
        owner: String(PROFILE.id),
        values: collectValues(),
      }));
    } catch {
      showToast("Draf lokal tidak dapat disimpan.");
    }
  }, 500);
}

[namaInput, emailInput, teleponInput].forEach(input => {
  input.addEventListener("input", saveDraft);
});

function readDraft() {
  if (!PROFILE || !DRAFT_KEY || !sameSession()) return null;

  try {
    const draft = JSON.parse(localStorage.getItem(DRAFT_KEY));
    if (draft?.owner !== String(PROFILE.id)) return null;
    const values = draft.values;

    if (!values || !["nama", "email", "telepon"].every(
      key => typeof values[key] === "string"
    )) return null;

    return values;
  } catch {
    return null;
  }
}

function clearDraft() {
  clearTimeout(draftTimer);
  draftTimer = null;
  try {
    if (DRAFT_KEY && sameSession()) {
      localStorage.removeItem(DRAFT_KEY);
    }
  } catch {
    showToast("Draf lokal tidak dapat dibersihkan.");
  }
  draftBanner.hidden = true;
}

function checkDraft() {
  draftBanner.hidden = !readDraft();
}

document.getElementById("btn-restore").addEventListener("click", () => {
  if (saving || !sameSession()) return;
  const draft = readDraft();
  if (!draft) return;
  fillForm(draft);
  draftBanner.hidden = true;
  showToast("Draf dipulihkan.");
});

document.getElementById("btn-discard").addEventListener("click", () => {
  if (saving || !PROFILE || !sameSession()) return;
  clearDraft();
  fillForm(PROFILE);
});

form.addEventListener("submit", async event => {
  event.preventDefault();

  if (saving || !PROFILE || !sameSession() ||
      !window.EOfficeAPI?.config?.LIVE) {
    showToast("Profil atau sesi aktif belum tersedia.");
    return;
  }

  if (!validateForm()) return;

  const values = collectValues();
  const payload = {
    nama: values.nama.trim(),
    email: values.email.trim(),
    telepon: values.telepon.trim(),
  };

  saving = true;
  clearTimeout(draftTimer);
  setEditable(false);
  saveBtnText.textContent = "Menyimpan...";

  let persisted = false;

  try {
    const response = await EOfficeAPI.updateAdminProfil(payload);
    const updated = normalizeProfile(response);

    if (String(updated.id) !== String(PROFILE.id) ||
        updated.username !== PROFILE.username) {
      throw new Error("Identitas respons tidak sesuai.");
    }

    if (!sameSession()) {
      throw new Error("Sesi berubah. Muat ulang halaman.");
    }

    if (updated.nama !== payload.nama ||
        updated.email !== payload.email ||
        String(updated.telepon ?? "") !== payload.telepon) {
      throw new Error("Nilai profil belum terkonfirmasi.");
    }

    persisted = true;
    PROFILE = updated;
    fillForm(PROFILE);
    fillLockedFields();
    renderMetrik();
    clearDraft();

    const nextSession = {
      ...sessionContext.session,
      name: PROFILE.nama,
    };

    sessionContext.storage.setItem(
      "eoffice_session",
      JSON.stringify(nextSession)
    );

    sessionContext = getSessionContext();

    showToast("Profil berhasil diperbarui.");
    window.location.assign(
      document.querySelector(".breadcrumb a[href$='profil-admin']").href
    );
  } catch {
    showToast(persisted
      ? "Profil tersimpan, tetapi sinkronisasi tampilan gagal. Muat ulang halaman."
      : "Penyimpanan belum dapat dikonfirmasi. Periksa profil sebelum mencoba kembali."
    );
  } finally {
    saving = false;
    saveBtnText.textContent = "Simpan Perubahan";
    setEditable(Boolean(PROFILE && sameSession()));
  }
});

/* ===== BATAL (modal konfirmasi) ===== */
const backdrop = document.getElementById("modal-backdrop");


function resetForm() {
  if (!PROFILE || saving || !sameSession()) return;
  clearDraft();
  fillForm(PROFILE);
  renderAvatar();
  setFieldError(namaInput, "");
  setFieldError(emailInput, "");
}

document.getElementById("btn-cancel").addEventListener("click", () => {
  backdrop.classList.add("is-open");
});

document.getElementById("modal-keep").addEventListener("click", () => {
  backdrop.classList.remove("is-open");
});

document.getElementById("modal-discard").addEventListener("click", () => {
  backdrop.classList.remove("is-open");
  if (!PROFILE || saving || !sameSession()) return;
  resetForm();
  showToast("Perubahan dibuang");
});

backdrop.addEventListener("click", (event) => {
  if (event.target === backdrop) backdrop.classList.remove("is-open");
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && backdrop.classList.contains("is-open")) {
    backdrop.classList.remove("is-open");
  }
});

/* ===== RESET FORM (tanpa modal) ===== */
document.getElementById("btn-reset").addEventListener("click", () => {
  if (!PROFILE || saving || !sameSession()) return;
  resetForm();
  showToast("Form direset ke nilai awal");
});


/* ===== METRIK AKUN BERDASARKAN API ===== */

function renderMetrik() {
  const p = PROFILE || {};
  const rows = [
    ["Status Akun", PROFILE ? "Aktif" : "Belum tersedia"],
    ["ID Pengguna", p.id],
    ["Tanggal Terdaftar", p.created_at],
    ["Terakhir Diperbarui", p.updated_at],
    ["Role", p.role],
  ];

  const list = document.getElementById("metrik-list");
  list.replaceChildren();

  for (const [label, value] of rows) {
    const row = document.createElement("div");
    row.className = "kv-row";

    const key = document.createElement("span");
    key.className = "kv-label";
    key.textContent = label;

    const val = document.createElement("span");
    val.className = "kv-value";
    val.textContent = String(value ?? "Belum tersedia");

    row.append(key, val);
    list.append(row);
  }
}

async function initProfilAdmin() {
  setEditable(false);
  fillForm({ nama: "", email: "", telepon: "" });
  fillLockedFields();
  renderMetrik();

  try {
    if (!window.EOfficeAPI?.config?.LIVE) {
      throw new Error("API LIVE belum tersedia.");
    }

    sessionContext = getSessionContext();
    const response = await EOfficeAPI.getAdminProfil();
    const p = normalizeProfile(response);

    if (!sameSession()) {
      throw new Error("Sesi berubah.");
    }

    const identity = sessionContext.session;
    const sessionId = identity.id ?? identity.user_id;
    const usernameMatches =
      typeof identity.username === "string" &&
      identity.username === p.username;
    const idMatches =
      sessionId != null && String(sessionId) === String(p.id);
    const userIdMatches =
      identity.userId != null &&
      (String(identity.userId) === String(p.id) ||
       String(identity.userId) === p.username);

    if ((sessionId != null && !idMatches) ||
        (typeof identity.username === "string" && !usernameMatches) ||
        (!idMatches && !usernameMatches && !userIdMatches)) {
      throw new Error("Identitas sesi belum dapat diverifikasi.");
    }

    PROFILE = p;
    DRAFT_KEY = "eoffice_edit_profile_draft:admin:" + p.id;

    fillForm(PROFILE);
    fillLockedFields();
    renderMetrik();
    checkDraft();
    setEditable(true);
    setAvatarControls(true);
    photoFoot.textContent = PROFILE.avatar_available
      ? "Foto profil tersimpan."
      : "Avatar menggunakan inisial nama.";
    try {
      await refreshSavedAvatar();
    } catch {
      setPhotoError("Foto tersimpan belum dapat dimuat. Profil tetap dapat diedit.");
      setAvatarControls(true);
    }
  } catch {
    PROFILE = null;
    DRAFT_KEY = null;
    setEditable(false);
    showToast("Profil Administrator tidak dapat dimuat atau diverifikasi.");
  }
}

initProfilAdmin();
