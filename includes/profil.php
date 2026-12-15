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
    $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($nouveau, PASSWORD_DEFAULT), $idUser]);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
    }
    api_revoquer_jetons($pdo, $idUser, defined('FC_API_JETON') ? FC_API_JETON : null);   // Sprint 13: other devices signed out
    $u = $pdo->prepare('SELECT nom, email FROM utilisateurs WHERE id = ?');
    $u->execute([$idUser]);
    if ($row = $u->fetch()) email_mot_de_passe_change($row['email'], $row['nom']);   // Sprint 10: security notice
    return null;
}
