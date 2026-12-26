/*
 * FleetConnect service worker (Sprint 12).
 * - Pages: always from the network (they hold personal data and must stay fresh); offline -> offline.html.
 * - Design files (assets/, with Bootstrap and the fonts): served from the cache, refreshed in the background.
 * - Car photos: cached (at most 80) so the catalogue shows its pictures on a slow connection.
 * - Nothing else is stored: no POST, no admin page, no API answer.
 * Change VERSION when a precached file changes, so old caches are deleted.
 */
const VERSION = 'fc-v2';
const STATIQUE = `${VERSION}-statique`;
const IMAGES = `${VERSION}-images`;
const MAX_IMAGES = 80;
const BASE = new URL('./', self.location).pathname;           // '/fleetconnect/' locally, '/' in production
const PRECACHE = [
  'offline.html', 'assets/css/style.css', 'assets/js/date-fr.js', 'assets/js/pwa.js',
  'assets/vendor/bootstrap/bootstrap.min.css', 'assets/vendor/bootstrap/bootstrap.bundle.min.js',
  'assets/vendor/polices/polices.css', 'assets/vendor/polices/manrope-latin-wght-normal.woff2',
  'assets/vendor/polices/playfair-display-latin-wght-normal.woff2',
  'assets/icons/icon-192.png', 'assets/icons/apple-touch-icon.png', 'assets/icons/favicon-32.png',
].map((f) => BASE + f);

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIQUE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((cles) => Promise.all(cles.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

async function rafraichir(cache, requete) {
  const rep = await fetch(requete);
  if (rep && rep.ok) await cache.put(requete, rep.clone());
  return rep;
}

async function cacheDabord(nomCache, requete, limite = 0) {
  const cache = await caches.open(nomCache);
  const deja = await cache.match(requete);
  if (deja) {
    if (nomCache === STATIQUE) rafraichir(cache, requete).catch(() => {});   // stale-while-revalidate
    return deja;
  }
  const rep = await rafraichir(cache, requete);
  if (limite) {
    const cles = await cache.keys();
    for (const k of cles.slice(0, Math.max(0, cles.length - limite))) await cache.delete(k);
  }
  return rep;
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(async () => (await caches.match(BASE + 'offline.html')) || Response.error()));
    return;
  }
  if (url.origin === self.location.origin) {
    if (url.pathname.startsWith(BASE + 'assets/')) event.respondWith(cacheDabord(STATIQUE, req));
    else if (url.pathname.startsWith(BASE + 'uploads/vehicules/')) event.respondWith(cacheDabord(IMAGES, req, MAX_IMAGES));
  }
});
