/* ============================================
   EXPORT DATA & LAPORAN (ADMIN) â€” E-Office SKSDA
   Stat, kartu pilih data, filter tabel,
   modal format export, toast
   ============================================ */

/* ===== MOCK DATA ===== */

/* Stat card */
const STATS_MOCK = [
  { label: "Surat Masuk", value: "1,248", badge: { text: "+8%", tone: "green" }, sub: "arsip", foot: "Total surat masuk", footRight: "Aktif" },
  { label: "Surat Keluar", value: "856", badge: { text: "+12%", tone: "green" }, sub: "arsip", foot: "Total surat keluar", footRight: "Tervalidasi" },
  { label: "Data Pengguna", value: "148", badge: { text: "132 aktif", tone: "blue" }, sub: "personel", foot: "Pengguna terdaftar SKSDA Jateng" },
  { label: "Laporan Bulan Ini", value: "24", badge: { text: "Sep 2026", tone: "blue" }, sub: "file dibuat", foot: "Laporan terbit", footDot: "100% OK" }
];

/* Kartu pilih data untuk export */
const EXPORTS_MOCK = [
  {
    id: "masuk",
    icon: "mail",
    badgeTop: "1,248 DATA TERSEDIA",
    title: "Surat Masuk",
    desc: "Export data surat masuk yang telah diregistrasikan dan didistribusikan dalam sistem e-Office SKSDA Jawa Tengah.",
    footIcon: "shield",
    footText: "Metadata & Disposisi",
    link: "Export Surat Masuk"
  },
  {
    id: "keluar",
    icon: "send",
    badgeTop: "856 DATA TERSEDIA",
    title: "Surat Keluar",
    desc: "Export data surat keluar, nomor agenda dinas, tujuan penerima, serta status penandatanganan elektronik (TTE).",
    footIcon: "shield",
    footText: "TTE & Lampiran",
    link: "Export Surat Keluar"
  },
  {
    id: "pengguna",
    icon: "idCard",
    badgeTop: "148 PENGGUNA TERSEDIA",
    title: "Data Pengguna",
    desc: "Export informasi seluruh akun pegawai terdaftar, unit kerja, jabatan kearsipan, serta level otorisasi akses.",
    footIcon: "shield",
    footText: "Profil & Otoritas",
    link: "Export Data Pengguna"
  },
  {
    id: "aktivitas",
    icon: "history",
    badgeTop: "2,840 AKTIVITAS TERSEDIA",
    title: "Aktivitas Sistem",
    desc: "Export log audit trail, riwayat login, perubahan konfigurasi, dan rekam jejak aktivitas operasional pengguna.",
    footIcon: "shield",
    footText: "Audit Trail Terenkripsi",
    link: "Export Aktivitas"
  }
];

/* Daftar laporan terbaru */
const REPORTS_MOCK = [
  { id: 1, nama: "Rekap Surat Masuk September 2026", jenis: "Surat Masuk", periode: "01\u201313 Sep 2026", format: "PDF", oleh: "Admin Sistem", tanggal: "13 Sep 2026", status: "Selesai" },
  { id: 2, nama: "Rekap Surat Keluar September 2026", jenis: "Surat Keluar", periode: "01\u201313 Sep 2026", format: "XLSX", oleh: "Admin Sistem", tanggal: "13 Sep 2026", status: "Selesai" },
  { id: 3, nama: "Daftar Pengguna Aktif", jenis: "Data Pengguna", periode: "September 2026", format: "XLSX", oleh: "Admin Sistem", tanggal: "12 Sep 2026", status: "Selesai" },
  { id: 4, nama: "Audit Aktivitas Sistem", jenis: "Aktivitas Sistem", periode: "01\u201313 Sep 2026", format: "PDF", oleh: "Admin Sistem", tanggal: "13 Sep 2026", status: "Selesai" },
  { id: 5, nama: "Laporan Bulanan Surat Masuk Agustus 2026", jenis: "Surat Masuk", periode: "01\u201331 Agu 2026", format: "PDF", oleh: "Admin Sistem", tanggal: "01 Sep 2026", status: "Selesai" }
];

/* ===== IKON SVG INLINE ===== */
const ICONS = {
  mail: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>',
  send: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>',
  idCard: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"></rect><circle cx="8.5" cy="10.5" r="2.5"></circle><line x1="14" y1="9" x2="19" y2="9"></line><line x1="14" y1="13" x2="19" y2="13"></line></svg>',
  history: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v5h5"></path><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"></path><polyline points="12 7 12 12 15 15"></polyline></svg>',
  shield: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>',
  file: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>'
};

