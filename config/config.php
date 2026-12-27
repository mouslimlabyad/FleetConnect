<?php
/**
 * FleetConnect - global configuration, loaded by every page.
 */
const APP_NAME = 'FleetConnect';
const APP_VENDOR = 'FluxCore Labs';

// Server-specific settings (not in Git): copy config/config.local.example.php to config/config.local.php
$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
define('BASE_URL', $local['base_url'] ?? '/fleetconnect');   // folder under C:\wamp64\www ; '' at the root of a domain
define('APP_ENV', $local['env'] ?? 'dev');                    // 'dev' or 'prod'
// Links in emails never use the Host header sent by the browser (it can be faked): fixed address here
define('SITE_URL', rtrim((string)($local['site_url'] ?? (APP_ENV === 'dev' ? 'http://localhost' : '')), '/'));
define('MAIL_CONFIG', ($local['mail'] ?? []) + ['transport' => APP_ENV === 'dev' ? 'fichier' : 'mail', 'from' => 'no-reply@localhost', 'from_nom' => APP_NAME]);
// Browser origins allowed to call the API (Expo web); native apps need nothing
// Privacy page (politique-confidentialite.php): fill before going live
define('CONFIDENTIALITE', ($local['confidentialite'] ?? []) + ['contact' => '', 'cndp' => '', 'date' => '20/12/2026']);
// Push notifications of the mobile app (includes/push.php); off by default in development
define('PUSH_CONFIG', ($local['push'] ?? []) + ['actif' => APP_ENV !== 'dev', 'jeton_acces' => '', 'url' => 'https://exp.host/--/api/v2/push/send']);
define('API_CORS', $local['api_cors'] ?? (APP_ENV === 'dev' ? ['http://localhost:8081', 'http://localhost:19006'] : []));
unset($local);

// Show errors only in development
if (APP_ENV === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

// Safer session cookies
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
ini_set('session.cookie_secure', $https ? '1' : '0');      // cookie sent only over HTTPS when the site uses it
unset($https);
// The JSON API (api/v1) authenticates with a token, never with a session cookie: no session there
if (!defined('FC_API') && session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Casablanca');

// No form or link of the site sends lists (name[]=...): drop them, so a forged address cannot crash a page
$_GET  = array_filter($_GET, 'is_string');
$_POST = array_filter($_POST, 'is_string');

require_once __DIR__ . '/db.php';
$pdo->exec("SET time_zone = '" . date('P') . "'");   // MySQL and PHP agree on "now" and "today", whatever the server's clock
require_once __DIR__ . '/schema_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalogue.php';
require_once __DIR__ . '/../includes/disponibilite.php';
require_once __DIR__ . '/../includes/reservations.php';
require_once __DIR__ . '/../includes/comptoir.php';
require_once __DIR__ . '/../includes/abonnements.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/contrats.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/planning.php';
require_once __DIR__ . '/../includes/profil.php';
require_once __DIR__ . '/../includes/emails.php';
require_once __DIR__ . '/../includes/mot_de_passe.php';
require_once __DIR__ . '/../includes/statistiques.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/push.php';
require_once __DIR__ . '/../includes/equipe.php';
require_once __DIR__ . '/../includes/journal.php';

// Agency staff: the account must still be active and its role is read again on every page (Sprint 19)
if (!defined('FC_API')) {
    verifier_session($pdo);
    verifier_session_staff($pdo);
}
