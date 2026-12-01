/*
 * FORM SURAT KELUAR ADMIN
 * E-Office BKSDA - Integrasi API CodeIgniter 4
 *
 * POST /api/surat-keluar
 * POST /api/surat-keluar/{id}/file
 * GET  /api/resorts
 *
 * Catatan:
 * - Backend belum mempunyai workflow Draft/Kirim.
 * - Isi surat dan penandatangan terintegrasi melalui API.
 * - Backend hanya menyimpan satu lampiran per surat.
 * - Upload menggunakan Idempotency-Key E14.
 */

"use strict";

(() => {
  const $ = (id) => document.getElementById(id);

  const MAX_FILE_SIZE = 10 * 1024 * 1024;

  const ALLOWED_EXTENSIONS = ["pdf", "docx", "jpg", "jpeg", "png"];

  const API_BASE =
    window.EOfficeAPI?.config?.BASE_URL || "/api";

  const form = $("form-surat");
  const fileInput = $("file-input");
  const sendButton = $("btn-send");
  const draftButton = $("btn-draft");
  const toast = $("toast");
  const toastText = $("toast-text");

  // FIX ADM-02.1
  let attachmentUploaded = false;
  let submissionCompleted = false;

  let selectedFile = null;
  let fileObjectURL = null;

  let isBusy = false;
  let createdSuratId = null;
  let uploadKey = null;
  let toastTimer = null;

  if (!form) {
    console.error("Form Surat Keluar tidak ditemukan.");
    return;
  }

  /* ===========================
     PESAN
  =========================== */

  function showToast(message) {
    if (!toast || !toastText) {
      console.info(message);
      return;
    }

    toastText.textContent = message;
    toast.classList.add("is-show");

    clearTimeout(toastTimer);

    toastTimer = setTimeout(() => {
      toast.classList.remove("is-show");
    }, 5000);
  }

  function showNotice(message, isError = false) {
    let notice = $("surat-api-notice");

    if (!notice) {
      notice = document.createElement("div");
      notice.id = "surat-api-notice";
      notice.setAttribute("role", "status");
      notice.setAttribute("aria-live", "polite");

      notice.style.marginBottom = "16px";
      notice.style.padding = "14px 16px";
      notice.style.borderRadius = "8px";
      notice.style.lineHeight = "1.6";

      form.prepend(notice);
    }

    notice.hidden = false;
    notice.textContent = message;

    notice.style.background = isError ? "#fef2f2" : "#eff6ff";

    notice.style.color = isError ? "#991b1b" : "#1d4ed8";

    notice.style.border = isError ? "1px solid #fecaca" : "1px solid #bfdbfe";
  }

  /* ===========================
     AUTHENTICATION & API
  =========================== */

  function getToken() {
    return (sessionStorage.getItem("eoffice_token") || localStorage.getItem("eoffice_token"));
  }

  function getSession() {
    try {
      const raw =
        sessionStorage.getItem("eoffice_session") ||
        localStorage.getItem("eoffice_session");

      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  function requireAdmin() {
    const session = getSession();

    if (session?.role !== "admin") {
      throw new Error("Halaman ini hanya untuk Administrator.");
    }

    if (!getToken()) {
      throw new Error("Token login tidak ditemukan. Silakan login ulang.");
    }
  }

  async function request(method, endpoint, payload) {
    if (
      typeof EOfficeAPI === "undefined" ||
      !EOfficeAPI.config?.LIVE ||
      typeof EOfficeAPI.request !== "function"
    ) {
      throw new Error("API backend belum aktif.");
    }

    const response = await EOfficeAPI.request(method, endpoint, payload);

    if (response?.status !== true) {
      throw new Error(response?.message || "Permintaan ke backend gagal.");
    }

    return response;
  }

  /* ===========================
     NOMOR SURAT MANUAL
  =========================== */

  function setupNomorSurat() {
    const input = $("nomor-surat");

    if (!input) return;

    input.disabled = false;
    input.readOnly = false;

    input.required = true;

    input.placeholder = "Masukkan nomor surat resmi";

    const hint = input.closest(".form-field")?.querySelector(".form-hint");

    if (hint) {
      hint.textContent =
        "Wajib diisi. Backend saat ini belum " +
        "membuat nomor surat otomatis.";
    }
  }

  /* ===========================
     PILIH RESORT AKTIF
  =========================== */

  function createResortField() {
    if ($("resort-id")) return;

    const field = document.createElement("div");

    field.className = "form-field";

    const label = document.createElement("label");

    label.className = "form-label";
    label.htmlFor = "resort-id";
    label.textContent = "Resort / Unit Kerja *";

    const wrap = document.createElement("div");

    wrap.className = "input-wrap";

    const select = document.createElement("select");

    select.id = "resort-id";
    select.required = true;
    select.disabled = true;

    select.appendChild(new Option("Memuat resort aktif...", ""));

    wrap.appendChild(select);
    field.appendChild(label);
    field.appendChild(wrap);

    const hint = document.createElement("p");

    hint.className = "form-hint";
    hint.textContent = "Surat akan dicatat untuk resort yang dipilih.";

    field.appendChild(hint);

    const agendaField = $("nomor-agenda")?.closest(".form-field");

    if (agendaField) {
      agendaField.insertAdjacentElement("afterend", field);
    } else {
      form.prepend(field);
    }
  }

  async function loadResorts() {
    const select = $("resort-id");

    if (!select) {
      throw new Error("Pilihan resort tidak ditemukan.");
    }

    const response = await request("GET", "/resorts?status=1");

    if (!Array.isArray(response.data)) {
      throw new Error("Format data resort tidak valid.");
    }

    select.replaceChildren();

    select.appendChild(new Option("Pilih resort / unit kerja", ""));

    const activeResorts = response.data.filter(
      (resort) => Number(resort.status ?? 1) === 1,
    );

    for (const resort of activeResorts) {
      const option = new Option(
        `${resort.nama} (${resort.kode})`,
        String(resort.id),
      );

      select.appendChild(option);
    }

    select.disabled = false;

    if (activeResorts.length === 0) {
      throw new Error("Tidak ada resort aktif yang tersedia.");
    }

    console.info("Resort aktif dimuat:", activeResorts.length);
  }

  /* ===========================
     TANGGAL
  =========================== */

  function setupDate() {
    const input = $("tanggal-surat");

    if (!input) return;

    // HTML asli masih mempunyai tanggal
    // contoh statis dari Juli 2026.
    if (!input.value || input.value === "2026-07-09") {
      const now = new Date();

      const year = now.getFullYear();
      const month = String(now.getMonth() + 1).padStart(2, "0");
      const day = String(now.getDate()).padStart(2, "0");

      input.value = `${year}-${month}-${day}`;
    }
  }

  /* ===========================
     FITUR YANG BELUM DIDUKUNG
  =========================== */


  // FIX ADM-02.4 — Integrasi field Surat Keluar.

  let availableSigners = [];

  // FIX ADM-02.5 — Draft Surat Keluar.
  // FIX ADM-02.6 — lampiran draft.
  let storedDraftPath = null;
  // FIX ADM-02.7
  let finalizePending = false;
  let currentDraftId = null;
  let draftBusy = false;
  let draftLoadUncertain = false;
  let openDraftButton = null;

  function setupWorkflowFeatures() {
    if (draftButton) {
      draftButton.disabled = false;
      draftButton.title = "Simpan draft ke database";
    }

    const editor = $("editor-body");

    if (editor) {
      editor.setAttribute("contenteditable", "plaintext-only");
      editor.removeAttribute("aria-disabled");
      editor.dataset.placeholder =
        "Tuliskan ringkasan atau isi surat...";
    }

    // Format rich-text belum disimpan backend.
    document.querySelectorAll(".editor-btn").forEach((button) => {
      button.disabled = true;
      button.title = "Isi surat disimpan sebagai teks biasa.";
    });

    const signer = $("penandatangan");

    if (signer) {
      signer.required = true;
      signer.disabled = true;

      signer.replaceChildren(
        new Option("Memuat pejabat penandatangan...", "")
      );

      signer.addEventListener("change", updateSignerPosition);
    }

    const subtitle = $("dropzone")?.querySelector(".dropzone-sub");

    if (subtitle) {
      subtitle.textContent =
        "PDF, DOCX, JPG, JPEG, PNG — maksimal 10 MB, satu lampiran.";
    }

    if (sendButton) {
      sendButton.textContent = "Simpan Surat Keluar";
    }
  }


  async function draftFileRequest(method, action, file = null) {
    requireAdmin();
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 60000);
    try {
      const headers = {Authorization: `Bearer ${getToken()}`, Accept: method === "GET" ? "*/*" : "application/json"};
      const options = {method, headers, signal: controller.signal, cache: "no-store"};
      if (file) {
        options.body = new FormData();
        options.body.append("file", file, file.name);
      }
      const res = await fetch(`${API_BASE}/surat-keluar/drafts/${currentDraftId}/${action}`, options);
      if (method === "GET" && res.ok) {
        const type = res.headers.get("content-type") || "";
        if (type.includes("json") || type.includes("text/html")) throw new Error("Respons bukan berkas.");
        const blob = await res.blob();
        if (!blob.size) throw new Error("Berkas kosong.");
        return blob;
      }
      const result = await res.json().catch(() => null);
      if (!res.ok || result?.status !== true) throw new Error(result?.message || `HTTP ${res.status}`);
      return result;
    } finally { clearTimeout(timer); }
  }

  async function accessStoredDraftFile(preview) {
    if (draftBusy || isBusy || !storedDraftPath) return;
    const popup = preview ? window.open("about:blank", "_blank") : null;
    if (preview && !popup) { alert("Izinkan pop-up untuk preview."); return; }
    if (popup) popup.opener = null;
    draftBusy = true;
    updateDraftControls();
    try {
      const blob = await draftFileRequest("GET", preview ? "preview" : "file");
      const url = URL.createObjectURL(blob);
      if (popup) popup.location.href = url;
      else {
        const a = document.createElement("a");
        a.href = url; a.download = storedDraftPath.split("/").pop();
        document.body.appendChild(a); a.click(); a.remove();
      }
      setTimeout(() => URL.revokeObjectURL(url), 60000);
    } catch (error) { popup?.close(); showNotice(error.message, true); alert(error.message); }
    finally { draftBusy = false; updateDraftControls(); }
  }

  async function removeStoredDraftFile() {
    if (draftBusy || isBusy || finalizePending || !storedDraftPath || !confirm("Lepas lampiran dari draft? File fisik tetap disimpan.")) return;
    draftBusy = true; updateDraftControls();
    try {
      await draftFileRequest("DELETE", "file");
      storedDraftPath = null;
      showNotice("Lampiran dilepas dari draft.");
    } catch (error) { showNotice(error.message, true); alert(error.message); }
    finally { draftBusy = false; updateDraftControls(); }
  }

  function updateDraftControls() {
    if ($("browse-btn")) $("browse-btn").disabled = draftBusy || isBusy || createdSuratId !== null;
    if (fileInput) fileInput.disabled = draftBusy || isBusy || createdSuratId !== null;
    renderAttachment();
    if (draftButton) {
      draftButton.disabled =
        isBusy || draftBusy ||
        submissionCompleted ||
        createdSuratId !== null ||
        draftLoadUncertain || finalizePending;

      draftButton.textContent = draftBusy
        ? "Memproses..."
        : currentDraftId
          ? "Perbarui Draft"
          : "Simpan Draft";
    }

    if (openDraftButton) {
      openDraftButton.disabled =
        isBusy || draftBusy ||
        submissionCompleted ||
        createdSuratId !== null || finalizePending;
    }

    if (sendButton && !isBusy && !submissionCompleted) {
      sendButton.disabled =
        draftBusy || draftLoadUncertain;
      sendButton.title = currentDraftId !== null ? "Finalisasi draft" : "Simpan surat";
      sendButton.textContent = finalizePending ? "Periksa / Ulang Finalisasi" : "Simpan Surat Keluar";
    }
  }


  // FIX ADM-02.5.1 — Diagnostic penyimpanan draft.

  async function saveDraft(event) {
    event?.preventDefault();

    console.info("[DRAFT] Tombol ditekan", {
      isBusy,
      draftBusy,
      submissionCompleted,
      createdSuratId,
      currentDraftId,
      draftLoadUncertain,
      hasAttachment: Boolean(selectedFile)
    });

    if (
      isBusy ||
      draftBusy ||
      submissionCompleted ||
      createdSuratId !== null
    ) {
      console.warn("[DRAFT] Penyimpanan diblokir oleh state.");
      return;
    }

    if (finalizePending) return;
    if (draftLoadUncertain) {
      showNotice(
        "Periksa Buka Draft sebelum mencoba menyimpan kembali.",
        true
      );
      return;
    }

    const creating = currentDraftId === null;

    let requestStarted = false;

    draftBusy = true;
    updateDraftControls();

    try {
      requireAdmin();

      const payload = buildPayload();

      // Draft boleh memiliki field yang belum diisi.
      for (const key of Object.keys(payload)) {
        if (
          typeof payload[key] === "string" &&
          payload[key].trim() === ""
        ) {
          payload[key] = null;
        }
      }

      for (const key of [
        "resort_id",
        "penandatangan_id"
      ]) {
        if (
          !Number.isSafeInteger(payload[key]) ||
          payload[key] < 1
        ) {
          payload[key] = null;
        }
      }

      const endpoint = creating
        ? "/surat-keluar/drafts"
        : `/surat-keluar/drafts/${currentDraftId}`;

      const method = creating ? "POST" : "PATCH";

      console.info("[DRAFT REQUEST]", {
        method,
        endpoint,
        fields: Object.keys(payload),
        resort_id: payload.resort_id,
        penandatangan_id: payload.penandatangan_id,
        sifat_surat: payload.sifat_surat
      });

      requestStarted = true;

      const result = await request(
        method,
        endpoint,
        payload
      );

      const id = Number(result.data?.id);

      if (!Number.isSafeInteger(id) || id < 1) {
        throw new Error(
          "Server tidak mengembalikan ID draft yang valid."
        );
      }

      currentDraftId = id;
      draftLoadUncertain = false;
      storedDraftPath = result.data?.file_path || null;
      if (selectedFile) {
        showNotice(`Metadata draft ${id} tersimpan. Mengunggah lampiran...`);
        const uploaded = await draftFileRequest("POST", "file", selectedFile);
        if (!uploaded.data?.file_path) throw new Error("Upload tidak mengembalikan file_path.");
        storedDraftPath = uploaded.data.file_path;
        selectedFile = null;
        uploadKey = null;
        revokeFileURL();
      }

      console.info("[DRAFT SUCCESS]", {
        lampiran: Boolean(storedDraftPath),
        status: result.status,
        id
      });

      showNotice(
        `Draft ID ${id} berhasil disimpan ke database.`
      );

      showToast("Draft berhasil disimpan.");

    } catch (error) {
      console.error("[DRAFT ERROR]", {
        message: error.message,
        status: error.status ?? null
      });

      // Pertahankan perlindungan duplikasi jika
      // request mungkin sudah mencapai server.
      if (creating && requestStarted && currentDraftId === null) {
        draftLoadUncertain = true;
      }

      const message =
        (currentDraftId !== null && selectedFile ? "Draft sudah memiliki ID; lampiran belum terkonfirmasi. " : "") +
        (error.message || "Gagal menyimpan draft.") +
        (
          draftLoadUncertain
            ? " Periksa daftar draft sebelum mengulang."
            : ""
        );

      showNotice(message, true);
      alert(message);

    } finally {
      draftBusy = false;
      updateDraftControls();
    }
  }

  function restoreDraft(data) {
    const map = {
      "nomor-agenda": "no_agenda",
      "nomor-surat": "no_surat",
      "tanggal-surat": "tanggal",
      "tujuan-surat": "tujuan",
      "perihal": "perihal",
      "klasifikasi": "klasifikasi",
      "sifat-surat": "sifat_surat",
      "resort-id": "resort_id",
      "penandatangan": "penandatangan_id"
    };

    for (const [id, field] of Object.entries(map)) {
      if ($(id)) {
        $(id).value = String(data[field] ?? "");
      }
    }

    $("editor-body").textContent =
      String(data.isi_surat ?? "");

    storedDraftPath = data.file_path || null;
    currentDraftId = Number(data.id);
    draftLoadUncertain = false;

    updateSignerPosition();
    updateDraftControls();

    showNotice(`Draft ID ${currentDraftId} berhasil dibuka.`);
  }

  async function openDraftList() {
    if (
      isBusy || draftBusy ||
      submissionCompleted ||
      createdSuratId !== null || finalizePending
    ) return;

    draftBusy = true;
    updateDraftControls();

    try {
      requireAdmin();

      const result = await request(
        "GET",
        "/surat-keluar/drafts"
      );

      if (!Array.isArray(result.data)) {
        throw new Error("Daftar draft tidak valid.");
      }

      $("draft-list-panel")?.remove();

      const panel = document.createElement("section");

      panel.id = "draft-list-panel";
      panel.className = "form-card";

      const heading = document.createElement("h3");

      heading.textContent = "Draft Surat Keluar";

      panel.appendChild(heading);

      if (result.data.length === 0) {
        const empty = document.createElement("p");

        empty.textContent = "Belum ada draft tersimpan.";

        panel.appendChild(empty);

        draftLoadUncertain = false;
      }

      for (const item of result.data) {
        const button = document.createElement("button");

        button.type = "button";
        button.className = "btn btn--outline";
        button.style.margin = "6px";

        button.textContent =
          item.perihal ||
          item.no_surat ||
          `Draft #${item.id}`;

        button.addEventListener("click", async () => {
          if (draftBusy || isBusy || submissionCompleted || createdSuratId !== null || finalizePending) return;

          if (!window.confirm(
            "Buka draft ini? Isi form yang belum disimpan akan diganti."
          )) return;

          draftBusy = true;
          updateDraftControls();

          try {
            const detail = await request(
              "GET",
              `/surat-keluar/drafts/${item.id}`
            );

            selectedFile = null;
            uploadKey = null;
            attachmentUploaded = false;

            revokeFileURL();
            renderAttachment();

            restoreDraft(detail.data);
            renderAttachment();
            panel.remove();

          } catch (error) {
            showNotice(error.message, true);

          } finally {
            draftBusy = false;
            updateDraftControls();
          }
        });

        panel.appendChild(button);
      }

      form.prepend(panel);
      panel.scrollIntoView({block: "center", behavior: "smooth"});

    } catch (error) {
      showNotice(error.message, true);

    } finally {
      draftBusy = false;
      updateDraftControls();
    }
  }

  function setupDraftActions() {
    if (!draftButton) {
      throw new Error("Tombol Simpan Draft tidak ditemukan.");
    }

    draftButton.addEventListener("click", saveDraft);

    openDraftButton = document.createElement("button");

    openDraftButton.id = "btn-open-draft";
    openDraftButton.type = "button";
    openDraftButton.className = "btn btn--outline";
    openDraftButton.textContent = "Buka Draft";

    draftButton.after(openDraftButton);

    openDraftButton.addEventListener("click", openDraftList);

    updateDraftControls();
  }

  function updateSignerPosition() {
    const selected = availableSigners.find(
      (user) => String(user.id) === fieldValue("penandatangan")
    );

    const position = $("jabatan-text");

    if (position) {
      position.textContent = selected
        ? (selected.jabatan || "Jabatan belum tercatat")
        : "Pilih pejabat penandatangan";
    }
  }

  async function loadSigners() {
    const select = $("penandatangan");

    if (!select) {
      throw new Error("Dropdown penandatangan tidak ditemukan.");
    }

    const response = await request(
      "GET",
      "/surat-keluar/penandatangan"
    );

    if (!Array.isArray(response.data)) {
      throw new Error("Format data penandatangan tidak valid.");
    }

    availableSigners = response.data;

    select.replaceChildren(
      new Option("Pilih pejabat penandatangan", "")
    );

    for (const user of availableSigners) {
      const option = new Option(
        user.name + (user.jabatan ? " — " + user.jabatan : ""),
        String(user.id)
      );

      select.appendChild(option);
    }

    if (availableSigners.length === 0) {
      select.disabled = true;

      throw new Error(
        "Tidak ada pejabat penandatangan yang memenuhi persyaratan."
      );
    }

    select.disabled = false;
    updateSignerPosition();

    console.info(
      "Penandatangan aktual dimuat:",
      availableSigners.length
    );
  }

  /* ===========================
     VALIDASI FORM
  =========================== */

  function fieldValue(id) {
    return String($(id)?.value || "").trim();
  }

  function validateForm() {
    const fields = [
      ["nomor-surat", "Nomor surat"],
      ["nomor-agenda", "Nomor agenda"],
      ["tanggal-surat", "Tanggal surat"],
      ["tujuan-surat", "Tujuan surat"],
      ["perihal", "Perihal"],
      ["resort-id", "Resort"],
      ["sifat-surat", "Sifat surat"],
      ["klasifikasi", "Klasifikasi arsip"],
      ["penandatangan", "Penandatangan"],
    ];

    for (const [id, label] of fields) {
      const element = $(id);

      if (!element || !fieldValue(id)) {
        showNotice(`${label} wajib diisi.`, true);

        element?.focus();
        return false;
      }
    }

    if (fieldValue("sifat-surat") === "rahasia") { showNotice("Kebijakan akses surat rahasia belum tersedia.", true); alert("Kebijakan akses surat rahasia belum tersedia."); return false; }
    const date = fieldValue("tanggal-surat");

    if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) {
      showNotice("Tanggal harus menggunakan format YYYY-MM-DD.", true);

      $("tanggal-surat")?.focus();

      return false;
    }


    const editorContent = String(
      $("editor-body")?.innerText || ""
    ).trim();

    if (!editorContent) {
      showNotice("Isi surat wajib diisi.", true);
      $("editor-body")?.focus();
      return false;
    }

    if (editorContent.length > 100000) {
      showNotice("Isi surat maksimal 100.000 karakter.", true);
      return false;
    }

    const signerValid = availableSigners.some(
      (user) => String(user.id) === fieldValue("penandatangan")
    );

    if (!signerValid) {
      showNotice("Penandatangan tidak valid.", true);
      return false;
    }

    return true;
  }

  function buildPayload() {
    return {
      no_agenda: fieldValue("nomor-agenda"),

      no_surat: fieldValue("nomor-surat"),

      tanggal: fieldValue("tanggal-surat"),

      tujuan: fieldValue("tujuan-surat"),

      perihal: fieldValue("perihal"),

      klasifikasi: fieldValue("klasifikasi") || "",

      resort_id: Number(fieldValue("resort-id")),

      sifat_surat: fieldValue("sifat-surat"),

      isi_surat: String(
        $("editor-body")?.innerText || ""
      ).trim(),

      penandatangan_id: Number(
        fieldValue("penandatangan")
      ),
    };
  }

  /* ===========================
     FILE VALIDATION
  =========================== */

  function validateFile(file) {
    if (!(file instanceof File)) {
      throw new Error("File lampiran tidak valid.");
    }

    const ext = file.name.split(".").pop().toLowerCase();

    if (!ALLOWED_EXTENSIONS.includes(ext)) {
      throw new Error("Lampiran harus PDF, DOCX, JPG, JPEG atau PNG.");
    }

    if (file.size === 0 || file.size > MAX_FILE_SIZE) {
      throw new Error(
        "Ukuran lampiran harus lebih dari 0 " + "dan maksimal 10 MB.",
      );
    }

    return true;
  }

  function formatSize(bytes) {
    return (bytes / (1024 * 1024)).toFixed(2) + " MB";
  }

  /* ===========================
     PREVIEW LOKAL
  =========================== */

  function revokeFileURL() {
    if (fileObjectURL) {
      URL.revokeObjectURL(fileObjectURL);

      fileObjectURL = null;
    }
  }

  function previewSelectedFile() {
    if (!selectedFile) return;

    const ext = selectedFile.name.split(".").pop().toLowerCase();

    if (ext === "docx") {
      showNotice(
        "DOCX tidak dapat dipreview langsung. " +
          "Lampiran tetap bisa diunggah.",
        false,
      );
      return;
    }

    revokeFileURL();

    fileObjectURL = URL.createObjectURL(selectedFile);

    const opened = window.open(fileObjectURL, "_blank", "noopener,noreferrer");

    if (!opened) {
      showToast("Izinkan pop-up untuk melihat preview.");
    }
  }

  /* ===========================
     RENDER FILE TERPILIH
  =========================== */

  function renderAttachment() {
    const list = $("attachment-list");
    const count = $("attachment-count");

    if (count) {
      count.textContent = selectedFile || storedDraftPath ? "1" : "0";
    }

    if (!list) return;

    list.replaceChildren();

    if (!selectedFile && storedDraftPath) {
      const wrapper = document.createElement("div");
      wrapper.className = "attachment-item attachment-item--muted";
      const info = document.createElement("div");
      info.className = "attachment-info";
      const name = document.createElement("span"); name.className = "attachment-name";
      name.textContent = "Lampiran draft (" + storedDraftPath.split(".").pop().toUpperCase() + ")";
      const meta = document.createElement("span"); meta.className = "attachment-meta";
      meta.textContent = "Tersimpan di server";
      info.append(name, meta); wrapper.append(info);
      const actions = document.createElement("div"); actions.className = "attachment-actions";
      for (const [label, callback] of [["Lihat", () => accessStoredDraftFile(true)], ["Unduh", () => accessStoredDraftFile(false)], ["Hapus", removeStoredDraftFile]]) {
        if (label === "Lihat" && storedDraftPath.endsWith(".docx")) continue;
        const btn = document.createElement("button"); btn.type = "button"; btn.className = "icon-btn"; btn.textContent = label;
        btn.disabled = draftBusy || isBusy; btn.addEventListener("click", callback); actions.append(btn);
      }
      wrapper.append(actions); list.append(wrapper); return;
    }
    if (!selectedFile) {
      const empty = document.createElement("p");

      empty.className = "form-hint";
      empty.textContent = submissionCompleted && currentDraftId !== null ? "Registrasi selesai. Periksa lampiran melalui detail surat resmi." : "Belum ada berkas terlampir.";

      list.appendChild(empty);
      return;
    }

    const wrapper = document.createElement("div");
    wrapper.className = "attachment-item attachment-item--muted";

    const info = document.createElement("div");
    info.className = "attachment-info";

    const name = document.createElement("span");
    name.className = "attachment-name";
    name.textContent = selectedFile.name;

    const meta = document.createElement("span");
    meta.className = "attachment-meta";

    meta.textContent =
      `${formatSize(selectedFile.size)} • ` +
      (attachmentUploaded
        ? "Berhasil diunggah"
        : isBusy && createdSuratId
          ? "Mengunggah lampiran..."
          : createdSuratId
            ? "Upload belum terkonfirmasi"
            : storedDraftPath ? "Pengganti belum disimpan; lampiran lama tetap aktif" : "Menunggu surat disimpan");

    info.appendChild(name);
    info.appendChild(meta);

    const actions = document.createElement("div");
    actions.className = "attachment-actions";

    const previewButton = document.createElement("button");
    previewButton.type = "button";
    previewButton.className = "icon-btn";
    previewButton.textContent = "Lihat";

    previewButton.addEventListener("click", previewSelectedFile);

    const removeButton = document.createElement("button");
    removeButton.type = "button";
    removeButton.className = "icon-btn icon-btn--danger";
    removeButton.textContent = "Hapus";

    removeButton.disabled = isBusy || draftBusy || createdSuratId !== null;

    removeButton.addEventListener("click", () => {
      if (isBusy || draftBusy || createdSuratId !== null) return;

      selectedFile = null;
      uploadKey = null;

      revokeFileURL();
      renderAttachment();
    });

    actions.appendChild(previewButton);
    actions.appendChild(removeButton);

    wrapper.appendChild(info);
    wrapper.appendChild(actions);

    list.appendChild(wrapper);
  }

  function chooseFile(file) {
    if (isBusy || draftBusy || submissionCompleted || finalizePending) return;
    if (createdSuratId !== null) {
      showNotice(
        "Surat sudah dibuat. Untuk menghindari " +
          "duplikasi, file tidak dapat diganti " +
          "di sesi ini.",
        true,
      );
      return;
    }

    try {
      validateFile(file);

      attachmentUploaded = false;
      selectedFile = file;

      // Satu key per percobaan unggah logis.
      // Tetap sama bila request upload diulang.
      uploadKey = crypto.randomUUID();

      renderAttachment();

      showNotice(
        `Berkas "${file.name}" siap diunggah ` + "setelah surat disimpan.",
      );
    } catch (error) {
      showNotice(error.message, true);
    }
  }

  function setupFileInput() {
    $("browse-btn")?.addEventListener("click", () => fileInput?.click());

    fileInput?.addEventListener("change", () => {
      const file = fileInput.files?.[0];

      if (file) {
        chooseFile(file);
      }

      fileInput.value = "";
    });

    const dropzone = $("dropzone");

    if (!dropzone) return;

    ["dragenter", "dragover"].forEach((eventName) => {
      dropzone.addEventListener(eventName, (event) => {
        event.preventDefault();
        dropzone.classList.add("is-over");
      });
    });

    ["dragleave", "drop"].forEach((eventName) => {
      dropzone.addEventListener(eventName, (event) => {
        event.preventDefault();
        dropzone.classList.remove("is-over");
      });
    });

    dropzone.addEventListener("drop", (event) => {
      const file = event.dataTransfer?.files?.[0];

      if (file) {
        chooseFile(file);
      }
    });

    dropzone.addEventListener("click", (event) => {
      if (
        event.target === dropzone ||
        event.target.closest(".dropzone-title, .dropzone-sub, .dropzone-icon")
      ) {
        fileInput?.click();
      }
    });
  }

  /* ===========================
     CREATE SURAT
  =========================== */

  async function createSurat() {
    const payload = buildPayload();

    const result = await request("POST", "/surat-keluar", payload);

    const id = Number(result.data?.id);

    if (!Number.isSafeInteger(id) || id < 1) {
      throw new Error(
        "Surat mungkin sudah dibuat, tetapi " +
          "server tidak mengembalikan ID valid. " +
          "Periksa daftar surat sebelum mencoba lagi.",
      );
    }

    return id;
  }

  /* ===========================
     UPLOAD FILE E14
  =========================== */

  async function uploadAttachment() {
    if (!selectedFile) return;

    if (!createdSuratId || !uploadKey) {
      throw new Error("ID surat atau Idempotency-Key belum tersedia.");
    }

    const token = getToken();

    if (!token) {
      throw new Error("Token login tidak ditemukan.");
    }

    const formData = new FormData();

    // Backend membaca getFile("file")
    formData.append("file", selectedFile, selectedFile.name);

    const controller = new AbortController();

    const timeout = setTimeout(() => controller.abort(), 60000);

    try {
      const response = await fetch(
        `${API_BASE}/surat-keluar/${createdSuratId}/file`,
        {
          method: "POST",

          headers: {
            Authorization: `Bearer ${token}`,

            "Idempotency-Key": uploadKey,

            Accept: "application/json",
          },

          body: formData,
          signal: controller.signal,
        },
      );

      let result;

      try {
        result = await response.json();
      } catch {
        throw new Error("Server tidak mengembalikan respons upload JSON.");
      }

      if (!response.ok || result?.status !== true) {
        throw new Error(
          result?.message || `Upload gagal (HTTP ${response.status}).`,
        );
      }

      return result.data;
    } catch (error) {
      if (error.name === "AbortError") {
        throw new Error(
          "Upload melewati batas waktu. " +
            "Periksa lampiran surat sebelum mengulang.",
        );
      }

      throw error;
    } finally {
      clearTimeout(timeout);
    }
  }

  /* ===========================
     SUBMIT
  =========================== */

  function setBusy(busy) {
    isBusy = busy;

    if (sendButton) {
      sendButton.disabled = busy || submissionCompleted;

      if (submissionCompleted) {
        sendButton.textContent = "Berhasil Disimpan";
      } else if (busy) {
        sendButton.textContent = "Memproses...";
      } else {
        sendButton.textContent =
          createdSuratId && selectedFile
            ? "Coba Unggah Lagi"
            : "Simpan Surat Keluar";
      }
    }

    if ($("browse-btn")) {
      $("browse-btn").disabled = busy || createdSuratId !== null;
    }

    renderAttachment();
  }

  async function finalizeDraft() {
    if (!finalizePending) {
      if (!validateForm()) return;
      if (fieldValue("sifat-surat") === "rahasia") { alert("Kebijakan akses surat rahasia belum tersedia."); return; }
      if (!confirm("Registrasikan draft sebagai surat resmi? Notifikasi akan dibuat.")) return;
    }
    draftBusy = true;
    updateDraftControls();
    try {
      requireAdmin();
      if (!finalizePending) {
        const saved = await request("PATCH", `/surat-keluar/drafts/${currentDraftId}`, buildPayload());
        storedDraftPath = saved.data?.file_path || null;
        if (selectedFile) {
          const uploaded = await draftFileRequest("POST", "file", selectedFile);
          if (!uploaded.data?.file_path) throw new Error("Upload belum terkonfirmasi.");
          storedDraftPath = uploaded.data.file_path;
          selectedFile = null; uploadKey = null; revokeFileURL();
        }
        finalizePending = true;
      }
      const result = await request("POST", `/surat-keluar/drafts/${currentDraftId}/finalize`, {});
      const id = Number(result.data?.id);
      if (!Number.isSafeInteger(id) || id < 1) throw new Error("ID surat tidak valid.");
      createdSuratId = id; submissionCompleted = true; finalizePending = false;
      storedDraftPath = null;
      form.querySelectorAll("input, select").forEach(el => el.disabled = true);
      $("editor-body")?.setAttribute("contenteditable", "false");
      if (sendButton) { sendButton.disabled = true; sendButton.textContent = "Berhasil Disimpan"; }
      showNotice(`Draft berhasil menjadi Surat Keluar ID ${id}. Lampiran tersedia melalui detail surat.`);
      alert(`Surat Keluar ID ${id} berhasil diregistrasikan.`);
      console.info("[FINALIZE SUCCESS]", {id, draftId: currentDraftId});
    } catch (error) {
      const message = error.message || "Finalisasi gagal.";
      console.error("[FINALIZE ERROR]", message);
      // A successful GET of the active draft establishes it has not yet finalized at that instant.
      // Keep retry-only mode on ambiguous finalization; refresh to edit after a definite rejection.
      showNotice(message + (finalizePending ? " Ulangi finalisasi draft yang sama atau periksa daftar surat sebelum refresh." : " Draft belum difinalisasi."), true);
      alert(message);
    } finally {
      draftBusy = false;
      updateDraftControls();
    }
  }

  async function handleSubmit(event) {
    event.preventDefault();
    let completed = false;

    if (
      isBusy || draftBusy ||
      submissionCompleted ||
      draftLoadUncertain
    ) return;

    if (currentDraftId !== null) {
      await finalizeDraft();
      return;
    }

    try {
      requireAdmin();

      // Setelah surat tercipta, jangan POST ulang.
      if (!createdSuratId && !validateForm()) {
        return;
      }

      setBusy(true);
      updateDraftControls();

      if (!createdSuratId) {
        showNotice("Menyimpan Surat Keluar...");

        createdSuratId = await createSurat();

        // Setelah surat berhasil dibuat, data
        // tidak boleh disimpan ulang melalui POST.
        form.querySelectorAll("input, select").forEach((element) => {
          if (element !== fileInput) {
            element.disabled = true;
          }
        });

        $("editor-body")?.setAttribute(
          "contenteditable", "false"
        );

        console.info("Surat Keluar tercatat:", createdSuratId);
      }

      if (selectedFile) {
        showNotice(
          `Surat ID ${createdSuratId} tersimpan. ` + "Mengunggah lampiran...",
        );

        await uploadAttachment();
        attachmentUploaded = true;
        renderAttachment();
      }

      completed = true;
      submissionCompleted = true;

      showNotice(
        `Berhasil! Surat Keluar ID ${createdSuratId} ` +
          (selectedFile
            ? "dan lampirannya sudah tersimpan."
            : "sudah tersimpan tanpa lampiran."),
      );

      showToast("Surat Keluar berhasil dicatat.");

      if (sendButton) {
        sendButton.disabled = true;
        sendButton.textContent = "Berhasil Disimpan";
      }

      console.info("Integrasi Surat Keluar berhasil:", {
        id: createdSuratId,
        lampiran: Boolean(selectedFile),
      });
    } catch (error) {
      console.error("Simpan Surat Keluar gagal:", error);

      if (createdSuratId) {
        showNotice(
          `Surat ID ${createdSuratId} sudah tercatat, ` +
            "tetapi upload belum terkonfirmasi. " +
            error.message +
            " Jangan membuat surat baru. " +
            "Periksa detail surat atau coba ulangi upload.",
          true,
        );
      } else {
        showNotice(
          error.message +
            " Jika request pembuatan sempat terkirim, " +
            "periksa daftar surat sebelum mengulangi.",
          true,
        );
      }
    } finally {
      setBusy(false);
      updateDraftControls();

      if (completed && sendButton) {
        sendButton.disabled = true;
        sendButton.textContent = "Berhasil Disimpan";
      }
    }
  }

  /* ===========================
     INIT
  =========================== */

  async function init() {
    try {
      requireAdmin();

      setupNomorSurat();
      setupDate();

      createResortField();
      setupWorkflowFeatures();

      setupFileInput();

      form.addEventListener("submit", handleSubmit);

      $("btn-cancel")?.addEventListener("click", () => {
        if (draftBusy || isBusy || finalizePending) { alert("Periksa status finalisasi terlebih dahulu."); return; }
        window.location.href = "/admin/input-surat";
      });

      renderAttachment();

      await Promise.all([
        loadResorts(),
        loadSigners()
      ]);

      setupDraftActions();

      console.info("Form Surat Keluar Admin siap.");
    } catch (error) {
      console.error("Inisialisasi form gagal:", error);

      showNotice(error.message, true);

      if (sendButton) {
        sendButton.disabled = true;
      }
    }
  }

  window.addEventListener("pagehide", revokeFileURL);

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init, { once: true });
  } else {
    init();
  }
})();
