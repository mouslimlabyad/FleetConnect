/** Formatting in French (Morocco): 1 250 MAD, 25/12/2026, mer. 25 déc. */

const ESPACE_FINE = ' ';

export function argent(montant: number): string {
  const entier = Math.round(montant * 100) / 100;
  const [e, d] = entier.toFixed(Number.isInteger(entier) ? 0 : 2).split('.');
  const milliers = e.replace(/\B(?=(\d{3})+(?!\d))/g, ESPACE_FINE);
  return `${milliers}${d ? ',' + d : ''} MAD`;
}

export const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const JOURS_COURTS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];

/** Local date as AAAA-MM-JJ (never toISOString: it would shift to UTC). */
export function iso(d: Date): string {
  const p = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

/** AAAA-MM-JJ -> local Date at midnight. */
export function depuisIso(s: string): Date {
  const [a, m, j] = s.split('-').map(Number);
  return new Date(a, m - 1, j);
}

export function dateCourte(s: string): string {
  const d = depuisIso(s);
  return `${JOURS_COURTS[d.getDay()]} ${d.getDate()} ${MOIS_COURTS[d.getMonth()]}`;
}

export function jjmmaaaa(s: string): string {
  return s.split('-').reverse().join('/');
}

export function nbJours(debut: string, fin: string): number {
  return Math.round((depuisIso(fin).getTime() - depuisIso(debut).getTime()) / 86400000) + 1;
}

export const CARBURANTS: Record<string, string> = { diesel: 'Diesel', essence: 'Essence', hybride: 'Hybride', electrique: 'Électrique' };
export const BOITES: Record<string, string> = { manuelle: 'Manuelle', automatique: 'Automatique' };
