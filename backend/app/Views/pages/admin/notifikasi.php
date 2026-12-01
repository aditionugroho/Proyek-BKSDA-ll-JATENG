<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>
Notifikasi Admin - E-Office SKSDA
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/admin-notifikasi.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- ===== 1. HEADER ===== -->
    <nav class="nt-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= base_url('admin/dashboard') ?>">Dashboard</a>
      <span aria-hidden="true">&gt;</span>
      <span class="nt-breadcrumb-current">Notifikasi</span>
    </nav>

    <section class="nt-head">
      <div>
        <h1 class="nt-title">Notifikasi</h1>
        <p class="nt-desc">Pembaruan sistem, registrasi akun, dan aktivitas administrasi terbaru.</p>
      </div>
      <button type="button" class="nt-btn nt-btn--outline" id="btn-read-all">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L7 17l-4-4"></path><path d="M22 10l-7.5 7.5L12 15"></path></svg>
        Tandai Semua Dibaca
      </button>
    </section>

    <!-- ===== 2. STAT CARD ===== -->
    <section class="nt-stats" id="nt-stats" aria-label="Ringkasan notifikasi">
      <div class="nt-stat">
        <span class="nt-stat-icon blue">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </span>
        <div>
          <p class="nt-stat-value" id="nt-total">0</p>
          <p class="nt-stat-label">Total Notifikasi</p>
        </div>
      </div>
      <div class="nt-stat">
        <span class="nt-stat-icon amber">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </span>
        <div>
          <p class="nt-stat-value" id="nt-unread">0</p>
          <p class="nt-stat-label">Belum Dibaca</p>
        </div>
      </div>
      <div class="nt-stat">
        <span class="nt-stat-icon green">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
        </span>
        <div>
          <p class="nt-stat-value" id="nt-regcount">0</p>
          <p class="nt-stat-label">Registrasi Akun</p>
        </div>
      </div>
    </section>

    <!-- ===== 3. BAR FILTER ===== -->
    <section class="nt-filter-card">
      <nav class="nt-tabs" id="nt-tabs" aria-label="Filter kategori notifikasi">
        <button type="button" class="nt-tab is-active" data-filter="all">Semua</button>
        <button type="button" class="nt-tab" data-filter="unread">Belum Dibaca</button>
        <button type="button" class="nt-tab" data-filter="Registrasi">Registrasi</button>
        <button type="button" class="nt-tab" data-filter="Surat">Surat</button>
        <button type="button" class="nt-tab" data-filter="Sistem">Sistem</button>
      </nav>

      <div class="nt-filter-right">
        <div class="nt-search">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <input type="search" id="nt-search" placeholder="Cari dalam notifikasi..." aria-label="Cari notifikasi" />
        </div>
      </div>
    </section>

    <!-- ===== 3. LIST NOTIFIKASI ===== -->
    <section class="nt-list" id="nt-list" aria-label="Daftar notifikasi"></section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>

