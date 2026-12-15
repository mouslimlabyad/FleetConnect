<?php
/**
 * FleetConnect JSON API v1 - front controller (Sprints 13-14).
 * Documentation: docs/09-api.md
 */
define('FC_API', true);
require_once __DIR__ . '/../../config/config.php';

api_cors();
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Path after /api/v1 (works with or without URL rewriting)
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$prefixe = BASE_URL . '/api/v1';
if (str_starts_with($chemin, $prefixe)) {
    $chemin = substr($chemin, strlen($prefixe));
}
$chemin = '/' . trim(preg_replace('#^/index\.php#', '', $chemin), '/');
$methode = $_SERVER['REQUEST_METHOD'];

/** [method, regex, handler(array $params)] - handlers live in api/v1/routes/*.php */
$routes = [];
function route(string $methode, string $motif, callable $action): void
{
    global $routes;
    $routes[] = [$methode, '#^' . $motif . '$#', $action];
}
require __DIR__ . '/routes/public.php';     // Sprint 13: info, catalogue, agencies
require __DIR__ . '/routes/auth.php';       // Sprint 13: sign-up, sign-in, sign-out, me
foreach (glob(__DIR__ . '/routes/[0-9]*_*.php') ?: [] as $f) {
    require $f;                             // later sprints
}

try {
    $autresMethodes = [];
    foreach ($routes as [$m, $re, $action]) {
        if (preg_match($re, $chemin, $p)) {
            if ($m === $methode) {
                $action(array_filter($p, 'is_string', ARRAY_FILTER_USE_KEY));
            }
            $autresMethodes[] = $m;
        }
    }
    if ($autresMethodes) {
        header('Allow: ' . implode(', ', array_unique($autresMethodes)));
        api_erreur(405, 'methode', 'Méthode non autorisée pour cette adresse.');
    }
    api_erreur(404, 'introuvable', 'Cette adresse de l\'API n\'existe pas.');
} catch (Throwable $e) {
    error_log('API ' . $methode . ' ' . $chemin . ': ' . $e->getMessage());
    api_erreur(500, 'erreur_serveur', 'Une erreur est survenue. Réessayez dans un instant.');
}
