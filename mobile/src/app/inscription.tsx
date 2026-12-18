import { Link, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, Text } from 'react-native';
import { Alerte, Champ, PageFormulaire } from '@/components/formulaire';
import { Bouton } from '@/components/ui';
import { ErreurApi } from '@/lib/api';
import { continuer } from '@/lib/navigation';
import { useSession } from '@/lib/session';
import { couleurs, polices } from '@/lib/theme';

export default function Inscription() {
  const { suite } = useLocalSearchParams<{ suite?: string }>();
  const { inscription } = useSession();
  const [f, setF] = useState({ nom: '', email: '', telephone: '', password: '', password_confirm: '' });
  const [erreur, setErreur] = useState<string | null>(null);
  const [champs, setChamps] = useState<Record<string, string>>({});
  const [envoi, setEnvoi] = useState(false);
  const maj = (k: keyof typeof f) => (v: string) => setF({ ...f, [k]: v });

  const valider = async () => {
    setErreur(null); setChamps({}); setEnvoi(true);
    try {
      await inscription({ ...f, nom: f.nom.trim(), email: f.email.trim(), telephone: f.telephone.trim() });
      continuer(suite);
    } catch (e) {
      if (e instanceof ErreurApi) { setErreur(Object.keys(e.champs).length ? 'Vérifiez les champs en rouge.' : e.message); setChamps(e.champs); }
      else setErreur('Une erreur est survenue.');
    } finally {
      setEnvoi(false);
    }
  };

  return (
    <PageFormulaire>
      <Text style={{ fontFamily: polices.noir, fontSize: 28, color: couleurs.encre, marginBottom: 6 }}>Créer un compte</Text>
      <Text style={{ fontFamily: polices.normal, fontSize: 16, color: couleurs.gris, marginBottom: 20 }}>Gratuit. Il sert à envoyer vos demandes aux agences et à suivre leurs réponses.</Text>
      {erreur && <Alerte texte={erreur} />}
      <Champ label="Nom complet" value={f.nom} onChangeText={maj('nom')} erreur={champs.nom} autoComplete="name" textContentType="name" />
      <Champ label="Email" value={f.email} onChangeText={maj('email')} erreur={champs.email} autoCapitalize="none" autoComplete="email" keyboardType="email-address" textContentType="emailAddress" />
      <Champ label="Téléphone (facultatif)" value={f.telephone} onChangeText={maj('telephone')} erreur={champs.telephone} keyboardType="phone-pad" autoComplete="tel"
        aide="L'agence vous appelle sur ce numéro pour la remise des clés." />
      <Champ label="Mot de passe" value={f.password} onChangeText={maj('password')} erreur={champs.password} secureTextEntry autoComplete="new-password" textContentType="newPassword" aide="8 caractères minimum." />
      <Champ label="Confirmer le mot de passe" value={f.password_confirm} onChangeText={maj('password_confirm')} erreur={champs.password_confirm} secureTextEntry autoComplete="new-password" textContentType="newPassword" />
      <Bouton titre="Créer mon compte" onPress={valider} chargement={envoi} disabled={!f.nom || !f.email || !f.password} style={{ marginTop: 6 }} />
      <Link href={{ pathname: '/connexion', params: suite ? { suite } : {} }} replace asChild>
        <Pressable hitSlop={8} accessibilityRole="link" style={{ marginTop: 22, alignSelf: 'center' }}>
          <Text style={{ fontFamily: polices.normal, fontSize: 16, color: couleurs.gris }}>Déjà un compte ? <Text style={{ fontFamily: polices.gras, color: couleurs.encre, textDecorationLine: 'underline' }}>Se connecter</Text></Text>
        </Pressable>
      </Link>
    </PageFormulaire>
  );
}