(() => {
  "use strict";

  const $ = id => document.getElementById(id);

  const PAGE_SIZE = 50;
  const DISPLAY_SIZE = 20;
  const MAX_SERVER_PAGES = 200;

  let rows = [];
  let total = null;
  let unread = null;
  let filter = "all";
  let search = "";
  let displayPage = 1;
  let busy = false;
  let state = "loading";
  let notice = "";

  function integer(value) {
    if (typeof value === "string" &&
        /^\d+$/.test(value)) {
      value = Number(value);
    }
    if (!Number.isSafeInteger(value) || value < 0) {
      throw new Error("Angka response tidak valid.");
    }
    return value;
  }

  function assertSuccess(response) {
    if (!response || response.status !== true) {
      throw new Error("Response API tidak valid.");
    }
    return response;
  }

  function category(type) {
    const t = String(type || "").toLowerCase();

    if (/registr|pendaftar|register/.test(t)) {
      return "Registrasi";
    }

    if (/surat|disposisi/.test(t)) {
      return "Surat";
    }

    if (/sistem|system|backup|pengumuman/.test(t)) {
      return "Sistem";
    }

    return "Lainnya";
  }

  function normalize(row) {
    if (!row || typeof row !== "object") {
      throw new Error("Record notifikasi tidak valid.");
    }

    const id = integer(row.id);

    if (id < 1) {
      throw new Error("ID tidak valid.");
    }

    if (![0, 1, "0", "1"].includes(row.is_read)) {
      throw new Error("Status baca tidak valid.");
    }

    if (typeof row.judul !== "string" ||
        typeof row.pesan !== "string" ||
        typeof row.tipe !== "string" ||
        typeof row.created_at !== "string") {
      throw new Error("Field notifikasi tidak valid.");
    }

    return {
      id: String(id),
      judul: row.judul,
      teks: row.pesan,
      tipe: row.tipe,
      kategori: category(row.tipe),
      waktu: row.created_at,
      dibaca: Number(row.is_read) === 1
    };
  }

  function parsePage(response, expectedPage) {
    assertSuccess(response);

    if (!Array.isArray(response.data) ||
        !response.pagination) {
      throw new Error("Pagination tidak tersedia.");
    }

    const p = response.pagination;

    const current = integer(p.current_page);
    const perPage = integer(p.per_page);
    const count = integer(p.total);
    const last = integer(p.last_page);

    if (current !== expectedPage ||
        perPage !== PAGE_SIZE ||
        response.data.length > PAGE_SIZE ||
        last !== Math.ceil(count / PAGE_SIZE) &&
        !(count === 0 && last === 1)) {
      throw new Error("Metadata pagination tidak konsisten.");
    }

    return {
      rows: response.data.map(normalize),
      total: count,
      last: Math.max(1, last)
    };
  }

  function parseUnread(response) {
    assertSuccess(response);
    return integer(response.data?.unread_count);
  }

  function matches(row, selected, query) {
    if (selected === "unread" && row.dibaca) {
      return false;
    }

    if (selected !== "all" &&
        selected !== "unread" &&
        row.kategori !== selected) {
      return false;
    }

    return (
      row.judul + " " + row.teks
    ).toLowerCase().includes(
      String(query || "").trim().toLowerCase()
    );
  }

  function timeLabel(value) {
    const date = new Date(
      value.replace(" ", "T")
    );

    if (!Number.isFinite(date.getTime())) {
      return "Waktu tidak valid";
    }

    return date.toLocaleString("id-ID");
  }

  // Preserve existing icon artwork.
  const ICONS = {
      database: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>',
      mail: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
      alert: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
      megaphone: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>',
      userPlus: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>'
    };

  function element(tag, className, text) {
    const node = document.createElement(tag);

    if (className) node.className = className;

    if (text !== undefined) {
      node.textContent = String(text);
    }

    return node;
  }

  function button(label, handler) {
    const node = element(
      "button", "nt-btn nt-btn--outline", label
    );

    node.type = "button";
    node.disabled = busy;
    node.addEventListener("click", handler);

    return node;
  }

  function setStats() {
    $("nt-total").textContent =
      total === null ? "—" : String(total);

    $("nt-unread").textContent =
      unread === null ? "—" : String(unread);

    $("nt-regcount").textContent =
      state === "ready"
        ? String(rows.filter(
            row => row.kategori === "Registrasi"
          ).length)
        : "—";

    $("btn-read-all").disabled =
      busy || state !== "ready" || unread === 0;
  }

  function render() {
    setStats();

    const list = $("nt-list");
    list.replaceChildren();

    if (notice) {
      const info = element("p", "nt-empty", notice);
      info.setAttribute("role", "status");
      list.append(info);
    }

    if (state === "loading") {
      list.append(
        element("p", "nt-empty", "Memuat notifikasi...")
      );
      return;
    }

    if (state === "error") {
      list.append(
        element(
          "p", "nt-empty",
          "Data notifikasi tidak dapat diverifikasi."
        ),
        button("Coba Lagi", refresh)
      );
      return;
    }

    const filtered = rows.filter(
      row => matches(row, filter, search)
    );

    const pages = Math.max(
      1, Math.ceil(filtered.length / DISPLAY_SIZE)
    );

    displayPage = Math.min(
      Math.max(1, displayPage), pages
    );

    const start = (displayPage - 1) * DISPLAY_SIZE;

    const items = filtered.slice(
      start, start + DISPLAY_SIZE
    );

    if (!items.length) {
      list.append(
        element(
          "p", "nt-empty",
          "Tidak ada notifikasi yang sesuai."
        )
      );
    }

    for (const row of items) {
      const article = element(
        "article",
        "nt-item" + (row.dibaca ? "" : " is-unread")
      );

      article.dataset.id = row.id;

      const icon = element("span", "nt-item-icon");

      const iconName =
        row.kategori === "Registrasi" ? "userPlus" :
        row.kategori === "Surat" ? "mail" : "alert";

      // Only constant, local SVG markup.
      icon.innerHTML = ICONS[iconName];

      const body = element("div", "nt-item-body");

      const title = element(
        "p", "nt-item-title", row.judul + " "
      );

      title.append(
        element("span", "nt-item-cat", row.kategori)
      );

      body.append(
        title,
        element("p", "nt-item-text", row.teks),
        element("p", "nt-item-time", timeLabel(row.waktu))
      );

      article.append(icon, body);

      if (!row.dibaca) {
        article.append(
          button(
            "Tandai Dibaca",
            () => mutate(row.id)
          )
        );
      }

      list.append(article);
    }

    const nav = element("div", "nt-filter-right");

    const previous = button("Sebelumnya", () => {
      displayPage--;
      render();
    });

    const next = button("Berikutnya", () => {
      displayPage++;
      render();
    });

    previous.disabled = busy || displayPage <= 1;
    next.disabled = busy || displayPage >= pages;

    nav.append(
      previous,
      element(
        "span", "",
        "Halaman " + displayPage + " / " + pages
      ),
      next,
      button("Perbarui", refresh)
    );

    list.append(nav);
  }

  async function loadSnapshot() {
    const api = window.EOfficeAPI;

    if (!api || api.config?.LIVE !== true) {
      throw new Error("API LIVE tidak tersedia.");
    }

    const first = parsePage(
      await api.getNotifikasiAdmin(1, PAGE_SIZE), 1
    );

    if (first.last > MAX_SERVER_PAGES) {
      throw new Error("Jumlah halaman melebihi batas.");
    }

    const all = first.rows.slice();

    for (let page = 2; page <= first.last; page++) {
      const result = parsePage(
        await api.getNotifikasiAdmin(page, PAGE_SIZE),
        page
      );

      if (result.total !== first.total ||
          result.last !== first.last) {
        throw new Error("Data berubah selama pemuatan.");
      }

      all.push(...result.rows);
    }

    if (all.length !== first.total ||
        new Set(all.map(row => row.id)).size !== all.length) {
      throw new Error("Snapshot notifikasi tidak lengkap.");
    }

    const count = parseUnread(
      await api.getNotifikasiAdminUnreadCount()
    );

    if (count !== all.filter(row => !row.dibaca).length) {
      throw new Error("Unread count tidak konsisten.");
    }

    rows = all;
    total = first.total;
    unread = count;
    state = "ready";
  }

  function invalidate() {
    rows = [];
    total = null;
    unread = null;
    state = "error";
  }

  async function refresh() {
    if (busy) return;

    busy = true;
    notice = "";
    state = "loading";
    rows = [];
    total = null;
    unread = null;
    render();

    try {
      await loadSnapshot();
    } catch (_) {
      invalidate();
    } finally {
      busy = false;
      render();
    }
  }

  async function mutate(id = null) {
    if (busy || state !== "ready") return;

    if (id !== null &&
        !rows.some(row => row.id === id && !row.dibaca)) {
      return;
    }

    if (id === null) {
      if (unread === 0) return;

      if (!window.confirm(
        "Tandai semua notifikasi akun ini sebagai dibaca?"
      )) return;
    }

    busy = true;
    notice = "";
    render();

    let accepted = false;

    try {
      const api = window.EOfficeAPI;

      const response = id === null
        ? await api.markAllNotifikasiRead()
        : await api.markNotifikasiRead(id);

      assertSuccess(response);
      accepted = true;

      await loadSnapshot();

      const verified = id === null
        ? unread === 0
        : rows.some(row => row.id === id && row.dibaca);

      notice = verified
        ? "Status baca berhasil diverifikasi."
        : "Status baca belum dapat dikonfirmasi.";
    } catch (_) {
      try {
        await loadSnapshot();
      } catch (_) {
        invalidate();
      }

      notice = accepted
        ? "Server menerima tindakan, tetapi hasil belum terverifikasi."
        : "Tindakan gagal atau hasilnya belum dapat dipastikan.";
    } finally {
      busy = false;
      render();
    }
  }

  // Pure functions exposed only in isolated offline test.
  if (typeof document === "undefined") {
    globalThis.__ADM06_TEST__ = {
      integer, normalize, parsePage,
      parseUnread, matches, assertSuccess
    };
    return;
  }

  $("nt-tabs").addEventListener("click", event => {
    const selected = event.target.closest(".nt-tab");
    if (!selected || busy) return;

    $("nt-tabs").querySelectorAll(".nt-tab").forEach(
      tab => tab.classList.remove("is-active")
    );

    selected.classList.add("is-active");
    filter = selected.dataset.filter;
    displayPage = 1;
    render();
  });

  $("nt-search").addEventListener("input", event => {
    search = event.target.value;
    displayPage = 1;
    render();
  });

  $("btn-read-all").addEventListener(
    "click", () => mutate()
  );

  refresh();
})();

</script>
<?= $this->endSection() ?>
