<?php
/** Sprint 14 - account: edit, password, signed-in devices, deletion. Token required. */

/** PATCH /moi {nom?, telephone?} -> the updated client */
route('PATCH', '/moi', function () use ($pdo) {
    $u = api_client($pdo);
    $d = api_corps();
    $entree = [
        'nom'       => array_key_exists('nom', $d) ? api_texte($d, 'nom') : $u['nom'],
        'telephone' => array_key_exists('telephone', $d) ? api_texte($d, 'telephone') : (string)$u['telephone'],
    ];
    if ($err = maj_profil($pdo, (int)$u['id'], $entree)) {
        api_erreur(422, 'validation', $err, [str_contains($err, 'téléphone') ? 'telephone' : 'nom' => $err]);
    }
    $s = $pdo->prepare('SELECT id, nom, email, telephone FROM utilisateurs WHERE id = ?');
    $s->execute([$u['id']]);
    api_json(api_utilisateur($s->fetch()));
});

/** POST /moi/mot-de-passe {actuel, nouveau, confirmation} -> 204; every OTHER device is signed out */
route('POST', '/moi/mot-de-passe', function () use ($pdo) {
    $u = api_client($pdo);
    $d = api_corps();
    define('FC_API_JETON', (int)$u['id_jeton']);
    $str = fn($k) => is_string($d[$k] ?? null) ? $d[$k] : '';
    if ($err = changer_mot_de_passe($pdo, (int)$u['id'], ['actuel' => $str('actuel'), 'nouveau' => $str('nouveau'), 'confirmation' => $str('confirmation')])) {
        api_erreur(422, 'validation', $err, [str_contains($err, 'actuel') ? 'actuel' : 'nouveau' => $err]);
    }
    api_json(null, 204);
});

/** GET /moi/appareils -> devices signed in to this account */
route('GET', '/moi/appareils', function () use ($pdo) {
    $u = api_client($pdo);
    $s = $pdo->prepare('SELECT id, appareil, created_at, utilise_at FROM api_jetons
                        WHERE id_utilisateur = ? AND revoque_at IS NULL AND expire_at > NOW() ORDER BY utilise_at DESC');
    $s->execute([$u['id']]);
    api_json(array_map(fn($j) => [
        'id' => (int)$j['id'], 'appareil' => $j['appareil'], 'actuel' => (int)$j['id'] === (int)$u['id_jeton'],
        'connecte_le' => date(DATE_ATOM, strtotime($j['created_at'])), 'utilise_le' => date(DATE_ATOM, strtotime($j['utilise_at'])),
    ], $s->fetchAll()));
});

/** DELETE /moi/appareils/{id} -> 204, signs that device out (only one of this account) */
route('DELETE', '/moi/appareils/(?<id>[0-9]{1,10})', function (array $p) use ($pdo) {
    $u = api_client($pdo);
    $s = $pdo->prepare('UPDATE api_jetons SET revoque_at = NOW() WHERE id = ? AND id_utilisateur = ? AND revoque_at IS NULL');
    $s->execute([(int)$p['id'], $u['id']]);
    if ($s->rowCount() !== 1) {
        api_erreur(404, 'introuvable', 'Appareil introuvable.');
    }
    api_json(null, 204);
});

/** DELETE /moi {password} -> 204, account made anonymous (see supprimer_compte_client) */
route('DELETE', '/moi', function () use ($pdo) {
    $u = api_client($pdo);
    $d = api_corps();
    $err = supprimer_compte_client($pdo, (int)$u['id'], is_string($d['password'] ?? null) ? $d['password'] : '');
    if ($err === 'Mot de passe incorrect.') {
        api_erreur(422, 'validation', $err, ['password' => $err]);
    }
    if ($err !== null) {
        api_erreur(409, 'suppression_impossible', $err);
    }
    api_json(null, 204);
});
