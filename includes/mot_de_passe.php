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

/* ---------- One-time links (forgotten password, and team invitations since Sprint 19) ---------- */

/** Store a new link token for this account and return its clear value (only its SHA-256 is kept). */
function creer_jeton_mot_de_passe(PDO $pdo, int $idUtilisateur, string $type, int $minutes): string
{
    $jeton = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO mot_de_passe_jetons (id_utilisateur, type, jeton_hash, ip, expire_at) VALUES (?, ?, ?, ?, NOW() + INTERVAL ? MINUTE)')
        ->execute([$idUtilisateur, $type, hash('sha256', $jeton), client_ip(), $minutes]);
    return $jeton;
}

/** Every unused link of this account stops working. */
function invalider_jetons_mot_de_passe(PDO $pdo, int $idUtilisateur): void
{
    $pdo->prepare('UPDATE mot_de_passe_jetons SET utilise_at = NOW() WHERE id_utilisateur = ? AND utilise_at IS NULL')->execute([$idUtilisateur]);
}

/** Minutes to wait before this IP may ask again, or 0. */
function reset_attente(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(created_at), NOW()) AS age FROM mot_de_passe_jetons
                           WHERE ip = ? AND type = \'reinitialisation\' AND created_at > (NOW() - INTERVAL ' . JETON_FENETRE_MIN . ' MINUTE)');
    $stmt->execute([client_ip()]);
    $r = $stmt->fetch();
    return (int)$r['n'] >= JETON_MAX_IP ? max(1, (int)ceil((JETON_FENETRE_MIN * 60 - (int)$r['age']) / 60)) : 0;
}

/**
 * Sending through SMTP takes about a second, and only when the account exists: without this wait, the time of the
 * answer would tell which emails are registered. $debut: microtime(true) before the request was handled.
 */
function egaliser_duree(float $debut, float $secondes = 2.0): void
{
    $reste = $secondes - (microtime(true) - $debut);
    if (MAIL_CONFIG['transport'] === 'smtp' && $reste > 0) {
        usleep((int)($reste * 1000000));
    }
}

/** Record the request and, if the account exists (and is under its hourly limit), email a link. */
function demander_reinitialisation(PDO $pdo, string $email): void
{
    $email = strtolower(trim($email));
    $stmt = $pdo->prepare('SELECT id, nom, email, role FROM utilisateurs WHERE email = ?');
    $stmt->execute([substr($email, 0, 150)]);
    $u = $stmt->fetch();
    // Agency staff deactivated or not yet accepted (Sprint 19): same as an unknown email, no way back in
    if (!$u || ($u['role'] === ROLE_AGENCE && membre_actif($pdo, (int)$u['id']) === null)) {
        $pdo->prepare('INSERT INTO mot_de_passe_jetons (ip) VALUES (?)')->execute([client_ip()]);
        return;
    }
    $n = $pdo->prepare('SELECT COUNT(*) FROM mot_de_passe_jetons WHERE id_utilisateur = ? AND type = \'reinitialisation\' AND jeton_hash IS NOT NULL AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $n->execute([$u['id']]);
    if ((int)$n->fetchColumn() >= JETON_MAX_COMPTE) {
        $pdo->prepare('INSERT INTO mot_de_passe_jetons (ip) VALUES (?)')->execute([client_ip()]);
        return;
    }
    $jeton = creer_jeton_mot_de_passe($pdo, (int)$u['id'], 'reinitialisation', JETON_DUREE_MIN);
    $lien = lien_email('reinitialiser-mot-de-passe.php?jeton=' . $jeton);
    if ($lien === null) return;
    envoyer_email($u['email'], 'Réinitialiser votre mot de passe ' . APP_NAME,
        "Bonjour {$u['nom']},\n\nVous avez demandé à changer votre mot de passe. Ouvrez ce lien (valable " . JETON_DUREE_MIN . " minutes, une seule fois) :\n\n$lien\n\n"
        . "Si vous n'avez rien demandé, ignorez cet email : votre mot de passe actuel reste valable.");
    if (random_int(1, 20) === 1) {   // housekeeping
        $pdo->exec('DELETE FROM mot_de_passe_jetons WHERE created_at < (NOW() - INTERVAL 7 DAY)');
    }
}

/** The account behind a valid (unused, not expired) token of this type, or null. */
function jeton_valide(PDO $pdo, string $jeton, string $type = 'reinitialisation'): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) return null;
    $stmt = $pdo->prepare('SELECT j.id AS id_jeton, u.id, u.nom, u.email FROM mot_de_passe_jetons j JOIN utilisateurs u ON u.id = j.id_utilisateur
                           WHERE j.jeton_hash = ? AND j.type = ? AND j.utilise_at IS NULL AND j.expire_at > NOW()');
    $stmt->execute([hash('sha256', $jeton), $type]);
    return $stmt->fetch() ?: null;
}

/**
 * Set the password from a valid token. Returns an error message or null.
 * With type 'invitation' this also accepts the invitation: the member becomes active.
 */
function reinitialiser_mot_de_passe(PDO $pdo, string $jeton, string $nouveau, string $confirmation, string $type = 'reinitialisation'): ?string
{
    if (strlen($nouveau) < 8 || strlen($nouveau) > 72) return 'Le mot de passe doit contenir entre 8 et 72 caractères.';
    if ($nouveau !== $confirmation) return 'Les deux mots de passe ne correspondent pas.';
    $perime = $type === 'invitation' ? 'Cette invitation n\'est plus valable. Demandez-en une nouvelle au gérant.' : 'Ce lien n\'est plus valable. Demandez-en un nouveau.';
    $pdo->beginTransaction();
    try {
        $u = jeton_valide($pdo, $jeton, $type);
        if (!$u) {
            $pdo->rollBack();
            return $perime;
        }
        // Lock the token row so two submits cannot both use it
        $lock = $pdo->prepare('SELECT id FROM mot_de_passe_jetons WHERE id = ? AND utilise_at IS NULL FOR UPDATE');
        $lock->execute([$u['id_jeton']]);
        if (!$lock->fetch()) {
            $pdo->rollBack();
            return $perime;
        }
        $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($nouveau, PASSWORD_DEFAULT), $u['id']]);
        // Every link of this account stops working, and the login lock for this email is lifted
        invalider_jetons_mot_de_passe($pdo, (int)$u['id']);
        $pdo->prepare('DELETE FROM connexion_tentatives WHERE email = ?')->execute([$u['email']]);
        api_revoquer_jetons($pdo, (int)$u['id']);   // Sprint 13: the app asks to sign in again
        if ($type === 'invitation') {
            $acc = $pdo->prepare('UPDATE agence_membres SET accepte_at = NOW() WHERE id_utilisateur = ? AND actif = 1 AND accepte_at IS NULL');
            $acc->execute([$u['id']]);
            if ($acc->rowCount() !== 1) {
                $pdo->rollBack();
                return $perime;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    if ($type === 'invitation') {
        journaliser($pdo, 'equipe.accepter', membre_actif($pdo, (int)$u['id'])['id_agence'] ?? null, 'membre', (int)$u['id'], $u['nom'], (int)$u['id']);
    } else {
        email_mot_de_passe_change($u['email'], $u['nom']);
    }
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
