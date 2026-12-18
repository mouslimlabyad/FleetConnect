import { Archivo_400Regular, Archivo_500Medium, Archivo_600SemiBold, Archivo_700Bold, Archivo_800ExtraBold, Archivo_900Black, useFonts } from '@expo-google-fonts/archivo';
import { SplashScreen, Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { couleurs, polices } from '@/lib/theme';

SplashScreen.preventAutoHideAsync();

export default function Racine() {
  const [policesPretes, erreurPolices] = useFonts({ Archivo_400Regular, Archivo_500Medium, Archivo_600SemiBold, Archivo_700Bold, Archivo_800ExtraBold, Archivo_900Black });

  useEffect(() => {
    if (policesPretes || erreurPolices) SplashScreen.hideAsync();
  }, [policesPretes, erreurPolices]);

  if (!policesPretes && !erreurPolices) return null;

  return (
    <>
      <StatusBar style="light" />
      <Stack
        screenOptions={{
          headerStyle: { backgroundColor: couleurs.asphalte },
          headerTintColor: couleurs.blanc,
          headerTitleStyle: { fontFamily: polices.gras, fontSize: 17 },
          headerBackButtonDisplayMode: 'minimal',
          contentStyle: { backgroundColor: couleurs.brume },
        }}
      >
        <Stack.Screen name="index" options={{ headerShown: false }} />
        <Stack.Screen name="vehicule/[id]" options={{ title: '' }} />
        <Stack.Screen name="agence/[slug]" options={{ title: 'Agence' }} />
      </Stack>
    </>
  );
}
