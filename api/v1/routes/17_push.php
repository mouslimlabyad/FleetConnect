<?php
/** Sprint 17 - the app registers the phone for push notifications. Token required. */

/** POST /moi/push {jeton: "ExponentPushToken[…]", plateforme: "ios"|"android"} -> 204 */
route('POST', '/moi/push', function () use ($pdo) {
    $u = api_client($pdo);
    $d = api_corps();
    if (!push_enregistrer($pdo, (int)$u['id'], (int)$u['id_jeton'], api_texte($d, 'jeton'), api_texte($d, 'plateforme'))) {
        api_erreur(422, 'validation', 'Jeton de notification invalide.', ['jeton' => 'Format ExponentPushToken[…] attendu, plateforme ios ou android.']);
    }
    api_json(null, 204);
});

/** DELETE /moi/push {jeton} -> 204 (notifications turned off on this phone) */
route('DELETE', '/moi/push', function () use ($pdo) {
    $u = api_client($pdo);
    push_supprimer($pdo, (int)$u['id'], api_texte(api_corps(), 'jeton'));
    api_json(null, 204);
});
