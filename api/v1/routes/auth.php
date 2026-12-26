<?php
/** Sprint 13 - accounts: sign-up, sign-in, sign-out, forgotten password, me. */

/** POST /auth/inscription {nom, email, telephone?, password, password_confirm, appareil?} -> 201 {jeton, utilisateur} */
route('POST', '/auth/inscription', function () use ($pdo) {
    // At most 5 sign-ups per IP per 15 minutes (same counter as sign-in failures)
    if (($att = login_attente($pdo, '#inscription-api')) > 0) {
        header('Retry-After: ' . $att);
        api_erreur(429, 'trop_de_tentatives', 'Trop d\'inscriptions depuis cette connexion. Réessayez dans ' . (int)ceil($att / 60) . ' minute(s).');
    }
    $d = api_corps();
    login_echec($pdo, '#inscription-api');
    $res = inscrire_client($pdo, [
        'nom' => api_texte($d, 'nom'), 'email' => api_texte($d, 'email'), 'telephone' => api_texte($d, 'telephone'),
        'password' => is_string($d['password'] ?? null) ? $d['password'] : '',
        'password_confirm' => is_string($d['password_confirm'] ?? null) ? $d['password_confirm'] : '',
    ]);
    if ($res['id'] === null) {
        api_erreur(422, 'validation', reset($res['erreurs']) ?: 'Vérifiez les informations.', $res['erreurs']);
    }
    $u = $pdo->prepare('SELECT id, nom, email, telephone FROM utilisateurs WHERE id = ?');
    $u->execute([$res['id']]);
    api_json(api_creer_jeton($pdo, $res['id'], api_texte($d, 'appareil')) + ['utilisateur' => api_utilisateur($u->fetch())], 201);
});

/** POST /auth/connexion {email, password, appareil?} -> {jeton, type, expire_le, utilisateur} */
route('POST', '/auth/connexion', function () use ($pdo) {
    $d = api_corps();
    $email = strtolower(api_texte($d, 'email'));
    $mdp = is_string($d['password'] ?? null) ? $d['password'] : '';
    if ($email === '' || $mdp === '') {
        api_erreur(422, 'validation', 'Entrez votre email et votre mot de passe.', array_filter(['email' => $email === '' ? 'Obligatoire.' : null, 'password' => $mdp === '' ? 'Obligatoire.' : null]));
    }
    if (($att = login_attente($pdo, $email)) > 0) {
        header('Retry-After: ' . $att);
        api_erreur(429, 'trop_de_tentatives', 'Trop de tentatives. Réessayez dans ' . (int)ceil($att / 60) . ' minute(s).');
    }
    $stmt = $pdo->prepare('SELECT id, nom, email, telephone, mot_de_passe, role FROM utilisateurs WHERE email = ?');
    $stmt->execute([substr($email, 0, 150)]);
    $u = $stmt->fetch();
    // Same time and same answer whether the email exists or not
    if (!password_verify($mdp, $u['mot_de_passe'] ?? DUMMY_HASH) || !$u) {
        login_echec($pdo, $email);
        api_erreur(401, 'identifiants', 'Email ou mot de passe incorrect.');
    }
    login_reussi($pdo, $email);
    if ($u['role'] !== ROLE_CLIENT) {
        api_erreur(403, 'compte_agence', 'Ce compte est un compte agence : utilisez l\'espace agence sur le site.');
    }
    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
    }
    api_json(api_creer_jeton($pdo, (int)$u['id'], api_texte($d, 'appareil')) + ['utilisateur' => api_utilisateur($u)]);
});

/** POST /auth/deconnexion -> 204 (this device only) */
route('POST', '/auth/deconnexion', function () use ($pdo) {
    $u = api_client($pdo);
    $pdo->prepare('UPDATE api_jetons SET revoque_at = NOW() WHERE id = ?')->execute([$u['id_jeton']]);
    api_json(null, 204);
});

/** POST /auth/mot-de-passe-oublie {email} -> 202, same answer whether the account exists or not (link opens the website) */
route('POST', '/auth/mot-de-passe-oublie', function () use ($pdo) {
    if (($att = reset_attente($pdo)) > 0) {
        header('Retry-After: ' . ($att * 60));
        api_erreur(429, 'trop_de_tentatives', "Trop de demandes. Réessayez dans $att minute(s).");
    }
    $email = strtolower(api_texte(api_corps(), 'email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_erreur(422, 'validation', 'Entrez une adresse email valide.', ['email' => 'Adresse email invalide.']);
    }
    $debut = microtime(true);
    demander_reinitialisation($pdo, $email);
    egaliser_duree($debut);
    api_json(['message' => 'Si un compte existe avec cet email, un lien vient d\'être envoyé. Il est valable 1 heure.'], 202);
});

/** GET /moi -> the signed-in client */
route('GET', '/moi', function () use ($pdo) {
    $u = api_client($pdo);
    api_json(api_utilisateur($u) + ['membre_depuis' => substr((string)$u['created_at'], 0, 10)]);
});
