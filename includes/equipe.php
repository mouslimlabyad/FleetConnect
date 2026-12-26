<?php
/**
 * FleetConnect - Sprint 19: agency team. Roles, rights, invitations, deactivation.
 * The role is read again from the database on every request (verifier_session_staff), never trusted from the session.
 */

const ROLES_AGENCE = ['gerant' => 'Gérant', 'reception' => 'Réception'];

/** Every right of the back-office and the roles that have it. A page or an action names one of these. */
const DROITS = [
    'reservations.gerer'  => ['gerant', 'reception'],
    'reservations.prix'   => ['gerant'],
    'planning.voir'       => ['gerant', 'reception'],
    'planning.bloquer'    => ['gerant', 'reception'],
    'contrats.gerer'      => ['gerant', 'reception'],
    'flotte.voir'         => ['gerant', 'reception'],
    'flotte.modifier'     => ['gerant'],
    'statistiques.voir'   => ['gerant'],
    'page.modifier'       => ['gerant'],
    'abonnement.voir'     => ['gerant'],
    'equipe.gerer'        => ['gerant'],
    'journal.voir'        => ['gerant'],
];

const INVITATION_DUREE_H   = 72;
const INVITATIONS_MAX_HEURE = 20;    // invitation emails per agency per hour

/** The active membership of a user (id_agence, role), or null. */
function membre_actif(PDO $pdo, int $idUtilisateur): ?array
{
    $stmt = $pdo->prepare('SELECT id, id_agence, role FROM agence_membres WHERE id_utilisateur = ? AND actif = 1 AND accepte_at IS NOT NULL');
    $stmt->execute([$idUtilisateur]);
    return $stmt->fetch() ?: null;
}

/**
 * Called by config.php on every page. A staff account that was deactivated is signed out here,
 * and a changed role applies from the next click.
 */
function verifier_session_staff(PDO $pdo): void
{
    if (!has_role(ROLE_AGENCE)) {
        return;
    }
    $m = membre_actif($pdo, (int)current_user()['id']);
    if ($m === null) {
        logout_user();
        session_start();
        flash('warning', 'Votre accès à l\'espace agence n\'est plus actif. Contactez le gérant de votre agence.');
        redirect('login.php');
    }
    $_SESSION['user']['id_agence']   = (int)$m['id_agence'];
    $_SESSION['user']['role_agence'] = $m['role'];
}

/**
 * Does the logged-in user have this right in the back-office?
 * The super admin viewing an agency sees what its manager sees; writing is blocked in require_admin_agence().
 */
function peut(PDO $pdo, string $droit): bool
{
    if (!isset(DROITS[$droit])) {
        throw new InvalidArgumentException("Droit inconnu : $droit");
    }
    if (has_role(ROLE_SUPER)) {
        return vue_agence() !== null;
    }
    static $roles = [];
    $u = current_user();
    if ($u === null || $u['role'] !== ROLE_AGENCE) {
        return false;
    }
    $roles[$u['id']] ??= membre_actif($pdo, (int)$u['id'])['role'] ?? '';
    return in_array($roles[$u['id']], DROITS[$droit], true);
}

/* ---------- "View as this agency" (super admin, read-only) ---------- */

/** The agency the super admin is looking at, or null. */
function vue_agence(): ?int
{
    return has_role(ROLE_SUPER) && !empty($_SESSION['vue_agence']) ? (int)$_SESSION['vue_agence'] : null;
}

/** Start looking at an agency. Refused when the entry cannot be written in the journal. */
function vue_agence_entrer(PDO $pdo, int $idAgence): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM agences WHERE id = ?');
    $stmt->execute([$idAgence]);
    if (!has_role(ROLE_SUPER) || !(int)$stmt->fetchColumn()) {
        return false;
    }
    vue_agence_quitter($pdo);
    if (!journaliser($pdo, 'plateforme.entrer', $idAgence, 'agence', $idAgence)) {
        return false;
    }
    $_SESSION['vue_agence'] = $idAgence;
    return true;
}

function vue_agence_quitter(PDO $pdo): void
{
    $id = vue_agence();
    if ($id !== null) {
        journaliser($pdo, 'plateforme.quitter', $id, 'agence', $id);
    }
    unset($_SESSION['vue_agence']);
}

/* ---------- Team ---------- */

