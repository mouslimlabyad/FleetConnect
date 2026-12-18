import Ionicons from '@expo/vector-icons/Ionicons';
import type { ColorValue } from 'react-native';
import { Tabs } from 'expo-router/js-tabs';
import { useSession } from '@/lib/session';
import { couleurs, polices } from '@/lib/theme';

type NomIcone = keyof typeof Ionicons.glyphMap;
const icone = (actif: NomIcone, inactif: NomIcone) => ({ color, focused, size }: { color: ColorValue; focused: boolean; size: number }) =>
  <Ionicons name={focused ? actif : inactif} size={size} color={color as string} />;

/** The four tabs of the app, like the bottom bar of the installed website. */
export default function Onglets() {
  const { utilisateur, nonLues } = useSession();
  return (
    <Tabs
      screenOptions={{
        headerStyle: { backgroundColor: couleurs.asphalte },
        headerTintColor: couleurs.blanc,
        headerTitleStyle: { fontFamily: polices.gras, fontSize: 17 },
        tabBarStyle: { backgroundColor: couleurs.asphalte, borderTopColor: 'rgba(255,255,255,0.08)' },
        tabBarActiveTintColor: couleurs.marquage,
        tabBarInactiveTintColor: 'rgba(255,255,255,0.6)',
        tabBarLabelStyle: { fontFamily: polices.semi, fontSize: 11.5 },
      }}
    >
      <Tabs.Screen name="index" options={{ title: 'Voitures', headerShown: false, tabBarIcon: icone('car-sport', 'car-sport-outline') }} />
      <Tabs.Screen name="reservations" options={{ title: 'Réservations', tabBarIcon: icone('calendar', 'calendar-outline') }} />
      <Tabs.Screen name="notifications" options={{
        title: 'Alertes', tabBarIcon: icone('notifications', 'notifications-outline'),
        tabBarBadge: utilisateur && nonLues > 0 ? (nonLues > 9 ? '9+' : nonLues) : undefined,
        tabBarBadgeStyle: { backgroundColor: couleurs.marquage, color: couleurs.asphalte, fontFamily: polices.gras },
      }} />
      <Tabs.Screen name="compte" options={{ title: 'Compte', tabBarIcon: icone('person-circle', 'person-circle-outline') }} />
    </Tabs>
  );
}
