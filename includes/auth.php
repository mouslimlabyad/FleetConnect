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

/** Store the user in session. Regenerates the session id (anti session-fixation). */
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
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Veuillez vous connecter pour accéder à cette page.');
        redirect('login.php');
    }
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
    return $role === ROLE_CLIENT ? 'index.php' : 'admin/index.php';
}
