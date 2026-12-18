import { Link, useLocalSearchParams } from 'expo-router';
import { useRef, useState } from 'react';
import { Pressable, Text } from 'react-native';
import { Alerte, Champ, PageFormulaire, type RefChamp } from '@/components/formulaire';
import { Bouton } from '@/components/ui';
import { ErreurApi } from '@/lib/api';
import { continuer } from '@/lib/navigation';
import { useSession } from '@/lib/session';
import { couleurs, polices } from '@/lib/theme';

export default function Connexion() {
  const { suite } = useLocalSearchParams<{ suite?: string }>();
  const { connexion } = useSession();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [erreur, setErreur] = useState<string | null>(null);
  const [champs, setChamps] = useState<Record<string, string>>({});
  const [envoi, setEnvoi] = useState(false);
  const mdp = useRef<RefChamp>(null);

  const valider = async () => {
    setErreur(null); setChamps({}); setEnvoi(true);
    try {
      await connexion(email.trim(), password);
      continuer(suite);
    } catch (e) {
      if (e instanceof ErreurApi) { setErreur(e.message); setChamps(e.champs); } else setErreur('Une erreur est survenue.');
    } finally {
      setEnvoi(false);
    }
  };

  return (
    <PageFormulaire>
      <Text style={{ fontFamily: polices.noir, fontSize: 28, color: couleurs.encre, marginBottom: 6 }}>Bon retour</Text>
      <Text style={{ fontFamily: polices.normal, fontSize: 16, color: couleurs.gris, marginBottom: 20 }}>Connectez-vous pour réserver et suivre vos demandes. Le même compte marche sur le site.</Text>
      {erreur && <Alerte texte={erreur} />}
      <Champ label="Email" value={email} onChangeText={setEmail} erreur={champs.email} autoCapitalize="none" autoComplete="email" keyboardType="email-address"
        textContentType="username" returnKeyType="next" onSubmitEditing={() => mdp.current?.focus()} />
      <Champ ref={mdp} label="Mot de passe" value={password} onChangeText={setPassword} erreur={champs.password} secureTextEntry autoComplete="current-password"
        textContentType="password" returnKeyType="go" onSubmitEditing={valider} />
      <Link href="/mot-de-passe-oublie" asChild>
        <Pressable hitSlop={8} accessibilityRole="link"><Text style={{ fontFamily: polices.semi, fontSize: 15, color: couleurs.encre, textDecorationLine: 'underline', marginBottom: 20 }}>Mot de passe oublié ?</Text></Pressable>
      </Link>
      <Bouton titre="Se connecter" onPress={valider} chargement={envoi} disabled={!email || !password} />
      <Link href={{ pathname: '/inscription', params: suite ? { suite } : {} }} replace asChild>
        <Pressable hitSlop={8} accessibilityRole="link" style={{ marginTop: 22, alignSelf: 'center' }}>
          <Text style={{ fontFamily: polices.normal, fontSize: 16, color: couleurs.gris }}>Pas encore de compte ? <Text style={{ fontFamily: polices.gras, color: couleurs.encre, textDecorationLine: 'underline' }}>Créer un compte</Text></Text>
        </Pressable>
      </Link>
    </PageFormulaire>
  );
}
