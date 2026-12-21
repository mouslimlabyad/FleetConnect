import { Redirect, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { PhotoVehicule } from '@/components/CarteVehicule';
import { Alerte } from '@/components/formulaire';
import { Bouton, Chargement, Erreur } from '@/components/ui';
import { appelApi, ErreurApi, type Reservation, type Vehicule } from '@/lib/api';
import { argent, dateCourte } from '@/lib/format';
import { allerDepuisOnglets } from '@/lib/navigation';
import { activerPush } from '@/lib/push';
import { useSession } from '@/lib/session';
import { couleurs, polices, rayon } from '@/lib/theme';

/** Last step before sending the request: summary, what happens next, send. */
export default function Reserver() {
  const { id, debut, fin } = useLocalSearchParams<{ id: string; debut: string; fin: string }>();
  const { utilisateur, api, rafraichirNonLues } = useSession();
  const insets = useSafeAreaInsets();
  const [v, setV] = useState<Vehicule | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);
  const [refus, setRefus] = useState<string | null>(null);
  const [envoi, setEnvoi] = useState(false);

  useEffect(() => {
    appelApi<Vehicule>(`/vehicules/${encodeURIComponent(id)}?debut=${debut}&fin=${fin}`)
      .then((r) => setV(r.data))
      .catch((e) => setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.'));
  }, [id, debut, fin]);

  if (!utilisateur) return <Redirect href={{ pathname: '/connexion', params: { suite: `/reserver/${id}?debut=${debut}&fin=${fin}` } }} />;
  if (erreur) return <Erreur message={erreur} />;
  if (!v || !v.periode) return <Chargement />;
  const p = v.periode;

  const envoyer = async () => {
    setRefus(null); setEnvoi(true);
    try {
      const r = await api<Reservation>('/reservations', { methode: 'POST', corps: { id_vehicule: v.id, debut: p.debut, fin: p.fin } });
      rafraichirNonLues();
      activerPush(api, true);           // the moment it makes sense: "be told when the agency answers"
      allerDepuisOnglets(`/reservation/${r.data.id}?nouvelle=1`);
    } catch (e) {
      setRefus(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    } finally {
      setEnvoi(false);
    }
  };

  return (
    <View style={{ flex: 1 }}>
      <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 120 + insets.bottom }}>
        <View style={st.carte}>
          <PhotoVehicule v={v} hauteur={150} />
          <View style={{ padding: 16 }}>
            <Text style={st.titre}>{v.marque} {v.modele}</Text>
            <Text style={st.sous}>{v.agence.nom}, {v.agence.ville}</Text>
            <View style={st.separateur} />
            <Ligne label="Départ" valeur={dateCourte(p.debut)} />
            <Ligne label="Retour" valeur={dateCourte(p.fin)} />
            <Ligne label={`${argent(v.prix_jour)} × ${p.jours} jour${p.jours > 1 ? 's' : ''}`} valeur={argent(p.prix_total)} fort />
            <Ligne label="Caution (rendue au retour)" valeur={argent(v.caution)} />
          </View>
        </View>

        <View style={[st.carte, { padding: 16, marginTop: 14 }]}>
          <Text style={st.blocTitre}>Ce qui se passe ensuite</Text>
          {[
            "L'agence reçoit votre demande tout de suite.",
            'Elle la confirme ou la refuse : vous êtes prévenu dans « Alertes » et par email.',
            'Le jour du départ : permis, pièce d’identité et caution. Le paiement se fait à l’agence.',
            "Vous pouvez annuler gratuitement tant que la location n'a pas commencé.",
          ].map((t, i) => (
            <View key={i} style={st.etape}><Text style={st.etapeNum}>{i + 1}</Text><Text style={st.etapeTexte}>{t}</Text></View>
          ))}
        </View>
        {refus && <View style={{ marginTop: 14 }}><Alerte texte={refus} /></View>}
        {!p.disponible && !refus && <View style={{ marginTop: 14 }}><Alerte texte="Cette voiture vient d'être réservée à ces dates. Choisissez d'autres dates." /></View>}
      </ScrollView>
      <View style={[st.barre, { paddingBottom: 12 + insets.bottom }]}>
        <Bouton titre={`Envoyer la demande, ${argent(p.prix_total)}`} onPress={envoyer} chargement={envoi} disabled={p.disponible === false} />
        <Text style={st.mention}>Demande au nom de {utilisateur.nom}. Rien n'est payé maintenant.</Text>
      </View>
    </View>
  );
}

function Ligne({ label, valeur, fort }: { label: string; valeur: string; fort?: boolean }) {
  return (
    <View style={st.ligne}>
      <Text style={st.ligneLabel}>{label}</Text>
      <Text style={[st.ligneValeur, fort && { fontFamily: polices.titre, fontSize: 20 }]}>{valeur}</Text>
    </View>
  );
}

const st = StyleSheet.create({
  carte: { backgroundColor: couleurs.blanc, borderRadius: rayon.carte, overflow: 'hidden' },
  titre: { fontFamily: polices.titre, fontSize: 22, color: couleurs.encre },
  sous: { fontFamily: polices.normal, fontSize: 15, color: couleurs.gris, marginTop: 2 },
  separateur: { height: 1, backgroundColor: couleurs.ligne, marginVertical: 12 },
  ligne: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'baseline', paddingVertical: 5, gap: 12 },
  ligneLabel: { fontFamily: polices.normal, fontSize: 15.5, color: couleurs.gris, flex: 1 },
  ligneValeur: { fontFamily: polices.gras, fontSize: 16, color: couleurs.encre },
  blocTitre: { fontFamily: polices.titre, fontSize: 18, color: couleurs.encre, marginBottom: 8 },
  etape: { flexDirection: 'row', gap: 12, paddingVertical: 6, alignItems: 'flex-start' },
  etapeNum: { width: 26, height: 26, borderRadius: 13, backgroundColor: couleurs.marquage, textAlign: 'center', lineHeight: 26, fontFamily: polices.titre, color: couleurs.asphalte, overflow: 'hidden' },
  etapeTexte: { flex: 1, fontFamily: polices.normal, fontSize: 15, lineHeight: 21, color: couleurs.encre },
  barre: { position: 'absolute', left: 0, right: 0, bottom: 0, backgroundColor: couleurs.blanc, paddingHorizontal: 16, paddingTop: 12, borderTopWidth: 1, borderTopColor: couleurs.ligne },
  mention: { fontFamily: polices.normal, fontSize: 13, color: couleurs.gris, textAlign: 'center', marginTop: 8 },
});
