import { useFocusEffect } from 'expo-router';
import { useCallback, useState, type ReactNode } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { DemandeConnexion } from '@/components/DemandeConnexion';
import { Alerte, Champ, Confirmation } from '@/components/formulaire';
import { Bouton } from '@/components/ui';
import { ErreurApi } from '@/lib/api';
import { ouvrirSite } from '@/lib/liens';
import { useSession, type Utilisateur } from '@/lib/session';
import { couleurs, polices, rayon } from '@/lib/theme';

type Appareil = { id: number; appareil: string; actuel: boolean; connecte_le: string; utilise_le: string };
type Etat = { ok?: string; erreur?: string; champs?: Record<string, string> };

function depuisErreur(e: unknown): Etat {
  return e instanceof ErreurApi ? { erreur: e.message, champs: e.champs } : { erreur: 'Une erreur est survenue.' };
}

/** A new session starts from an empty screen: nothing of the former account stays. */
export default function Compte() {
  return <MonCompte key={useSession().cle} />;
}

function MonCompte() {
  const { utilisateur, api, rafraichirMoi, deconnexion } = useSession();

  // Profile
  const [nom, setNom] = useState(utilisateur?.nom ?? '');
  const [tel, setTel] = useState(utilisateur?.telephone ?? '');
  const [etatProfil, setEtatProfil] = useState<Etat>({});
  const [envoiProfil, setEnvoiProfil] = useState(false);
  // Password
  const [mdp, setMdp] = useState({ actuel: '', nouveau: '', confirmation: '' });
  const [etatMdp, setEtatMdp] = useState<Etat>({});
  const [envoiMdp, setEnvoiMdp] = useState(false);
  // Devices
  const [appareils, setAppareils] = useState<Appareil[]>([]);
  // Deletion
  const [suppression, setSuppression] = useState(false);
  const [mdpSuppression, setMdpSuppression] = useState('');
  const [etatSuppression, setEtatSuppression] = useState<Etat>({});
  const [envoiSuppression, setEnvoiSuppression] = useState(false);

  const chargerAppareils = useCallback(async () => {
    try { setAppareils((await api<Appareil[]>('/moi/appareils')).data); } catch { /* not essential */ }
  }, [api]);

  useFocusEffect(useCallback(() => {
    if (!utilisateur) return;
    setNom(utilisateur.nom);
    setTel(utilisateur.telephone ?? '');
    chargerAppareils();
  }, [utilisateur, chargerAppareils]));

  if (!utilisateur) {
    return <DemandeConnexion titre="Votre compte" texte="Le même compte marche dans l'application et sur le site FleetConnect." suite="/compte" />;
  }

  const enregistrerProfil = async () => {
    setEtatProfil({}); setEnvoiProfil(true);
    try {
      await api<Utilisateur>('/moi', { methode: 'PATCH', corps: { nom: nom.trim(), telephone: tel.trim() } });
      await rafraichirMoi();
      setEtatProfil({ ok: 'Informations enregistrées.' });
    } catch (e) { setEtatProfil(depuisErreur(e)); } finally { setEnvoiProfil(false); }
  };

  const changerMdp = async () => {
    setEtatMdp({}); setEnvoiMdp(true);
    try {
      await api('/moi/mot-de-passe', { methode: 'POST', corps: mdp });
      setMdp({ actuel: '', nouveau: '', confirmation: '' });
      setEtatMdp({ ok: 'Mot de passe changé. Vos autres appareils ont été déconnectés.' });
      chargerAppareils();
    } catch (e) { setEtatMdp(depuisErreur(e)); } finally { setEnvoiMdp(false); }
  };

  const deconnecterAppareil = async (id: number) => {
    try { await api(`/moi/appareils/${id}`, { methode: 'DELETE' }); chargerAppareils(); } catch { /* list stays */ }
  };

  const supprimer = async () => {
    setEtatSuppression({}); setEnvoiSuppression(true);
    try {
      await api('/moi', { methode: 'DELETE', corps: { password: mdpSuppression } });
      setSuppression(false);
      await deconnexion();                       // token already deleted by the server: local sign-out
    } catch (e) { setEtatSuppression(depuisErreur(e)); } finally { setEnvoiSuppression(false); }
  };

  return (
    <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 48, maxWidth: 620, width: '100%', alignSelf: 'center' }} keyboardShouldPersistTaps="handled">
      <View style={st.entete}>
        <View style={st.avatar}><Text style={st.initiale}>{utilisateur.nom.trim().charAt(0).toUpperCase()}</Text></View>
        <View style={{ flex: 1 }}>
          <Text style={st.nom} numberOfLines={1}>{utilisateur.nom}</Text>
          <Text style={st.email} numberOfLines={1}>{utilisateur.email}</Text>
        </View>
      </View>

      <Section titre="Mes informations">
        {etatProfil.ok && <Alerte type="succes" texte={etatProfil.ok} />}
        {etatProfil.erreur && <Alerte texte={etatProfil.erreur} />}
        <Champ label="Nom complet" value={nom} onChangeText={setNom} erreur={etatProfil.champs?.nom} autoComplete="name" />
        <Champ label="Téléphone" value={tel} onChangeText={setTel} erreur={etatProfil.champs?.telephone} keyboardType="phone-pad" autoComplete="tel" aide="L'agence vous appelle sur ce numéro." />
        <Bouton titre="Enregistrer" variante="sombre" onPress={enregistrerProfil} chargement={envoiProfil} />
      </Section>

      <Section titre="Mot de passe">
        {etatMdp.ok && <Alerte type="succes" texte={etatMdp.ok} />}
        {etatMdp.erreur && <Alerte texte={etatMdp.erreur} />}
        <Champ label="Mot de passe actuel" value={mdp.actuel} onChangeText={(v) => setMdp({ ...mdp, actuel: v })} erreur={etatMdp.champs?.actuel} secureTextEntry autoComplete="current-password" />
        <Champ label="Nouveau mot de passe" value={mdp.nouveau} onChangeText={(v) => setMdp({ ...mdp, nouveau: v })} erreur={etatMdp.champs?.nouveau} secureTextEntry autoComplete="new-password" aide="8 caractères minimum." />
        <Champ label="Confirmer" value={mdp.confirmation} onChangeText={(v) => setMdp({ ...mdp, confirmation: v })} secureTextEntry autoComplete="new-password" />
        <Bouton titre="Changer le mot de passe" variante="sombre" onPress={changerMdp} chargement={envoiMdp} disabled={!mdp.actuel || !mdp.nouveau} />
      </Section>

      <Section titre="Appareils connectés">
        {appareils.map((a) => (
          <View key={a.id} style={st.appareil}>
            <View style={{ flex: 1 }}>
              <Text style={st.appareilNom}>{a.appareil}{a.actuel ? ' (celui-ci)' : ''}</Text>
              <Text style={st.appareilDate}>Utilisé le {new Date(a.utilise_le).toLocaleDateString('fr-FR')}</Text>
            </View>
            {!a.actuel && (
              <Pressable onPress={() => deconnecterAppareil(a.id)} hitSlop={8} accessibilityRole="button" accessibilityLabel={`Déconnecter ${a.appareil}`}>
                <Text style={st.lienDanger}>Déconnecter</Text>
              </Pressable>
            )}
          </View>
        ))}
      </Section>

      <Bouton titre="Se déconnecter" variante="contour" onPress={deconnexion} style={{ marginTop: 8 }} />
      <Pressable onPress={() => ouvrirSite('')} hitSlop={8} style={{ alignSelf: 'center', marginTop: 18 }} accessibilityRole="link">
        <Text style={st.lien}>Ouvrir le site FleetConnect</Text>
      </Pressable>
      <Pressable onPress={() => { setMdpSuppression(''); setEtatSuppression({}); setSuppression(true); }} hitSlop={8} style={{ alignSelf: 'center', marginTop: 26 }} accessibilityRole="button">
        <Text style={st.lienDanger}>Supprimer mon compte</Text>
      </Pressable>

      <Confirmation visible={suppression} danger titre="Supprimer votre compte ?" action="Supprimer définitivement" chargement={envoiSuppression}
        texte="Vos informations personnelles seront effacées et vous ne pourrez plus vous connecter. Les agences gardent la trace anonyme de vos anciennes locations. Impossible tant qu'une demande est en attente ou qu'une location est en cours ou à venir."
        onAnnuler={() => setSuppression(false)} onConfirmer={supprimer}>
        {etatSuppression.erreur && <Alerte texte={etatSuppression.erreur} />}
        <Champ label="Votre mot de passe, pour confirmer" value={mdpSuppression} onChangeText={setMdpSuppression} secureTextEntry autoComplete="current-password" />
      </Confirmation>
    </ScrollView>
  );
}

