import { router } from 'expo-router';

const ONGLETS = ['/', '/reservations', '/notifications', '/compte'];

/**
 * Go to a screen "from the tabs": close the screens opened on top (sign-in, booking…),
 * then open the target above the tabs, so the back arrow and the tab bar are always there.
 */
export function allerDepuisOnglets(chemin: string) {
  if (router.canDismiss()) router.dismissAll();
  if (ONGLETS.includes(chemin.split('?')[0])) router.navigate(chemin as never);
  else router.push(chemin as never);
}

/** After signing in: go where the client was heading (e.g. the booking screen), else back. */
export function continuer(suite?: string | string[]) {
  const s = Array.isArray(suite) ? suite[0] : suite;
  // Only paths inside the app (never a full URL from outside)
  if (s && s.startsWith('/') && !s.startsWith('//')) allerDepuisOnglets(s);
  else if (router.canGoBack()) router.back();
  else router.replace('/');
}
