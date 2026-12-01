import { showToast } from "../components/toast.js";

let laporanData = null;
let targetData = null;
let loadError = false;
let targetError = false;

const $ = (id) => document.getElementById(id);
const esc = (v) => String(v ?? "-").replace(/[&<>"']/g, (c) => ({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c]));

function periodKey() {
  return `${$("lp-tahun").value}-${$("lp-bulan").value}`;
}

async function loadLaporan() {
  loadError = false;
  try {
    const response = await EOfficeAPI.getLaporan(periodKey());
    if (!response || response.status !== true || !response.data) throw new Error(response?.message || "Respons laporan tidak valid.");
    laporanData = response.data;
  } catch (error) {
    laporanData = null;
    loadError = true;
    throw error;
  }
}

async function loadTargetRealisasi() {
  targetError = false;
  try {
    const response = await EOfficeAPI.getTargetRealisasi($("lp-tahun").value, $("tr-resort").value);
    if (!response || response.status !== true || !response.data) throw new Error(response?.message || "Respons target/realisasi tidak valid.");
    targetData = response.data;
  } catch (error) {
    targetData = null;
    targetError = true;
    throw error;
  }
}

function renderStats() {
  const host = $("lp-stats");
  if (loadError) { host.textContent = "Gagal memuat laporan. Periksa koneksi atau hak akses."; return; }
  if (!laporanData) { host.textContent = "Memuat laporan..."; return; }
  host.innerHTML = (laporanData.stats || []).map((s) => `
    <article class="lp-stat"><p class="lp-stat-value">${esc(s.value)}</p><p class="lp-stat-label">${esc(s.label)}</p><p class="lp-stat-sub">${esc(s.sub)}</p></article>`).join("") || "<p>Belum ada data statistik.</p>";
}

function renderInfo() {
  $("lp-info-text").textContent = loadError ? "Gagal memuat data periode." : laporanData
    ? `Menampilkan data: ${laporanData.label} • Terakhir diperbarui ${laporanData.updatedAt}`
    : "Memuat data periode...";
  $("lp-download-text").textContent = laporanData
    ? `Ringkasan data aktual untuk ${laporanData.label}.`
    : "Ringkasan belum tersedia.";
}

function renderProgressAndActivity() {
  const progress = $("lp-progress");
  if (progress) progress.textContent = "Data progres pekerjaan belum tersedia dari sumber yang terverifikasi.";
  const activity = $("lp-aktivitas");
  if (activity) activity.innerHTML = '<tr class="lp-empty-row"><td colspan="2">Data aktivitas belum tersedia dari sumber yang terverifikasi.</td></tr>';
}

function renderTargetRealisasi() {
  const chart = $("tr-chart");
  const foot = $("tr-foot");
  if (targetError) { chart.textContent = "Gagal memuat target dan realisasi. Periksa koneksi atau hak akses."; foot.textContent = "Data gagal dimuat; bukan berarti data kosong."; return; }
  if (!targetData) { chart.textContent = "Memuat target dan realisasi..."; foot.textContent = ""; return; }
  const tw = $("tr-triwulan").value;
  const targets = (targetData.targets || []).filter((x) => tw === "all" || `TW ${["I","II","III","IV"][Number(x.triwulan)-1]}` === tw);
  const actuals = (targetData.realisasi || []).filter((x) => tw === "all" || `TW ${["I","II","III","IV"][Number(x.triwulan)-1]}` === tw);
  const targetRows = targets.map((x) => `<tr><td>Target</td><td>${esc(x.indikator)}</td><td>TW ${esc(x.triwulan)}</td><td>${esc(x.nilai_target)} ${esc(x.satuan)}</td></tr>`).join("");
  const actualRows = actuals.map((x) => `<tr><td>Realisasi anggaran</td><td>${esc(x.kode_kegiatan)} — ${esc(x.nama_kegiatan)}</td><td>TW ${esc(x.triwulan)}</td><td>Rp ${esc(x.nilai_realisasi)} / Rp ${esc(x.pagu_anggaran)}</td></tr>`).join("");
  const rows = targetRows + actualRows;
  chart.innerHTML = rows ? `<table class="lp-aktivitas-table"><thead><tr><th>Dataset</th><th>Indikator/Kegiatan</th><th>Triwulan</th><th>Nilai</th></tr></thead><tbody>${rows}</tbody></table>` : "<p>Belum ada data target atau realisasi untuk filter ini.</p>";
  foot.textContent = "Target indikator dan realisasi anggaran ditampilkan terpisah. Persentase pencapaian tidak dihitung karena relasi indikator dan kegiatan belum terverifikasi.";
}

async function refreshAll() {
  renderStats(); renderInfo(); renderTargetRealisasi();
  const results = await Promise.allSettled([loadLaporan(), loadTargetRealisasi()]);
  renderStats(); renderInfo(); renderProgressAndActivity(); renderTargetRealisasi();
  if (results.some((r) => r.status === "rejected")) showToast("Sebagian data laporan gagal dimuat. Periksa pesan pada halaman.");
}

$("btn-tampilkan").addEventListener("click", refreshAll);
$("tr-triwulan").addEventListener("change", renderTargetRealisasi);
$("tr-resort").addEventListener("change", () => loadTargetRealisasi().then(renderTargetRealisasi).catch((e) => { targetError = true; renderTargetRealisasi(); showToast(e.message); }));
$("btn-pdf-tr").addEventListener("click", () => window.print());
$("btn-pdf").addEventListener("click", () => showToast("Unduhan PDF ringkasan belum tersedia. Gunakan endpoint PDF laporan yang sudah ada."));
$("btn-excel").addEventListener("click", () => showToast("Ekspor Excel belum tersedia; tidak ada berkas yang dibuat."));
$("btn-print-link").addEventListener("click", () => window.print());
$("btn-cetak").addEventListener("click", () => window.print());

refreshAll().catch((e) => showToast(e.message || "Gagal memuat laporan."));