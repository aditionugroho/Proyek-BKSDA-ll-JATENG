<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>
Detail Surat - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/detail-generic.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<nav class="dg-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= base_url('admin/dashboard') ?>">Dashboard</a>
      <span class="dg-breadcrumb-sep">&gt;</span>
      <a href="<?= base_url('admin/input-surat') ?>">Input Surat</a>
      <span class="dg-breadcrumb-sep">&gt;</span>
      <span class="dg-breadcrumb-current" id="dg-crumb">Detail Surat</span>
    </nav>

    <a href="<?= base_url('admin/input-surat') ?>" class="dg-back">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
      Kembali ke Input Surat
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module">
    // FIX ADM-02.8 — detail aktual berdasarkan ID.
    async function loadDetail(id, jenis) {
      const api = window.EOfficeAPI;
      if (!api?.config.LIVE) throw new Error("API LIVE tidak tersedia.");
      const result = await (jenis === "KELUAR"
        ? api.getSuratKeluarDetail(id) : api.getSuratMasukDetail(id));
      const item = result.data;
      if (result.status !== true || !item || Number(item.id) !== id)
        throw new Error("Surat tidak ditemukan.");
      return { id, jenis, nomor: item.no_surat || item.nomor || "-",
        pihak: (jenis === "KELUAR" ? item.tujuan : item.asal) || "-",
        perihal: item.perihal || "-", tanggal: item.tanggal || "-",
        status: item.status || "Terdaftar", file_path: item.file_path,
        raw: item };
    }

    async function init() {
      const params = new URLSearchParams(location.search);
      const id = Number(params.get("id"));
      const jenis = String(params.get("jenis") || "").toUpperCase();

      if (!Number.isSafeInteger(id) || id < 1 ||
          !["MASUK", "KELUAR"].includes(jenis)) {
        document.getElementById("dg-title").textContent =
          "Parameter detail surat tidak valid";
        return;
      }
      let d;
      try {
        d = await loadDetail(id, jenis);
      } catch (e) {
        document.getElementById("dg-title").textContent = "Gagal memuat detail surat";
        return;
      }

      document.getElementById("dg-crumb").textContent = d.nomor;
      document.getElementById("dg-title").textContent = d.perihal;
      document.getElementById("dg-sub").textContent = `${d.pihak} \u2022 ${d.tanggal}`;

      const badge = document.getElementById("dg-badge");
      badge.textContent = d.status;
      badge.className = "dg-badge dg-badge--green";

      const rows = [
        ["Nomor Surat", d.nomor, true],
        ["Jenis", d.jenis],
        ["Pengirim / Penerima", d.pihak],
        ["Tanggal", d.tanggal],
        ["Status", d.status]
      ];

      // ADM03-BUG-006: metadata aktual surat masuk.
      if (d.jenis === "MASUK") {
        const raw = d.raw || {};

        const sifat = raw.sifat_surat
          ? String(raw.sifat_surat)
          : "";

        const sifatLabel = sifat
          ? sifat.charAt(0).toUpperCase() + sifat.slice(1)
          : "Belum tersedia";

        rows.splice(1, 0,
          ["Nomor Agenda", raw.no_agenda || "-", true]
        );

        rows.push(
          ["Tanggal Diterima", raw.tanggal_diterima || "Belum tersedia"],
          ["Sifat Surat", sifatLabel],
          ["Perihal", d.perihal || "-"],
          ["Klasifikasi", raw.klasifikasi || "Belum diklasifikasikan"],
          ["ID Resort", String(raw.resort_id ?? "Belum tersedia")]
        );
      }

      const info = document.getElementById("dg-info");
      info.replaceChildren();
      for (const [label, value, mono] of rows) {
        const field = document.createElement("div");
        field.className = "dg-field";
        const l = document.createElement("p"); l.className = "dg-label"; l.textContent = label;
        const v = document.createElement("p"); v.className = "dg-value" + (mono ? " dg-value--mono" : "");
        v.textContent = value; field.append(l, v); info.append(field);
      }

      // Lampiran tersedia untuk Surat Masuk dan Surat Keluar.
      const jenisSurat = String(d.jenis || "").toUpperCase();
      const hasAttachment = Boolean(d.file_path || d.raw?.file_path);

      if (["MASUK", "KELUAR"].includes(jenisSurat) && hasAttachment) {
        const container = document.createElement("div");
        container.id = "dg-attachment-actions";
        container.style.cssText =
          "display:flex;gap:12px;flex-wrap:wrap;margin-top:24px";

        const previewButton = document.createElement("button");
        previewButton.type = "button";
        previewButton.textContent = "Lihat Lampiran";
        previewButton.className = "dg-attachment-btn";
        previewButton.style.cssText =
          "padding:12px 18px;border:0;border-radius:8px;" +
          "background:#2563eb;color:white;cursor:pointer";

        const downloadButton = document.createElement("button");
        downloadButton.type = "button";
        downloadButton.textContent = "Unduh Lampiran";
        downloadButton.className = "dg-attachment-btn";
        downloadButton.style.cssText =
          "padding:12px 18px;border:1px solid #2563eb;" +
          "border-radius:8px;background:white;color:#2563eb;cursor:pointer";

        const dialog = document.createElement("dialog");
        dialog.style.cssText = "width:min(1000px,92vw);max-height:90vh;padding:20px;border:1px solid #aaa;border-radius:12px;background:white;color:#172033";
        dialog.setAttribute("aria-label", "Preview lampiran surat");
        const heading = document.createElement("h2"); heading.textContent = "Preview Lampiran Surat";
        const content = document.createElement("div");
        const close = document.createElement("button"); close.type = "button"; close.textContent = "Tutup";
        const save = document.createElement("button"); save.type = "button"; save.textContent = "Unduh Lampiran";
        const actions = document.createElement("div"); actions.style.cssText = "display:flex;gap:12px;margin-top:12px;justify-content:flex-end";
        actions.append(close, save); dialog.append(heading, content, actions); document.body.append(dialog);
        let previewUrl = null;
        close.onclick = () => dialog.close();
        save.onclick = () => handleAttachment(true);
        dialog.addEventListener("close", () => {
          content.replaceChildren();
          if (previewUrl) URL.revokeObjectURL(previewUrl);
          previewUrl = null;
        });
        const filename = String(d.file_path || d.raw?.file_path || "").split(/[\\/]/).pop() || `lampiran-surat-${d.id}`;
        async function handleAttachment(download) {
          const buttons = [previewButton, downloadButton, save];
          buttons.forEach(button => button.disabled = true);
          const controller = new AbortController();
          const timer = setTimeout(() => controller.abort(), 60000);
          try {
            const api = window.EOfficeAPI;
            const token = api?.getToken();
            if (!token) throw new Error("Sesi login tidak ditemukan.");
            if (!download) {
              content.textContent = "Memuat lampiran...";
              dialog.showModal();
              if (!/\.(pdf|jpe?g|png)$/i.test(filename)) {
                content.textContent = "Format ini tidak mendukung preview. Silakan unduh lampiran.";
                return;
              }
            }
            const resource = jenisSurat === "KELUAR" ? "surat-keluar" : "surat-masuk";
            const response = await fetch(`${api.config.BASE_URL}/${resource}/${d.id}/${download ? "file" : "preview"}`, {
              headers: { Authorization: `Bearer ${token}` }, cache: "no-store", signal: controller.signal
            });
            if (!response.ok) {
              const error = await response.json().catch(() => ({}));
              throw new Error(error.message || `Gagal mengambil lampiran (HTTP ${response.status}).`);
            }
            const blob = await response.blob();
            const mime = blob.type.split(";")[0].toLowerCase();
            if (!blob.size || /json|html|javascript|xml/.test(mime)) throw new Error("Respons bukan file lampiran yang valid.");
            if (download) {
              const url = URL.createObjectURL(blob);
              const anchor = document.createElement("a"); anchor.href = url; anchor.download = filename;
              document.body.append(anchor); anchor.click(); anchor.remove();
              setTimeout(() => URL.revokeObjectURL(url), 60000);
            } else {
              if (!dialog.open) return;
              if (!["application/pdf", "image/jpeg", "image/png"].includes(mime)) throw new Error("MIME preview tidak didukung. Silakan unduh.");
              previewUrl = URL.createObjectURL(blob);
              const viewer = document.createElement(mime === "application/pdf" ? "iframe" : "img");
              viewer.title = "Preview lampiran";
              if (mime !== "application/pdf") viewer.alt = "Lampiran surat";
              viewer.style.cssText = mime === "application/pdf" ? "width:100%;height:65vh;border:0" : "display:block;max-width:100%;max-height:65vh;margin:auto";
              viewer.src = previewUrl; content.replaceChildren(viewer);
            }
          } catch (error) {
            const message = error.name === "AbortError" ? "Waktu pengambilan lampiran habis." : error.message;
            console.error("Gagal mengakses lampiran:", error);
            if (!download && dialog.open) content.textContent = message;
            else alert(message);
          } finally {
            clearTimeout(timer); buttons.forEach(button => button.disabled = false);
          }
        }

        previewButton.addEventListener("click", () => {
          handleAttachment(false);
        });

        downloadButton.addEventListener("click", () => {
          handleAttachment(true);
        });

        container.append(previewButton, downloadButton);

        document.getElementById("dg-info").after(container);
      }

      document.title = `${d.perihal} - E-Office SKSDA`;
    }

    init();
  </script>
<?= $this->endSection() ?>
