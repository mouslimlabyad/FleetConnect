import * as SecureStore from 'expo-secure-store';
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { Platform } from 'react-native';
import { appelApi, ErreurApi, type Reponse } from './api';
import { activerPush, desactiverPush, ecouterNotifications } from './push';

export type Utilisateur = { id: number; nom: string; email: string; telephone: string | null; membre_depuis?: string };
type ReponseJeton = { jeton: string; type: 'Bearer'; expire_le: string; utilisateur: Utilisateur };

const CLE = 'fleetconnect.jeton';

/** The token lives in the phone's secure storage (Keychain / Keystore). On the web build: localStorage. */
const coffre = {
  lire: async () => (Platform.OS === 'web' ? globalThis.localStorage?.getItem(CLE) ?? null : SecureStore.getItemAsync(CLE)),
  ecrire: async (v: string) => (Platform.OS === 'web' ? globalThis.localStorage?.setItem(CLE, v) : SecureStore.setItemAsync(CLE, v)),
  effacer: async () => (Platform.OS === 'web' ? globalThis.localStorage?.removeItem(CLE) : SecureStore.deleteItemAsync(CLE)),
};

type Session = {
  pret: boolean;                          // false while the saved token is being checked at start-up
  utilisateur: Utilisateur | null;
  nonLues: number;
  connexion: (email: string, password: string) => Promise<void>;
  inscription: (champs: { nom: string; email: string; telephone: string; password: string; password_confirm: string }) => Promise<void>;
  deconnexion: () => Promise<void>;
  /** Call the API as the signed-in client. A 401 signs the client out (token expired or revoked). */
  api: <T, M = Record<string, unknown>>(chemin: string, options?: { methode?: string; corps?: unknown }) => Promise<Reponse<T, M>>;
  rafraichirMoi: () => Promise<void>;
  rafraichirNonLues: () => Promise<void>;
};

const Contexte = createContext<Session | null>(null);

function nomAppareil(): string {
  return Platform.OS === 'ios' ? 'iPhone' : Platform.OS === 'android' ? 'Android' : 'Navigateur';
}

export function FournisseurSession({ children }: { children: ReactNode }) {
  const [pret, setPret] = useState(false);
  const [utilisateur, setUtilisateur] = useState<Utilisateur | null>(null);
  const [nonLues, setNonLues] = useState(0);
  const [aReprendre, setAReprendre] = useState(false);   // a saved token could not be checked yet
  const jeton = useRef<string | null>(null);

  const oublier = useCallback(async () => {
    jeton.current = null;
    setUtilisateur(null);
    setNonLues(0);
    await coffre.effacer();
  }, []);

  const api = useCallback(async <T, M = Record<string, unknown>>(chemin: string, options: { methode?: string; corps?: unknown } = {}) => {
    const utilise = jeton.current;
    try {
      return await appelApi<T, M>(chemin, { ...options, jeton: utilise });
    } catch (e) {
      // Only if this token is still the current one: a late answer must not undo a newer sign-in
      if (e instanceof ErreurApi && e.statut === 401 && utilise && jeton.current === utilise) await oublier();
      throw e;
    }
  }, [oublier]);

  const rafraichirNonLues = useCallback(async () => {
    if (!jeton.current) return;
    try {
      const r = await api<unknown[], { non_lues: number }>('/notifications?limite=1');
      setNonLues(r.meta?.non_lues ?? 0);
    } catch { /* offline: keep the last count */ }
  }, [api]);

  const rafraichirMoi = useCallback(async () => {
    if (!jeton.current) return;
    setUtilisateur((await api<Utilisateur>('/moi')).data);
  }, [api]);

  // Start-up: is there a saved token, and is it still valid?
  useEffect(() => {
    (async () => {
      try {
        const sauve = await coffre.lire();
        if (sauve) {
          jeton.current = sauve;
          try {
            await rafraichirMoi();
            rafraichirNonLues();
            activerPush(api, false);
          } catch {
            // A refused token (401) was already forgotten by api(). Offline or server down: keep it and try again
            if (jeton.current) setAReprendre(true);
          }
        }
      } finally {
        setPret(true);
      }
    })();
  }, [rafraichirMoi, rafraichirNonLues, api]);

  // The start-up check could not reach the server: try again every 5 seconds until it answers
  useEffect(() => {
    if (!aReprendre) return;
    if (utilisateur) { setAReprendre(false); return; }
    const minuterie = setInterval(async () => {
      try {
        await rafraichirMoi();
        rafraichirNonLues();
        activerPush(api, false);
        setAReprendre(false);
      } catch {
        if (!jeton.current) setAReprendre(false);
      }
    }, 5000);
    return () => clearInterval(minuterie);
  }, [aReprendre, utilisateur, rafraichirMoi, rafraichirNonLues, api]);

  // A notification arrives while the app is open: update the badge
  useEffect(() => ecouterNotifications(() => { rafraichirNonLues(); }), [rafraichirNonLues]);

  const ouvrir = useCallback(async (r: ReponseJeton) => {
    jeton.current = r.jeton;
    // Storage refused: signed in until the app closes, rather than an error after a successful sign-in
    try { await coffre.ecrire(r.jeton); } catch { /* nothing saved */ }
    setUtilisateur(r.utilisateur);
    rafraichirNonLues();
    activerPush(api, false);
  }, [rafraichirNonLues, api]);

  const connexion = useCallback(async (email: string, password: string) => {
    await ouvrir((await appelApi<ReponseJeton>('/auth/connexion', { methode: 'POST', corps: { email, password, appareil: nomAppareil() } })).data);
  }, [ouvrir]);

  const inscription = useCallback(async (champs: { nom: string; email: string; telephone: string; password: string; password_confirm: string }) => {
    await ouvrir((await appelApi<ReponseJeton>('/auth/inscription', { methode: 'POST', corps: { ...champs, appareil: nomAppareil() } })).data);
  }, [ouvrir]);

  const deconnexion = useCallback(async () => {
    await desactiverPush(api);
    try { await api('/auth/deconnexion', { methode: 'POST' }); } catch { /* signed out locally anyway */ }
    await oublier();
  }, [api, oublier]);

  const valeur = useMemo<Session>(() => ({ pret, utilisateur, nonLues, connexion, inscription, deconnexion, api, rafraichirMoi, rafraichirNonLues }),
    [pret, utilisateur, nonLues, connexion, inscription, deconnexion, api, rafraichirMoi, rafraichirNonLues]);

  return <Contexte.Provider value={valeur}>{children}</Contexte.Provider>;
}

export function useSession(): Session {
  const s = useContext(Contexte);
  if (!s) throw new Error('useSession() hors de <FournisseurSession>');
  return s;
}
