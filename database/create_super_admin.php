<?php
/**
 * Creates an admin account from the command line only.
 * Use through: bash database/create_admin.sh
 * The password comes from the FC_ADMIN_PASSWORD environment variable (never from the command line).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/db.php';

$o        = getopt('', ['nom:', 'email:', 'role:', 'agence::']);
$nom      = trim($o['nom'] ?? '');
$email    = strtolower(trim($o['email'] ?? ''));
$role     = $o['role'] ?? 'super_admin';
$idAgence = (isset($o['agence']) && $o['agence'] !== '') ? (int)$o['agence'] : null;
$password = getenv('FC_ADMIN_PASSWORD') ?: '';

$fail = function (string $m): never { fwrite(STDERR, "ERROR: $m\n"); exit(1); };

if (mb_strlen($nom) < 2)                                   $fail('Nom invalide.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL))            $fail('Email invalide.');
if (!in_array($role, ['super_admin', 'agence_admin'], true)) $fail('Rôle invalide.');
if (strlen($password) < 8 || strlen($password) > 72)       $fail('Le mot de passe doit faire entre 8 et 72 caractères.');

if ($role === 'agence_admin') {
    if ($idAgence === null) $fail('Un admin d\'agence nécessite un id d\'agence.');
    $s = $pdo->prepare('SELECT id FROM agences WHERE id = ?');
    $s->execute([$idAgence]);
    if (!$s->fetch()) $fail("L'agence $idAgence n'existe pas.");
} else {
    $idAgence = null;
}

$s = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ?');
$s->execute([$email]);
if ($s->fetch()) $fail('Cet email existe déjà.');

$s = $pdo->prepare('INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)');
$s->execute([$idAgence, $nom, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
echo "OK: compte $role créé pour $email (id " . $pdo->lastInsertId() . ").\n";
