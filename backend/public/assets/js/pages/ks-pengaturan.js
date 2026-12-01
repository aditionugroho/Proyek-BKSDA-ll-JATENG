import { showToast } from "../components/toast.js";
const el = id => document.getElementById(id);
const api = window.EOfficeAPI;
const fields = ["nama", "username", "email", "telepon", "peran", "unit"];
const controls = ["st-nama", "st-email", "st-telepon", "st-btn-simpan", "st-btn-batal", "st-btn-pw", "st-photo-input"];
let profile = null, busy = false, avatarUrl = null;
const bytes = s => new TextEncoder().encode(s).length;
function lock(on) {
  controls.forEach(id => el(id).disabled = on);
  el("st-photo-input").disabled = on || !profile?.avatar_supported;
}
function checked(r) {
  if (r?.status !== true) throw new Error(r?.message || "Operasi tidak dikonfirmasi server.");
  return r.data;
}
function render() {
  const p = profile;
  const values = {...p, peran: p.role === "kepala_seksi" ? "Kepala Seksi" : p.role, unit: p.unit || "Belum tersedia"};
  fields.forEach(k => el("st-" + k).value = values[k] ?? "");
  el("st-avatar").textContent = p.nama.trim().split(/\s+/).slice(0,2).map(x=>x[0]).join("").toUpperCase();
}
async function load() {
  if (!api?.config?.LIVE) throw new Error("Backend aktif diperlukan.");
  const p = checked(await api.getProfil());
  if (!p || !p.id || typeof p.nama !== "string" || p.role !== "kepala_seksi") throw new Error("Identitas profil tidak valid.");
  profile = p; render();
  if (avatarUrl) URL.revokeObjectURL(avatarUrl);
  avatarUrl = null;
  if (p.avatar_supported && p.avatar_available) {
    try {
      avatarUrl = URL.createObjectURL(await api.getAvatar());
      const img = document.createElement("img"); img.src = avatarUrl; img.alt = "Foto profil";
      el("st-avatar").replaceChildren(img);
    } catch (e) { showToast(e.message || "Foto gagal dimuat.", "error"); }
  }
  el("st-status").textContent = p.avatar_supported ? "Profil dimuat dari server." : "Profil dimuat. Upload foto belum didukung server.";
}
async function run(action) {
  if (busy || !profile) return;
  busy = true; lock(true);
  try { await action(); } catch(e) { showToast(e.message || "Operasi gagal.", "error"); }
  finally { busy = false; lock(!profile); }
}
for (const tab of ["profil", "keamanan"]) el("tab-"+tab).addEventListener("click", () => {
  for (const k of ["profil", "keamanan"]) {
    el("tab-"+k).classList.toggle("active", k===tab);
    el("tab-"+k).setAttribute("aria-selected", String(k===tab));
    el("panel-"+k).hidden = k!==tab;
    el("panel-"+k).classList.toggle("active", k===tab);
  }
});
el("st-btn-batal").addEventListener("click", () => { if(profile) { fields.forEach(k=>{if(["nama","email","telepon"].includes(k)) el("st-"+k).value=profile[k]??"";}); showToast("Perubahan formulir dibatalkan."); } });
el("st-btn-simpan").addEventListener("click", () => run(async () => {
  const payload = Object.fromEntries(["nama","email","telepon"].map(k=>[k,el("st-"+k).value.trim()]));
  if (!payload.nama || [...payload.nama].length>150) throw new Error("Nama wajib diisi, maksimal 150 karakter.");
  if (payload.email && (!el("st-email").validity.valid || bytes(payload.email)>254)) throw new Error("Email tidak valid.");
  if (payload.telepon && (bytes(payload.telepon)>20 || !/^\+?[0-9 ()-]{7,20}$/.test(payload.telepon))) throw new Error("Nomor telepon tidak valid.");
  if (Object.keys(payload).every(k=>payload[k]===String(profile[k]??""))) { showToast("Tidak ada perubahan profil."); return; }
  checked(await api.updateProfil(payload));
  showToast("Profil berhasil disimpan. Memuat ulang halaman.");
  location.reload();
}));
el("st-photo-input").addEventListener("change", () => run(async () => {
  const file=el("st-photo-input").files[0]; el("st-photo-input").value="";
  if (!file) return;
  if (!profile.avatar_supported || !["image/jpeg","image/png","image/webp"].includes(file.type) || !file.size || file.size>2097152) throw new Error("Foto harus JPEG, PNG atau WebP maksimal 2 MB.");
  checked(await api.uploadAvatar(file)); location.reload();
}));
el("st-btn-pw").addEventListener("click", () => run(async () => {
  const old=el("st-pw-lama"), next=el("st-pw-baru"), confirm=el("st-pw-konfirmasi");
  if (!old.value || bytes(next.value)<8 || bytes(next.value)>72 || next.value.includes("\0") || next.value===old.value || next.value!==confirm.value) throw new Error("Periksa password lama, password baru 8-72 byte dan konfirmasi.");
  checked(await api.gantiKataSandi(old.value,next.value));
  old.value=next.value=confirm.value="";
  await api.logout(); location.href="/login";
}));
window.addEventListener("pagehide",()=>{if(avatarUrl) URL.revokeObjectURL(avatarUrl);});
lock(true);
load().then(()=>lock(false)).catch(e=>{profile=null;lock(true);el("st-status").textContent="Profil gagal dimuat.";showToast(e.message,"error");});
