<?= $this->extend('layouts/pegawai') ?>

<?= $this->section('title') ?>
Detail Dokumen - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/detail-generic.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<nav class="dg-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= base_url('pegawai/dashboard') ?>">Dashboard</a>
      <span class="dg-breadcrumb-sep">&gt;</span>
      <a href="<?= base_url('pegawai/dokumen-saya') ?>">Dokumen Saya</a>
      <span class="dg-breadcrumb-sep">&gt;</span>
      <span class="dg-breadcrumb-current" id="dg-crumb">Detail Dokumen</span>
    </nav>

    <a href="<?= base_url('pegawai/dokumen-saya') ?>" class="dg-back">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
      Kembali ke Dokumen Saya
    </a>

    <section class="dg-card">
      <div class="dg-title-row">
        <div>
          <h1 class="dg-title" id="dg-title">Memuat...</h1>
          <p class="dg-sub" id="dg-sub"></p>
        </div>
        <span class="dg-badge" id="dg-badge"></span>
      </div>
      <div class="dg-grid" id="dg-info"></div>
    </section>

    <section class="dg-card" id="dg-document-attachment" hidden style="margin-top:16px">
      <div class="dg-title-row">
        <div>
          <h2 class="dg-title">Lampiran Dokumen</h2>
          <p class="dg-sub" id="dg-file-name"></p>
        </div>
        <span class="dg-badge">Tersimpan</span>
      </div>
      <div id="dg-file-preview" style="width:100%;min-height:80px"></div>
    </section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module">
    import { dokumenPgData as MOCK } from "<?= base_url('assets/js/data/dokumen-pegawai.js') ?>";

    async function loadDetail(id) {
      if (window.EOfficeAPI && EOfficeAPI.config.LIVE) {
        const response = await EOfficeAPI.getDokumenSayaDetail(id);

        if (response?.status !== true || !response.data) {
          throw new Error("Format respons API dokumen tidak valid.");
        }

        return response.data;
      }
      return MOCK.find((x) => x.id === id) || MOCK[0];
    }

    async function init() {
      const id = Number(new URLSearchParams(location.search).get("id"));
      let d;
      try {
        d = await loadDetail(id);
      } catch (e) {
        document.getElementById("dg-title").textContent = "Gagal memuat detail dokumen";
        return;
      }

      document.getElementById("dg-crumb").textContent = d.nama;
      document.getElementById("dg-title").textContent = d.nama;
      document.getElementById("dg-sub").textContent = `${d.kategori} \u2022 ${d.tanggal}`;

      const TONE = { green: "green", gray: "gray", blue: "blue", red: "red" };
      const badge = document.getElementById("dg-badge");
      badge.textContent = d.status.text;
      badge.className = `dg-badge dg-badge--${TONE[d.status.tone] || "gray"}`;

      const rows = [
        ["Nomor", d.nomor === "-" ? "Belum ada nomor (draft)" : d.nomor, d.nomor !== "-"],
        ["Kategori", d.kategori],
        ["Tanggal", d.tanggal],
        ["Status", d.status.text]
      ];

      if (d.keterangan) {
        rows.push(["Keterangan", d.keterangan]);
      }

      document.getElementById("dg-info").innerHTML = rows
        .map(([l, v, mono]) => `
          <div class="dg-field">
            <p class="dg-label">${l}</p>
            <p class="dg-value${mono ? " dg-value--mono" : ""}">${v}</p>
          </div>`)
        .join("");

      document.title = `${d.nama} - E-Office SKSDA`;

      if (d.adaFile) {
        const card = document.getElementById("dg-document-attachment");
        const fileName = document.getElementById("dg-file-name");
        const preview = document.getElementById("dg-file-preview");
        card.hidden = false;
        fileName.textContent = d.fileNama || "Lampiran dokumen";
        preview.textContent = "Memuat lampiran...";

        try {
          if (!window.EOfficeAPI || typeof EOfficeAPI.downloadDokumenSaya !== "function") {
            throw new Error("Layanan lampiran belum tersedia.");
          }
          const blob = await EOfficeAPI.downloadDokumenSaya(id);
          const url = URL.createObjectURL(blob);
          const extension = String(d.fileNama || "").split(".").pop().toLowerCase();
          const isImage = blob.type.startsWith("image/") || ["jpg", "jpeg", "png"].includes(extension);
          const isPdf = blob.type === "application/pdf" || extension === "pdf";
          preview.replaceChildren();

          if (isImage) {
            const image = document.createElement("img");
            image.src = url;
            image.alt = "Lampiran foto dokumen";
            image.style.display = "block";
            image.style.maxWidth = "100%";
            image.style.maxHeight = "640px";
            image.style.margin = "0 auto";
            image.style.objectFit = "contain";
            preview.appendChild(image);
          } else if (isPdf) {
            const frame = document.createElement("iframe");
            frame.src = url;
            frame.title = "Preview lampiran dokumen";
            frame.style.width = "100%";
            frame.style.height = "640px";
            frame.style.border = "1px solid #e5e7eb";
            frame.style.borderRadius = "10px";
            preview.appendChild(frame);
          } else {
            const note = document.createElement("p");
            note.textContent = "Preview langsung tidak tersedia untuk format ini. Gunakan tombol unduh.";
            preview.appendChild(note);
            const download = document.createElement("button");
            download.type = "button";
            download.textContent = "Unduh Lampiran";
            download.addEventListener("click", () => {
              const a = document.createElement("a");
              a.href = url;
              a.download = d.fileNama || "lampiran";
              document.body.appendChild(a);
              a.click();
              a.remove();
            });
            preview.appendChild(download);
          }
        } catch (error) {
          preview.textContent = error.message || "Lampiran tidak dapat dimuat.";
        }
      }
    }

    init();
  </script>
<?= $this->endSection() ?>
