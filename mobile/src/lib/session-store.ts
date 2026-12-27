/**
 * The client's session, without React nor React Native: who is signed in, with which token (tests/session.test.mjs).
 *
 * One rule holds everything together: every request belongs to the session that sent it. When the client signs out
 * or changes account, the requests of the former session are cancelled, and an answer that still arrives is ignored:
 * it can neither change what is shown nor sign the new client out.
 */

export type Utilisateur = { id: number; nom: string; email: string; telephone: string | null; membre_depuis?: string };
export type ReponseJeton = { jeton: string; type: 'Bearer'; expire_le: string; utilisateur: Utilisateur };
export type Options = { methode?: string; corps?: unknown };
type Reponse<T, M = Record<string, unknown>> = { data: T; meta?: M };
export type Appel = <T, M = Record<string, unknown>>(chemin: string, options?: Options & { jeton?: string | null; signal?: AbortSignal }) => Promise<Reponse<T, M>>;
export type ApiSession = <T, M = Record<string, unknown>>(chemin: string, options?: Options) => Promise<Reponse<T, M>>;

export type Dependances = {
  appel: Appel;
  coffre: { lire: () => Promise<string | null>; ecrire: (jeton: string) => Promise<unknown>; effacer: () => Promise<unknown> };
  /** Registers this phone for notifications. demander: may ask the client for the permission. */
  activerPush: (api: ApiSession, demander: boolean) => Promise<unknown>;
  appareil: string;
  /** In milliseconds. demarrage: longest splash screen; reprise: between two tries while the server is unreachable. */
  delais?: Partial<typeof DELAIS>;
};

export type Etat = {
  pret: boolean;                          // false while the saved token is being checked at start-up
  utilisateur: Utilisateur | null;
  nonLues: number;
  cle: number;                            // changes with each session: screens use it as their React key
};

/** The answer belongs to a session that is over. Nothing to show: the screen that asked is gone. */
export class SessionPerimee extends Error {
  constructor() {
    super('Cette session est terminée.');
    this.name = 'SessionPerimee';
  }
}

const DELAIS = { demarrage: 6000, verification: 15000, reprise: 5000, revocation: 30000 };
const ESSAIS_REVOCATION = 10;

type Session = { cle: number; jeton: string; arret: AbortController };

const statut = (e: unknown) => (e as { statut?: number } | null)?.statut;