function Section({ titre, children }: { titre: string; children: ReactNode }) {
  return (
    <View style={st.section}>
      <Text style={st.sectionTitre}>{titre}</Text>
      {children}
    </View>
  );
}

const st = StyleSheet.create({
  entete: { flexDirection: 'row', alignItems: 'center', gap: 14, marginBottom: 16 },
  avatar: { width: 56, height: 56, borderRadius: 28, backgroundColor: couleurs.rougeProfond, alignItems: 'center', justifyContent: 'center' },
  initiale: { fontFamily: polices.noir, fontSize: 24, color: couleurs.marquage },
  nom: { fontFamily: polices.noir, fontSize: 22, color: couleurs.encre },
  email: { fontFamily: polices.normal, fontSize: 15, color: couleurs.gris },
  section: { backgroundColor: couleurs.surface, borderRadius: rayon.carte, padding: 16, marginBottom: 14 },
  sectionTitre: { fontFamily: polices.titre, fontSize: 18, color: couleurs.encre, marginBottom: 12 },
  appareil: { flexDirection: 'row', alignItems: 'center', paddingVertical: 10, borderTopWidth: 1, borderTopColor: couleurs.ligne, gap: 10 },
  appareilNom: { fontFamily: polices.semi, fontSize: 15.5, color: couleurs.encre },
  appareilDate: { fontFamily: polices.normal, fontSize: 13, color: couleurs.gris, marginTop: 2 },
  lien: { fontFamily: polices.semi, fontSize: 15, color: couleurs.encre, textDecorationLine: 'underline' },
  lienDanger: { fontFamily: polices.semi, fontSize: 15, color: couleurs.occupe, textDecorationLine: 'underline' },
});

