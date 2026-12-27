/**
 * Stops a build that would install an app unable to reach its server.
 * Run by EAS before each cloud build ("eas-build-pre-install" in package.json), or by hand:
 *   npm run verifier -- production
 */
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const LOCALE = /^(localhost|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|\[)|\.local$/;
const EXEMPLE = /^(votre|ton|mon)-domaine|(^|\.)example\.(com|org|net)$/;

/** @returns {string[]} what is wrong with this address for this profile (empty: nothing) */
export function problemes(profil, adresse) {
  const valeur = (adresse ?? '').trim();
  if (profil === 'development') return [];                 // empty: the app uses the computer that runs "npx expo start"
  if (!valeur) return [`EXPO_PUBLIC_API_URL est vide. Créez-la avec : npx eas-cli env:create --environment ${profil}`];
  let url;
  try { url = new URL(valeur); } catch { return [`EXPO_PUBLIC_API_URL n'est pas une adresse : ${valeur}`]; }
  const liste = [];
  if (url.protocol !== 'https:') liste.push("L'adresse doit commencer par https:// (les téléphones refusent http).");
  if (LOCALE.test(url.hostname)) liste.push(`${url.hostname} est une adresse locale : un téléphone ne peut pas la joindre.`);
  if (EXEMPLE.test(url.hostname)) liste.push(`${url.hostname} est un exemple : mettez votre vrai domaine.`);
  if (!/\/api\/v1\/?$/.test(url.pathname)) liste.push("L'adresse doit finir par /api/v1.");
  return liste;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const profil = process.argv[2] ?? process.env.EAS_BUILD_PROFILE ?? 'production';
  const liste = problemes(profil, process.env.EXPO_PUBLIC_API_URL);
  const { expo } = JSON.parse(readFileSync(new URL('../app.json', import.meta.url), 'utf8'));
  if (!expo.extra?.eas?.projectId) console.warn('Attention : pas de projectId dans app.json (npx eas-cli init). Les notifications du téléphone ne marcheront pas.');
  if (liste.length) {
    console.error(`Construction « ${profil} » arrêtée :\n- ${liste.join('\n- ')}`);
    process.exit(1);
  }
  console.log(`Configuration « ${profil} » correcte.`);
}
