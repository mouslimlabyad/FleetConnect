/** Session of the mobile app (Sprint 21): what happens when answers arrive late, offline, or in the wrong order. Run: npm test */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { creerSession, SessionPerimee } from '../src/lib/session-store.ts';

const A = { id: 1, nom: 'Amal', email: 'amal@test.ma', telephone: null };
const B = { id: 2, nom: 'Badr', email: 'badr@test.ma', telephone: null };
const erreur = (statut) => Object.assign(new Error(`HTTP ${statut}`), { statut });
const HORS_LIGNE = 0;
const pause = (ms = 0) => new Promise((r) => { setTimeout(r, ms); });

/**
 * A fake server that answers only when the test says so, whether the request was cancelled or not:
 * on a phone, an answer can already be on its way when the client signs out.
 */
function monde({ sauve = null, coffre = {}, delais = {} } = {}) {
  const attente = [];
  const m = {
    range: sauve,
    push: [],
    requetes: [],
    session: null,
    appel(chemin, options = {}) {
      const r = { chemin, jeton: options.jeton ?? null, signal: options.signal, corps: options.corps };
      m.requetes.push(r);
      return new Promise((ok, ko) => { attente.push({ ...r, ok, ko }); });
    },
    /** Answer a waiting request for this path (and this token): the oldest one, or the last one. */
    async repondre(chemin, valeur, jeton, laquelle = 'premiere') {
      const cherche = (r) => r.chemin.startsWith(chemin) && (jeton === undefined || r.jeton === jeton);
      const i = laquelle === 'derniere' ? attente.findLastIndex(cherche) : attente.findIndex(cherche);
      assert.notEqual(i, -1, `aucune requête en attente pour ${chemin} ${jeton ?? ''}`);
      const [r] = attente.splice(i, 1);
      if (valeur instanceof Error) r.ko(valeur); else r.ok(valeur);
      await pause();
    },
    enAttente: (chemin, jeton) => attente.filter((r) => r.chemin.startsWith(chemin) && (jeton === undefined || r.jeton === jeton)).length,
    /** Sign in completely as someone. */
    async entrer(utilisateur, jeton, nonLues = 0) {
      const p = m.session.connexion(utilisateur.email, 'x');
      await m.repondre('/auth/connexion', { data: { jeton, utilisateur } });
      await p;
      await m.repondre('/notifications', { data: [], meta: { non_lues: nonLues } }, jeton);
    },
    etat: () => m.session.lire(),
    nom: () => m.session.lire().utilisateur?.nom ?? null,
  };
  m.session = creerSession({
    appel: m.appel,
    appareil: 'Test',
    activerPush: async (api, demander) => { m.push.push({ api, demander, nom: m.nom() }); },
    coffre: {
      lire: async () => m.range,
      ecrire: async (v) => { m.range = v; },
      effacer: async () => { m.range = null; },
      ...coffre,
    },
    delais: { demarrage: 40, verification: 60, reprise: 10, revocation: 10, ...delais },
  });
  return m;
}

test('connexion : compte affiché, jeton rangé, alertes comptées', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a', 3);
  assert.equal(m.nom(), 'Amal');
  assert.equal(m.etat().nonLues, 3);
  assert.equal(m.range, 'jeton-a');
  assert.equal(m.push.length, 1);
});

test('inscription : ouvre la session', async () => {
  const m = monde();
  const p = m.session.inscription({ nom: 'Badr', email: B.email });
  await m.repondre('/auth/inscription', { data: { jeton: 'jeton-b', utilisateur: B } });
  await p;
  assert.equal(m.nom(), 'Badr');
  assert.equal(m.requetes[0].corps.appareil, 'Test');
});

test('mauvais mot de passe : rien ne change', async () => {
  const m = monde();
  const p = m.session.connexion(A.email, 'faux');
  const refus = assert.rejects(p, /401/);
  await m.repondre('/auth/connexion', erreur(401));
  await refus;
  assert.equal(m.nom(), null);
  assert.equal(m.range, null);
});

test('déconnexion : immédiate sur le téléphone, puis jeton révoqué', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a', 3);
  await m.session.deconnexion();
  assert.deepEqual([m.nom(), m.etat().nonLues, m.range], [null, 0, null]);
  assert.equal(m.enAttente('/auth/deconnexion', 'jeton-a'), 1);
});

test('déconnexion hors ligne : le jeton est révoqué dès que le serveur répond', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  await m.session.deconnexion();
  await m.repondre('/auth/deconnexion', erreur(HORS_LIGNE));
  assert.equal(m.nom(), null);
  await pause(30);
  assert.equal(m.enAttente('/auth/deconnexion', 'jeton-a'), 1);
  await m.repondre('/auth/deconnexion', { data: null });
  await pause(30);
  assert.equal(m.enAttente('/auth/deconnexion'), 0);
});