/* ===== TOAST ===== */
import { showToast } from "../components/toast.js";
import { checkAuth } from "../auth.js";

function escapeHtml(value) {
  return String(value ?? "").replace(/&/g, "&amp;")
    .replace(/</g, "&lt;").replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}
function ownValue(map, key) {
  return Object.prototype.hasOwnProperty.call(map, key) ? map[key] : "";
}
function validDownloadId(id) {
  return (typeof id === "number" && Number.isSafeInteger(id) && id > 0) ||
    (typeof id === "string" && /^[1-9][0-9]*$/.test(id));
}
const TONE_CLASS = { green: "green", blue: "blue" };
const FORMAT_ICON = { PDF: "pdf", XLSX: "xlsx", CSV: "csv" };

/* ===== RENDER: stat card ===== */
function renderStats() {
  document.getElementById("stats-grid").innerHTML = STATS.map((s) => {
    const badge = s.badge ? `<span class="stat-badge stat-badge--${ownValue(TONE_CLASS, s.badge.tone)}">${escapeHtml(s.badge.text)}</span>` : "";
    const footRight = s.footDot
      ? `<span class="stat-foot-right" style="color:var(--color-success)"><span class="stat-dot"></span>${escapeHtml(s.footDot)}</span>`
      : `<span class="stat-foot-right">${escapeHtml(s.footRight || "")}</span>`;
    return `
      <article class="stat-card">
        <p class="stat-label">${escapeHtml(s.label)}</p>
        <div class="stat-value-row">
          <span class="stat-value">${escapeHtml(s.value)}</span>
          ${badge}
        </div>
        <p class="stat-sub">${escapeHtml(s.sub)}</p>
        <div class="stat-foot">
          <span class="stat-foot-text">${escapeHtml(s.foot)}</span>
          ${footRight}
        </div>
      </article>`;
  }).join("");
}

/* ===== RENDER: kartu pilih data ===== */
function renderPickCards() {
  document.getElementById("pick-grid").innerHTML = EXPORTS.map((e) => `
    <article class="pick-card">
      <span class="pick-badge-top">${escapeHtml(e.badgeTop)}</span>
      <span class="pick-icon">${ownValue(ICONS, e.icon)}</span>
      <h3 class="pick-title">${escapeHtml(e.title)}</h3>
      <p class="pick-desc">${escapeHtml(e.desc)}</p>
      <div class="pick-foot">
        <span class="pick-foot-left">${ownValue(ICONS, e.footIcon)}${escapeHtml(e.footText)}</span>
        <button type="button" class="pick-link" data-export="${escapeHtml(e.id)}">${escapeHtml(e.link)} &rarr;</button>
      </div>
    </article>`).join("");
}

/* ===== RENDER: tabel laporan + filter ===== */
const tbody = document.getElementById("report-tbody");
let currentMode = "aktif";
let currentKategori = "all";

const FORMAT_CLASS = { PDF: "badge--pdf", XLSX: "badge--xlsx", CSV: "badge--csv" };
const STATUS_CLASS = { Selesai: "badge--done", Diproses: "badge--process" };

function getFilteredReports() {
  // Mode Kosong & Gagal: tidak ada baris (simulasi state)
  if (currentMode !== "aktif") return [];
  if (currentKategori !== "all") {
    return REPORTS.filter((r) => r.jenis === currentKategori);
  }
  return REPORTS;
}

function renderTable() {
  const rows = getFilteredReports();

  document.getElementById("count-badge").textContent = `${rows.length} Berkas`;

  if (rows.length === 0) {
    const message =
      currentMode === "kosong" ? "Tidak ada laporan." :
      currentMode === "gagal" ? "Tidak ada laporan yang gagal." :
      "Tidak ada laporan pada kategori ini.";
    tbody.innerHTML = `<tr class="empty-row"><td colspan="8">${message}</td></tr>`;
    return;
  }

  tbody.innerHTML = rows
    .map(
      (r) => `
      <tr>
        <td>
          <span class="cell-name">
            <span class="cell-name-icon cell-name-icon--${ownValue(FORMAT_ICON, r.format)}">${ICONS.file}</span>
            ${escapeHtml(r.nama)}
          </span>
        </td>
        <td><span class="cell-text">${escapeHtml(r.jenis)}</span></td>
        <td><span class="cell-text">${escapeHtml(r.periode)}</span></td>
        <td><span class="badge ${ownValue(FORMAT_CLASS, r.format)}">${escapeHtml(r.format)}</span></td>
        <td><span class="cell-text">${escapeHtml(r.oleh)}</span></td>
        <td><span class="cell-text">${escapeHtml(r.tanggal)}</span></td>
        <td><span class="badge ${ownValue(STATUS_CLASS, r.status)}">${escapeHtml(r.status)}</span></td>
        <td class="th-actions"><button type="button" class="download-link" data-download="${escapeHtml(r.id)}">Buat ulang</button></td>
      </tr>`
    )
    .join("");
}

