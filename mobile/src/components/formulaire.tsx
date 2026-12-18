import { forwardRef, type ComponentRef, type ReactNode } from 'react';
import { KeyboardAvoidingView, Modal, Platform, Pressable, ScrollView, StyleSheet, Text, TextInput, View, type TextInputProps } from 'react-native';
import { couleurs, polices, rayon } from '@/lib/theme';
import { Bouton } from './ui';

type ChampProps = TextInputProps & { label: string; erreur?: string; aide?: string };

export type RefChamp = ComponentRef<typeof TextInput>;

export const Champ = forwardRef<RefChamp, ChampProps>(function Champ({ label, erreur, aide, style, ...rest }, ref) {
  return (
    <View style={{ marginBottom: 14 }}>
      <Text style={st.label}>{label}</Text>
      <TextInput
        ref={ref}
        placeholderTextColor="#9AA3AD"
        style={[st.champ, !!erreur && st.champErreur, style]}
        accessibilityLabel={label}
        accessibilityHint={erreur ?? aide}
        {...rest}
      />
      {erreur ? <Text style={st.erreur}>{erreur}</Text> : aide ? <Text style={st.aide}>{aide}</Text> : null}
    </View>
  );
});

/** Scrollable form page that keeps the focused field above the keyboard. */
export function PageFormulaire({ children }: { children: ReactNode }) {
  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: couleurs.brume }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView contentContainerStyle={{ padding: 18, paddingBottom: 48, maxWidth: 560, width: '100%', alignSelf: 'center' }} keyboardShouldPersistTaps="handled">
        {children}
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

export function Alerte({ texte, type = 'erreur' }: { texte: string; type?: 'erreur' | 'succes' | 'info' }) {
  const c = type === 'erreur' ? ['#FBE9E4', couleurs.occupe] : type === 'succes' ? ['#E3F3EE', couleurs.libre] : ['#FDF3C4', '#6B5300'];
  return (
    <View style={[st.alerte, { backgroundColor: c[0] }]} accessibilityRole="alert">
      <Text style={[st.alerteTexte, { color: c[1] }]}>{texte}</Text>
    </View>
  );
}

/**
 * Confirmation sheet for actions that cannot be undone (cancel a booking, delete the account).
 * Alert.alert does nothing on the web build, this works everywhere.
 */
export function Confirmation({ visible, titre, texte, action, danger, onAnnuler, onConfirmer, chargement, children }: {
  visible: boolean; titre: string; texte: string; action: string; danger?: boolean; chargement?: boolean;
  onAnnuler: () => void; onConfirmer: () => void; children?: ReactNode;
}) {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onAnnuler}>
      <View style={st.fond}>
        <View style={st.boite} accessibilityViewIsModal>
          <Text style={st.titre}>{titre}</Text>
          <Text style={st.texte}>{texte}</Text>
          {children}
          <View style={{ gap: 10, marginTop: 8 }}>
            <Pressable onPress={onConfirmer} disabled={chargement} accessibilityRole="button"
              style={({ pressed }) => [st.boutonDanger, { backgroundColor: danger ? couleurs.occupe : couleurs.asphalte }, (pressed || chargement) && { opacity: 0.8 }]}>
              <Text style={st.boutonDangerTexte}>{chargement ? 'Un instant…' : action}</Text>
            </Pressable>
            <Bouton titre="Retour" variante="contour" onPress={onAnnuler} />
          </View>
        </View>
      </View>
    </Modal>
  );
}

export const STATUTS: Record<string, { texte: string; fond: string; encre: string }> = {
  en_attente: { texte: 'En attente', fond: '#FDF3C4', encre: '#6B5300' },
  validee: { texte: 'Confirmée', fond: '#E3F3EE', encre: couleurs.libre },
  refusee: { texte: 'Refusée', fond: '#FBE9E4', encre: couleurs.occupe },
  annulee: { texte: 'Annulée', fond: '#ECEEF1', encre: couleurs.gris },
  terminee: { texte: 'Terminée', fond: '#ECEEF1', encre: couleurs.encre },
};

export function Statut({ statut }: { statut: string }) {
  const s = STATUTS[statut] ?? STATUTS.annulee;
  return (
    <View style={[st.statut, { backgroundColor: s.fond }]}>
      <Text style={[st.statutTexte, { color: s.encre }]}>{s.texte}</Text>
    </View>
  );
}

const st = StyleSheet.create({
  label: { fontFamily: polices.semi, fontSize: 14, color: couleurs.encre, marginBottom: 6 },
  champ: { minHeight: 52, borderRadius: rayon.champ, borderWidth: 1.5, borderColor: couleurs.ligne, backgroundColor: couleurs.blanc,
    paddingHorizontal: 14, fontFamily: polices.normal, fontSize: 17, color: couleurs.encre },
  champErreur: { borderColor: couleurs.occupe },
  erreur: { fontFamily: polices.moyen, fontSize: 13.5, color: couleurs.occupe, marginTop: 5 },
  aide: { fontFamily: polices.normal, fontSize: 13.5, color: couleurs.gris, marginTop: 5 },
  alerte: { borderRadius: 12, padding: 12, marginBottom: 14 },
  alerteTexte: { fontFamily: polices.moyen, fontSize: 15, lineHeight: 21 },
  fond: { flex: 1, backgroundColor: 'rgba(14,16,19,0.55)', justifyContent: 'center', padding: 20 },
  boite: { backgroundColor: couleurs.blanc, borderRadius: 20, padding: 20, maxWidth: 460, width: '100%', alignSelf: 'center' },
  titre: { fontFamily: polices.titre, fontSize: 22, color: couleurs.encre },
  texte: { fontFamily: polices.normal, fontSize: 15.5, color: couleurs.gris, lineHeight: 22, marginTop: 8, marginBottom: 12 },
  boutonDanger: { minHeight: 52, borderRadius: rayon.champ, alignItems: 'center', justifyContent: 'center' },
  boutonDangerTexte: { fontFamily: polices.gras, fontSize: 17, color: couleurs.blanc },
  statut: { alignSelf: 'flex-start', borderRadius: rayon.puce, paddingHorizontal: 10, paddingVertical: 4 },
  statutTexte: { fontFamily: polices.gras, fontSize: 13 },
});
