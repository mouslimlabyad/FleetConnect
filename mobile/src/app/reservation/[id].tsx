import { Stack, useLocalSearchParams, useRouter } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { Alerte, Confirmation, Statut } from '@/components/formulaire';
import { Bouton, Chargement, Erreur } from '@/components/ui';
import { ErreurApi, type Reservation } from '@/lib/api';
import { argent, dateCourte } from '@/lib/format';
import { appeler, whatsapp } from '@/lib/liens';
import { useSession } from '@/lib/session';
import { couleurs, polices, rayon } from '@/lib/theme';

const EXPLICATIONS: Record<string, string> = {
  en_attente: "L'agence n'a pas encore répondu. Vous serez prévenu dès qu'elle confirme ou refuse.",
  validee: "C'est confirmé. Présentez-vous à l'agence le jour du départ avec votre permis, une pièce d'identité et la caution.",
  refusee: "L'agence ne peut pas vous louer cette voiture à ces dates.",
  annulee: 'Cette réservation est annulée.',
  terminee: 'Location terminée. Merci d’avoir roulé avec FleetConnect.',
};

/** A new session starts from an empty screen: nothing of the former account stays. */
export default function DetailReservation() {
  return <Detail key={useSession().cle} />;
}

function Detail() {
  const { id, nouvelle } = useLocalSearchParams<{ id: string; nouvelle?: string }>();
  const { utilisateur, api } = useSession();
  const router = useRouter();
  const [r, setR] = useState<Reservation | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);
  const [confirmer, setConfirmer] = useState(false);
  const [annulation, setAnnulation] = useState(false);
  const [message, setMessage] = useState<string | null>(nouvelle ? "Demande envoyée. L'agence va vous répondre : vous serez prévenu ici, par email et par notification si vous l'avez acceptée." : null);
  const [rafraichi, setRafraichi] = useState(false);

  const charger = useCallback(async () => {
    try {
      setR((await api<Reservation>(`/reservations/${encodeURIComponent(id)}`)).data);
      setErreur(null);
    } catch (e) {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    } finally {
      setRafraichi(false);
    }
  }, [api, id]);

  useEffect(() => { if (utilisateur) charger(); }, [charger, utilisateur]);

  if (!utilisateur) return <Erreur message="Connectez-vous pour voir cette réservation." onReessayer={() => router.push('/connexion')} />;
  if (erreur && !r) return <Erreur message={erreur} onReessayer={charger} />;
  if (!r) return <Chargement />;

  const annuler = async () => {
    setAnnulation(true);
    try {
      setR((await api<Reservation>(`/reservations/${r.id}/annulation`, { methode: 'POST' })).data);
      setMessage("Réservation annulée. L'agence est prévenue.");
    } catch (e) {
      setMessage(null);
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    } finally {
      setAnnulation(false);
      setConfirmer(false);
    }
  };

  return (
    <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 40 }}
      refreshControl={<RefreshControl refreshing={rafraichi} onRefresh={() => { setRafraichi(true); charger(); }} />}>
      <Stack.Screen options={{ title: `Réservation n° ${r.id}` }} />
      {message && <Alerte type="succes" texte={message} />}
      {erreur && <Alerte texte={erreur} />}
      <View style={st.carte}>
        <Statut statut={r.statut} />
        <Text style={st.titre}>{r.vehicule.marque} {r.vehicule.modele}</Text>
        <Text style={st.periode}>{dateCourte(r.debut)} → {dateCourte(r.fin)}, {r.jours} jour{r.jours > 1 ? 's' : ''}</Text>
        <Text style={st.explication}>{EXPLICATIONS[r.statut]}</Text>
        {r.motif_agence && <Alerte type="info" texte={`Message de l'agence : ${r.motif_agence}`} />}
        <View style={st.separateur} />
        <View style={st.ligne}><Text style={st.label}>Prix total, à payer à l'agence</Text><Text style={st.total}>{argent(r.prix_total)}</Text></View>
        <View style={st.ligne}><Text style={st.label}>Caution</Text><Text style={st.valeur}>{argent(r.caution)}</Text></View>
      </View>

      <View style={[st.carte, { marginTop: 14 }]}>
        <Text style={st.petitTitre}>L'agence</Text>
        <Text style={st.agence}>{r.agence.nom}, {r.agence.ville}</Text>
        <View style={{ flexDirection: 'row', gap: 10, marginTop: 12 }}>
          {!!r.agence.telephone && <Bouton titre="Appeler" variante="contour" style={{ flex: 1 }} onPress={() => appeler(r.agence.telephone!)} />}
          {!!r.agence.whatsapp && <Bouton titre="WhatsApp" variante="contour" style={{ flex: 1 }}
            onPress={() => whatsapp(r.agence.whatsapp!, `Bonjour, à propos de ma réservation FleetConnect n° ${r.id} (${r.vehicule.marque} ${r.vehicule.modele}, du ${dateCourte(r.debut)} au ${dateCourte(r.fin)}).`)} />}
        </View>
      </View>

      {r.annulable && (
        <Bouton titre="Annuler la réservation" variante="contour" style={{ marginTop: 20, borderColor: couleurs.occupe }} onPress={() => setConfirmer(true)} />
      )}
      <Confirmation visible={confirmer} titre="Annuler cette réservation ?" danger chargement={annulation}
        texte={`${r.vehicule.marque} ${r.vehicule.modele}, ${dateCourte(r.debut)} → ${dateCourte(r.fin)}. L'agence sera prévenue. Pour louer à nouveau, il faudra refaire une demande.`}
        action="Oui, annuler" onAnnuler={() => setConfirmer(false)} onConfirmer={annuler} />
    </ScrollView>
  );
}

const st = StyleSheet.create({
  carte: { backgroundColor: couleurs.surface, borderRadius: rayon.carte, padding: 16 },
  titre: { fontFamily: polices.noir, fontSize: 26, color: couleurs.encre, marginTop: 10 },
  periode: { fontFamily: polices.gras, fontSize: 16.5, color: couleurs.encre, marginTop: 4 },
  explication: { fontFamily: polices.normal, fontSize: 15.5, lineHeight: 22, color: couleurs.gris, marginTop: 10, marginBottom: 12 },
  separateur: { height: 1, backgroundColor: couleurs.ligne, marginVertical: 8 },
  ligne: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'baseline', paddingVertical: 5, gap: 12 },
  label: { fontFamily: polices.normal, fontSize: 15, color: couleurs.gris, flex: 1 },
  total: { fontFamily: polices.titre, fontSize: 21, color: couleurs.encre },
  valeur: { fontFamily: polices.gras, fontSize: 16, color: couleurs.encre },
  petitTitre: { fontFamily: polices.semi, fontSize: 13, color: couleurs.gris },
  agence: { fontFamily: polices.titre, fontSize: 19, color: couleurs.encre, marginTop: 2 },
});
