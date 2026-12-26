<?php
/**
 * FleetConnect - authentication and access control.
 * Loaded by config/config.php (session already started).
 */

const ROLE_CLIENT = 'client';
const ROLE_AGENCE = 'agence_admin';
const ROLE_SUPER  = 'super_admin';

// Valid bcrypt hash used to equalise response time when an email does not exist
const DUMMY_HASH = '$2y$10$m4NSHWtGQ74N1fovEtJGj.RqKFv0Fc7EnMICoENzcA9jPlP.m2Yzq';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], $roles, true);
}

/** Fingerprint of the stored password hash: kept in the session to notice that the password changed. */
function empreinte_mot_de_passe(string $hash): string
{
    return hash('sha256', $hash);
}

/**
 * Called by config.php on every page. A browser is signed out when the password was changed or reset
 * elsewhere, or when the account was deleted.
 */
function verifier_session(PDO $pdo): void
{
    if (!is_logged_in()) {
        return;
    }
    $stmt = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
    $stmt->execute([current_user()['id']]);
    $hash = $stmt->fetchColumn();
    if ($hash !== false && hash_equals(empreinte_mot_de_passe($hash), (string)(current_user()['empreinte'] ?? ''))) {
        return;
    }
    logout_user();
    session_start();
    flash('warning', 'Votre session a expiré. Reconnectez-vous.');
    redirect('login.php');
}

/** Store the user in session (needs mot_de_passe, the current hash). Regenerates the session id (anti session-fixation). */
function login_user(array $row): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user'] = [
        'id'        => (int)$row['id'],
        'nom'       => $row['nom'],
        'email'     => $row['email'],
        'role'      => $row['role'],
        'id_agence' => $row['id_agence'] !== null ? (int)$row['id_agence'] : null,
        'empreinte' => empreinte_mot_de_passe($row['mot_de_passe']),
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Page reserved for logged-in users. */
function require_login(string $message = 'Veuillez vous connecter pour accéder à cette page.'): void
{
    if (!is_logged_in()) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            remember_return_url($_SERVER['REQUEST_URI'] ?? '');
        }
        flash('warning', $message);
        redirect('login.php');
    }
}

/**
 * Remember where to send the user after login.
 * Only internal paths of this application are accepted (no open redirect).
 */
function remember_return_url(string $url): void
{
    if (is_safe_return_url($url)) {
        $_SESSION['return_url'] = $url;
    }
}

function is_safe_return_url(string $url): bool
{
    $prefix = BASE_URL . '/';
    return $url !== ''
        && str_starts_with($url, $prefix)
        && !str_starts_with($url, '//')
        && !preg_match('/[\r\n\\\\]/', $url)
        && !str_contains($url, '://')
        && strlen($url) <= 500;
}

/** Take (and forget) the remembered URL, or null. */
function pull_return_url(): ?string
{
    $url = $_SESSION['return_url'] ?? null;
    unset($_SESSION['return_url']);
    return ($url !== null && is_safe_return_url($url)) ? $url : null;
}

/** Page reserved for specific roles. */
function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        exit('Accès refusé.');
    }
}

/** Where to send a user right after login. */
function home_for_role(string $role): string
{
    return match ($role) {
        ROLE_CLIENT => 'index.php',
        ROLE_SUPER  => 'plateforme/index.php',
        default     => 'admin/index.php',
    };
}

/* ---------- Login attempt limiting (Sprint 6) ---------- */

const LOGIN_MAX_EMAIL_IP = 5;    // failures per (email, IP) in the window
const LOGIN_MAX_IP       = 20;   // failures per IP, any email, in the window
const LOGIN_FENETRE_MIN  = 15;   // window length, in minutes

function client_ip(): string
{
    // REMOTE_ADDR only: X-Forwarded-For is written by the client and can be faked
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/**
 * Seconds to wait before this email may try again from this IP, or 0 if allowed.
 * The reply is the same whether or not the account exists.
 */
function login_attente(PDO $pdo, string $email): int
{
    $email = substr($email, 0, 150);
    $ip    = client_ip();
    $attente = 0;
    $checks = [
        ['SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(created_at), NOW()) AS age FROM connexion_tentatives
          WHERE email = ? AND ip = ? AND created_at > (NOW() - INTERVAL ' . LOGIN_FENETRE_MIN . ' MINUTE)', [$email, $ip], LOGIN_MAX_EMAIL_IP],
        ['SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(created_at), NOW()) AS age FROM connexion_tentatives
          WHERE ip = ? AND created_at > (NOW() - INTERVAL ' . LOGIN_FENETRE_MIN . ' MINUTE)', [$ip], LOGIN_MAX_IP],
    ];
    foreach ($checks as [$sql, $params, $max]) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch();
        if ((int)$r['n'] >= $max) {
            $attente = max($attente, LOGIN_FENETRE_MIN * 60 - (int)$r['age']);
        }
    }
    return max(0, $attente);
}

function login_echec(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare('INSERT INTO connexion_tentatives (email, ip) VALUES (?, ?)');
    $stmt->execute([substr($email, 0, 150), client_ip()]);
    if (random_int(1, 20) === 1) {   // housekeeping: keep one day of history
        $pdo->exec('DELETE FROM connexion_tentatives WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function login_reussi(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare('DELETE FROM connexion_tentatives WHERE email = ? AND ip = ?');
    $stmt->execute([substr($email, 0, 150), client_ip()]);
}

/* ---------- Sign-up (Sprint 13: shared by register.php and the API) ---------- */

/**
 * Create a client account. Returns ['id' => int|null, 'erreurs' => [field => message]].
 * $in: nom, email, telephone (optional), password, password_confirm.
 */
function inscrire_client(PDO $pdo, array $in): array
{
    $nom   = trim((string)($in['nom'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $tel   = trim((string)($in['telephone'] ?? ''));
    $mdp   = (string)($in['password'] ?? '');
    $conf  = (string)($in['password_confirm'] ?? '');
    $err   = [];

    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) {
        $err['nom'] = 'Le nom doit contenir entre 2 et 120 caractères.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $err['email'] = 'Adresse email invalide.';
    }
    if ($tel !== '' && !preg_match('/^\+?[0-9 ]{8,20}$/', $tel)) {
        $err['telephone'] = 'Numéro de téléphone invalide (chiffres, espaces et + uniquement).';
    }
    if (strlen($mdp) < 8) {
        $err['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (strlen($mdp) > 72) {
        $err['password'] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
    }
    if ($mdp !== $conf) {
        $err['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (!$err) {
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $err['email'] = 'Cette adresse email est déjà utilisée.';
        }
    }
    if ($err) {
        return ['id' => null, 'erreurs' => $err];
    }
    try {
        $pdo->prepare('INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)')
            ->execute([$nom, $email, $tel !== '' ? $tel : null, password_hash($mdp, PASSWORD_DEFAULT), ROLE_CLIENT]);
        return ['id' => (int)$pdo->lastInsertId(), 'erreurs' => []];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {            // unique email race condition
            return ['id' => null, 'erreurs' => ['email' => 'Cette adresse email est déjà utilisée.']];
        }
        error_log('Register error: ' . $e->getMessage());
        return ['id' => null, 'erreurs' => ['general' => 'Une erreur est survenue. Veuillez réessayer.']];
    }
}
