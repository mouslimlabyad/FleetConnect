<?php
/** Shared set-up of the Sprint 21 scenarios: an agency, its cars, bookings at any stage. Included by tests/*.php. */
if (PHP_SAPI !== 'cli') exit;
[, $base, $site] = $argv;
require __DIR__ . '/outils.php';
require $site . '/config/config.php';      // the test copy: test database, never the real one

const MDP = 'motdepasse-test';
$un = function (string $sql, array $p = []) use ($pdo): mixed { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); };
$faire = function (string $sql, array $p = []) use ($pdo): int { $pdo->prepare($sql)->execute($p); return (int)$pdo->lastInsertId(); };
$jour = fn(int $n) => date('Y-m-d', strtotime("$n days"));
$nav = function (?string $email = null) use ($base): Navigateur {
    $n = new Navigateur($base);
    if ($email !== null) $n->connexion($email, MDP);
    return $n;
};
$cle = basename($argv[0], '.php');         // own names, so the scripts can run in any order
$hash = password_hash(MDP, PASSWORD_DEFAULT);
$agence = function (string $nom) use ($faire, $hash, $cle): array {
    $slug = slugifier("$cle $nom");
    $id = $faire("INSERT INTO agences (nom, slug, ville, id_plan, statut_abonnement) VALUES (?, ?, 'Agadir', 2, 'actif')", ["Agence $nom", $slug]);
    $g = $faire("INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, 'Gérant', ?, ?, 'agence_admin')", [$id, "$slug@test.ma", $hash]);
    $faire("INSERT INTO agence_membres (id_agence, id_utilisateur, role, accepte_at) VALUES (?, ?, 'gerant', NOW())", [$id, $g]);
    return ['id' => $id, 'slug' => $slug, 'email' => "$slug@test.ma", 'gerant' => $g];
};
$client = fn(string $nom) => $faire("INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) VALUES (?, ?, '0611223344', ?, 'client')", [$nom, slugifier("$cle $nom") . '@test.ma', $hash]);
$numero = 0;
$voiture = function (int $ag, array $plus = []) use ($faire, $cle, &$numero): int {
    $numero++;
    $c = $plus + ['id_agence' => $ag, 'marque' => 'Dacia', 'modele' => "Logan $numero", 'immatriculation' => strtoupper(substr(md5($cle), 0, 6)) . "-$numero", 'prix_jour' => 300, 'caution' => 3000];
    return $faire('INSERT INTO vehicules (' . implode(', ', array_keys($c)) . ') VALUES (' . implode(', ', array_fill(0, count($c), '?')) . ')', array_values($c));
};
/** Booking from day $debut to day $fin (counted from today), or from two dates. */
$resa = function (int $v, int $c, int|string $debut, int|string $fin, string $statut) use ($faire, $un, $jour): int {
    [$d, $f] = [is_int($debut) ? $jour($debut) : $debut, is_int($fin) ? $jour($fin) : $fin];
    $n = nb_jours($d, $f);
    return $faire('INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$v, $un('SELECT id_agence FROM vehicules WHERE id = ?', [$v]), $c, $d, $f, $n, $n * 300, $statut]);
};
$etat = fn(int $r, string $type, int|string $le = 0) => $faire('INSERT INTO etats_des_lieux (id_reservation, type, kilometrage, carburant, created_at) VALUES (?, ?, 1000, 8, ?)',
    [$r, $type, (is_int($le) ? $jour($le) : $le) . ' 10:00:00']);
$statut = fn(int $r) => $un('SELECT statut_reservation FROM reservations WHERE id = ?', [$r]);
$etats = fn(int $r, string $type) => (int)$un('SELECT COUNT(*) FROM etats_des_lieux WHERE id_reservation = ? AND type = ?', [$r, $type]);
/** Open departures of a car: bookings gone and not back. */
$sorties = fn(int $v) => (int)$un("SELECT COUNT(*) FROM reservations r JOIN etats_des_lieux d ON d.id_reservation = r.id AND d.type = 'depart' WHERE r.id_vehicule = ? AND r.statut_reservation = 'validee'", [$v]);
$fiche = ['kilometrage' => 2000, 'carburant' => 8, 'proprete' => 'propre'];
