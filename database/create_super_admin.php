<?php
/**
 * Creates an admin account from the command line only.
 * Use through: bash database/create_admin.sh   (or with --sql to print the INSERT for phpMyAdmin)
 * The password comes from the FC_ADMIN_PASSWORD environment variable (never from the command line).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$o        = getopt('', ['nom:', 'email:', 'role:', 'agence::', 'sql']);
$sqlOnly  = isset($o['sql']);
if (!$sqlOnly) {
    require_once __DIR__ . '/../config/db.php';
}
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

if ($sqlOnly) {
    // For a host without SSH: paste this statement in phpMyAdmin (SQL tab). Only the hash is printed, never the password.
    $q = fn(string $v) => "'" . str_replace(["\\", "'"], ["\\\\", "''"], $v) . "'";
    $agenceSql = ($role === 'agence_admin' && $idAgence !== null) ? (string)$idAgence : 'NULL';
    echo "INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES ($agenceSql, " . $q($nom) . ', ' . $q($email) . ', '
       . $q(password_hash($password, PASSWORD_DEFAULT)) . ', ' . $q($role) . ");\n";
    if ($role === 'agence_admin') {
        if ($idAgence === null) $fail('Un admin d\'agence nécessite un id d\'agence.');
        echo "INSERT INTO agence_membres (id_agence, id_utilisateur, role, accepte_at) VALUES ($agenceSql, LAST_INSERT_ID(), 'gerant', NOW());\n";
    }
    exit(0);
}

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

$pdo->beginTransaction();
$s = $pdo->prepare('INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)');
$s->execute([$idAgence, $nom, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
$id = (int)$pdo->lastInsertId();
if ($role === 'agence_admin') {      // Sprint 19: an agency account is a member of the team, here a manager
    $pdo->prepare("INSERT INTO agence_membres (id_agence, id_utilisateur, role, accepte_at) VALUES (?, ?, 'gerant', NOW())")->execute([$idAgence, $id]);
}
$pdo->commit();
echo "OK: compte $role créé pour $email (id $id).\n";
