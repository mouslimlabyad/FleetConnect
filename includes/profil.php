<?php
/**
 * FleetConnect - Sprint 9: the logged-in user edits their name, phone and password.
 */

/** Update name and phone. Returns an error message or null. */
function maj_profil(PDO $pdo, int $idUser, array $in): ?string
{
    $nom = trim((string)($in['nom'] ?? ''));
    $tel = trim((string)($in['telephone'] ?? ''));
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) return 'Le nom doit contenir entre 2 et 120 caractères.';
    if ($tel !== '' && !preg_match('/^\+?[0-9 ]{8,20}$/', $tel)) return 'Numéro de téléphone invalide (chiffres, espaces et + uniquement).';
    $pdo->prepare('UPDATE utilisateurs SET nom = ?, telephone = ? WHERE id = ?')->execute([$nom, $tel !== '' ? $tel : null, $idUser]);
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['user']['nom'] = $nom;
    return null;
}

/**
 * Change the password after checking the current one.
 * The session id is regenerated so an old stolen session cookie stops working.
 */
function changer_mot_de_passe(PDO $pdo, int $idUser, array $in): ?string
{
    $actuel  = (string)($in['actuel'] ?? '');
    $nouveau = (string)($in['nouveau'] ?? '');
    $confirm = (string)($in['confirmation'] ?? '');
    $stmt = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
    $stmt->execute([$idUser]);
    $hash = (string)$stmt->fetchColumn();
    if ($hash === '' || !password_verify($actuel, $hash)) return 'Mot de passe actuel incorrect.';
    if (strlen($nouveau) < 8 || strlen($nouveau) > 72) return 'Le nouveau mot de passe doit contenir entre 8 et 72 caractères.';
    if ($nouveau !== $confirm) return 'Les deux nouveaux mots de passe ne correspondent pas.';
    if (password_verify($nouveau, $hash)) return 'Choisissez un mot de passe différent de l\'actuel.';
    $nouveauHash = password_hash($nouveau, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([$nouveauHash, $idUser]);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        $_SESSION['user']['empreinte'] = empreinte_mot_de_passe($nouveauHash);   // this browser stays signed in, the others do not
        unset($_SESSION['csrf']);
    }
    api_revoquer_jetons($pdo, $idUser, defined('FC_API_JETON') ? FC_API_JETON : null);   // Sprint 13: other devices signed out
    $u = $pdo->prepare('SELECT nom, email FROM utilisateurs WHERE id = ?');
    $u->execute([$idUser]);
    if ($row = $u->fetch()) email_mot_de_passe_change($row['email'], $row['nom']);   // Sprint 10: security notice
    return null;
}

/**
 * Sprint 14 - delete a client account (App Store rule, loi 09-08).
 * Bookings stay for the agencies' accounts and contracts, but the account is made anonymous:
 * name, email, phone and password are replaced, the driver's name, CIN and licence are erased from the contracts,
 * notifications, app tokens and reset links are deleted.
 * Refused while the client has a request waiting, a confirmed trip not finished yet, or a car not returned.
 * A request never answered whose dates are over is cancelled.
 * Returns an error message, or null when done.
 */
function supprimer_compte_client(PDO $pdo, int $idUser, string $motDePasse): ?string
{
    $stmt = $pdo->prepare('SELECT nom, email, mot_de_passe, role FROM utilisateurs WHERE id = ?');
    $stmt->execute([$idUser]);
    $u = $stmt->fetch();
    if (!$u || $u['role'] !== ROLE_CLIENT) {
        return 'Seul un compte client peut être supprimé ici. Pour un compte agence, contactez ' . APP_VENDOR . '.';
    }
    if (!password_verify($motDePasse, $u['mot_de_passe'])) {
        return 'Mot de passe incorrect.';
    }
    $c = $pdo->prepare('SELECT COUNT(*) FROM reservations r WHERE r.id_utilisateur = :id AND ' . sql_reservation_en_retard('r', ':auj'));
    $c->execute([':id' => $idUser, ':auj' => date('Y-m-d')]);
    if ((int)$c->fetchColumn() > 0) {
        return 'Une voiture que vous avez louée n\'est pas encore rendue. Rendez-la, ou demandez à l\'agence d\'enregistrer son retour, avant de supprimer votre compte.';
    }
    $c = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE id_utilisateur = ? AND statut_reservation IN ('en_attente','validee') AND date_fin >= ?");
    $c->execute([$idUser, date('Y-m-d')]);
    if ((int)$c->fetchColumn() > 0) {
        return 'Vous avez une demande en attente ou une location en cours ou à venir. Annulez-la (ou attendez la fin de la location) avant de supprimer votre compte.';
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE utilisateurs SET nom = 'Compte supprimé', email = ?, telephone = NULL, mot_de_passe = ? WHERE id = ?")
            ->execute(['supprime-' . $idUser . '-' . bin2hex(random_bytes(4)) . '@supprime.invalid', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $idUser]);
        $pdo->prepare("UPDATE reservations SET statut_reservation = 'annulee' WHERE id_utilisateur = ? AND statut_reservation = 'en_attente'")->execute([$idUser]);
        $pdo->prepare('UPDATE reservations SET conducteur_nom = NULL, conducteur_piece = NULL, conducteur_permis = NULL WHERE id_utilisateur = ?')->execute([$idUser]);
        $pdo->prepare('DELETE FROM notifications WHERE id_utilisateur = ?')->execute([$idUser]);
        $pdo->prepare('DELETE FROM mot_de_passe_jetons WHERE id_utilisateur = ?')->execute([$idUser]);
        $pdo->prepare('DELETE FROM api_jetons WHERE id_utilisateur = ?')->execute([$idUser]);
        $pdo->prepare('DELETE FROM connexion_tentatives WHERE email = ?')->execute([$u['email']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    envoyer_email($u['email'], 'Votre compte ' . APP_NAME . ' a été supprimé',
        "Bonjour {$u['nom']},\n\nVotre compte vient d'être supprimé (" . date('d/m/Y à H:i') . "). Vos données personnelles ont été effacées ; "
        . "les agences gardent seulement la trace anonyme de vos anciennes locations, pour leur comptabilité.\n\nSi ce n'est pas vous, contactez " . APP_VENDOR . ' rapidement.');
    return null;
}
