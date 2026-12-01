<?= $this->extend('layouts/kepala-seksi') ?>

<?= $this->section('title') ?>
Detail Arsip - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/detail-generic.css') ?>" />
    <style>
      .da-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 24px;
        margin-top: 20px;
      }
      .da-heading {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 16px;
      }
      .da-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
      }
      .da-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
      }
      .da-btn {
        padding: 10px 16px;
        border-radius: 8px;
        background: #2563eb;
        color: #fff;
        border: 1px solid #2563eb;
        cursor: pointer;
        font: inherit;
        font-size: 13px;
        font-weight: 600;
      }
      .da-btn--outline {
        background: #fff;
        color: #2563eb;
      }
      .da-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
      }
      .da-file-info {
        padding: 12px 16px;
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 16px;
        overflow-wrap: anywhere;
        font-size: 13px;
      }
      .da-preview {
        min-height: 180px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #f8fafc;
        text-align: center;
        color: #64748b;
      }
      .da-preview iframe {
        display: block;
        width: 100%;
        height: 680px;
        border: 0;
        background: #fff;
      }
      .da-preview img {
        display: block;
        max-width: 100%;
        max-height: 780px;
        object-fit: contain;
        margin: auto;
      }
      .da-placeholder {
        padding: 48px 20px;
        line-height: 1.6;
      }
      .da-notice {
        padding: 12px 16px;
        margin-top: 16px;
        border-radius: 8px;
        font-size: 13px;
        background: #eff6ff;
        color: #1d4ed8;
      }
      .da-notice--error {
        background: #fef2f2;
        color: #991b1b;
      }
    </style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<nav class="dg-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= base_url('kepala-seksi/dashboard') ?>">Dashboard</a>
        <span class="dg-breadcrumb-sep">&gt;</span>
        <a href="<?= base_url('kepala-seksi/arsip') ?>">Arsip</a>
        <span class="dg-breadcrumb-sep">&gt;</span>
        <span id="dg-crumb">Detail Arsip</span>
      </nav>

      <a href="<?= base_url('kepala-seksi/arsip') ?>" class="dg-back"> Kembali ke Daftar Arsip </a>

      <section class="dg-card">
        <div class="dg-title-row">
          <div>
            <h1 class="dg-title" id="dg-title">Memuat detail arsip...</h1>

            <p class="dg-sub" id="dg-sub">Mengambil informasi dari backend</p>
          </div>

          <span class="dg-badge" id="dg-badge"> Memuat... </span>
        </div>

        <div class="dg-grid" id="dg-info"></div>

        <div
          id="dg-message"
          class="da-notice"
          role="status"
          aria-live="polite"
          hidden
        ></div>
      </section>

      <section class="da-card">
        <div class="da-toolbar">
          <h2 class="da-heading">Dokumen Arsip</h2>

          <div class="da-actions">
            <button
              type="button"
              class="da-btn da-btn--outline"
              id="btn-preview"
              disabled
            >
              Muat Ulang Preview
            </button>

            <button type="button" class="da-btn" id="btn-download" disabled>
              Unduh Arsip
            </button>
          </div>
        </div>

        <div class="da-file-info" id="da-file-info">Memeriksa lampiran...</div>

        <div class="da-preview" id="da-preview">
          <div class="da-placeholder">Memuat...</div>
        </div>
      </section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module">
      const $ = (id) => document.getElementById(id);

      const API_BASE =
        EOfficeAPI.config.BASE_URL || "/api";

      let arsipId = null;
      let arsip = null;
      let suratAsal = null;
      let previewURL = null;
      let busyPreview = false;
      let busyDownload = false;

      function setText(id, value) {
        const element = $(id);

        if (element) {
          element.textContent = String(value ?? "-");
        }
      }

      function getToken() {
        return (sessionStorage.getItem("eoffice_token") || localStorage.getItem("eoffice_token"));
      }

      function getId() {
        const raw = new URLSearchParams(location.search).get("id");

        if (!raw || !/^[1-9]\d*$/.test(raw)) {
          throw new Error("ID arsip tidak valid.");
        }

        return Number(raw);
      }

      function formatDate(value) {
        if (!value) return "-";

        const raw = String(value);
        const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);

        if (!match) return raw;

        const date = new Date(
          Number(match[1]),
          Number(match[2]) - 1,
          Number(match[3]),
        );

        if (Number.isNaN(date.getTime())) {
          return raw;
        }

        return new Intl.DateTimeFormat("id-ID", {
          day: "numeric",
          month: "long",
          year: "numeric",
        }).format(date);
      }

      function firstValue(...values) {
        return (
          values.find(
            (value) =>
              value !== undefined &&
              value !== null &&
              String(value).trim() !== "",
          ) ?? "-"
        );
      }

      function fileName(path) {
        if (!path) return "-";

        return String(path).replace(/\\/g, "/").split("/").pop();
      }

      function showNotice(message, error = false) {
        const element = $("dg-message");

        element.hidden = false;
        element.className = error ? "da-notice da-notice--error" : "da-notice";

        element.textContent = message;
      }

      function addField(label, value, mono = false) {
        const field = document.createElement("div");
        field.className = "dg-field";

        const caption = document.createElement("p");
        caption.className = "dg-label";
        caption.textContent = label;

        const text = document.createElement("p");
        text.className = mono ? "dg-value dg-value--mono" : "dg-value";

        text.textContent = String(value ?? "-");

        field.append(caption, text);
        $("dg-info").appendChild(field);
      }

      function showPlaceholder(message) {
        const container = $("da-preview");
        container.replaceChildren();

        const div = document.createElement("div");
        div.className = "da-placeholder";
        div.textContent = message;

        container.appendChild(div);
      }

      function releasePreview() {
        if (previewURL) {
          URL.revokeObjectURL(previewURL);
          previewURL = null;
        }
      }

      async function getJSON(endpoint) {
        if (
          !EOfficeAPI.config?.LIVE ||
          typeof EOfficeAPI.request !== "function"
        ) {
          throw new Error("API backend belum aktif.");
        }

        const result = await EOfficeAPI.request("GET", endpoint);

        if (result?.status !== true || !result.data) {
          throw new Error(result?.message || "Data tidak valid.");
        }

        return result.data;
      }

      async function fetchBinary(endpoint) {
        const token = getToken();

        if (!token) {
          throw new Error("Token tidak ditemukan. Login ulang.");
        }

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);

        try {
          const response = await fetch(API_BASE + endpoint, {
            method: "GET",
            headers: {
              Authorization: `Bearer ${token}`,
            },
            cache: "no-store",
            signal: controller.signal,
          });

          if (!response.ok) {
            let message = `Gagal mengambil file (HTTP ${response.status}).`;

            const type = response.headers.get("content-type") || "";

            if (type.includes("application/json")) {
              const result = await response.json();
              message = result.message || message;
            }

            throw new Error(message);
          }

          const type = response.headers.get("content-type") || "";

          if (type.includes("application/json") || type.includes("text/html")) {
            throw new Error("Respons server bukan dokumen.");
          }

          const blob = await response.blob();

          if (!blob.size) {
            throw new Error("Dokumen kosong.");
          }

          return blob;
        } catch (error) {
          if (error.name === "AbortError") {
            throw new Error("Pengambilan dokumen melewati batas waktu.");
          }

          throw error;
        } finally {
          clearTimeout(timeout);
        }
      }

      function jenisLabel(jenis) {
        if (jenis === "surat_masuk") {
          return "Surat Masuk";
        }

        if (jenis === "surat_keluar") {
          return "Surat Keluar";
        }

        return "Tidak diketahui";
      }

      function suratEndpoint() {
        if (!arsip || !/^[1-9]\d*$/.test(String(arsip.referensi_id))) {
          return null;
        }

        const type =
          arsip.jenis === "surat_masuk"
            ? "surat-masuk"
            : arsip.jenis === "surat_keluar"
              ? "surat-keluar"
              : null;

        if (!type) return null;

        return `/${type}/${arsip.referensi_id}`;
      }

      function attachmentAvailable() {
        if (!suratAsal?.file_path) return false;

        if (arsip?.jenis === "surat_masuk") {
          return arsip.attachment_available === true;
        }

        return true;
      }

      function attachmentPreviewable() {
        if (!attachmentAvailable()) return false;

        if (arsip?.jenis === "surat_masuk") {
          return arsip.attachment_previewable === true;
        }

        return true;
      }

      function renderDetail() {
        const nomor = firstValue(
          suratAsal?.no_surat,
          arsip.no_surat,
          arsip.nomor_surat,
          arsip.no_agenda,
        );

        const perihal = firstValue(suratAsal?.perihal, arsip.perihal);

        const pihak = firstValue(
          suratAsal?.asal,
          suratAsal?.tujuan,
          arsip.asal,
          arsip.tujuan,
        );

        setText("dg-crumb", nomor);
        setText("dg-title", perihal);
        setText("dg-sub", `${jenisLabel(arsip.jenis)} • Arsip #${arsip.id}`);

        const badge = $("dg-badge");
        badge.textContent = "Diarsipkan";
        badge.className = "dg-badge dg-badge--green";

        $("dg-info").replaceChildren();

        addField("ID Arsip", arsip.id, true);
        addField("Jenis Dokumen", jenisLabel(arsip.jenis));
        addField("Nomor Surat", nomor, true);
        addField(
          "Nomor Agenda",
          firstValue(suratAsal?.no_agenda, arsip.no_agenda),
        );
        addField("Perihal", perihal);
        addField("Asal / Tujuan", pihak);
        addField(
          "Tanggal Surat",
          formatDate(firstValue(suratAsal?.tanggal, arsip.tanggal)),
        );
        addField("Tanggal Diarsipkan", formatDate(arsip.tanggal_arsip));
        addField("Kategori Arsip", arsip.kategori || "-");
        addField("ID Surat Asal", arsip.referensi_id, true);

        const path = suratAsal?.file_path;

        setText(
          "da-file-info",
          path
            ? `Lampiran: ${fileName(path)}`
            : "Belum ada lampiran atau informasi file.",
        );

        const available = attachmentAvailable();
        const previewable = attachmentPreviewable();

        $("btn-preview").disabled = !previewable;
        $("btn-download").disabled = !available;

        if (!path) {
          showPlaceholder("Dokumen belum memiliki lampiran.");
        } else if (!available) {
          setText(
            "da-file-info",
            "Lampiran tercatat, tetapi file tidak tersedia."
          );

          showPlaceholder(
            "File lampiran tidak tersedia di penyimpanan server."
          );
        } else if (!previewable) {
          showPlaceholder(
            "Format file tidak mendukung preview. Gunakan tombol Unduh Arsip."
          );
        }

        document.title = `${perihal} - Detail Arsip BKSDA`;
      }

      async function loadPreview() {
        const endpoint = suratEndpoint();

        if (!endpoint || !attachmentPreviewable() || busyPreview) {
          return;
        }

        busyPreview = true;
        $("btn-preview").disabled = true;

        releasePreview();
        showPlaceholder("Memuat preview dokumen...");

        try {
          const blob = await fetchBinary(endpoint + "/preview");

          const type = blob.type.toLowerCase();

          const container = $("da-preview");
          container.replaceChildren();

          if (!type.includes("application/pdf") && !type.startsWith("image/")) {
            showPlaceholder(
              "Format file tidak mendukung preview. Gunakan tombol Unduh Arsip.",
            );
            return;
          }

          previewURL = URL.createObjectURL(blob);

          if (type.includes("application/pdf")) {
            const frame = document.createElement("iframe");

            frame.src = previewURL;
            frame.title = "Preview Dokumen Arsip";

            container.appendChild(frame);
          } else {
            const image = document.createElement("img");

            image.src = previewURL;
            image.alt = "Lampiran Arsip";

            container.appendChild(image);
          }
        } catch (error) {
          console.warn("Preview arsip:", error.message);

          showPlaceholder(
            error.message.includes("415")
              ? "Dokumen ini tidak mendukung preview. Gunakan tombol Unduh Arsip."
              : "Preview gagal dimuat: " + error.message,
          );
        } finally {
          busyPreview = false;
          $("btn-preview").disabled = !attachmentPreviewable();
        }
      }

      async function downloadArsip() {
        if (!arsipId || !attachmentAvailable() || busyDownload) {
          return;
        }

        busyDownload = true;
        $("btn-download").disabled = true;

        try {
          const blob = await fetchBinary(`/arsip/${arsipId}/file`);

          const url = URL.createObjectURL(blob);

          const link = document.createElement("a");
          link.href = url;

          link.download = fileName(suratAsal.file_path);

          document.body.appendChild(link);
          link.click();
          link.remove();

          setTimeout(() => URL.revokeObjectURL(url), 30000);

          showNotice("Permintaan unduh dokumen berhasil.");
        } catch (error) {
          console.error("Download arsip gagal:", error.message);

          showNotice(error.message, true);
        } finally {
          busyDownload = false;
          $("btn-download").disabled = !attachmentAvailable();
        }
      }

      async function init() {
        $("btn-preview").addEventListener("click", loadPreview);

        $("btn-download").addEventListener("click", downloadArsip);

        try {
          arsipId = getId();

          // Detail arsip menggunakan ID rekaman arsip,
          // BUKAN ID surat asal.
          arsip = await getJSON(`/arsip/${arsipId}`);

          // Detail surat asal diambil terpisah agar
          // nomor, perihal, dan file_path akurat.
          const endpoint = suratEndpoint();

          if (endpoint) {
            try {
              suratAsal = await getJSON(endpoint);
            } catch (error) {
              console.warn(
                "Data surat asal belum dapat dimuat:",
                error.message,
              );
            }
          }

          renderDetail();

          if (attachmentPreviewable()) {
            await loadPreview();
          }

          console.info("Detail arsip berhasil dimuat:", {
            id: arsip.id,
            jenis: arsip.jenis,
            referensi: arsip.referensi_id,
            adaLampiran: attachmentAvailable(),
          });
        } catch (error) {
          console.error("Gagal memuat detail arsip:", error);

          setText("dg-title", "Gagal memuat detail arsip");

          setText("dg-sub", error.message);
          setText("dg-badge", "Gagal");

          showNotice(error.message, true);

          showPlaceholder("Detail arsip tidak dapat ditampilkan.");
        }
      }

      window.addEventListener("pagehide", releasePreview);

      init();
    </script>
<?= $this->endSection() ?>
