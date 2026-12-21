import Constants from 'expo-constants';
import { isRunningInExpoGo } from 'expo';
import * as Notifications from 'expo-notifications';
import { router } from 'expo-router';
import { Platform } from 'react-native';
import { couleurs } from './theme';

type Api = <T>(chemin: string, options?: { methode?: string; corps?: unknown }) => Promise<{ data: T }>;

/**
 * Push notifications are possible only in a real build (development build, test APK, store app):
 * not on the web, and not in Expo Go (removed by Expo since SDK 53). There the app keeps working,
 * the client sees the answers in "Alertes" and by email.
 */
export const pushPossible = Platform.OS !== 'web' && !isRunningInExpoGo();

/** Expo project id, written in app.json by "eas init" (extra.eas.projectId). */
function idProjet(): string | undefined {
  return (Constants.expoConfig?.extra as { eas?: { projectId?: string } } | undefined)?.eas?.projectId ?? Constants.easConfig?.projectId;
}

let jetonActuel: string | null = null;

if (pushPossible) {
  // App open: show the notification as a banner anyway
  Notifications.setNotificationHandler({
    handleNotification: async () => ({ shouldShowBanner: true, shouldShowList: true, shouldPlaySound: true, shouldSetBadge: false }),
  });
}

/**
 * Register this phone for pushes and send its token to the server.
 * demander = false: only if the client already said yes (start-up, sign-in).
 * demander = true: ask the question (right after the first booking request, when it makes sense).
 */
export async function activerPush(api: Api, demander: boolean): Promise<'active' | 'refusee' | 'impossible'> {
  if (!pushPossible) return 'impossible';
  const projectId = idProjet();
  if (!projectId) return 'impossible';                         // "eas init" not done yet
  try {
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('reservations', {
        name: 'Réservations',
        description: 'Réponses des agences à vos demandes',
        importance: Notifications.AndroidImportance.HIGH,
        lightColor: couleurs.marquage,
        vibrationPattern: [0, 200, 120, 200],
      });
    }
    let { status } = await Notifications.getPermissionsAsync();
    if (status !== 'granted' && demander) status = (await Notifications.requestPermissionsAsync()).status;
    if (status !== 'granted') return 'refusee';
    const jeton = (await Notifications.getExpoPushTokenAsync({ projectId })).data;
    await api('/moi/push', { methode: 'POST', corps: { jeton, plateforme: Platform.OS } });
    jetonActuel = jeton;
    return 'active';
  } catch {
    return 'impossible';
  }
}

/** Before signing out: this phone stops receiving this account's notifications. */
export async function desactiverPush(api: Api): Promise<void> {
  if (!jetonActuel) return;
  try { await api('/moi/push', { methode: 'DELETE', corps: { jeton: jetonActuel } }); } catch { /* the server also drops it with the sign-in */ }
  jetonActuel = null;
}

/** Touching a notification opens the booking it is about. Returns a function that stops listening. */
export function ecouterNotifications(onRecue: () => void): () => void {
  if (!pushPossible) return () => {};
  const ouvrir = (r: Notifications.NotificationResponse | null) => {
    const id = (r?.notification.request.content.data as { reservation_id?: number } | undefined)?.reservation_id;
    if (!id) return;
    // On a cold start the navigation may not be mounted yet: try again a moment later
    const aller = (essai: number) => {
      try { router.push({ pathname: '/reservation/[id]', params: { id: String(id) } }); }
      catch { if (essai < 5) setTimeout(() => aller(essai + 1), 300); }
    };
    aller(0);
  };
  // App opened by touching a notification while it was closed
  Notifications.getLastNotificationResponseAsync().then(ouvrir).catch(() => {});
  const a = Notifications.addNotificationResponseReceivedListener(ouvrir);
  const b = Notifications.addNotificationReceivedListener(() => onRecue());   // refresh the "Alertes" badge
  return () => { a.remove(); b.remove(); };
}
