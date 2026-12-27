/** Service worker (Sprint 21): install, activation, update, clean-up, offline. Runs sw.js in a fake browser. Run: node --test tests/sw.test.mjs */
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const SITE = new URL('../', import.meta.url);
const CODE = readFileSync(new URL('sw.js', SITE), 'utf8');
const ORIGINE = 'http://localhost';

/** Caches of one address, shared by all its sites, like in a browser. */
function creerCaches(noms = []) {
  const tous = new Map();
  const url = (r) => new URL(typeof r === 'string' ? r : r.url, ORIGINE).href;
  const ouvrir = (nom) => {
    if (!tous.has(nom)) tous.set(nom, new Map());
    const c = tous.get(nom);
    return {
      match: async (r) => c.get(url(r))?.clone(),
      put: async (r, rep) => { if (tous.plein) throw new DOMException('plein', 'QuotaExceededError'); c.set(url(r), rep); },
      keys: async () => [...c.keys()].map((u) => ({ url: u })),
      delete: async (r) => c.delete(url(r)),
      addAll: async (liste) => { for (const f of liste) { const rep = await tous.fetch(f); if (!rep.ok) throw new TypeError(f); c.set(url(f), rep); } },
    };
  };
  noms.forEach(ouvrir);
  return { tous, api: { open: async (n) => ouvrir(n), keys: async () => [...tous.keys()], delete: async (n) => tous.delete(n), match: async (r) => { for (const c of tous.values()) if (c.has(url(r))) return c.get(url(r)).clone(); } } };
}

/** Loads the service worker as served by a site at this path. */
function charger({ base = '/fleetconnect/', stock = creerCaches(), code = CODE, reseau = async () => new Response('reseau') } = {}) {
  const ecoutes = {};
  const etat = { requetes: [], reseau, claim: 0, skip: 0 };
  const fetch = async (r) => { etat.requetes.push(typeof r === 'string' ? r : r.url); return etat.reseau(r); };
  stock.tous.fetch = fetch;
  const self = {
    location: new URL(`${base}sw.js`, ORIGINE),
    addEventListener: (nom, f) => { ecoutes[nom] = f; },
    skipWaiting: async () => { etat.skip++; },
    clients: { claim: async () => { etat.claim++; } },
  };
  vm.runInNewContext(code, { self, caches: stock.api, fetch, URL, Response, Promise });
  const lancer = async (nom) => { let p; ecoutes[nom]({ waitUntil: (x) => { p = x; } }); await p; };
  const demander = async (chemin, { mode = 'no-cors', method = 'GET' } = {}) => {
    let p = null;
    ecoutes.fetch({ request: { url: new URL(chemin, ORIGINE).href, mode, method }, respondWith: (x) => { p = x; } });
    return p === null ? 'ignorée' : p;
  };
  return { ...etat, etat, stock, noms: () => [...stock.tous.keys()].sort(), installer: () => lancer('install'), activer: () => lancer('activate'), demander };
}

const NOUVEAU = 'fleetconnect|/fleetconnect/|v3|statique';

test('installation : tous les fichiers existent et sont gardés', async () => {
  const s = charger();
  await s.installer();
  assert.deepEqual(s.noms(), [NOUVEAU]);
  assert.equal(s.etat.skip, 1);
  const fichiers = [...s.stock.tous.get(NOUVEAU).keys()].map((u) => u.replace(`${ORIGINE}/fleetconnect/`, ''));
  assert.ok(fichiers.includes('offline.html'));
  for (const f of fichiers) assert.ok(existsSync(new URL(f, SITE)), `${f} n'existe pas`);
});

test('installation impossible si un fichier manque : l\'ancienne version reste en place', async () => {
  const s = charger({ reseau: async (f) => new Response('', { status: String(f).endsWith('style.css') ? 404 : 200 }) });
  await assert.rejects(s.installer());
  assert.equal(s.etat.skip, 0);
});

test('activation : les caches des autres sites de la même adresse restent', async () => {
  const autres = ['autre-projet', 'workbox-precache-v2', 'fc-v20-statique', 'fc-v2', 'fc-v2-statique-boutique', 'mon-fc-v1-images', 'fleetconnect', 'fleetconnect-v1',
    'fleetconnect|/fleetconnect-demo/|v3|statique', 'fleetconnect|/|v3|images', 'fleetconnect|/fleetconnect/sous-site/|v1|statique'];
  const s = charger({ stock: creerCaches(autres) });
  await s.installer();
  await s.activer();
  assert.deepEqual(s.noms(), [...autres, NOUVEAU].sort());
  assert.equal(s.etat.claim, 1);
});

