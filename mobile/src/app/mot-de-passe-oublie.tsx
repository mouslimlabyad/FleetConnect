import { useState } from 'react';
import { Text } from 'react-native';
import { Alerte, Champ, PageFormulaire } from '@/components/formulaire';
import { Bouton } from '@/components/ui';
import { appelApi, ErreurApi } from '@/lib/api';
import { couleurs, polices } from '@/lib/theme';

export default function MotDePasseOublie() {
  const [email, setEmail] = useState('');
  const [message, setMessage] = useState<string | null>(null);
  const [erreur, setErreur] = useState<string | null>(null);
  const [envoi, setEnvoi] = useState(false);

  const valider = async () => {
    setErreur(null); setEnvoi(true);
    try {
      const r = await appelApi<{ message: string }>('/auth/mot-de-passe-oublie', { methode: 'POST', corps: { email: email.trim() } });
      setMessage(r.data.message);
    } catch (e) {
      setErreur(e instanceof ErreurApi ? e.message : 'Une erreur est survenue.');
    } finally {
      setEnvoi(false);
    }
  };

  return (
    <PageFormulaire>
      <Text style={{ fontFamily: polices.normal, fontSize: 16, color: couleurs.gris, marginBottom: 20, lineHeight: 23 }}>
        Entrez l'email de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe sur le site. Revenez ensuite vous connecter ici.
      </Text>
      {message ? <Alerte type="succes" texte={message + ' Pensez à regarder dans les spams.'} /> : (
        <>
          {erreur && <Alerte texte={erreur} />}
          <Champ label="Email" value={email} onChangeText={setEmail} autoCapitalize="none" autoComplete="email" keyboardType="email-address" returnKeyType="send" onSubmitEditing={valider} />
          <Bouton titre="Recevoir le lien" onPress={valider} chargement={envoi} disabled={!email} />
        </>
      )}
    </PageFormulaire>
  );
}
