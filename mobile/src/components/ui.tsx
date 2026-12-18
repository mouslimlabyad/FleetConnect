import { ActivityIndicator, Pressable, StyleSheet, Text, View, type PressableProps, type ViewStyle } from 'react-native';
import { couleurs, polices, rayon } from '@/lib/theme';

type BoutonProps = Omit<PressableProps, 'style'> & { titre: string; variante?: 'jaune' | 'sombre' | 'contour'; style?: ViewStyle; chargement?: boolean };

export function Bouton({ titre, variante = 'jaune', style, chargement, disabled, ...rest }: BoutonProps) {
  const s = variante === 'jaune' ? st.jaune : variante === 'sombre' ? st.sombre : st.contour;
  const t = variante === 'jaune' ? st.tJaune : variante === 'sombre' ? st.tSombre : st.tContour;
  return (
    <Pressable
      accessibilityRole="button"
      disabled={disabled || chargement}
      style={({ pressed }) => [st.bouton, s, (pressed || disabled) && { opacity: disabled ? 0.45 : 0.85 }, style]}
      {...rest}
    >
      {chargement ? <ActivityIndicator color={variante === 'jaune' ? couleurs.asphalte : couleurs.blanc} /> : <Text style={[st.tBouton, t]}>{titre}</Text>}
    </Pressable>
  );
}

/** The road marking of the brand: two yellow dashes. */
export function Marquage({ largeur = 22 }: { largeur?: number }) {
  return (
    <View style={{ flexDirection: 'row', gap: largeur * 0.18 }} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
      <View style={{ width: largeur * 0.4, height: largeur * 0.27, backgroundColor: couleurs.marquage, borderRadius: 2 }} />
      <View style={{ width: largeur * 0.4, height: largeur * 0.27, backgroundColor: couleurs.marquage, borderRadius: 2 }} />
    </View>
  );
}

export function Chargement({ texte = 'Chargement…' }: { texte?: string }) {
  return (
    <View style={st.etat}>
      <ActivityIndicator size="large" color={couleurs.asphalte} />
      <Text style={st.etatTexte}>{texte}</Text>
    </View>
  );
}

export function Erreur({ message, onReessayer }: { message: string; onReessayer?: () => void }) {
  return (
    <View style={st.etat}>
      <Text style={st.etatTitre}>Oups</Text>
      <Text style={st.etatTexte}>{message}</Text>
      {onReessayer && <Bouton titre="Réessayer" variante="sombre" onPress={onReessayer} style={{ marginTop: 16, alignSelf: 'center', paddingHorizontal: 28 }} />}
    </View>
  );
}

export function Vide({ titre, texte, action }: { titre: string; texte: string; action?: { titre: string; onPress: () => void } }) {
  return (
    <View style={st.etat}>
      <Text style={st.etatTitre}>{titre}</Text>
      <Text style={st.etatTexte}>{texte}</Text>
      {action && <Bouton titre={action.titre} variante="contour" onPress={action.onPress} style={{ marginTop: 16, alignSelf: 'center', paddingHorizontal: 24 }} />}
    </View>
  );
}

export function Puce({ texte }: { texte: string }) {
  return (
    <View style={st.puce}>
      <Text style={st.puceTexte}>{texte}</Text>
    </View>
  );
}

const st = StyleSheet.create({
  bouton: { minHeight: 52, borderRadius: rayon.champ, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 18 },
  jaune: { backgroundColor: couleurs.marquage },
  sombre: { backgroundColor: couleurs.asphalte },
  contour: { borderWidth: 1.5, borderColor: couleurs.asphalte, backgroundColor: 'transparent' },
  tBouton: { fontFamily: polices.gras, fontSize: 17 },
  tJaune: { color: couleurs.asphalte },
  tSombre: { color: couleurs.blanc },
  tContour: { color: couleurs.asphalte },
  etat: { padding: 32, alignItems: 'center', justifyContent: 'center', minHeight: 240 },
  etatTitre: { fontFamily: polices.titre, fontSize: 22, color: couleurs.encre, marginBottom: 6, textAlign: 'center' },
  etatTexte: { fontFamily: polices.normal, fontSize: 16, color: couleurs.gris, textAlign: 'center', lineHeight: 23, marginTop: 8, maxWidth: 340 },
  puce: { backgroundColor: couleurs.brume, borderRadius: rayon.puce, paddingHorizontal: 10, paddingVertical: 4 },
  puceTexte: { fontFamily: polices.moyen, fontSize: 13, color: couleurs.gris },
});
