import { Link, Stack, useLocalSearchParams, useRouter } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Calendrier } from '@/components/Calendrier';
import { PhotoVehicule } from '@/components/CarteVehicule';
import { Bouton, Chargement, Erreur } from '@/components/ui';
import { appelApi, ErreurApi, type Vehicule } from '@/lib/api';
import { argent, BOITES, CARBURANTS, dateCourte } from '@/lib/format';
import { appeler, whatsapp } from '@/lib/liens';
import { couleurs, polices, rayon, tons } from '@/lib/theme';

/** One car: photo, specs, price for the chosen dates, availability, agency contact. */
export default function FicheVehicule() {
  const { id, debut, fin } = useLocalSearchParams<{ id: string; debut?: string; fin?: string }>();
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const [v, setV] = useState<Vehicule | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);
  const [calendrier, setCalendrier] = useState(false);

  const charger = useCallback(async () => {
    setErreur(null);
    const q = debut && fin ? `?debut=${debut}&fin=${fin}` : '';
    try {
      setV((await appelApi<Vehicule>(`/vehicules/${encodeURIComponent(id)}${q}`)).data);
    } catch (e) {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    }
  }, [id, debut, fin]);

  useEffect(() => { charger(); }, [charger]);

  if (erreur) return <Erreur message={erreur} onReessayer={charger} />;
  if (!v) return <Chargement />;

  const p = v.periode;
  const libre = p?.disponible !== false;
  const nom = `${v.marque} ${v.modele}`;

  return (
    <View style={{ flex: 1 }}>
      <Stack.Screen options={{ title: nom }} />
      <ScrollView contentContainerStyle={{ paddingBottom: 120 + insets.bottom }}>
        <PhotoVehicule v={v} hauteur={240} />
        <View style={st.bloc}>
          <Text style={st.titre}>{nom}</Text>
          <Text style={st.sous}>{v.annee ? `${v.annee}, ` : ''}{v.agence.nom}, {v.agence.ville}</Text>
          <View style={st.specs}>
            {[['Boîte', BOITES[v.boite]], ['Carburant', CARBURANTS[v.carburant]], ['Places', String(v.places)], ['Caution', argent(v.caution)]].map(([k, val]) => (
              <View key={k} style={st.spec}><Text style={st.specLabel}>{k}</Text><Text style={st.specValeur}>{val}</Text></View>
            ))}
          </View>
        </View>

        <View style={[st.bloc, st.carte]}>
          {p ? (
            <>
              <View style={[st.dispo, { backgroundColor: libre ? tons.succes.fond : tons.neutre.fond }]}>
                <Text style={[st.dispoTexte, { color: libre ? tons.succes.encre : tons.neutre.encre }]}>
                  {libre ? 'Libre à ces dates' : 'Déjà réservée à ces dates'}
                </Text>
              </View>
              <Text style={st.periode}>{dateCourte(p.debut)} → {dateCourte(p.fin)}</Text>
              <View style={st.ligne}><Text style={st.ligneLabel}>{argent(v.prix_jour)} × {p.jours} jour{p.jours > 1 ? 's' : ''}</Text><Text style={st.total}>{argent(p.prix_total)}</Text></View>
              <Text style={st.note}>Caution de {argent(v.caution)} versée à l'agence au départ, rendue au retour.</Text>
              <Pressable onPress={() => setCalendrier(true)} hitSlop={8}><Text style={st.lien}>Changer les dates</Text></Pressable>
            </>
          ) : (
            <>
              <View style={st.ligne}><Text style={st.ligneLabel}>Prix par jour</Text><Text style={st.total}>{argent(v.prix_jour)}</Text></View>
              <Text style={st.note}>Choisissez vos dates pour vérifier la disponibilité et voir le prix total.</Text>
            </>
          )}
        </View>

        <View style={[st.bloc, st.carte]}>
          <Text style={st.blocTitre}>L'agence</Text>
          <Text style={st.agenceNom}>{v.agence.nom}</Text>
          {!!v.agence.adresse && <Text style={st.sous}>{v.agence.adresse}</Text>}
          <View style={st.contacts}>
            {!!v.agence.telephone && <Bouton titre="Appeler" variante="contour" style={{ flex: 1 }} onPress={() => appeler(v.agence.telephone!)} />}
            {!!v.agence.whatsapp && <Bouton titre="WhatsApp" variante="contour" style={{ flex: 1 }}
              onPress={() => whatsapp(v.agence.whatsapp!, `Bonjour, je suis intéressé par la ${nom} vue sur FleetConnect${p ? ` du ${dateCourte(p.debut)} au ${dateCourte(p.fin)}` : ''}.`)} />}
          </View>
          <Link href={{ pathname: '/agence/[slug]', params: { slug: v.agence.slug } }} asChild>
            <Pressable hitSlop={8} accessibilityRole="link"><Text style={st.lien}>Voir toutes les voitures de l'agence</Text></Pressable>
          </Link>
        </View>
      </ScrollView>

      <View style={[st.barre, { paddingBottom: 12 + insets.bottom }]}>
        <View style={{ flex: 1 }}>
          <Text style={st.barrePrix}>{argent(p ? p.prix_total : v.prix_jour)}</Text>
          <Text style={st.barreSous}>{p ? `${p.jours} jour${p.jours > 1 ? 's' : ''}` : 'par jour'}</Text>
        </View>
        {p ? (
          <Bouton titre={libre ? 'Réserver' : 'Autres dates'} style={{ flex: 1.3 }}
            onPress={() => (libre ? router.push({ pathname: '/reserver/[id]', params: { id: String(v.id), debut: p.debut, fin: p.fin } }) : setCalendrier(true))} />
        ) : (
          <Bouton titre="Choisir mes dates" style={{ flex: 1.3 }} onPress={() => setCalendrier(true)} />
        )}
      </View>

      {calendrier && (
        <Calendrier visible debut={debut ?? null} fin={fin ?? null} onFermer={() => setCalendrier(false)}
          onValider={(d, f) => { setCalendrier(false); router.setParams({ debut: d, fin: f }); }} />
      )}
    </View>
  );
}

