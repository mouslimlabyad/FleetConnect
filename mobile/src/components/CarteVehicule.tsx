import { Image } from 'expo-image';
import { router } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { urlImage, type Vehicule } from '@/lib/api';
import { argent, BOITES, CARBURANTS } from '@/lib/format';
import { couleurs, polices, rayon } from '@/lib/theme';
import { Puce } from './ui';

export function PhotoVehicule({ v, hauteur }: { v: Vehicule; hauteur: number }) {
  const src = urlImage(v.image);
  if (src) {
    return <Image source={src} style={{ width: '100%', height: hauteur, backgroundColor: couleurs.ligne }} contentFit="cover" transition={150} accessibilityLabel={`${v.marque} ${v.modele}`} />;
  }
  // No photo yet: a calm placeholder in the brand colours
  return (
    <View style={[st.sansPhoto, { height: hauteur }]}>
      <Text style={st.sansPhotoMarque}>{v.marque}</Text>
      <View style={st.route}>{Array.from({ length: 14 }, (_, i) => <View key={i} style={st.tiret} />)}</View>
    </View>
  );
}

export function CarteVehicule({ v }: { v: Vehicule }) {
  const p = v.periode;
  return (
    <Pressable
      onPress={() => router.push({ pathname: '/vehicule/[id]', params: p ? { id: String(v.id), debut: p.debut, fin: p.fin } : { id: String(v.id) } })}
      style={({ pressed }) => [st.carte, pressed && { opacity: 0.9 }]} accessibilityRole="button"
        accessibilityLabel={`${v.marque} ${v.modele}, ${v.agence.nom}, ${p ? argent(p.prix_total) + ' pour ' + p.jours + ' jours' : argent(v.prix_jour) + ' par jour'}`}>
        <PhotoVehicule v={v} hauteur={170} />
        <View style={st.corps}>
          <View style={st.ligneTitre}>
            <View style={{ flex: 1 }}>
              <Text style={st.titre} numberOfLines={1}>{v.marque} {v.modele}</Text>
              <Text style={st.agence} numberOfLines={1}>{v.agence.nom}, {v.agence.ville}</Text>
            </View>
            <View style={st.prix}>
              <Text style={st.prixGrand}>{argent(p ? p.prix_total : v.prix_jour)}</Text>
              <Text style={st.prixPetit}>{p ? `${p.jours} jour${p.jours > 1 ? 's' : ''}, tout compris` : 'par jour'}</Text>
            </View>
          </View>
          <View style={st.puces}>
            <Puce texte={BOITES[v.boite]} />
            <Puce texte={CARBURANTS[v.carburant]} />
            <Puce texte={`${v.places} places`} />
          </View>
        </View>
    </Pressable>
  );
}

const st = StyleSheet.create({
  carte: { backgroundColor: couleurs.blanc, borderRadius: rayon.carte, overflow: 'hidden', marginHorizontal: 16, marginBottom: 14,
    shadowColor: '#000', shadowOpacity: 0.06, shadowRadius: 10, shadowOffset: { width: 0, height: 3 }, elevation: 2 },
  corps: { padding: 14, gap: 12 },
  ligneTitre: { flexDirection: 'row', gap: 12, alignItems: 'flex-start' },
  titre: { fontFamily: polices.titre, fontSize: 19, color: couleurs.encre },
  agence: { fontFamily: polices.normal, fontSize: 14, color: couleurs.gris, marginTop: 2 },
  prix: { alignItems: 'flex-end' },
  prixGrand: { fontFamily: polices.titre, fontSize: 19, color: couleurs.encre },
  prixPetit: { fontFamily: polices.normal, fontSize: 12.5, color: couleurs.gris, marginTop: 2 },
  puces: { flexDirection: 'row', gap: 6, flexWrap: 'wrap' },
  sansPhoto: { width: '100%', backgroundColor: couleurs.bitume, justifyContent: 'center', alignItems: 'center' },
  sansPhotoMarque: { fontFamily: polices.noir, fontSize: 30, color: 'rgba(255,255,255,0.14)', letterSpacing: 1 },
  route: { position: 'absolute', bottom: 18, left: 0, right: 0, flexDirection: 'row', justifyContent: 'space-between', paddingHorizontal: 6, overflow: 'hidden' },
  tiret: { width: 22, height: 4, borderRadius: 1, backgroundColor: couleurs.marquage, opacity: 0.85 },
});