test('profil reçu après la déconnexion : personne ne revient', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  const refus = assert.rejects(m.session.rafraichirMoi(), SessionPerimee);
  await m.session.deconnexion();
  await m.repondre('/moi', { data: A });
  await refus;
  assert.equal(m.nom(), null);
});

test('changement rapide de compte : le profil en retard de A ne remplace pas B', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  const refus = assert.rejects(m.session.rafraichirMoi(), SessionPerimee);
  await m.session.deconnexion();
  await m.entrer(B, 'jeton-b');
  await m.repondre('/moi', { data: A }, 'jeton-a');
  await refus;
  assert.equal(m.nom(), 'Badr');
  assert.equal(m.range, 'jeton-b');
});

test('alertes en retard de A : le compteur de B ne bouge pas', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  m.session.rafraichirNonLues();
  await m.session.deconnexion();
  await m.entrer(B, 'jeton-b', 1);
  await m.repondre('/notifications', { data: [], meta: { non_lues: 9 } }, 'jeton-a');
  assert.equal(m.etat().nonLues, 1);
});

test('refus 401 en retard de A : B reste connecté', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  const refus = assert.rejects(m.session.rafraichirMoi(), SessionPerimee);
  await m.session.deconnexion();
  await m.entrer(B, 'jeton-b');
  await m.repondre('/moi', erreur(401), 'jeton-a');
  await refus;
  assert.equal(m.nom(), 'Badr');
  assert.equal(m.range, 'jeton-b');
});

test('requêtes de A annulées à la déconnexion', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  m.session.rafraichirNonLues();
  const { signal } = m.requetes.at(-1);
  assert.equal(signal.aborted, false);
  await m.session.deconnexion();
  assert.equal(signal.aborted, true);
});

test('un écran de A ne peut plus rien envoyer au nom de B', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  const apiDeA = m.session.apiDe(m.etat().cle);
  await m.session.deconnexion();
  await m.entrer(B, 'jeton-b');
  const avant = m.requetes.length;
  await assert.rejects(apiDeA('/reservations', { methode: 'POST', corps: {} }), SessionPerimee);
  assert.equal(m.requetes.length, avant);
});

test('chaque session a sa clé : les écrans repartent de zéro, même pour le même client', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  const premiere = m.etat().cle;
  await m.session.deconnexion();
  const deconnecte = m.etat().cle;
  await m.entrer(A, 'jeton-a2');
  assert.equal(new Set([premiere, deconnecte, m.etat().cle]).size, 3);
});

test('deux connexions en même temps : la dernière gagne, l\'autre jeton est révoqué', async () => {
  const m = monde();
  const refus = assert.rejects(m.session.connexion(A.email, 'x'), SessionPerimee);
  const pb = m.session.connexion(B.email, 'x');
  await m.repondre('/auth/connexion', { data: { jeton: 'jeton-a', utilisateur: A } });
  await refus;
  assert.equal(m.nom(), null);
  await m.repondre('/auth/connexion', { data: { jeton: 'jeton-b', utilisateur: B } });
  await pb;
  assert.equal(m.nom(), 'Badr');
  assert.equal(m.range, 'jeton-b');
  assert.equal(m.enAttente('/auth/deconnexion', 'jeton-a'), 1);
});

test('connexion de B sans se déconnecter de A : le jeton de A est révoqué', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  await m.entrer(B, 'jeton-b');
  assert.equal(m.nom(), 'Badr');
  assert.equal(m.enAttente('/auth/deconnexion', 'jeton-a'), 1);
});

test('notifications du téléphone : enregistrées pour B après la déconnexion de A', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  await m.session.deconnexion();
  await m.entrer(B, 'jeton-b');
  assert.equal(m.push.length, 1);
  await m.repondre('/auth/deconnexion', { data: null }, 'jeton-a');
  assert.deepEqual(m.push.map((p) => p.nom), ['Amal', 'Badr']);
  await assert.rejects(m.push[0].api('/moi/push', { methode: 'POST' }), SessionPerimee);
});

test('jeton expiré pendant l\'utilisation : déconnecté, jeton effacé', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a');
  const refus = assert.rejects(m.session.rafraichirMoi(), /401/);
  await m.repondre('/moi', erreur(401));
  await refus;
  await pause();
  assert.deepEqual([m.nom(), m.range], [null, null]);
});

test('compteur : une réponse plus ancienne ne remplace pas la plus récente', async () => {
  const m = monde();
  await m.entrer(A, 'jeton-a', 4);
  m.session.rafraichirNonLues();
  m.session.rafraichirNonLues();
  const rep = (n) => ({ data: [], meta: { non_lues: n } });
  await m.repondre('/notifications', rep(0), undefined, 'derniere');   // the second request answers first
  await m.repondre('/notifications', rep(5));
  assert.equal(m.etat().nonLues, 0);
});

