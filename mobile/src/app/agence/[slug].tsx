import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { FlatList, StyleSheet, Text, View } from 'react-native';
import { CarteVehicule } from '@/components/CarteVehicule';
import { Bouton, Chargement, Erreur, Vide } from '@/components/ui';
import { appelApi, ErreurApi, type Agence, type MetaPage, type Vehicule } from '@/lib/api';
import { appeler, whatsapp } from '@/lib/liens';
import { couleurs, polices } from '@/lib/theme';

/** Public page of one agency: its card and its cars. */
export default function PageAgence() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const [a, setA] = useState<Agence | null>(null);
  const [vehicules, setVehicules] = useState<Vehicule[]>([]);
  const [meta, setMeta] = useState<MetaPage | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);

  const charger = useCallback(async (page = 1) => {
    setErreur(null);
    try {
      const r = await appelApi<Agence, MetaPage>(`/agences/${encodeURIComponent(slug)}?page=${page}`);
      setA(r.data);
      setVehicules((avant) => (page === 1 ? r.data.vehicules : [...avant, ...r.data.vehicules]));
      setMeta(r.meta ?? null);
    } catch (e) {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    }
  }, [slug]);

  useEffect(() => { charger(1); }, [charger]);

  if (erreur) return <Erreur message={erreur} onReessayer={() => charger(1)} />;
  if (!a) return <Chargement />;

  return (
    <FlatList
      data={vehicules}
      keyExtractor={(v) => String(v.id)}
      renderItem={({ item }) => <CarteVehicule v={item} />}
      onEndReached={() => meta && meta.page < meta.pages && charger(meta.page + 1)}
      ListHeaderComponent={
        <View style={st.entete}>
          <Stack.Screen options={{ title: a.nom }} />
          <Text style={st.nom}>{a.nom}</Text>
          <Text style={st.ville}>{a.ville}{a.adresse ? `, ${a.adresse}` : ''}</Text>
          {!!a.horaires && <Text style={st.info}>Horaires : {a.horaires}</Text>}
          {!!a.description && <Text style={st.description}>{a.description}</Text>}
          <View style={st.contacts}>
            {!!a.telephone && <Bouton titre="Appeler" variante="sombre" style={{ flex: 1 }} onPress={() => appeler(a.telephone!)} />}
            {!!a.whatsapp && <Bouton titre="WhatsApp" variante="principal" style={{ flex: 1 }} onPress={() => whatsapp(a.whatsapp!, `Bonjour ${a.nom}, je vous contacte depuis FleetConnect.`)} />}
          </View>
          <Text style={st.compte}>{a.nb_vehicules} voiture{a.nb_vehicules > 1 ? 's' : ''}</Text>
        </View>
      }
      ListEmptyComponent={<Vide titre="Aucune voiture pour le moment" texte="Cette agence n'a pas encore de voiture en ligne." />}
      ListFooterComponent={<View style={{ height: 32 }} />}
    />
  );
}

const st = StyleSheet.create({
  entete: { padding: 18, paddingBottom: 6 },
  nom: { fontFamily: polices.noir, fontSize: 28, color: couleurs.encre },
  ville: { fontFamily: polices.moyen, fontSize: 16, color: couleurs.gris, marginTop: 4 },
  info: { fontFamily: polices.normal, fontSize: 15, color: couleurs.encre, marginTop: 10 },
  description: { fontFamily: polices.normal, fontSize: 15, color: couleurs.encre, lineHeight: 22, marginTop: 10 },
  contacts: { flexDirection: 'row', gap: 10, marginTop: 16 },
  compte: { fontFamily: polices.titre, fontSize: 20, color: couleurs.encre, marginTop: 22, marginBottom: 4 },
});