const st = StyleSheet.create({
  bloc: { paddingHorizontal: 18, paddingTop: 18 },
  carte: { backgroundColor: couleurs.surface, marginHorizontal: 16, marginTop: 14, borderRadius: rayon.carte, padding: 16, paddingTop: 16 },
  titre: { fontFamily: polices.noir, fontSize: 28, color: couleurs.encre },
  sous: { fontFamily: polices.normal, fontSize: 15, color: couleurs.gris, marginTop: 4 },
  specs: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between', rowGap: 8, marginTop: 14 },
  spec: { backgroundColor: couleurs.surface, borderRadius: 12, paddingVertical: 10, paddingHorizontal: 12, width: '48.5%' },
  specLabel: { fontFamily: polices.moyen, fontSize: 12.5, color: couleurs.gris },
  specValeur: { fontFamily: polices.gras, fontSize: 16, color: couleurs.encre, marginTop: 2 },
  dispo: { alignSelf: 'flex-start', borderRadius: rayon.puce, paddingHorizontal: 12, paddingVertical: 5, marginBottom: 10 },
  dispoTexte: { fontFamily: polices.gras, fontSize: 14 },
  periode: { fontFamily: polices.gras, fontSize: 17, color: couleurs.encre, marginBottom: 8 },
  ligne: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'baseline' },
  ligneLabel: { fontFamily: polices.normal, fontSize: 15, color: couleurs.gris },
  total: { fontFamily: polices.titre, fontSize: 22, color: couleurs.encre },
  note: { fontFamily: polices.normal, fontSize: 14, color: couleurs.gris, marginTop: 10, lineHeight: 20 },
  lien: { fontFamily: polices.semi, fontSize: 15, color: couleurs.encre, textDecorationLine: 'underline', marginTop: 12 },
  blocTitre: { fontFamily: polices.semi, fontSize: 13, color: couleurs.gris },
  agenceNom: { fontFamily: polices.titre, fontSize: 20, color: couleurs.encre, marginTop: 2 },
  contacts: { flexDirection: 'row', gap: 10, marginTop: 14 },
  barre: { position: 'absolute', left: 0, right: 0, bottom: 0, flexDirection: 'row', alignItems: 'center', gap: 14, backgroundColor: couleurs.surface,
    paddingHorizontal: 18, paddingTop: 12, borderTopWidth: 1, borderTopColor: couleurs.ligne },
  barrePrix: { fontFamily: polices.titre, fontSize: 20, color: couleurs.encre },
  barreSous: { fontFamily: polices.normal, fontSize: 13, color: couleurs.gris },
});
