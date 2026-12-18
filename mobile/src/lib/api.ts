import Constants from 'expo-constants';
import { Platform } from 'react-native';

/**
 * Address of the API.
 * 1. EXPO_PUBLIC_API_URL (file .env) when set.
 * 2. Otherwise, in development with Expo Go: the computer that runs "npx expo start" (WampServer on the same PC).
 * 3. On the web: localhost.
 */
function adresseApi(): string {
  const env = process.env.EXPO_PUBLIC_API_URL?.trim();
  if (env) return env.replace(/\/+$/, '');
  const hote = Constants.expoConfig?.hostUri?.split(':')[0];
  if (Platform.OS !== 'web' && hote) return `http://${hote}/fleetconnect/api/v1`;
  return 'http://localhost/fleetconnect/api/v1';
}
export const API_URL = adresseApi();
const ORIGINE_API = API_URL.replace(/^(https?:\/\/[^/]+).*$/, '$1');

/** Error sent by the API ({erreur: {code, message, champs}}) or a network failure (code "reseau"). */
export class ErreurApi extends Error {
  constructor(public statut: number, public code: string, message: string, public champs: Record<string, string> = {}) {
    super(message);
  }
}

export type Reponse<T, M = Record<string, unknown>> = { data: T; meta?: M };

export async function appelApi<T, M = Record<string, unknown>>(
  chemin: string,
  options: { methode?: string; corps?: unknown; jeton?: string | null; signal?: AbortSignal } = {},
): Promise<Reponse<T, M>> {
  const entetes: Record<string, string> = { Accept: 'application/json' };
  if (options.corps !== undefined) entetes['Content-Type'] = 'application/json';
  if (options.jeton) entetes.Authorization = `Bearer ${options.jeton}`;
  let rep: Response;
  try {
    rep = await fetch(API_URL + chemin, {
      method: options.methode ?? 'GET',
      headers: entetes,
      body: options.corps !== undefined ? JSON.stringify(options.corps) : undefined,
      signal: options.signal,
    });
  } catch (e) {
    if ((e as Error).name === 'AbortError') throw e;
    throw new ErreurApi(0, 'reseau', 'Pas de connexion au serveur. Vérifiez internet et réessayez.');
  }
  if (rep.status === 204) return { data: null as T };
  let json: any = null;
  try {
    json = await rep.json();
  } catch {
    throw new ErreurApi(rep.status, 'reponse', 'Réponse inattendue du serveur. Réessayez dans un instant.');
  }
  if (!rep.ok) {
    const e = json?.erreur ?? {};
    throw new ErreurApi(rep.status, e.code ?? 'inconnu', e.message ?? 'Une erreur est survenue.', e.champs ?? {});
  }
  return json as Reponse<T, M>;
}

/**
 * Picture addresses are built by the server from its site_url. In development it is often
 * "http://localhost", which a phone cannot reach: we then use the address of the API instead.
 */
export function urlImage(u: string | null): string | null {
  if (!u) return null;
  return u.replace(/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?/, ORIGINE_API);
}

/* ---------- Types sent by the API (docs/09-api.md) ---------- */

export type AgenceCourte = { nom: string; ville: string; slug: string; adresse?: string | null; telephone?: string | null; whatsapp?: string | null };

export type Vehicule = {
  id: number;
  marque: string;
  modele: string;
  annee: number | null;
  carburant: 'diesel' | 'essence' | 'hybride' | 'electrique';
  boite: 'manuelle' | 'automatique';
  places: number;
  prix_jour: number;
  caution: number;
  image: string | null;
  agence: AgenceCourte;
  periode?: { debut: string; fin: string; jours: number; prix_total: number; disponible?: boolean };
};

export type MetaPage = { total: number; page: number; pages: number; par_page: number };

export type Agence = {
  nom: string; slug: string; ville: string; adresse: string | null; telephone: string | null; whatsapp: string | null;
  description: string | null; horaires: string | null; logo: string | null; nb_vehicules: number; vehicules: Vehicule[];
};

export type Reservation = {
  id: number;
  statut: 'en_attente' | 'validee' | 'refusee' | 'annulee' | 'terminee';
  statut_libelle: string;
  debut: string; fin: string; jours: number; prix_total: number; caution: number;
  motif_agence: string | null; annulable: boolean; cree_le: string;
  vehicule: { id: number; marque: string; modele: string; image: string | null };
  agence: { nom: string; ville: string; telephone: string | null; whatsapp: string | null };
};

export type Notification = { id: number; message: string; lu: boolean; cree_le: string; reservation_id: number | null };