/* Tab pill */
document.getElementById("tab-pills").addEventListener("click", (event) => {
  const btn = event.target.closest(".tab-pill");
  if (!btn) return;
  document.querySelectorAll(".tab-pill").forEach((t) => t.classList.remove("is-active"));
  btn.classList.add("is-active");
  currentMode = btn.dataset.mode;
  renderTable();
});

/* Dropdown kategori */
document.getElementById("filter-kategori").addEventListener("change", (event) => {
  currentKategori = event.target.value;
  renderTable();
});

/* Tombol Segarkan: sinkron ulang waktu */
document.getElementById("btn-refresh").addEventListener("click", async (event) => {
  const btn = event.currentTarget;
  if (btn.disabled) return;

  btn.disabled = true;

  try {
    if (await muatUlang()) {
      showToast("Data berhasil disegarkan.");
    }
  } finally {
    btn.disabled = false;
  }
});

/* Unduh ulang laporan */
tbody.addEventListener("click", async (event) => {
  const btn = event.target.closest("[data-download]");
  if (!btn || btn.disabled) return;
  const id = btn.dataset.download;
  if (!validDownloadId(id)) {
    showToast("ID riwayat tidak valid.", "error");
    return;
  }
  if (!window.confirm("File akan dibuat ulang menggunakan data database saat ini, bukan salinan file pada tanggal riwayat. Lanjutkan?")) return;

  btn.disabled = true;

  try {
    await EOfficeAPI.downloadExport(id);
    showToast("File berhasil diunduh.");
  } catch (e) {
    showToast(e.message || "Gagal mengunduh laporan.", "error");
  } finally {
    btn.disabled = false;
  }
});

/* ===== MODAL EXPORT ===== */
const backdrop = document.getElementById("modal-backdrop");
const modalTitle = document.getElementById("modal-title");
let pendingExport = null;
let exportInFlight = false;
let modalTrigger = null;
const generateButton = document.getElementById("modal-generate");
const cancelButton = document.getElementById("modal-cancel");



document.getElementById("pick-grid").addEventListener("click", (event) => {
  const btn = event.target.closest("[data-export]");
  if (!btn) return;
  if (exportInFlight) return;
  pendingExport = EXPORTS.find((e) => e.id === btn.dataset.export);
  if (!pendingExport) return;
  modalTrigger = btn;
  modalTitle.textContent = `Export ${pendingExport.title}`;
  document.querySelector('input[name="format"][value="PDF"]').checked = true;
  backdrop.inert = false;
  backdrop.classList.add("is-open");
  backdrop.querySelector('input[name="format"]:checked').focus();
});

function closeModal() {
  if (exportInFlight) return;
  backdrop.classList.remove("is-open");
  backdrop.inert = true;
  pendingExport = null;
  if (modalTrigger && modalTrigger.isConnected) {
    modalTrigger.focus();
  }
  modalTrigger = null;
}

document.getElementById("modal-cancel").addEventListener("click", closeModal);
backdrop.addEventListener("click", (event) => {
  if (event.target === backdrop) closeModal();
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && backdrop.classList.contains("is-open")) closeModal();
});

/* ===== DATA: diisi loadData() — API saat LIVE, mock saat belum ===== */
let STATS = [];
let EXPORTS = [];
let REPORTS = [];

