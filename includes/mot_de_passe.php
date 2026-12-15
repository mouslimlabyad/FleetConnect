<?php
/**
 * FleetConnect - Sprint 10: forgotten password.
 * The link holds a random token (32 bytes); only its SHA-256 is stored. Valid 1 hour, once.
 * The page answers the same thing whether or not the email has an account.
 */

const JETON_DUREE_MIN    = 60;  // link lifetime
const JETON_MAX_IP       = 5;   // requests per IP (any email) ...
const JETON_FENETRE_MIN  = 15;  // ... in this window
const JETON_MAX_COMPTE   = 3;   // emails per account per hour

/** Minutes to wait before this IP may ask again, or 0. */
function reset_attente(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(created_at), NOW()) AS age FROM mot_de_passe_jetons
                           WHERE ip = ? AND created_at > (NOW() - INTERVAL ' . JETON_FENETRE_MIN . ' MINUTE)');
    $stmt->execute([client_ip()]);
    $r = $stmt->fetch();
    return (int)$r['n'] >= JETON_MAX_IP ? max(1, (int)ceil((JETON_FENETRE_MIN * 60 - (int)$r['age']) / 60)) : 0;
}

/** Record the request and, if the account exists (and is under its hourly limit), email a link. */
function demander_reinitialisation(PDO $pdo, string $email): void
{
    $email = strtolower(trim($email));
    $stmt = $pdo->prepare('SELECT id, nom, email FROM utilisateurs WHERE email = ?');
    $stmt->execute([substr($email, 0, 150)]);
    $u = $stmt->fetch();
    if (!$u) {
        $pdo->prepare('INSERT INTO mot_de_passe_jetons (ip) VALUES (?)')->execute([client_ip()]);
        return;
    }
    $n = $pdo->prepare('SELECT COUNT(*) FROM mot_de_passe_jetons WHERE id_utilisateur = ? AND jeton_hash IS NOT NULL AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $n->execute([$u['id']]);
    if ((int)$n->fetchColumn() >= JETON_MAX_COMPTE) {
        $pdo->prepare('INSERT INTO mot_de_passe_jetons (ip) VALUES (?)')->execute([client_ip()]);
        return;
    }
    $lien = null;
    $jeton = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO mot_de_passe_jetons (id_utilisateur, jeton_hash, ip, expire_at) VALUES (?, ?, ?, NOW() + INTERVAL ' . JETON_DUREE_MIN . ' MINUTE)')
        ->execute([$u['id'], hash('sha256', $jeton), client_ip()]);
    $lien = lien_email('reinitialiser-mot-de-passe.php?jeton=' . $jeton);
    if ($lien === null) return;
    envoyer_email($u['email'], 'Réinitialiser votre mot de passe ' . APP_NAME,
        "Bonjour {$u['nom']},\n\nVous avez demandé à changer votre mot de passe. Ouvrez ce lien (valable " . JETON_DUREE_MIN . " minutes, une seule fois) :\n\n$lien\n\n"
        . "Si vous n'avez rien demandé, ignorez cet email : votre mot de passe actuel reste valable.");
    if (random_int(1, 20) === 1) {   // housekeeping
        $pdo->exec('DELETE FROM mot_de_passe_jetons WHERE created_at < (NOW() - INTERVAL 7 DAY)');
    }
}

/** The account behind a valid (unused, not expired) token, or null. */
function jeton_valide(PDO $pdo, string $jeton): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) return null;
    $stmt = $pdo->prepare('SELECT j.id AS id_jeton, u.id, u.nom, u.email FROM mot_de_passe_jetons j JOIN utilisateurs u ON u.id = j.id_utilisateur
                           WHERE j.jeton_hash = ? AND j.utilise_at IS NULL AND j.expire_at > NOW()');
    $stmt->execute([hash('sha256', $jeton)]);
    return $stmt->fetch() ?: null;
}

/** Set the new password from a valid token. Returns an error message or null. */
function reinitialiser_mot_de_passe(PDO $pdo, string $jeton, string $nouveau, string $confirmation): ?string
{
    if (strlen($nouveau) < 8 || strlen($nouveau) > 72) return 'Le mot de passe doit contenir entre 8 et 72 caractères.';
    if ($nouveau !== $confirmation) return 'Les deux mots de passe ne correspondent pas.';
    $pdo->beginTransaction();
    try {
        $u = jeton_valide($pdo, $jeton);
        if (!$u) {
            $pdo->rollBack();
            return 'Ce lien n\'est plus valable. Demandez-en un nouveau.';
        }
        // Lock the token row so two submits cannot both use it
        $lock = $pdo->prepare('SELECT id FROM mot_de_passe_jetons WHERE id = ? AND utilise_at IS NULL FOR UPDATE');
        $lock->execute([$u['id_jeton']]);
        if (!$lock->fetch()) {
            $pdo->rollBack();
            return 'Ce lien n\'est plus valable. Demandez-en un nouveau.';
        }
        $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($nouveau, PASSWORD_DEFAULT), $u['id']]);
        // Every link of this account stops working, and the login lock for this email is lifted
        $pdo->prepare('UPDATE mot_de_passe_jetons SET utilise_at = NOW() WHERE id_utilisateur = ? AND utilise_at IS NULL')->execute([$u['id']]);
        $pdo->prepare('DELETE FROM connexion_tentatives WHERE email = ?')->execute([$u['email']]);
        api_revoquer_jetons($pdo, (int)$u['id']);   // Sprint 13: the app asks to sign in again
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    email_mot_de_passe_change($u['email'], $u['nom']);
    return null;
}

/** Security notice after any password change. */
function email_mot_de_passe_change(string $email, string $nom): void
{
    $lien = lien_email('mot-de-passe-oublie.php');
    envoyer_email($email, 'Votre mot de passe ' . APP_NAME . ' a été changé',
        "Bonjour $nom,\n\nLe mot de passe de votre compte vient d'être changé (" . date('d/m/Y à H:i') . ").\n\n"
        . "Si ce n'est pas vous, changez-le tout de suite" . ($lien ? " ici : $lien" : '') . " et prévenez " . APP_VENDOR . '.');
}
