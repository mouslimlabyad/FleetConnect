import { ActivityIndicator, Pressable, StyleSheet, Text, View, type PressableProps, type ViewStyle } from 'react-native';
import { couleurs, polices, rayon } from '@/lib/theme';

type BoutonProps = Omit<PressableProps, 'style'> & { titre: string; variante?: 'principal' | 'sombre' | 'contour'; style?: ViewStyle; chargement?: boolean };

export function Bouton({ titre, variante = 'principal', style, chargement, disabled, ...rest }: BoutonProps) {
  const s = variante === 'principal' ? st.principal : variante === 'sombre' ? st.sombre : st.contour;
  const t = variante === 'principal' ? st.tPrincipal : variante === 'sombre' ? st.tSombre : st.tContour;
  return (
    <Pressable
      accessibilityRole="button"
      disabled={disabled || chargement}
      style={({ pressed }) => [st.bouton, s, (pressed || disabled) && { opacity: disabled ? 0.45 : 0.85 }, style]}
      {...rest}
    >
      {chargement ? <ActivityIndicator color={variante === 'contour' ? couleurs.orClair : couleurs.blanc} /> : <Text style={[st.tBouton, t]}>{titre}</Text>}
    </Pressable>
  );
}

/** The mark of the brand: two red dashes. */
export function Marquage({ largeur = 22 }: { largeur?: number }) {
  return (
    <View style={{ flexDirection: 'row', gap: largeur * 0.18 }} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
      <View style={{ width: largeur * 0.4, height: largeur * 0.27, backgroundColor: couleurs.rouge, borderRadius: 1 }} />
      <View style={{ width: largeur * 0.4, height: largeur * 0.27, backgroundColor: couleurs.rouge, borderRadius: 1 }} />
    </View>
  );
}

export function Chargement({ texte = 'Chargement…' }: { texte?: string }) {
  return (
    <View style={st.etat}>
      <ActivityIndicator size="large" color={couleurs.marquage} />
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
  principal: { backgroundColor: couleurs.rouge },
  sombre: { backgroundColor: couleurs.asphalte, borderWidth: 1, borderColor: couleurs.ligne },
  contour: { borderWidth: 1.5, borderColor: '#8C7448', backgroundColor: 'transparent' },
  tBouton: { fontFamily: polices.gras, fontSize: 17 },
  tPrincipal: { color: couleurs.blanc },
  tSombre: { color: couleurs.blanc },
  tContour: { color: couleurs.orClair },
  etat: { padding: 32, alignItems: 'center', justifyContent: 'center', minHeight: 240 },
  etatTitre: { fontFamily: polices.titre, fontSize: 24, color: couleurs.champagne, marginBottom: 6, textAlign: 'center' },
  etatTexte: { fontFamily: polices.normal, fontSize: 16, color: couleurs.gris, textAlign: 'center', lineHeight: 23, marginTop: 8, maxWidth: 340 },
  puce: { backgroundColor: couleurs.bitume, borderRadius: rayon.puce, paddingHorizontal: 10, paddingVertical: 4 },
  puceTexte: { fontFamily: polices.moyen, fontSize: 13, color: couleurs.gris },
});
