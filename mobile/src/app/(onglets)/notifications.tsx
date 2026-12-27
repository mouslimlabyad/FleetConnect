import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { DemandeConnexion } from '@/components/DemandeConnexion';
import { Chargement, Erreur, Vide } from '@/components/ui';
import { ErreurApi, type Notification } from '@/lib/api';
import { useSession } from '@/lib/session';
import { couleurs, polices, rayon } from '@/lib/theme';

function quand(isoDate: string): string {
  const d = new Date(isoDate);
  const min = Math.round((Date.now() - d.getTime()) / 60000);
  if (min < 1) return "à l'instant";
  if (min < 60) return `il y a ${min} min`;
  if (min < 24 * 60) return `il y a ${Math.round(min / 60)} h`;
  return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
}

/** A new session starts from an empty screen: nothing of the former account stays. */
export default function Alertes() {
  return <ListeAlertes key={useSession().cle} />;
}

function ListeAlertes() {
  const { utilisateur, api, rafraichirNonLues } = useSession();
  const [liste, setListe] = useState<Notification[] | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);
  const [rafraichi, setRafraichi] = useState(false);

  const charger = useCallback(async () => {
    try {
      const r = await api<Notification[], { non_lues: number }>('/notifications?limite=50');
      setListe(r.data);
      setErreur(null);
      // Seen on screen = read: unread ones stay highlighted until the next visit
      if ((r.meta?.non_lues ?? 0) > 0) {
        await api('/notifications/lues', { methode: 'POST' });
        rafraichirNonLues();
      }
    } catch (e) {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    } finally {
      setRafraichi(false);
    }
  }, [api, rafraichirNonLues]);

  useFocusEffect(useCallback(() => { if (utilisateur) charger(); }, [utilisateur, charger]));

  if (!utilisateur) {
    return <DemandeConnexion titre="Vos alertes" texte="Ici s'affichent les réponses des agences : demande confirmée, refusée, rappel avant le départ." suite="/notifications" />;
  }
  if (erreur && !liste) return <Erreur message={erreur} onReessayer={charger} />;
  if (!liste) return <Chargement />;

  return (
    <FlatList
      data={liste}
      keyExtractor={(n) => String(n.id)}
      contentContainerStyle={{ padding: 16 }}
      refreshControl={<RefreshControl refreshing={rafraichi} onRefresh={() => { setRafraichi(true); charger(); }} />}
      ListEmptyComponent={<Vide titre="Aucune alerte" texte="Quand une agence répond à une demande, vous le verrez ici." />}
      renderItem={({ item: n }) => (
        <Pressable disabled={!n.reservation_id} onPress={() => n.reservation_id && router.push({ pathname: '/reservation/[id]', params: { id: String(n.reservation_id) } })}
          style={({ pressed }) => [st.carte, !n.lu && st.nonLue, pressed && { opacity: 0.9 }]} accessibilityRole={n.reservation_id ? 'button' : 'text'}
          accessibilityLabel={`${n.lu ? '' : 'Nouvelle. '}${n.message}, ${quand(n.cree_le)}`}>
          {!n.lu && <View style={st.point} />}
          <View style={{ flex: 1 }}>
            <Text style={[st.message, !n.lu && { fontFamily: polices.semi }]}>{n.message}</Text>
            <Text style={st.quand}>{quand(n.cree_le)}{n.reservation_id ? ' · voir la réservation' : ''}</Text>
          </View>
        </Pressable>
      )}
    />
  );
}

const st = StyleSheet.create({
  carte: { flexDirection: 'row', gap: 12, backgroundColor: couleurs.surface, borderRadius: rayon.carte, padding: 14, marginBottom: 10, alignItems: 'flex-start' },
  nonLue: { borderLeftWidth: 4, borderLeftColor: couleurs.marquage },
  point: { width: 10, height: 10, borderRadius: 5, backgroundColor: couleurs.marquage, marginTop: 6 },
  message: { fontFamily: polices.normal, fontSize: 15.5, lineHeight: 22, color: couleurs.encre },
  quand: { fontFamily: polices.normal, fontSize: 13, color: couleurs.gris, marginTop: 4 },
});
