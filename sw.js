/*
 * FleetConnect service worker (Sprint 12, caches named after the site in Sprint 21).
 * - Pages: always from the network (they hold personal data and must stay fresh); offline -> offline.html.
 * - Design files (assets/, with Bootstrap and the fonts): served from the cache, refreshed in the background.
 * - Car photos: cached (at most 80) so the catalogue shows its pictures on a slow connection.
 * - Nothing else is stored: no POST, no admin page, no API answer.
 * Change VERSION when a precached file changes, so old caches are deleted.
 * All the sites of one address (http://localhost and its projects) share the same list of caches: this file only
 * ever deletes caches it can prove are its own (tests/sw.test.mjs).
 */
const VERSION = 'v3';
const BASE = new URL('./', self.location).pathname;           // '/fleetconnect/' locally, '/' in production
const PREFIXE = `fleetconnect|${BASE}|`;                      // "|" never appears in a path: no name can start like another
const STATIQUE = `${PREFIXE}${VERSION}|statique`;
const IMAGES = `${PREFIXE}${VERSION}|images`;
const ANCIENS = ['fc-v1-statique', 'fc-v1-images', 'fc-v2-statique', 'fc-v2-images'];   // names used before Sprint 21
const MAX_IMAGES = 80;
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

/** Former caches of this site, and nothing else. */
function aSupprimer(cle) {
  return ANCIENS.includes(cle) || (cle.startsWith(PREFIXE) && cle !== STATIQUE && cle !== IMAGES);
}

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((cles) => Promise.all(cles.filter(aSupprimer).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

async function rafraichir(cache, requete) {
  const rep = await fetch(requete);
  // Full answers only. Phone storage full: the file is served anyway, just not kept
  if (rep.status === 200) await cache.put(requete, rep.clone()).catch(() => {});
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
    event.respondWith(fetch(req).catch(async () => (await (await caches.open(STATIQUE)).match(BASE + 'offline.html')) || Response.error()));
    return;
  }
  if (url.origin === self.location.origin) {
    if (url.pathname.startsWith(BASE + 'assets/')) event.respondWith(cacheDabord(STATIQUE, req));
    else if (url.pathname.startsWith(BASE + 'uploads/vehicules/')) event.respondWith(cacheDabord(IMAGES, req, MAX_IMAGES));
  }
});