test('profil : la réponse la plus récente reste, dans le désordre aussi', async () => {
  const ordre = [];
  const appels = [];
  const session = creerSession({
    appareil: 'Test', activerPush: async () => {}, coffre: { lire: async () => 'jeton-a', ecrire: async () => {}, effacer: async () => {} },
    appel: (chemin) => new Promise((ok) => { if (chemin === '/moi') appels.push(ok); else ok({ data: [] }); }),
  });
  const depart = session.demarrer();
  await pause();
  appels.shift()({ data: A });
  await depart;
  const p1 = session.rafraichirMoi().then(() => ordre.push(1));
  const p2 = session.rafraichirMoi().then(() => ordre.push(2));
  appels[1]({ data: { ...A, nom: 'Nouveau nom' } });
  await p2;
  appels[0]({ data: { ...A, nom: 'Ancien nom' } });
  await p1;
  assert.deepEqual(ordre, [2, 1]);
  assert.equal(session.lire().utilisateur.nom, 'Nouveau nom');
});

test('démarrage : jeton valide', async () => {
  const m = monde({ sauve: 'jeton-a' });
  const p = m.session.demarrer();
  await pause();
  assert.equal(m.etat().pret, false);
  await m.repondre('/moi', { data: A }, 'jeton-a');
  await p;
  assert.deepEqual([m.etat().pret, m.nom()], [true, 'Amal']);
});

test('démarrage sans jeton : prêt tout de suite, sans requête', async () => {
  const m = monde();
  await m.session.demarrer();
  assert.equal(m.etat().pret, true);
  assert.equal(m.requetes.length, 0);
});

test('démarrage : jeton expiré', async () => {
  const m = monde({ sauve: 'jeton-a' });
  const p = m.session.demarrer();
  await pause();
  await m.repondre('/moi', erreur(401));
  await p;
  await pause(30);
  assert.deepEqual([m.etat().pret, m.nom(), m.range, m.enAttente('/moi')], [true, null, null, 0]);
});

test('démarrage hors ligne : jeton gardé, reconnexion automatique', async () => {
  const m = monde({ sauve: 'jeton-a' });
  const p = m.session.demarrer();
  await pause();
  await m.repondre('/moi', erreur(HORS_LIGNE));
  await p;
  assert.deepEqual([m.etat().pret, m.nom(), m.range], [true, null, 'jeton-a']);
  await pause(20);
  await m.repondre('/moi', erreur(503));
  await pause(20);
  await m.repondre('/moi', { data: A }, 'jeton-a');
  assert.equal(m.nom(), 'Amal');
  await pause(30);
  assert.equal(m.enAttente('/moi'), 0);
});

test('démarrage hors ligne puis connexion de B : la reprise de A s\'arrête', async () => {
  const m = monde({ sauve: 'jeton-a' });
  const p = m.session.demarrer();
  await pause();
  await m.repondre('/moi', erreur(HORS_LIGNE));
  await p;
  await m.entrer(B, 'jeton-b');
  await pause(30);
  assert.equal(m.nom(), 'Badr');
  assert.equal(m.range, 'jeton-b');
  assert.equal(m.enAttente('/moi'), 0);
});

test('démarrage : serveur muet, l\'application s\'ouvre quand même', async () => {
  const m = monde({ sauve: 'jeton-a' });
  m.session.demarrer();
  await pause(50);
  assert.equal(m.etat().pret, true);
  assert.equal(m.range, 'jeton-a');
  await m.repondre('/moi', { data: A });
  assert.equal(m.nom(), 'Amal');
});

test('stockage indisponible : la session marche jusqu\'à la fermeture', async () => {
  const panne = async () => { throw new Error('stockage'); };
  const m = monde({ coffre: { lire: panne, ecrire: panne, effacer: panne } });
  await m.session.demarrer();
  assert.equal(m.etat().pret, true);
  await m.entrer(A, 'jeton-a');
  assert.equal(m.nom(), 'Amal');
  await m.session.deconnexion();
  assert.equal(m.nom(), null);
});

test('écriture du jeton de B refusée : A ne revient pas au prochain démarrage', async () => {
  const m = monde({ coffre: { ecrire: async (v) => { if (v === 'jeton-b') throw new Error('stockage'); m.range = v; } } });
  await m.entrer(A, 'jeton-a');
  await m.entrer(B, 'jeton-b');
  await pause();
  assert.equal(m.range, null);
});

test('stockage lent : le dernier geste gagne', async () => {
  const lent = (f) => async (v) => { await pause(v === 'jeton-a' ? 30 : 1); f(v); };
  const m = monde({ coffre: { ecrire: lent((v) => { m.range = v; }), effacer: lent(() => { m.range = null; }) } });
  await m.entrer(A, 'jeton-a');
  const p = m.session.deconnexion();
  await m.entrer(B, 'jeton-b');
  await p;
  await pause(40);
  assert.equal(m.range, 'jeton-b');
});
