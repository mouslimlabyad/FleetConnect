import Ionicons from '@expo/vector-icons/Ionicons';
import type { ColorValue } from 'react-native';
import { Tabs } from 'expo-router/js-tabs';
import { useSession } from '@/lib/session';
import { couleurs, polices } from '@/lib/theme';

type NomIcone = keyof typeof Ionicons.glyphMap;
const icone = (actif: NomIcone, inactif: NomIcone) => function Icone({ color, focused, size }: { color: ColorValue; focused: boolean; size: number }) {
  return <Ionicons name={focused ? actif : inactif} size={size} color={color as string} />;
};

/** The four tabs of the app, like the bottom bar of the installed website. */
export default function Onglets() {
  const { utilisateur, nonLues } = useSession();
  return (
    <Tabs
      screenOptions={{
        headerStyle: { backgroundColor: couleurs.asphalte },
        headerTintColor: couleurs.champagne,
        headerTitleStyle: { fontFamily: polices.titre, fontSize: 21 },
        headerShadowVisible: false,
        sceneStyle: { backgroundColor: couleurs.brume },
        tabBarStyle: { backgroundColor: couleurs.asphalte, borderTopColor: '#2E2E31' },
        tabBarActiveTintColor: couleurs.marquage,
        tabBarInactiveTintColor: '#8F8980',
        tabBarLabelStyle: { fontFamily: polices.semi, fontSize: 11.5 },
      }}
    >
      <Tabs.Screen name="index" options={{ title: 'Voitures', headerShown: false, tabBarIcon: icone('car-sport', 'car-sport-outline') }} />
      <Tabs.Screen name="reservations" options={{ title: 'Réservations', tabBarIcon: icone('calendar', 'calendar-outline') }} />
      <Tabs.Screen name="notifications" options={{
        title: 'Alertes', tabBarIcon: icone('notifications', 'notifications-outline'),
        tabBarBadge: utilisateur && nonLues > 0 ? (nonLues > 9 ? '9+' : nonLues) : undefined,
        tabBarBadgeStyle: { backgroundColor: couleurs.rouge, color: couleurs.blanc, fontFamily: polices.gras },
      }} />
      <Tabs.Screen name="compte" options={{ title: 'Compte', tabBarIcon: icone('person-circle', 'person-circle-outline') }} />
    </Tabs>
  );
}
