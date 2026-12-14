<?php
/**
 * Copy this file to config/db.php and fill in your real values.
 * config/db.php is ignored by Git. Never commit real credentials.
 */
$dbHost = 'localhost';
$dbPort = '3309';            // WampServer MySQL port
$dbName = 'fleetconnect';
$dbUser = 'your_user';
$dbPass = 'your_password';

$dsn = "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Service temporairement indisponible.');
}