function validateExportResponse(res) {
  const invalid = () => {
    throw new Error("Respons data export tidak valid.");
  };

  const isRecord = (value) =>
    value !== null &&
    typeof value === "object" &&
    !Array.isArray(value);

  const hasFields = (record, fields) =>
    isRecord(record) &&
    fields.every((field) => typeof record[field] === "string");

  if (!isRecord(res)) invalid();

  for (const key of ["stats", "exports", "reports"]) {
    if (!Object.prototype.hasOwnProperty.call(res, key) ||
        !Array.isArray(res[key])) {
      invalid();
    }
  }

  for (const stat of res.stats) {
    if (!hasFields(stat, ["label", "sub", "foot"]) ||
        !["string", "number"].includes(typeof stat.value) ||
        (typeof stat.value === "number" &&
         !Number.isFinite(stat.value))) {
      invalid();
    }

    if (stat.badge != null &&
        !hasFields(stat.badge, ["tone", "text"])) {
      invalid();
    }

    for (const field of ["footDot", "footRight"]) {
      if (stat[field] != null &&
          typeof stat[field] !== "string") {
        invalid();
      }
    }
  }

  for (const item of res.exports) {
    if (!hasFields(item, [
      "id", "icon", "badgeTop", "title", "desc",
      "footIcon", "footText", "link"
    ])) {
      invalid();
    }
  }

  for (const report of res.reports) {
    if (!hasFields(report, [
      "nama", "jenis", "periode", "format",
      "oleh", "tanggal", "status"
    ])) {
      invalid();
    }

    const id = report.id;

    if (!(
      (typeof id === "number" &&
       Number.isSafeInteger(id) && id > 0) ||
      (typeof id === "string" &&
       /^[1-9][0-9]*$/.test(id))
    )) {
      invalid();
    }

    if (!Object.prototype.hasOwnProperty.call(
      FORMAT_CLASS, report.format
    )) {
      invalid();
    }
  }

  return {
    stats: res.stats,
    exports: res.exports,
    reports: res.reports
  };
}

async function loadData() {
  if (!checkAuth("admin")) {
    throw new Error("Akses Administrator diperlukan.");
  }

  if (window.EOfficeAPI && EOfficeAPI.config.LIVE) {
    const res = await EOfficeAPI.getExport();
    return validateExportResponse(res);
  }
  throw new Error("API Export tidak tersedia.");
}

async function muatUlang() {
  const previous = {
    stats: STATS,
    exports: EXPORTS,
    reports: REPORTS
  };

  const syncElement = document.getElementById("sync-text");
  const previousSync = syncElement.textContent;
  let stateChanged = false;

  try {
    const res = await loadData();

    const syncTime = new Intl.DateTimeFormat("id-ID", {
      timeZone: "Asia/Jakarta",
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
      hourCycle: "h23"
    }).format(new Date());

    STATS = res.stats;
    EXPORTS = res.exports;
    REPORTS = res.reports;
    stateChanged = true;

    renderStats();
    renderPickCards();
    renderTable();

    syncElement.textContent =
      `Data sinkron terakhir: ${syncTime} WIB`;

    return true;
  } catch (e) {
    STATS = previous.stats;
    EXPORTS = previous.exports;
    REPORTS = previous.reports;

    if (stateChanged) {
      try {
        renderStats();
        renderPickCards();
        renderTable();
        syncElement.textContent = previousSync;
      } catch (renderError) {
        console.error(
          "Gagal memulihkan tampilan export:", renderError
        );
      }
    }

    console.error("Gagal memuat data export:", e);
    showToast(
      "Gagal memuat data: " +
      (e.message || "Terjadi kesalahan."),
      "error"
    );
    return false;
  }
}

/* Generate: LIVE via API, mock tambah baris lokal */
generateButton.addEventListener("click", async () => {
  if (!pendingExport || exportInFlight) return;

  const format = document.querySelector('input[name="format"]:checked').value;

  if (window.EOfficeAPI && EOfficeAPI.config.LIVE) {
    exportInFlight = true;
    generateButton.disabled = true;
    cancelButton.disabled = true;
    generateButton.textContent = "Memproses...";

    try {
      await EOfficeAPI.createExport({
        jenis: pendingExport.id,
        format: format
      });

      exportInFlight = false;
      closeModal();
      showToast("File berhasil diunduh.");
      await muatUlang();
    } catch (e) {
      showToast(e.message || "Gagal membuat export.", "error");
    } finally {
      exportInFlight = false;
      generateButton.disabled = false;
      cancelButton.disabled = false;
      generateButton.textContent = "Generate & Unduh";
    }

    return;
  }

  showToast("API Export tidak tersedia.", "error");
});

/* ===== Inisialisasi: hanya untuk Administrator ===== */
if (checkAuth("admin")) {
  muatUlang();
}