export function creerSession({ appel, coffre, activerPush, appareil, delais }: Dependances) {
  const attentes = { ...DELAIS, ...delais };
  let etat: Etat = { pret: false, utilisateur: null, nonLues: 0, cle: 0 };
  let courante: Session | null = null;
  let derniereCle = 0;
  let tentative = 0;                      // sign-ins started: only the last one may open a session
  let demarre = false;
  const abonnes = new Set<() => void>();

  const maj = (nouveau: Partial<Etat>) => {
    etat = { ...etat, ...nouveau };
    abonnes.forEach((f) => f());
  };

  /* ---------- Secure storage: one operation at a time, in order. A failure never blocks the client. ---------- */

  let file: Promise<unknown> = Promise.resolve();
  const ranger = (operation: () => Promise<unknown>) => (file = file.then(operation).catch(() => {}));
  // Erasing refused: an empty value replaces the token. Writing refused: the former account must not come back either.
  const effacer = async () => { try { await coffre.effacer(); } catch { await coffre.ecrire(''); } };
  const ecrire = (jeton: string) => async () => { try { await coffre.ecrire(jeton); } catch { await effacer(); } };

  /* ---------- Sessions ---------- */

  function poser(jeton: string): Session {
    const ancienne = courante;
    const s: Session = { cle: ++derniereCle, jeton, arret: new AbortController() };
    courante = s;
    ancienne?.arret.abort();
    return s;
  }

  function fermer(s: Session): void {
    if (courante !== s) return;
    courante = null;
    s.arret.abort();
    maj({ utilisateur: null, nonLues: 0, cle: 0 });
    ranger(effacer);
  }

  /** Tell the server a token is over (it also drops the phone's notifications for that account). Tried again when offline. */
  let revocation: Promise<unknown> = Promise.resolve();
  function revoquer(jeton: string, essai = 1): void {
    revocation = appel('/auth/deconnexion', { methode: 'POST', jeton }).catch((e) => {
      if (!statut(e) && essai < ESSAIS_REVOCATION) setTimeout(() => revoquer(jeton, essai + 1), attentes.revocation);
    });
  }

  /** Calls the API for one session. Refused with SessionPerimee as soon as that session is over. */
  async function appeler<T, M = Record<string, unknown>>(cle: number, chemin: string, options: Options = {}): Promise<Reponse<T, M>> {
    const s = courante;
    if (!s || s.cle !== cle) throw new SessionPerimee();
    let reponse: Reponse<T, M>;
    try {
      reponse = await appel<T, M>(chemin, { ...options, jeton: s.jeton, signal: s.arret.signal });
    } catch (e) {
      if (courante !== s) throw new SessionPerimee();
      if (statut(e) === 401) fermer(s);                 // token expired or revoked
      throw e;
    }
    if (courante !== s) throw new SessionPerimee();
    return reponse;
  }
  const apiDe = (cle: number): ApiSession => (chemin, options) => appeler(cle, chemin, options);

  /* ---------- Profile and unread count: an older answer never replaces a newer one ---------- */

  let numero = 0;
  const applique = { moi: 0, nonLues: 0 };

  async function chargerMoi(s: Session): Promise<void> {
    const n = ++numero;
    const r = await appeler<Utilisateur>(s.cle, '/moi');
    if (n < applique.moi) return;
    applique.moi = n;
    maj({ utilisateur: r.data, cle: s.cle });
  }

  async function chargerNonLues(s: Session): Promise<void> {
    const n = ++numero;
    try {
      const r = await appeler<unknown[], { non_lues: number }>(s.cle, '/notifications?limite=1');
      if (n < applique.nonLues) return;
      applique.nonLues = n;
      maj({ nonLues: r.meta?.non_lues ?? 0 });
    } catch { /* offline: keep the last count */ }
  }

  function apresOuverture(s: Session): void {
    chargerNonLues(s);
    // After the former account's sign-out, so that the phone ends up registered for this one
    revocation.then(() => { if (courante === s) return activerPush(apiDe(s.cle), false); }).catch(() => {});
  }

  /* ---------- Start-up ---------- */

  /** Checks a saved token. Server unreachable: the token is kept, and tried again until the server answers. */
  async function verifier(s: Session): Promise<void> {
    let minuterie: ReturnType<typeof setTimeout> | undefined;
    try {
      await Promise.race([
        chargerMoi(s),
        new Promise((_, refuser) => { minuterie = setTimeout(() => refuser(new Error('delai')), attentes.verification); }),
      ]);
      apresOuverture(s);
    } catch {
      if (courante === s) setTimeout(() => { if (courante === s) verifier(s); }, attentes.reprise);
    } finally {
      clearTimeout(minuterie);
    }
  }

  async function demarrer(): Promise<void> {
    if (demarre) return;
    demarre = true;
    const minuterie = setTimeout(() => maj({ pret: true }), attentes.demarrage);
    try {
      const sauve = await coffre.lire();
      if (sauve && !courante) await verifier(poser(sauve));
    } catch { /* storage unavailable: the client signs in again */ } finally {
      clearTimeout(minuterie);
      if (!etat.pret) maj({ pret: true });
    }
  }

  /* ---------- Sign-in, sign-up, sign-out ---------- */

  async function ouvrir(chemin: string, corps: Record<string, string>): Promise<void> {
    const moi = ++tentative;
    const r = (await appel<ReponseJeton>(chemin, { methode: 'POST', corps: { ...corps, appareil } })).data;
    if (moi !== tentative) {                            // the client signed in again, or out, meanwhile
      revoquer(r.jeton);
      throw new SessionPerimee();
    }
    if (courante) revoquer(courante.jeton);             // another account was still open on this phone
    const s = poser(r.jeton);
    applique.moi = applique.nonLues = ++numero;
    ranger(ecrire(r.jeton));
    maj({ utilisateur: r.utilisateur, nonLues: 0, cle: s.cle });
    apresOuverture(s);
  }

  async function deconnexion(): Promise<void> {
    tentative++;
    const s = courante;
    if (!s) return;
    fermer(s);                                          // on the phone first, even offline
    revoquer(s.jeton);
    await file;
  }

  return {
    lire: () => etat,
    abonner: (f: () => void) => { abonnes.add(f); return () => { abonnes.delete(f); }; },
    demarrer,
    connexion: (email: string, password: string) => ouvrir('/auth/connexion', { email, password }),
    inscription: (champs: Record<string, string>) => ouvrir('/auth/inscription', champs),
    deconnexion,
    apiDe,
    rafraichirMoi: async () => { if (courante) await chargerMoi(courante); },
    rafraichirNonLues: async () => { if (courante) await chargerNonLues(courante); },
    /** Right after a booking request: asks the client whether to be notified. */
    demanderPush: async () => { if (courante) await activerPush(apiDe(courante.cle), true); },
  };
}
