import * as SecureStore from 'expo-secure-store';
import { createContext, useContext, useEffect, useMemo, useSyncExternalStore, type ReactNode } from 'react';
import { Platform } from 'react-native';
import { appelApi } from './api';
import { activerPush, ecouterNotifications } from './push';
import { creerSession, type ApiSession, type Etat } from './session-store';

export type { Utilisateur } from './session-store';

const CLE = 'fleetconnect.jeton';

const session = creerSession({
  appel: appelApi,
  activerPush,
  appareil: Platform.OS === 'ios' ? 'iPhone' : Platform.OS === 'android' ? 'Android' : 'Navigateur',
  /** The token lives in the phone's secure storage (Keychain / Keystore). On the web build: localStorage. */
  coffre: {
    lire: async () => (Platform.OS === 'web' ? globalThis.localStorage?.getItem(CLE) ?? null : SecureStore.getItemAsync(CLE)),
    ecrire: async (v) => (Platform.OS === 'web' ? globalThis.localStorage?.setItem(CLE, v) : SecureStore.setItemAsync(CLE, v)),
    effacer: async () => (Platform.OS === 'web' ? globalThis.localStorage?.removeItem(CLE) : SecureStore.deleteItemAsync(CLE)),
  },
});

type Session = Etat & {
  connexion: (email: string, password: string) => Promise<void>;
  inscription: (champs: { nom: string; email: string; telephone: string; password: string; password_confirm: string }) => Promise<void>;
  deconnexion: () => Promise<void>;
  /** Call the API as the client shown on screen. A 401 signs them out (token expired or revoked). */
  api: ApiSession;
  rafraichirMoi: () => Promise<void>;
  rafraichirNonLues: () => Promise<void>;
  demanderPush: () => Promise<void>;
};

const Contexte = createContext<Session | null>(null);

export function FournisseurSession({ children }: { children: ReactNode }) {
  const etat = useSyncExternalStore(session.abonner, session.lire, session.lire);

  useEffect(() => { session.demarrer(); }, []);
  // A notification arrives while the app is open: update the badge
  useEffect(() => ecouterNotifications(() => { session.rafraichirNonLues(); }), []);

  // Tied to the session on screen: a screen of the former client can never act for the new one
  const api = useMemo(() => session.apiDe(etat.cle), [etat.cle]);
  const valeur = useMemo<Session>(() => ({
    ...etat, api,
    connexion: session.connexion, inscription: session.inscription, deconnexion: session.deconnexion,
    rafraichirMoi: session.rafraichirMoi, rafraichirNonLues: session.rafraichirNonLues, demanderPush: session.demanderPush,
  }), [etat, api]);

  return <Contexte.Provider value={valeur}>{children}</Contexte.Provider>;
}

export function useSession(): Session {
  const s = useContext(Contexte);
  if (!s) throw new Error('useSession() hors de <FournisseurSession>');
  return s;
}