/** Members of an agency: managers first, deactivated last. 'etat' = actif | invite | expire | desactive. */
function membres_agence(PDO $pdo, int $idAgence): array
{
    $stmt = $pdo->prepare("SELECT m.*, u.nom, u.email, i.nom AS invite_par_nom,
                                  (SELECT MAX(j.expire_at) FROM mot_de_passe_jetons j
                                   WHERE j.id_utilisateur = m.id_utilisateur AND j.type = 'invitation' AND j.utilise_at IS NULL AND j.expire_at > NOW()) AS invitation_fin
                           FROM agence_membres m
                           JOIN utilisateurs u ON u.id = m.id_utilisateur
                           LEFT JOIN utilisateurs i ON i.id = m.invite_par
                           WHERE m.id_agence = ? ORDER BY m.actif DESC, m.role, u.nom");
    $stmt->execute([$idAgence]);
    return array_map(function (array $m): array {
        $m['etat'] = !$m['actif'] ? 'desactive' : ($m['accepte_at'] !== null ? 'actif' : ($m['invitation_fin'] !== null ? 'invite' : 'expire'));
        return $m;
    }, $stmt->fetchAll());
}

/** Accounts used (active and invited) and allowed by the offer (null = no limit). */
function limite_equipe(PDO $pdo, int $idAgence): array
{
    $stmt = $pdo->prepare('SELECT p.nom, p.max_membres, (SELECT COUNT(*) FROM agence_membres m WHERE m.id_agence = a.id AND m.actif = 1) AS utilises
                           FROM agences a LEFT JOIN plans p ON p.id = a.id_plan WHERE a.id = ?');
    $stmt->execute([$idAgence]);
    $r = $stmt->fetch() ?: ['nom' => null, 'max_membres' => null, 'utilises' => 0];
    return ['plan' => $r['nom'], 'max' => $r['max_membres'] !== null ? (int)$r['max_membres'] : null, 'utilises' => (int)$r['utilises']];
}

/** Error message when the offer has no account left, or null. Call with the agency row locked. */
function equipe_pleine(PDO $pdo, int $idAgence): ?string
{
    $l = limite_equipe($pdo, $idAgence);
    return $l['max'] !== null && $l['utilises'] >= $l['max']
        ? "Votre offre {$l['plan']} permet {$l['max']} comptes. Désactivez un membre ou passez à l'offre supérieure."
        : null;
}

/** Validate name, email and role of a person to invite. Returns [data, error]. */
function valider_invitation(PDO $pdo, array $in): array
{
    $d = [
        'nom'   => trim((string)($in['nom'] ?? '')),
        'email' => strtolower(trim((string)($in['email'] ?? ''))),
        'role'  => (string)($in['role'] ?? ''),
    ];
    if (mb_strlen($d['nom']) < 2 || mb_strlen($d['nom']) > 120)                       return [$d, 'Nom : 2 à 120 caractères.'];
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) return [$d, 'Adresse email invalide.'];
    if (!isset(ROLES_AGENCE[$d['role']]))                                             return [$d, 'Choisissez un rôle.'];
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ?');
    $stmt->execute([$d['email']]);
    if ((int)$stmt->fetchColumn()) return [$d, 'Un compte existe déjà avec cet email. Utilisez une autre adresse.'];
    return [$d, null];
}

/**
 * Insert the account and the membership of an invited person (inside the caller's transaction).
 * The password is random and unknown to everyone: only the invitation link can set one. Returns the user id.
 */
function creer_membre_invite(PDO $pdo, int $idAgence, array $d, int $invitePar): int
{
    $pdo->prepare('INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)')
        ->execute([$idAgence, $d['nom'], $d['email'], password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), ROLE_AGENCE]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO agence_membres (id_agence, id_utilisateur, role, invite_par) VALUES (?, ?, ?, ?)')
        ->execute([$idAgence, $id, $d['role'], $invitePar]);
    return $id;
}

/** Create a new invitation link (older ones stop working) and email it. Returns true when the email left. */
function envoyer_invitation(PDO $pdo, int $idUtilisateur): bool
{
    $stmt = $pdo->prepare('SELECT u.nom, u.email, m.role, a.nom AS agence_nom FROM agence_membres m
                           JOIN utilisateurs u ON u.id = m.id_utilisateur JOIN agences a ON a.id = m.id_agence
                           WHERE m.id_utilisateur = ? AND m.actif = 1 AND m.accepte_at IS NULL');
    $stmt->execute([$idUtilisateur]);
    $m = $stmt->fetch();
    if (!$m) {
        return false;
    }
    invalider_jetons_mot_de_passe($pdo, $idUtilisateur);
    $jeton = creer_jeton_mot_de_passe($pdo, $idUtilisateur, 'invitation', INVITATION_DUREE_H * 60);
    $lien = lien_email('invitation.php?jeton=' . $jeton);
    return $lien !== null && envoyer_email($m['email'], 'Votre accès à ' . $m['agence_nom'] . ' sur ' . APP_NAME,
        "Bonjour {$m['nom']},\n\nL'agence {$m['agence_nom']} vous invite dans son équipe sur " . APP_NAME . ' (rôle : ' . ROLES_AGENCE[$m['role']] . ").\n\n"
        . 'Ouvrez ce lien pour choisir votre mot de passe (valable ' . INVITATION_DUREE_H . " heures, une seule fois) :\n\n$lien\n\n"
        . "Si vous ne connaissez pas cette agence, ignorez cet email.");
}

/** Too many invitation emails from this agency in the last hour? */
function invitations_limite_atteinte(PDO $pdo, int $idAgence): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM journal WHERE id_agence = ? AND action IN ('equipe.inviter','equipe.renvoyer') AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $stmt->execute([$idAgence]);
    return (int)$stmt->fetchColumn() >= INVITATIONS_MAX_HEURE;
}

/** Run a team change with the agency row locked, so two requests cannot break a limit together. $f returns an error or null. */
function equipe_transaction(PDO $pdo, int $idAgence, callable $f): ?string
{
    $pdo->beginTransaction();
    try {
        $verrou = $pdo->prepare('SELECT id FROM agences WHERE id = ? FOR UPDATE');
        $verrou->execute([$idAgence]);
        $erreur = $verrou->fetch() ? $f() : 'Agence introuvable.';
        $erreur === null ? $pdo->commit() : $pdo->rollBack();
        return $erreur;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            return 'Un compte existe déjà avec cet email. Utilisez une autre adresse.';
        }
        error_log('equipe: ' . $e->getMessage());
        return 'L\'enregistrement a échoué. Réessayez.';
    }
}

