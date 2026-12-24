import { useMemo, useState } from 'react';
import { Modal, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { dateCourte, depuisIso, iso, MOIS, nbJours } from '@/lib/format';
import { couleurs, polices, rayon } from '@/lib/theme';
import { Bouton } from './ui';

const MAX_JOURS = 90;                       // same limit as the server (RESERVATION_MAX_JOURS)
const ENTETES = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];

type Props = {
  visible: boolean;
  debut: string | null;
  fin: string | null;
  onFermer: () => void;
  onValider: (debut: string, fin: string) => void;
};

/**
 * Pick a rental period on a calendar: first tap = departure, second tap = return.
 * Works the same on Android, iPhone and the web (no native picker).
 */
export function Calendrier({ visible, debut, fin, onFermer, onValider }: Props) {
  const insets = useSafeAreaInsets();
  const aujourdhui = useMemo(() => { const d = new Date(); d.setHours(0, 0, 0, 0); return d; }, []);
  const [mois, setMois] = useState(() => { const d = debut ? depuisIso(debut) : new Date(aujourdhui); return new Date(d.getFullYear(), d.getMonth(), 1); });
  const [d1, setD1] = useState<string | null>(debut);
  const [d2, setD2] = useState<string | null>(fin);

  const cases = useMemo(() => {
    const premier = new Date(mois.getFullYear(), mois.getMonth(), 1);
    const decalage = (premier.getDay() + 6) % 7;                 // Monday first
    const nb = new Date(mois.getFullYear(), mois.getMonth() + 1, 0).getDate();
    return [...Array(decalage).fill(null), ...Array.from({ length: nb }, (_, i) => new Date(mois.getFullYear(), mois.getMonth(), i + 1))];
  }, [mois]);

  const minAujourdhui = iso(aujourdhui);
  const choisir = (jour: string) => {
    if (!d1 || d2 || jour < d1) { setD1(jour); setD2(null); return; }
    if (nbJours(d1, jour) > MAX_JOURS) return;
    setD2(jour);
  };
  const moisPrecedentPossible = mois > new Date(aujourdhui.getFullYear(), aujourdhui.getMonth(), 1);

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onFermer}>
      <View style={st.fond}>
        <View style={[st.feuille, { paddingBottom: 16 + insets.bottom }]}>
          <View style={st.entete}>
            <Text style={st.titre}>Vos dates</Text>
            <Pressable onPress={onFermer} accessibilityRole="button" accessibilityLabel="Fermer" hitSlop={12}><Text style={st.fermer}>Fermer</Text></Pressable>
          </View>
          <Text style={st.aide}>{!d1 ? 'Touchez le jour du départ.' : !d2 ? 'Touchez le jour du retour.' : `${dateCourte(d1)} → ${dateCourte(d2)}, ${nbJours(d1, d2)} jour${nbJours(d1, d2) > 1 ? 's' : ''}`}</Text>

          <View style={st.navMois}>
            <Pressable disabled={!moisPrecedentPossible} onPress={() => setMois(new Date(mois.getFullYear(), mois.getMonth() - 1, 1))}
              style={[st.fleche, !moisPrecedentPossible && { opacity: 0.25 }]} accessibilityRole="button" accessibilityLabel="Mois précédent"><Text style={st.flecheTexte}>‹</Text></Pressable>
            <Text style={st.mois}>{MOIS[mois.getMonth()]} {mois.getFullYear()}</Text>
            <Pressable onPress={() => setMois(new Date(mois.getFullYear(), mois.getMonth() + 1, 1))} style={st.fleche} accessibilityRole="button" accessibilityLabel="Mois suivant"><Text style={st.flecheTexte}>›</Text></Pressable>
          </View>

          <View style={st.grille}>
            {ENTETES.map((e, i) => <Text key={i} style={st.jourSemaine}>{e}</Text>)}
            {cases.map((c, i) => {
              if (!c) return <View key={i} style={st.case} />;
              const j = iso(c);
              const passe = j < minAujourdhui;
              const trop = !!d1 && !d2 && j >= d1 && nbJours(d1, j) > MAX_JOURS;
              const bord = j === d1 || j === d2;
              const dedans = !!d1 && !!d2 && j > d1 && j < d2;
              return (
                <Pressable key={i} disabled={passe || trop} onPress={() => choisir(j)} style={st.case}
                  accessibilityRole="button" accessibilityState={{ selected: bord, disabled: passe || trop }} accessibilityLabel={dateCourte(j)}>
                  <View style={[st.jour, dedans && st.dedans, bord && st.bord]}>
                    <Text style={[st.jourTexte, (passe || trop) && st.jourPasse, bord && st.bordTexte, j === minAujourdhui && !bord && st.auj]}>{c.getDate()}</Text>
                  </View>
                </Pressable>
              );
            })}
          </View>

          <View style={st.pied}>
            <Pressable onPress={() => { setD1(null); setD2(null); }} accessibilityRole="button" hitSlop={10}><Text style={st.effacer}>Effacer</Text></Pressable>
            <Bouton titre="Valider ces dates" disabled={!d1 || !d2} onPress={() => d1 && d2 && onValider(d1, d2)} style={{ flex: 1, marginLeft: 16 }} />
          </View>
        </View>
      </View>
    </Modal>
  );
}

const st = StyleSheet.create({
  fond: { flex: 1, backgroundColor: 'rgba(0,0,0,0.6)', justifyContent: 'flex-end' },
  feuille: { backgroundColor: couleurs.surface, borderTopLeftRadius: 24, borderTopRightRadius: 24, paddingHorizontal: 18, paddingTop: 18, maxWidth: 560, width: '100%', alignSelf: 'center' },
  entete: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  titre: { fontFamily: polices.titre, fontSize: 26, color: couleurs.champagne },
  fermer: { fontFamily: polices.semi, fontSize: 16, color: couleurs.gris },
  aide: { fontFamily: polices.moyen, fontSize: 15, color: couleurs.gris, marginTop: 6, minHeight: 22 },
  navMois: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 14 },
  mois: { fontFamily: polices.gras, fontSize: 18, color: couleurs.encre, textTransform: 'capitalize' },
  fleche: { width: 44, height: 44, borderRadius: 22, alignItems: 'center', justifyContent: 'center', backgroundColor: couleurs.bitume },
  flecheTexte: { fontSize: 26, lineHeight: 28, color: couleurs.encre, fontFamily: polices.gras },
  grille: { flexDirection: 'row', flexWrap: 'wrap', marginTop: 10 },
  jourSemaine: { width: `${100 / 7}%`, textAlign: 'center', fontFamily: polices.semi, fontSize: 13, color: couleurs.gris, paddingVertical: 6 },
  case: { width: `${100 / 7}%`, height: 46, alignItems: 'center', justifyContent: 'center' },
  jour: { width: 42, height: 42, borderRadius: 21, alignItems: 'center', justifyContent: 'center' },
  dedans: { backgroundColor: 'rgba(201,164,92,0.22)', borderRadius: 8, width: '100%' },
  bord: { backgroundColor: couleurs.rouge },
  jourTexte: { fontFamily: polices.moyen, fontSize: 16, color: couleurs.encre },
  jourPasse: { color: '#5E5A55' },
  bordTexte: { color: couleurs.blanc, fontFamily: polices.gras },
  auj: { textDecorationLine: 'underline', fontFamily: polices.gras },
  pied: { flexDirection: 'row', alignItems: 'center', marginTop: 14 },
  effacer: { fontFamily: polices.semi, fontSize: 16, color: couleurs.encre, textDecorationLine: 'underline' },
});
