import { Manrope_400Regular, Manrope_500Medium, Manrope_600SemiBold, Manrope_700Bold, useFonts } from '@expo-google-fonts/manrope';
import { PlayfairDisplay_600SemiBold, PlayfairDisplay_700Bold } from '@expo-google-fonts/playfair-display';
import { SplashScreen, Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { FournisseurSession, useSession } from '@/lib/session';
import { couleurs, polices } from '@/lib/theme';

SplashScreen.preventAutoHideAsync();

export default function Racine() {
  const [policesPretes, erreurPolices] = useFonts({ Manrope_400Regular, Manrope_500Medium, Manrope_600SemiBold, Manrope_700Bold, PlayfairDisplay_600SemiBold, PlayfairDisplay_700Bold });

  if (!policesPretes && !erreurPolices) return null;

  return (
    <FournisseurSession>
      <Navigation policesPretes />
    </FournisseurSession>
  );
}

function Navigation({ policesPretes }: { policesPretes: boolean }) {
  const { pret } = useSession();
  // Keep the splash screen until fonts are loaded AND the saved session is checked
  useEffect(() => {
    if (policesPretes && pret) SplashScreen.hideAsync();
  }, [policesPretes, pret]);
  if (!pret) return null;

  return (
    <>
      <StatusBar style="light" />
      <Stack
        screenOptions={{
          headerStyle: { backgroundColor: couleurs.asphalte },
          headerTintColor: couleurs.champagne,
          headerTitleStyle: { fontFamily: polices.titre, fontSize: 19 },
          headerShadowVisible: false,
          headerBackButtonDisplayMode: 'minimal',
          contentStyle: { backgroundColor: couleurs.brume },
        }}
      >
        <Stack.Screen name="(onglets)" options={{ headerShown: false }} />
        <Stack.Screen name="vehicule/[id]" options={{ title: '' }} />
        <Stack.Screen name="agence/[slug]" options={{ title: 'Agence' }} />
        <Stack.Screen name="reserver/[id]" options={{ title: 'Confirmer la demande' }} />
        <Stack.Screen name="reservation/[id]" options={{ title: 'Réservation' }} />
        <Stack.Screen name="connexion" options={{ title: 'Connexion', presentation: 'modal' }} />
        <Stack.Screen name="inscription" options={{ title: 'Créer un compte', presentation: 'modal' }} />
        <Stack.Screen name="mot-de-passe-oublie" options={{ title: 'Mot de passe oublié', presentation: 'modal' }} />
      </Stack>
    </>
  );
}