/** Invite someone. Returns ['erreur' => string|null, 'email_envoye' => bool]. */
function inviter_membre(PDO $pdo, int $idAgence, array $in, int $idAuteur): array
{
    [$d, $erreur] = valider_invitation($pdo, $in);
    if ($erreur === null && invitations_limite_atteinte($pdo, $idAgence)) {
        $erreur = 'Trop d\'invitations envoyées. Réessayez dans une heure.';
    }
    $id = 0;
    $erreur ??= equipe_transaction($pdo, $idAgence, function () use ($pdo, $idAgence, $d, $idAuteur, &$id): ?string {
        if ($plein = equipe_pleine($pdo, $idAgence)) return $plein;
        $id = creer_membre_invite($pdo, $idAgence, $d, $idAuteur);
        return null;
    });
    if ($erreur !== null) {
        return ['erreur' => $erreur, 'email_envoye' => false];
    }
    journaliser($pdo, 'equipe.inviter', $idAgence, 'membre', $id, $d['nom'] . ', ' . ROLES_AGENCE[$d['role']]);
    return ['erreur' => null, 'email_envoye' => envoyer_invitation($pdo, $id)];
}

/** Is there another manager besides this member? $invites = also count managers who have not accepted yet. */
function autre_gerant(PDO $pdo, int $idAgence, int $idMembre, bool $invites = false): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM agence_membres WHERE id_agence = ? AND id <> ? AND role = 'gerant' AND actif = 1"
                          . ($invites ? '' : ' AND accepte_at IS NOT NULL'));
    $stmt->execute([$idAgence, $idMembre]);
    return (int)$stmt->fetchColumn() > 0;
}

/**
 * Team actions on one member of THIS agency: renvoyer, annuler, role, desactiver, reactiver.
 * Returns [error or null, success message].
 */
