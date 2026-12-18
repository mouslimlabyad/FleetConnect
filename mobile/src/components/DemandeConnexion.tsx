import { router } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';
import { couleurs, polices } from '@/lib/theme';
import { Bouton, Marquage } from './ui';

/** Shown in a tab that needs an account, when nobody is signed in. */
export function DemandeConnexion({ titre, texte, suite }: { titre: string; texte: string; suite: string }) {
  return (
    <View style={st.page}>
      <Marquage largeur={34} />
      <Text style={st.titre}>{titre}</Text>
      <Text style={st.texte}>{texte}</Text>
      <Bouton titre="Se connecter" onPress={() => router.push({ pathname: '/connexion', params: { suite } })} style={{ alignSelf: 'stretch', marginTop: 24 }} />
      <Bouton titre="Créer un compte" variante="contour" onPress={() => router.push({ pathname: '/inscription', params: { suite } })} style={{ alignSelf: 'stretch', marginTop: 10 }} />
    </View>
  );
}

const st = StyleSheet.create({
  page: { flex: 1, padding: 28, justifyContent: 'center', alignItems: 'flex-start', backgroundColor: couleurs.brume, maxWidth: 520, width: '100%', alignSelf: 'center' },
  titre: { fontFamily: polices.noir, fontSize: 30, lineHeight: 33, color: couleurs.encre, marginTop: 18 },
  texte: { fontFamily: polices.normal, fontSize: 16.5, lineHeight: 24, color: couleurs.gris, marginTop: 10 },
});
