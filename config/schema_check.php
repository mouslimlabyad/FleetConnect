<?php
/**
 * FleetConnect - stop with a clear message when the database is older than the code
 * (a migration file in database/migrations/ was not applied yet).
 * Cost: one small query per request; the result is cached in the session once the database is up to date.
 */
(function (PDO $pdo): void {
    $fichiers = glob(__DIR__ . '/../database/migrations/*.sql') ?: [];
    $attendues = array_map(fn($f) => basename($f, '.sql'), $fichiers);
    sort($attendues);
    $derniere = end($attendues) ?: null;
    if ($derniere === null || ((($_SESSION ?? [])['schema_ok'] ?? null) === $derniere)) {
        return;
    }
    try {
        $faites = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $faites = [];                                   // table missing: no migration applied yet
    }
    $manquantes = array_values(array_diff($attendues, $faites));
    if (!$manquantes) {
        if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['schema_ok'] = $derniere;
        return;
    }
    error_log('Database not up to date, missing migrations: ' . implode(', ', $manquantes));
    http_response_code(503);
    if (defined('FC_API')) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['erreur' => ['code' => 'maintenance', 'message' => 'Service en maintenance, réessayez dans quelques minutes.']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Base de données à mettre à jour</title>'
       . '<style>body{font-family:system-ui,sans-serif;background:#1E2227;color:#E9ECEF;display:grid;place-items:center;min-height:100vh;margin:0}'
       . 'main{max-width:620px;padding:2rem}code{background:#2B3038;padding:.15rem .4rem;border-radius:6px;color:#F5C518}</style></head><body><main>'
       . '<h1>Base de données à mettre à jour</h1>';
    if (APP_ENV === 'dev') {
        echo '<p>Le code est plus récent que la base. Migrations manquantes :</p><ul>';
        foreach ($manquantes as $m) {
            echo '<li><code>' . htmlspecialchars($m, ENT_QUOTES, 'UTF-8') . '</code></li>';
        }
        echo '</ul><p>Dans Git Bash, dans le dossier du projet, lancez :</p><p><code>bash database/migrate.sh</code></p><p>puis rechargez la page.</p>';
    } else {
        echo '<p>Le site est en maintenance pendant quelques minutes. Merci de réessayer bientôt.</p>';
    }
    echo '</main></body></html>';
    exit;
})($pdo);
