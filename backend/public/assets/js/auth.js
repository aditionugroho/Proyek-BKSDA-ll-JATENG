/* ============================================
   AUTH — E-Office BKSDA

   Menjaga akses halaman berdasarkan:
   - Session
   - Token login
   - Role pengguna

   Catatan:
   Backend tetap menjadi penentu izin akses.
   ============================================ */

const SESSION_KEY = "eoffice_session";

const LOGIN_URL = "/login";

function readSession() {
  const raw =
    window.sessionStorage.getItem(SESSION_KEY) ||
    window.localStorage.getItem(SESSION_KEY);

  if (!raw) {
    return null;
  }

  try {
    return JSON.parse(raw);
  } catch {
    return null;
  }
}

/**
 * Memeriksa sesi dan role pengguna.
 *
 * @param {string} [requiredRole]
 * Contoh:
 * - "admin"
 * - "kepala-seksi"
 * - "pegawai"
 */
export function checkAuth(requiredRole) {
  const session = readSession();

  const isLive =
  typeof EOfficeAPI !== "undefined"
    ? EOfficeAPI.config.LIVE
    : true;

  const hasToken = Boolean(
    (window.sessionStorage.getItem("eoffice_token") || window.localStorage.getItem("eoffice_token"))
  );

  if (!session || (isLive && !hasToken)) {
    window.location.replace(LOGIN_URL);
    return null;
  }

  if (requiredRole && session.role !== requiredRole) {
    const dashboards = {
      admin: "/admin/dashboard",
      "kepala-seksi": "/kepala-seksi/dashboard",
      pegawai: "/pegawai/dashboard"
    };

    const destination =
      Object.prototype.hasOwnProperty.call(
        dashboards, session.role
      )
        ? dashboards[session.role]
        : LOGIN_URL;

    window.location.replace(destination);
    return null;
  }

  return session;
}

checkAuth();


/* ===== Shared logout handler for all roles ===== */

let logoutSessionInFlight = null;

function clearLocalAuthStorage() {
  let confirmed = true;
  for (const name of ["sessionStorage", "localStorage"]) {
    const keys = new Set(["eoffice_token", SESSION_KEY, "staffSuratDraft", "draftSurat"]);
    try {
      const storage = window[name];
      for (let i = 0; i < storage.length; i++) {
        const key = storage.key(i);
        if (key?.startsWith("staffSuratDraft:")) keys.add(key);
      }
    } catch (_) { confirmed = false; }
    for (const key of keys) {
      try { window[name].removeItem(key); }
      catch (_) { confirmed = false; }
    }
    for (const key of keys) {
      try { if (window[name].getItem(key) !== null) confirmed = false; }
      catch (_) { confirmed = false; }
    }
  }
  return confirmed;
}

export function logoutSession() {
  if (logoutSessionInFlight) {
    return logoutSessionInFlight;
  }

  logoutSessionInFlight = (async () => {
    let result = {
      status: "api_unavailable",
      backendConfirmed: false
    };

    try {
      if (
        typeof EOfficeAPI !== "undefined" &&
        typeof EOfficeAPI.logout === "function"
      ) {
        const response = await EOfficeAPI.logout();

        result = response || {
          status: "unconfirmed",
          backendConfirmed: false
        };
      }
    } catch (_) {
      result = {
        status: "failed",
        backendConfirmed: false
      };
    }

    const localCleanupConfirmed = clearLocalAuthStorage();

    let warning = "";

    if (!localCleanupConfirmed) {
      warning =
        "Pembersihan sesi pada perangkat ini belum terkonfirmasi. " +
        "Jangan gunakan kembali halaman sebelumnya.";
    }

    if (
      result.backendConfirmed !== true &&
      result.status !== "offline_mode"
    ) {
      warning +=
        (warning ? " " : "") +
        "Pengakhiran sesi pada server belum terkonfirmasi.";
    }

    try {
      if (warning) {
        window.alert(warning);
      }
    } catch (_) {
      console.warn("Pemberitahuan logout tidak dapat ditampilkan.");
    } finally {
      window.location.replace(LOGIN_URL);
    }

    return {
      status: result.status,
      backendConfirmed: result.backendConfirmed === true,
      localCleanupConfirmed
    };
  })();

  return logoutSessionInFlight;
}
