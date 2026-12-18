import { useCallback, useEffect, useRef, useState } from 'react';
import { FlatList, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Calendrier } from '@/components/Calendrier';
import { CarteVehicule } from '@/components/CarteVehicule';
import { Chargement, Erreur, Marquage, Vide } from '@/components/ui';
import { appelApi, ErreurApi, type MetaPage, type Vehicule } from '@/lib/api';
import { dateCourte, nbJours } from '@/lib/format';
import { couleurs, polices, rayon } from '@/lib/theme';

type Filtres = { ville: string | null; debut: string | null; fin: string | null };

/** Catalogue: city, dates, then the cars free on those dates with their total price. */
export default function Catalogue() {
  const insets = useSafeAreaInsets();
  const [villes, setVilles] = useState<string[]>([]);
  const [filtres, setFiltres] = useState<Filtres>({ ville: null, debut: null, fin: null });
  const [vehicules, setVehicules] = useState<Vehicule[]>([]);
  const [meta, setMeta] = useState<MetaPage | null>(null);
  const [etat, setEtat] = useState<'chargement' | 'pret' | 'erreur'>('chargement');
  const [erreur, setErreur] = useState('');
  const [suite, setSuite] = useState(false);
  const [rafraichi, setRafraichi] = useState(false);
  const [calendrier, setCalendrier] = useState(false);
  // One "search" = one generation. A new search (filters, pull to refresh) cancels the requests of the
  // previous one and their late answers are ignored; loading page 2, 3… never cancels page 1.
  const recherche = useRef({ generation: 0, ctrl: null as AbortController | null });

  useEffect(() => {
    appelApi<string[]>('/villes').then((r) => setVilles(r.data)).catch(() => {});
  }, []);

  const charger = useCallback(async (page: number, f: Filtres) => {
    if (page === 1) {
      recherche.current.ctrl?.abort();
      recherche.current = { generation: recherche.current.generation + 1, ctrl: new AbortController() };
    }
    const { generation, ctrl } = recherche.current;
    const q = new URLSearchParams({ page: String(page) });
    if (f.ville) q.set('ville', f.ville);
    if (f.debut && f.fin) { q.set('debut', f.debut); q.set('fin', f.fin); }
    try {
      const r = await appelApi<Vehicule[], MetaPage>('/vehicules?' + q.toString(), { signal: ctrl?.signal });
      if (generation !== recherche.current.generation) return;
      setVehicules((avant) => (page === 1 ? r.data : [...avant, ...r.data.filter((v) => !avant.some((a) => a.id === v.id))]));
      setMeta(r.meta ?? null);
      setEtat('pret');
    } catch (e) {
      if ((e as Error).name === 'AbortError' || generation !== recherche.current.generation) return;
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
      if (page === 1) setEtat('erreur');
    } finally {
      if (generation === recherche.current.generation) {
        setSuite(false);
        setRafraichi(false);
      }
    }
  }, []);

  useEffect(() => {
    setEtat('chargement');
    setMeta(null);
    charger(1, filtres);
  }, [filtres, charger]);

  const pageSuivante = () => {
    if (etat !== 'pret' || !meta || suite || meta.page >= meta.pages) return;
    setSuite(true);
    charger(meta.page + 1, filtres);
  };

  const avecDates = !!(filtres.debut && filtres.fin);

  const entete = (
    <View>
      <View style={[st.bandeau, { paddingTop: insets.top + 18 }]}>
        <View style={st.marque}><Marquage /><Text style={st.marqueTexte}>FleetConnect</Text></View>
        <Text style={st.accroche}>Trouvez une voiture libre à vos dates.</Text>

        <View style={st.recherche}>
          <Text style={st.label}>Ville</Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={st.villes}>
            {[null, ...villes].map((v) => {
              const actif = filtres.ville === v;
              return (
                <Pressable key={v ?? 'toutes'} onPress={() => setFiltres({ ...filtres, ville: v })} style={[st.ville, actif && st.villeActive]}
                  accessibilityRole="button" accessibilityState={{ selected: actif }}>
                  <Text style={[st.villeTexte, actif && st.villeTexteActif]}>{v ?? 'Toutes'}</Text>
                </Pressable>
              );
            })}
          </ScrollView>

          <Pressable onPress={() => setCalendrier(true)} style={st.dates} accessibilityRole="button" accessibilityLabel="Choisir les dates">
            <View style={{ flex: 1 }}>
              <Text style={st.label}>Départ</Text>
              <Text style={[st.dateValeur, !filtres.debut && st.datePlaceholder]}>{filtres.debut ? dateCourte(filtres.debut) : 'Choisir'}</Text>
            </View>
            <View style={st.separateur} />
            <View style={{ flex: 1 }}>
              <Text style={st.label}>Retour</Text>
              <Text style={[st.dateValeur, !filtres.fin && st.datePlaceholder]}>{filtres.fin ? dateCourte(filtres.fin) : 'Choisir'}</Text>
            </View>
          </Pressable>
          {avecDates && (
            <Pressable onPress={() => setFiltres({ ...filtres, debut: null, fin: null })} hitSlop={8} accessibilityRole="button">
              <Text style={st.effacer}>Effacer les dates</Text>
            </Pressable>
          )}
        </View>
      </View>
      <View style={st.route}>{Array.from({ length: 12 }, (_, i) => <View key={i} style={st.tiret} />)}</View>

      {etat === 'pret' && meta && (
        <View style={st.compte}>
          <Text style={st.compteTitre}>{meta.total} voiture{meta.total > 1 ? 's' : ''}{avecDates ? ' libres' : ''}</Text>
          <Text style={st.compteSous}>
            {avecDates ? `${nbJours(filtres.debut!, filtres.fin!)} jours, prix total affiché.` : 'Choisissez vos dates pour voir le prix total.'}
          </Text>
        </View>
      )}
    </View>
  );

  return (
    <View style={{ flex: 1, backgroundColor: couleurs.brume }}>
      <FlatList
        data={etat === 'pret' ? vehicules : []}
        keyExtractor={(v) => String(v.id)}
        renderItem={({ item }) => <CarteVehicule v={item} />}
        ListHeaderComponent={entete}
        ListEmptyComponent={
          etat === 'chargement' ? <Chargement texte="Recherche des voitures…" /> :
          etat === 'erreur' ? <Erreur message={erreur} onReessayer={() => { setEtat('chargement'); charger(1, filtres); }} /> :
          <Vide titre="Aucune voiture libre" texte={avecDates ? 'Essayez d’autres dates ou une autre ville.' : 'Aucune agence ne propose de voiture ici pour le moment.'}
            action={avecDates ? { titre: 'Changer les dates', onPress: () => setCalendrier(true) } : undefined} />
        }
        ListFooterComponent={suite ? <Chargement texte="" /> : <View style={{ height: insets.bottom + 24 }} />}
        onEndReached={pageSuivante}
        onEndReachedThreshold={0.4}
        refreshControl={<RefreshControl refreshing={rafraichi} onRefresh={() => { setRafraichi(true); charger(1, filtres); }} tintColor={couleurs.marquage} />}
      />
      {calendrier && (
        <Calendrier visible debut={filtres.debut} fin={filtres.fin} onFermer={() => setCalendrier(false)}
          onValider={(debut, fin) => { setCalendrier(false); setFiltres({ ...filtres, debut, fin }); }} />
      )}
    </View>
  );
}