test('activation : les anciens caches de FleetConnect sont nettoyés', async () => {
  const s = charger({ stock: creerCaches(['fc-v1-statique', 'fc-v1-images', 'fc-v2-statique', 'fc-v2-images', 'fleetconnect|/fleetconnect/|v2|statique', 'autre']) });
  await s.installer();
  await s.activer();
  assert.deepEqual(s.noms(), ['autre', NOUVEAU].sort());
});

test('mise à jour : v3 vers v30, sans confusion de numéros', async () => {
  const stock = creerCaches();
  const v3 = charger({ stock });
  await v3.installer();
  await v3.activer();
  await v3.demander('/fleetconnect/uploads/vehicules/a.webp');
  const v30 = charger({ stock, code: CODE.replace("'v3'", "'v30'") });
  await v30.installer();
  assert.equal(v30.noms().length, 3);        // the running version keeps its files until the new one takes over
  await v30.activer();
  assert.deepEqual(v30.noms(), ['fleetconnect|/fleetconnect/|v30|statique']);
  const retour = charger({ stock });         // and back, from v30 to v3
  await retour.installer();
  await retour.activer();
  assert.deepEqual(retour.noms(), [NOUVEAU]);
});

test('deux FleetConnect sur la même adresse ne se gênent pas', async () => {
  const stock = creerCaches();
  for (const base of ['/fleetconnect/', '/fleetconnect-test/', '/']) {
    const s = charger({ base, stock });
    await s.installer();
    await s.activer();
  }
  assert.equal(stock.tous.size, 3);
});

test('page hors ligne : celle de ce site', async () => {
  const stock = creerCaches();
  await (await stock.api.open('autre')).put('/fleetconnect/offline.html', new Response('un autre site'));
  const s = charger({ stock, reseau: async () => new Response('FleetConnect hors ligne') });
  await s.installer();
  s.etat.reseau = async () => { throw new TypeError('hors ligne'); };
  assert.equal(await (await s.demander('/fleetconnect/profil.php', { mode: 'navigate' })).text(), 'FleetConnect hors ligne');
});

test('les pages viennent toujours du réseau et ne sont jamais gardées', async () => {
  const s = charger();
  await s.installer();
  const avant = s.stock.tous.get(NOUVEAU).size;
  assert.equal(await (await s.demander('/fleetconnect/mes-reservations.php', { mode: 'navigate' })).text(), 'reseau');
  assert.equal(await s.demander('/fleetconnect/api/v1/moi'), 'ignorée');
  assert.equal(await s.demander('/fleetconnect/assets/x.css', { method: 'POST' }), 'ignorée');
  assert.equal(await s.demander('/autre-projet/assets/x.css'), 'ignorée');
  assert.equal(s.stock.tous.get(NOUVEAU).size, avant);
});

test('fichiers : servis depuis le cache, puis rafraîchis', async () => {
  const s = charger({ reseau: async () => new Response('un') });
  await s.installer();
  s.etat.reseau = async () => new Response('deux');
  const lire = async () => (await s.demander('/fleetconnect/assets/css/style.css')).text();
  assert.equal(await lire(), 'un');
  await new Promise((r) => { setTimeout(r, 5); });
  assert.equal(await lire(), 'deux');
});

test('erreurs et réponses partielles : pas gardées ; stockage plein : fichier servi quand même', async () => {
  const s = charger();
  for (const status of [404, 500, 206]) {
    s.etat.reseau = async () => new Response('x', { status });
    assert.equal((await s.demander(`/fleetconnect/assets/${status}.js`)).status, status);
  }
  s.stock.tous.plein = true;
  s.etat.reseau = async () => new Response('servi');
  assert.equal(await (await s.demander('/fleetconnect/assets/plein.js')).text(), 'servi');
  assert.equal(s.stock.tous.get(NOUVEAU).size, 0);
});

test('photos : 80 au plus, les plus anciennes partent', async () => {
  const s = charger();
  for (let i = 1; i <= 83; i++) await s.demander(`/fleetconnect/uploads/vehicules/${i}.webp`);
  const cles = [...s.stock.tous.get('fleetconnect|/fleetconnect/|v3|images').keys()];
  assert.equal(cles.length, 80);
  assert.ok(cles[0].endsWith('/4.webp'));
});