function gerer_membre(PDO $pdo, int $idAgence, int $idMembre, string $action, array $in): array
{
    $dernier = 'Une agence garde toujours au moins un gérant. Nommez d\'abord un autre gérant.';
    $m = null;
    $details = null;
    $erreur = equipe_transaction($pdo, $idAgence, function () use ($pdo, $idAgence, $idMembre, $action, $in, $dernier, &$m, &$details): ?string {
        $stmt = $pdo->prepare('SELECT m.*, u.nom FROM agence_membres m JOIN utilisateurs u ON u.id = m.id_utilisateur WHERE m.id = ? AND m.id_agence = ? FOR UPDATE');
        $stmt->execute([$idMembre, $idAgence]);
        $m = $stmt->fetch();
        if (!$m) return 'Membre introuvable.';
        $idUser  = (int)$m['id_utilisateur'];
        $invite  = $m['actif'] && $m['accepte_at'] === null;
        $details = $m['nom'];
        switch ($action) {
            case 'renvoyer':
                if (!$invite) return 'Cette personne n\'a pas d\'invitation en attente.';
                return invitations_limite_atteinte($pdo, $idAgence) ? 'Trop d\'invitations envoyées. Réessayez dans une heure.' : null;
            case 'annuler':
                if (!$invite) return 'Cette personne n\'a pas d\'invitation en attente.';
                if ($m['role'] === 'gerant' && !autre_gerant($pdo, $idAgence, $idMembre, true)) return $dernier;
                // The account was never used: removing it frees the email address
                $pdo->prepare('DELETE FROM utilisateurs WHERE id = ? AND role = ?')->execute([$idUser, ROLE_AGENCE]);
                return null;
            case 'role':
                $role = (string)($in['role'] ?? '');
                if (!isset(ROLES_AGENCE[$role])) return 'Choisissez un rôle.';
                if (!$m['actif']) return 'Réactivez ce membre avant de changer son rôle.';
                if ($role === $m['role']) return 'Ce membre a déjà ce rôle.';
                if ($m['role'] === 'gerant' && !autre_gerant($pdo, $idAgence, $idMembre, $invite)) return $dernier;
                $pdo->prepare('UPDATE agence_membres SET role = ? WHERE id = ? AND id_agence = ?')->execute([$role, $idMembre, $idAgence]);
                $details .= ', de ' . ROLES_AGENCE[$m['role']] . ' à ' . ROLES_AGENCE[$role];
                return null;
            case 'desactiver':
                if (!$m['actif'] || $invite) return 'Ce membre n\'est pas actif.';
                if ($m['role'] === 'gerant' && !autre_gerant($pdo, $idAgence, $idMembre)) return $dernier;
                $pdo->prepare('UPDATE agence_membres SET actif = 0, desactive_at = NOW() WHERE id = ? AND id_agence = ?')->execute([$idMembre, $idAgence]);
                // Open sessions end at the next click (verifier_session_staff); links and app tokens stop now
                api_revoquer_jetons($pdo, $idUser);
                invalider_jetons_mot_de_passe($pdo, $idUser);
                return null;
            case 'reactiver':
                if ($m['actif']) return 'Ce membre est déjà actif.';
                if ($plein = equipe_pleine($pdo, $idAgence)) return $plein;
                $pdo->prepare('UPDATE agence_membres SET actif = 1, desactive_at = NULL WHERE id = ? AND id_agence = ?')->execute([$idMembre, $idAgence]);
                return null;
        }
        return 'Action inconnue.';
    });
    if ($erreur !== null) {
        return [$erreur, ''];
    }
    journaliser($pdo, 'equipe.' . $action, $idAgence, 'membre', (int)$m['id_utilisateur'], $details);
    if ($action === 'renvoyer' && !envoyer_invitation($pdo, (int)$m['id_utilisateur'])) {
        return ['L\'email n\'est pas parti. Vérifiez l\'adresse et réessayez.', ''];
    }
    return [null, [
        'renvoyer'   => 'Nouvelle invitation envoyée. L\'ancien lien ne marche plus.',
        'annuler'    => 'Invitation annulée.',
        'role'       => 'Rôle modifié. Il s\'applique dès le prochain clic de cette personne.',
        'desactiver' => 'Membre désactivé. Il est déconnecté dès son prochain clic.',
        'reactiver'  => 'Membre réactivé. Il peut se reconnecter avec son mot de passe.',
    ][$action]];
}

/** Handle a POST of the team form (includes/partials/equipe.php), then return to $retour. */
function traiter_equipe(PDO $pdo, int $idAgence, string $retour): never
{
    if (($_POST['action'] ?? '') === 'inviter') {
        $r = inviter_membre($pdo, $idAgence, $_POST, (int)current_user()['id']);
        if ($r['erreur'] !== null) {
            flash('danger', $r['erreur']);
        } elseif ($r['email_envoye']) {
            flash('success', 'Invitation envoyée. Le lien est valable ' . INVITATION_DUREE_H . ' heures.');
        } else {
            flash('warning', 'Membre ajouté, mais l\'email n\'est pas parti. Utilisez « Renvoyer l\'invitation ».');
        }
    } else {
        $id = filter_var($_POST['id_membre'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        [$erreur, $ok] = gerer_membre($pdo, $idAgence, (int)$id, (string)($_POST['action'] ?? ''), $_POST);
        flash($erreur ? 'danger' : 'success', $erreur ?? $ok);
    }
    redirect($retour);
}
