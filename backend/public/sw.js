/* ============================================
   SERVICE WORKER — E-Office SKSDA
   Policy v2: no service worker caching.

   Preserve registration while removing legacy
   E-Office Cache Storage during activation.

   No fetch interception or offline fallback.
   ============================================ */

"use strict";

const LEGACY_CACHE_NAME = "eoffice-sksda-v1";

self.addEventListener("install", (event) => {
  event.waitUntil(self.skipWaiting());
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    (async () => {
      await caches.delete(LEGACY_CACHE_NAME);

      if (await caches.has(LEGACY_CACHE_NAME)) {
        throw new Error("Legacy E-Office cache cleanup incomplete.");
      }

      await self.clients.claim();
    })()
  );
});
