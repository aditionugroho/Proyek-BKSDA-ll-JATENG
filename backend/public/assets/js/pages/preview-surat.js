import { checkAuth } from "../auth.js";

const session = checkAuth("pegawai");
const $ = id => document.getElementById(id);

const paper = $("pgv-paper");
const printButton = $("pgv-print");
const zoomIn = $("pgv-zoom-in");
const zoomOut = $("pgv-zoom-out");

const draftId = new URLSearchParams(location.search).get("draft_id");
let draft = null;
let scale = 1;

const MONTHS = [
  "Januari", "Februari", "Maret", "April",
  "Mei", "Juni", "Juli", "Agustus",
  "September", "Oktober", "November", "Desember"
];

function value(input) {
  return typeof input === "string" ? input.trim() : "";
}

function dateText(input) {
  const raw = value(input);
  if (!raw) return "-";

  const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);

  if (match) {
    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);

    if (
      month >= 1 && month <= 12 &&
      day >= 1 && day <= 31
    ) {
      return `${day} ${MONTHS[month - 1]} ${year}`;
    }
  }

  return raw;
}

function element(tag, className, text) {
  const node = document.createElement(tag);

  if (className) node.className = className;
  if (text !== undefined) node.textContent = text;

  return node;
}

function addText(parent, tag, className, text) {
  const node = element(tag, className, text);
  parent.appendChild(node);
  return node;
}

function metaItem(parent, label, content) {
  const row = element("div", "pgv-meta-item");
  addText(row, "span", "pgv-meta-label", label);
  addText(row, "span", "", ": " + (content || "-"));
  parent.appendChild(row);
}

function renderEmpty() {
  if (!paper) return;

  paper.replaceChildren();

  const message = element("div", "pgv-empty-state");

  addText(
    message,
    "h2",
    "",
    "Draft tidak tersedia"
  );

  addText(
    message,
    "p",
    "",
    "Kembali ke formulir Buat Surat untuk mengisi dan menyimpan draft sementara."
  );

  paper.appendChild(message);

  if (printButton) printButton.disabled = true;
}

function renderDocument(data) {
  if (!paper) return;

  paper.replaceChildren();

  const header = element("header", "pgv-kop");

  addText(
    header,
    "p",
    "pgv-kop-1",
    "Kementerian Lingkungan Hidup dan Kehutanan"
  );

  addText(
    header,
    "p",
    "pgv-kop-2",
    "Direktorat Jenderal Konservasi Sumber Daya Alam dan Ekosistem"
  );

  addText(
    header,
    "p",
    "pgv-kop-3",
    "Balai Konservasi Sumber Daya Alam Jawa Tengah"
  );

  const rule = element("hr", "pgv-kop-line");
  header.appendChild(rule);
  paper.appendChild(header);

  const meta = element("div", "pgv-meta");

  const firstRow = element("div", "pgv-meta-row");

  addText(
    firstRow,
    "span",
    "",
    "Nomor agenda: " + (value(data.no_agenda) || "-")
  );

  addText(
    firstRow,
    "span",
    "",
    dateText(data.tanggal)
  );

  meta.appendChild(firstRow);

  metaItem(meta, "Nomor", value(data.no_surat));
  metaItem(meta, "Lampiran", data.file_path ? data.file_path.split("/").pop() : "Tidak ada");
  metaItem(meta, "Hal", value(data.perihal));

  paper.appendChild(meta);

  const tujuan = element("div", "pgv-tujuan");

  addText(tujuan, "div", "", "Yth.");

  const indent = element("div", "pgv-indent");

  addText(
    indent,
    "p",
    "",
    value(data.tujuan) || "-"
  );

  tujuan.appendChild(indent);
  addText(tujuan, "div", "", "di Tempat");

  paper.appendChild(tujuan);

  const body = element("div", "pgv-document-body");

  const content = value(data.isi_surat);

  if (content) {
    content.split(/\r?\n/).forEach(line => {
      addText(body, "p", "pgv-para", line || "\u00A0");
    });
  } else {
    addText(body, "p", "pgv-para", "Isi surat belum tersedia.");
  }

  paper.appendChild(body);

  const signature = element("div", "pgv-tte-block");

  addText(
    signature,
    "div",
    "",
    "Pejabat berwenang,"
  );

  signature.appendChild(
    element("div", "pgv-tte-space")
  );

  const tte = element("div", "pgv-tte-box");

  const label = element("span", "", "TTE");
  tte.appendChild(label);

  addText(
    tte,
    "span",
    "",
    "Placeholder - belum ditandatangani"
  );

  signature.appendChild(tte);

  addText(
    signature,
    "span",
    "pgv-tte-nama",
    "Nama dan jabatan pejabat berwenang"
  );

  paper.appendChild(signature);

  if (printButton) printButton.disabled = false;
}

function updateInformation() {
  const values = {
    "pgv-info-agenda": value(draft?.no_agenda) || "-",
    "pgv-info-nomor": value(draft?.no_surat) || "-",
    "pgv-info-tanggal": dateText(draft?.tanggal),
    "pgv-info-tujuan": value(draft?.tujuan) || "-",
    "pgv-info-perihal": value(draft?.perihal) || "-"
  };

  for (const [id, text] of Object.entries(values)) {
    const node = $(id);
    if (node) node.textContent = text;
  }

  const status = $("pgv-info-status");

  if (status) {
    status.textContent = draft
      ? "Draft tersimpan di server"
      : "Belum tersedia";
  }
  const attachmentInfo = $("pgv-attachment-info");
  if (attachmentInfo) {
    attachmentInfo.textContent = draft?.file_path
      ? "Lampiran tersimpan: " + draft.file_path.split("/").pop()
      : "Tidak ada lampiran pada draft ini.";
  }
}

function applyZoom() {
  if (!paper) return;
  paper.style.setProperty("--doc-scale", String(scale));
}

function zoom(delta) {
  scale = Math.max(
    0.7,
    Math.min(1.4, Math.round((scale + delta) * 10) / 10)
  );

  applyZoom();
}

async function loadDraft() {
  if (!session?.userId || !draftId || !/^[1-9]\d*$/.test(draftId)) {
    renderEmpty(); updateInformation(); return;
  }
  try {
    const response = await EOfficeAPI.getStaffSuratKeluarDraft(draftId);
    if (response?.status !== true || !response.data) throw new Error("Draft tidak tersedia.");
    draft = response.data;
    renderDocument(draft);
  } catch (_) {
    renderEmpty();
  }
  updateInformation();
  applyZoom();
}

void loadDraft();

zoomIn?.addEventListener("click", () => zoom(0.1));
zoomOut?.addEventListener("click", () => zoom(-0.1));

printButton?.addEventListener("click", () => {
  if (draft) window.print();
});

const backButton = $("pgv-ajukan");
const editLink = $("pgv-edit-draft");
if (editLink && draftId) editLink.href = `/pegawai/buat-surat?draft_id=${encodeURIComponent(draftId)}`;

if (backButton) {
  backButton.textContent = "Kembali ke Buat Surat";

  backButton.addEventListener("click", event => {
    event.preventDefault();
    window.location.assign(`/pegawai/buat-surat?draft_id=${encodeURIComponent(draftId || "")}`);
  });
}

const attachment = $("pgv-att-eye");

if (attachment) {
  attachment.hidden = !draft?.file_path;
  attachment.disabled = !draft?.file_path;
}