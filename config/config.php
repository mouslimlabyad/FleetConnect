<?php
/**
 * FleetConnect - global configuration, loaded by every page.
 */
const APP_NAME = 'FleetConnect';
const APP_VENDOR = 'FluxCore Labs';
const BASE_URL = '/fleetconnect';      // folder name under C:\wamp64\www
const APP_ENV = 'dev';                  // 'dev' or 'prod'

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
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Casablanca');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema_check.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalogue.php';
require_once __DIR__ . '/../includes/reservations.php';
require_once __DIR__ . '/../includes/abonnements.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/contrats.php';
require_once __DIR__ . '/../includes/notifications.php';