const st = StyleSheet.create({
  bandeau: { backgroundColor: couleurs.asphalte, paddingHorizontal: 18, paddingBottom: 20 },
  marque: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  marqueTexte: { fontFamily: polices.noir, fontSize: 20, color: couleurs.blanc, letterSpacing: 0.2 },
  accroche: { fontFamily: polices.noir, fontSize: 32, lineHeight: 35, color: couleurs.blanc, marginTop: 18, marginBottom: 18 },
  recherche: { backgroundColor: couleurs.blanc, borderRadius: 20, padding: 14, gap: 8 },
  label: { fontFamily: polices.semi, fontSize: 13, color: couleurs.gris },
  villes: { gap: 8, paddingVertical: 2 },
  ville: { minHeight: 40, paddingHorizontal: 16, borderRadius: rayon.puce, borderWidth: 1.5, borderColor: couleurs.ligne, justifyContent: 'center' },
  villeActive: { backgroundColor: couleurs.asphalte, borderColor: couleurs.asphalte },
  villeTexte: { fontFamily: polices.semi, fontSize: 15, color: couleurs.encre },
  villeTexteActif: { color: couleurs.marquage },
  dates: { flexDirection: 'row', alignItems: 'center', borderTopWidth: 1, borderTopColor: couleurs.ligne, paddingTop: 12, marginTop: 6, minHeight: 56 },
  separateur: { width: 4, height: 34, marginHorizontal: 12, borderRadius: 2, backgroundColor: couleurs.marquage },
  dateValeur: { fontFamily: polices.gras, fontSize: 18, color: couleurs.encre, marginTop: 2 },
  datePlaceholder: { color: '#9AA3AD', fontFamily: polices.moyen },
  effacer: { fontFamily: polices.semi, fontSize: 14, color: couleurs.gris, textDecorationLine: 'underline', alignSelf: 'flex-start', marginTop: 2 },
  route: { flexDirection: 'row', justifyContent: 'space-between', backgroundColor: couleurs.asphalte, paddingHorizontal: 6, paddingBottom: 14, overflow: 'hidden' },
  tiret: { width: 26, height: 5, borderRadius: 1, backgroundColor: couleurs.marquage },
  compte: { paddingHorizontal: 18, paddingTop: 20, paddingBottom: 12 },
  compteTitre: { fontFamily: polices.noir, fontSize: 26, color: couleurs.encre },
  compteSous: { fontFamily: polices.normal, fontSize: 15, color: couleurs.gris, marginTop: 4 },
});
