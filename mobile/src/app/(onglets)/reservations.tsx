import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { DemandeConnexion } from '@/components/DemandeConnexion';
import { Statut } from '@/components/formulaire';
import { Chargement, Erreur, Vide } from '@/components/ui';
import { ErreurApi, type Reservation } from '@/lib/api';
import { argent, dateCourte } from '@/lib/format';
import { useSession } from '@/lib/session';
import { couleurs, polices, rayon } from '@/lib/theme';

type Onglet = 'a_venir' | 'passees';

/** A new session starts from an empty screen: nothing of the former account stays. */
export default function MesReservations() {
  return <ListeReservations key={useSession().cle} />;
}

function ListeReservations() {
  const { utilisateur, api } = useSession();
  const [onglet, setOnglet] = useState<Onglet>('a_venir');
  const [liste, setListe] = useState<Reservation[] | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);
  const [rafraichi, setRafraichi] = useState(false);

  const charger = useCallback(async (o: Onglet) => {
    try {
      setListe((await api<Reservation[]>(`/reservations?periode=${o}`)).data);
      setErreur(null);
    } catch (e) {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    } finally {
      setRafraichi(false);
    }
  }, [api]);

  // Reload each time the tab comes back on screen (a status may have changed)
  useFocusEffect(useCallback(() => { if (utilisateur) charger(onglet); }, [utilisateur, onglet, charger]));

  if (!utilisateur) {
    return <DemandeConnexion titre="Vos réservations" texte="Connectez-vous pour envoyer des demandes aux agences et suivre leurs réponses ici." suite="/reservations" />;
  }

  return (
    <View style={{ flex: 1, backgroundColor: couleurs.brume }}>
      <View style={st.segments} accessibilityRole="tablist">
        {([['a_venir', 'À venir'], ['passees', 'Passées']] as const).map(([o, t]) => (
          <Pressable key={o} onPress={() => { setOnglet(o); setListe(null); }} style={[st.segment, onglet === o && st.segmentActif]}
            accessibilityRole="tab" accessibilityState={{ selected: onglet === o }}>
            <Text style={[st.segmentTexte, onglet === o && st.segmentTexteActif]}>{t}</Text>
          </Pressable>
        ))}
      </View>
      {erreur && !liste ? <Erreur message={erreur} onReessayer={() => charger(onglet)} /> : !liste ? <Chargement /> : (
        <FlatList
          data={liste}
          keyExtractor={(r) => String(r.id)}
          contentContainerStyle={{ padding: 16, paddingTop: 4 }}
          refreshControl={<RefreshControl refreshing={rafraichi} onRefresh={() => { setRafraichi(true); charger(onglet); }} />}
          ListEmptyComponent={onglet === 'a_venir'
            ? <Vide titre="Aucune location à venir" texte="Choisissez une voiture et vos dates : votre demande apparaîtra ici." action={{ titre: 'Voir les voitures', onPress: () => router.navigate('/') }} />
            : <Vide titre="Rien pour l'instant" texte="Vos locations terminées, refusées ou annulées apparaîtront ici." />}
          renderItem={({ item: r }) => (
            <Pressable onPress={() => router.push({ pathname: '/reservation/[id]', params: { id: String(r.id) } })} style={({ pressed }) => [st.carte, pressed && { opacity: 0.9 }]}
              accessibilityRole="button" accessibilityLabel={`${r.vehicule.marque} ${r.vehicule.modele}, ${r.statut_libelle}, du ${dateCourte(r.debut)} au ${dateCourte(r.fin)}`}>
              <View style={st.haut}>
                <Text style={st.titre} numberOfLines={1}>{r.vehicule.marque} {r.vehicule.modele}</Text>
                <Statut statut={r.statut} />
              </View>
              <Text style={st.dates}>{dateCourte(r.debut)} → {dateCourte(r.fin)}</Text>
              <View style={st.bas}>
                <Text style={st.agence} numberOfLines={1}>{r.agence.nom}, {r.agence.ville}</Text>
                <Text style={st.prix}>{argent(r.prix_total)}</Text>
              </View>
            </Pressable>
          )}
        />
      )}
    </View>
  );
}

const st = StyleSheet.create({
  segments: { flexDirection: 'row', margin: 16, marginBottom: 12, backgroundColor: couleurs.asphalte, borderRadius: 12, padding: 4, borderWidth: 1, borderColor: couleurs.ligne },
  segment: { flex: 1, minHeight: 42, borderRadius: 9, alignItems: 'center', justifyContent: 'center' },
  segmentActif: { backgroundColor: couleurs.rougeProfond },
  segmentTexte: { fontFamily: polices.semi, fontSize: 15, color: couleurs.gris },
  segmentTexteActif: { color: couleurs.encre, fontFamily: polices.gras },
  carte: { backgroundColor: couleurs.surface, borderRadius: rayon.carte, padding: 16, marginBottom: 12 },
  haut: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 10 },
  titre: { flex: 1, fontFamily: polices.titre, fontSize: 18, color: couleurs.encre },
  dates: { fontFamily: polices.gras, fontSize: 15.5, color: couleurs.encre, marginTop: 6 },
  bas: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 6, gap: 10 },
  agence: { flex: 1, fontFamily: polices.normal, fontSize: 14, color: couleurs.gris },
  prix: { fontFamily: polices.gras, fontSize: 15, color: couleurs.encre },
});
