import { logoutSession } from "../auth.js";

/* ============================================
   NAVBAR PEGAWAI â€” E-Office SKSDA
   Brand "SKSDA e-Office" + search + bell/gear/
   avatar (tanpa nama & badge role).
   ============================================ */

function renderPgNavbar() {
  const navbar = document.getElementById("pg-navbar");
  if (!navbar) {
    console.error("[navbar-pg] Elemen #pg-navbar tidak ditemukan â€” navbar tidak dapat dirender.");
    return;
  }

  navbar.className = "pg-navbar";
  navbar.innerHTML = `
    <div class="pg-navbar-left">

      <!-- Tombol hamburger (tampil < 1024px) -->
      <button type="button" class="pg-sidebar-toggle" id="sidebar-toggle" aria-label="Buka/tutup menu">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
      </button>

      <!-- Brand (WAJIB ada) -->
      <span class="pg-brand">SKSDA e-Office</span>

      <!-- Search pill -->
      <div class="pg-search">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <input type="search" placeholder="Cari dokumen, tugas, surat..." aria-label="Pencarian" />
      </div>

    </div>

    <div class="pg-navbar-right">

      <!-- Notifikasi (klik â†’ halaman notifikasi) -->
      <a href="/pegawai/notifikasi" class="pg-icon-btn" aria-label="Notifikasi" title="Notifikasi" style="position:relative">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
        <span class="pg-icon-dot" aria-hidden="true"></span>
        <span id="pg-notif-badge" style="position:absolute;top:-2px;right:-4px;min-width:16px;height:16px;padding:0 4px;border-radius:999px;background:#DC2626;color:#fff;font-size:10px;font-weight:800;line-height:16px;text-align:center;display:none" aria-label="Notifikasi belum dibaca"></span>
      </a>

      <!-- Pengaturan (klik â†’ halaman pengaturan) -->
      <a href="/pegawai/pengaturan" class="pg-icon-btn" aria-label="Pengaturan" title="Pengaturan">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
      </a>

      <!-- Avatar 36px abu muda + icon user (klik â†’ profil pegawai) -->
      <a href="/pegawai/profil" class="pg-nav-avatar" aria-label="Profil pengguna" title="Profil saya">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
      </a>

      <!-- Tombol Keluar (ikon logout) -->
      <button type="button" class="pg-icon-btn pg-icon-btn--logout" id="pg-nav-logout" aria-label="Keluar dari sesi" title="Keluar">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
      </button>

    </div>
  `;
}

renderPgNavbar();

/* ===== Logout Pegawai dari navbar ===== */
document.addEventListener("click", (event) => {
  if (!event.target.closest("#pg-nav-logout")) return;
  event.preventDefault();
  void logoutSession();
});

/* Badge jumlah notifikasi belum dibaca */
let badgeGeneration = 0;
async function refreshBadge() {
  const generation = ++badgeGeneration;
  const badge = document.getElementById("pg-notif-badge");
  if (!badge) return;
  const dot = badge.parentElement.querySelector(".pg-icon-dot");
  if (dot) dot.hidden = true;
  badge.style.display = "none";
  try {
    if (!window.EOfficeAPI?.config?.LIVE) return;
    const response = await EOfficeAPI.getNotifikasiAdminUnreadCount();
    const rawCount = response?.data?.unread_count;
    const count = typeof rawCount === "number" || (typeof rawCount === "string" && /^\d+$/.test(rawCount)) ? Number(rawCount) : NaN;
    if (response?.status !== true || !Number.isSafeInteger(count) || count < 0) throw new Error("Invalid unread count");
    if (generation !== badgeGeneration) return;
    badge.title = "";
    badge.textContent = String(count);
    badge.style.display = count > 0 ? "block" : "none";
  } catch { if (generation === badgeGeneration) badge.title = "Jumlah notifikasi tidak tersedia"; }
}
window.addEventListener("pg-notif-refresh", refreshBadge);
void refreshBadge();

/* Pencarian global: Enter â†’ halaman hasil pencarian */
const pgSearch = document.querySelector("#pg-navbar input[type='search']");
if (pgSearch) {
  pgSearch.addEventListener("keydown", (event) => {
    if (event.key === "Enter" && pgSearch.value.trim()) {
      location.href = "/pencarian?q=" + encodeURIComponent(pgSearch.value.trim());
    }
  });
}
