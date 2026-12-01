import { showToast } from "../components/toast.js";
import { openModal } from "../components/modal.js";
import { checkAuth } from "../auth.js";
const session = checkAuth("pegawai");
const $ = id => document.getElementById(id);
const fields = {no_agenda:"f-agenda",no_surat:"f-nomor",tanggal:"f-tanggal",tujuan:"f-penerima",perihal:"f-perihal"};
const editor = $("f-isi");
const submit = $("btn-ajukan");
const params = new URLSearchParams(location.search);
let draftId = params.get("draft_id");
if (draftId && !/^[1-9]\d*$/.test(draftId)) draftId = null;
let file = null, uploadKey = null, createdId = null, busy = false, uncertain = false, savedFilePath = null;
function payload() {
  return {...Object.fromEntries(Object.entries(fields).map(([k,id]) => [k,$(id).value.trim()])), isi_surat: editor.innerText.trim()};
}
function validate() {
  const p = payload(); let valid = true;
  for (const [key,id] of Object.entries(fields)) {
    $(id+"-error").hidden = !!p[key];
    $(id).closest(".pgb-field").classList.toggle("is-error", !p[key]);
    if (!p[key]) valid = false;
  }
  $("f-isi-error").hidden = !!p.isi_surat;
  if (!p.isi_surat || p.isi_surat.length > 100000) valid = false;
  if (!valid) showToast("Lengkapi data surat dan isi maksimal 100.000 karakter.");
  return valid;
}
editor.setAttribute("contenteditable", "plaintext-only");
function showFileName(name) { $("pgb-file-list").textContent = name || ""; }
function choose(f) {
  if (busy || createdId || uncertain || !f) return;
  if (!/\.(pdf|docx|jpe?g|png)$/i.test(f.name) || f.size > 10485760 || !f.size) {
    showToast("Pilih satu file PDF, DOCX, JPG atau PNG maksimal 10 MB."); return;
  }
  file = f; uploadKey = crypto.randomUUID(); showFileName(f.name);
}
$("pgb-file").addEventListener("change", e => {choose(e.target.files[0]); e.target.value = "";});
$("pgb-dropzone").addEventListener("click", e => {if(e.target !== $("pgb-file")) $("pgb-file").click();});
$("pgb-dropzone").addEventListener("keydown", e => {if (["Enter"," "].includes(e.key)) {e.preventDefault(); $("pgb-file").click();}});
$("pgb-dropzone").addEventListener("dragover", e => e.preventDefault());
$("pgb-dropzone").addEventListener("drop", e => {e.preventDefault(); choose(e.dataTransfer.files[0]);});
$("pgb-file-list").addEventListener("click", async () => {
  if (busy || createdId || uncertain) return;
  if (file) { file = null; uploadKey = null; showFileName(savedFilePath ? savedFilePath.split("/").pop() : ""); return; }
  if (draftId && savedFilePath) {
    try { const r = await EOfficeAPI.removeStaffSuratKeluarDraftFile(draftId); if (r?.status !== true) throw new Error("remove failed"); savedFilePath = null; showFileName(""); showToast("Lampiran draft dilepas."); }
    catch (_) { showToast("Lampiran gagal dilepas. Coba lagi."); }
  }
});
$("pgb-file-list").title = "Klik untuk mengganti atau melepas lampiran draft";
function lockFields() { Object.values(fields).forEach(id => $(id).disabled=true); editor.contentEditable="false"; $("btn-draft").disabled=true; $("btn-preview").disabled=true; }
async function ensureDraft() {
  if (!window.EOfficeAPI?.config?.LIVE) throw new Error("API penyimpanan tidak tersedia.");
  const p = payload();
  let r;
  if (draftId) r = await EOfficeAPI.updateStaffSuratKeluarDraft(draftId, p);
  else {
    r = await EOfficeAPI.createStaffSuratKeluarDraft(p);
    const id = r?.data?.id;
    if (!/^[1-9]\d*$/.test(String(id || ""))) throw new Error("ID draft belum terkonfirmasi.");
    draftId = String(id);
    const url = new URL(location.href); url.searchParams.set("draft_id", draftId); history.replaceState(null, "", url);
  }
  if (r?.status !== true || !r.data) throw new Error("Penyimpanan draft belum terkonfirmasi.");
  if (file) {
    const uploaded = await EOfficeAPI.uploadStaffSuratKeluarDraft(draftId, file);
    if (uploaded?.status !== true || !uploaded.data?.file_path) throw new Error("Upload lampiran belum terkonfirmasi.");
    savedFilePath = uploaded.data.file_path; file = null; uploadKey = null; showFileName(savedFilePath.split("/").pop());
  }
  return r.data;
}
async function loadDraft() {
  if (!draftId) return;
  if (!window.EOfficeAPI?.config?.LIVE) throw new Error("API penyimpanan tidak tersedia.");
  const r = await EOfficeAPI.getStaffSuratKeluarDraft(draftId);
  if (r?.status !== true || !r.data) throw new Error("Draft tidak ditemukan atau tidak dapat diakses.");
  const d = r.data;
  for (const [k,id] of Object.entries(fields)) $(id).value = d[k] || "";
  editor.textContent = d.isi_surat || "";
  savedFilePath = d.file_path || null;
  showFileName(savedFilePath ? savedFilePath.split("/").pop() : "");
}
async function send() {
  if (busy || uncertain) return;
  busy = true; submit.disabled = true;
  try {
    if (draftId) {
      if (!validate()) return;
      await ensureDraft();
      const r = await EOfficeAPI.finalizeStaffSuratKeluarDraft(draftId);
      if (r?.status !== true || !r.data?.id) throw new Error("Pengajuan belum terkonfirmasi.");
      createdId = r.data.id;
    } else {
      if (!createdId) {
        const r = await EOfficeAPI.createSuratKeluar(payload());
        if (r?.status !== true || !/^[1-9]\d*$/.test(String(r.data?.id))) throw new Error("Respons pembuatan belum terkonfirmasi");
        createdId = r.data.id; lockFields();
      }
      if (file) {
        const r = await EOfficeAPI.uploadStaffSuratKeluar(createdId,file,uploadKey);
        if (r?.status !== true || !r.data?.file_path) throw new Error("Lampiran belum terkonfirmasi");
      }
    }
    showToast("Surat keluar berhasil disimpan.");
    location.assign("/pegawai/surat?jenis=keluar");
  } catch (e) {
    if (draftId) {
      if ([400,403,409,422].includes(e.status)) {
        showToast(e.status===409 ? "Nomor agenda sudah digunakan. Periksa tab Surat Keluar." : (e.message || "Draft ditolak server."));
      } else {
        submit.textContent = "Ulangi pengajuan draft";
        showToast("Hasil pengajuan belum pasti. Ulangi pengajuan dengan draft yang sama; jangan membuat surat baru.");
      }
    } else if (createdId) {
      submit.textContent = "Ulangi upload lampiran";
      showToast("Surat sudah dibuat. Ulangi upload lampiran saja atau periksa daftar surat.");
    } else if ([400,403,409,422].includes(e.status)) {
      showToast(e.status===409 ? "Nomor agenda sudah digunakan. Periksa daftar surat." : (e.message || "Data surat ditolak."));
    } else {
      uncertain = true; lockFields();
      showToast("Hasil penyimpanan belum pasti. Periksa daftar surat sebelum mengulang.");
    }
  } finally { busy=false; submit.disabled=uncertain; }
}
submit.addEventListener("click", () => {
  if (!session || busy || uncertain) return;
  if (!window.EOfficeAPI?.config?.LIVE) {showToast("API penyimpanan tidak tersedia."); return;}
  if (!validate()) return;
  openModal({title:"Ajukan Surat Keluar",desc:"Simpan dan ajukan surat keluar ini?",confirmLabel:"Ya, Ajukan",onConfirm:()=>{if(validate()) void send();}});
});
$("btn-draft").addEventListener("click", async () => {
  if (!session?.userId || busy || createdId || uncertain) return;
  busy = true; $("btn-draft").disabled = true;
  try { await ensureDraft(); showToast("Draft tersimpan di server."); }
  catch (e) { showToast(e.message || "Draft gagal disimpan. Periksa koneksi dan coba lagi."); }
  finally { busy=false; $("btn-draft").disabled = false; }
});
$("btn-preview").addEventListener("click", async () => {
  if (!session?.userId || busy || createdId || uncertain) return;
  busy = true; $("btn-preview").disabled = true;
  try { await ensureDraft(); location.assign(`/pegawai/preview-surat?draft_id=${encodeURIComponent(draftId)}`); }
  catch (e) { showToast(e.message || "Draft harus tersimpan sebelum preview."); }
  finally { busy=false; $("btn-preview").disabled = false; }
});
loadDraft().catch(e => { showToast(e.message || "Gagal memuat draft."); lockFields(); });
