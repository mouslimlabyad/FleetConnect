<?php
/** Sprint 19: team, roles, invitations, journal, platform area. Started by tests/run.sh. */
if (PHP_SAPI !== 'cli') exit;
[, $base, $site] = $argv;
require __DIR__ . '/outils.php';
require $site . '/config/db.php';          // the test database, never the real one
date_default_timezone_set('Africa/Casablanca');
$pdo->exec("SET time_zone = '" . date('P') . "'");   // same clock as the site

const MDP = 'motdepasse-test';
$un = function (string $sql, array $p = []) use ($pdo): mixed { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); };
$faire = function (string $sql, array $p = []) use ($pdo): int { $pdo->prepare($sql)->execute($p); return (int)$pdo->lastInsertId(); };
$compte = fn(string $nom, string $email, string $role, ?int $agence = null) => $faire(
    'INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)', [$agence, $nom, $email, password_hash(MDP, PASSWORD_DEFAULT), $role]);
$membre = function (string $nom, string $email, string $role, int $agence) use ($compte, $faire): int {
    $id = $compte($nom, $email, 'agence_admin', $agence);
    $faire('INSERT INTO agence_membres (id_agence, id_utilisateur, role, accepte_at) VALUES (?, ?, ?, NOW())', [$agence, $id, $role]);
    return $id;
};
/** Links of the emails sent to this address, oldest first. */
$liens = function (string $email) use ($site): array {
    $out = [];
    foreach (glob("$site/storage/emails/*.txt") as $f) {
        $t = file_get_contents($f);
        if (str_starts_with($t, "A: $email\n") && preg_match('#http://\S+/((?:invitation|reinitialiser-mot-de-passe)\.php\?jeton=[a-f0-9]{64})#', $t, $m)) {
            $out[filemtime($f) . basename($f)] = $m[1];
        }
    }
    return array_values($out);
};
$oublierEmails = function () use ($site): void { array_map('unlink', glob("$site/storage/emails/*.txt")); };
$nav = function (?string $email = null) use ($base): Navigateur {
    $n = new Navigateur($base);
    if ($email !== null) $n->connexion($email, MDP);
    return $n;
};
$idMembre = fn(string $email) => (int)$un('SELECT m.id FROM agence_membres m JOIN utilisateurs u ON u.id = m.id_utilisateur WHERE u.email = ?', [$email]);

// ---- Data: agency A (Pro), agency B (Starter), one client, one super admin
$a = $faire("INSERT INTO agences (nom, slug, ville, id_plan, statut_abonnement) VALUES ('Agence A', 'a', 'Rabat', 2, 'actif')");
$b = $faire("INSERT INTO agences (nom, slug, ville, id_plan, statut_abonnement) VALUES ('Agence B', 'b', 'Fès', 1, 'actif')");
$voiture = fn(int $ag, string $imm) => $faire("INSERT INTO vehicules (id_agence, marque, modele, immatriculation, prix_jour, caution) VALUES (?, 'Dacia', 'Logan', ?, 250, 3000)", [$ag, $imm]);
$va = $voiture($a, '11111-A-1');
$vb = $voiture($b, '22222-B-1');
$client = $compte('Client Test', 'client@test.ma', 'client');
$gerantA = $membre('Gérant A', 'gerant@test.ma', 'gerant', $a);
$recepA  = $membre('Réception A', 'reception@test.ma', 'reception', $a);
$membre('Gérant B', 'gerantb@test.ma', 'gerant', $b);
$compte('Super', 'super@test.ma', 'super_admin');
$jour = fn(int $n) => date('Y-m-d', strtotime("$n days"));
$resa = fn(int $ag, int $v, string $statut) => $faire('INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation)
    VALUES (?, ?, ?, ?, ?, 3, 750, ?)', [$v, $ag, $client, $jour(0), $jour(2), $statut]);
$ra = $resa($a, $va, 'en_attente');
$rb = $resa($b, $vb, 'validee');

titre('Migration : les anciens comptes deviennent gérants');
verifier('ancien compte gérant et actif', $un("SELECT CONCAT(m.role, m.actif, m.accepte_at IS NOT NULL) FROM agence_membres m JOIN utilisateurs u ON u.id = m.id_utilisateur WHERE u.email = 'ancien@test.ma'") === 'gerant11');
verifier('limites 2 / 5 / sans limite', $un('SELECT GROUP_CONCAT(COALESCE(max_membres, 0) ORDER BY id) FROM plans') === '2,5,0');

titre('Accès : chaque page pour chaque rôle');
$g = $nav('gerant@test.ma');
$r = $nav('reception@test.ma');
$s = $nav('super@test.ma');
$c = $nav('client@test.ma');
$v = $nav();
$gerantSeul = ["admin/vehicule.php", "admin/vehicule.php?id=$va", 'admin/statistiques.php', 'admin/statistiques.php?export=csv', 'admin/abonnement.php', 'admin/page-agence.php', 'admin/equipe.php', 'admin/journal.php'];
$tous = ['admin/index.php', 'admin/reservations.php', "admin/reservation.php?id=$ra", 'admin/planning.php', 'admin/vehicules.php', 'notifications.php', 'profil.php'];
$plateforme = ['plateforme/index.php', 'plateforme/journal.php', "plateforme/equipe.php?id=$a", 'plateforme/agence-nouvelle.php'];
foreach ($gerantSeul as $p) {
    verifier("gérant ouvre $p", $g->get($p)->code === 200, (string)$g->code);
    verifier("réception refusée sur $p", $r->get($p)->code === 403, (string)$r->code);
}
foreach ($tous as $p) {
    verifier("gérant ouvre $p", $g->get($p)->code === 200, (string)$g->code);
    verifier("réception ouvre $p", $r->get($p)->code === 200, (string)$r->code);
}
foreach (array_merge($gerantSeul, $tous) as $p) {
    if (!str_starts_with($p, 'admin/')) continue;
    verifier("client refusé sur $p", $c->get($p)->code === 403, (string)$c->code);
    verifier("visiteur renvoyé à la connexion sur $p", $v->get($p)->vers === 'login.php', $v->vers);
    verifier("super admin sans consultation renvoyé sur $p", $s->get($p)->vers === 'plateforme/index.php', $s->vers);
}
foreach ($plateforme as $p) {
    verifier("super admin ouvre $p", $s->get($p)->code === 200, (string)$s->code);
    foreach (['gérant' => $g, 'réception' => $r, 'client' => $c] as $qui => $n) verifier("$qui refusé sur $p", $n->get($p)->code === 403, (string)$n->code);
}
foreach (glob("$site/admin/*.php") as $f) {   // a new page without a named right fails here
    verifier(basename($f) . ' déclare son droit', (bool)preg_match("/require_admin_agence\(\\\$pdo, /", file_get_contents($f)));
}

titre('Réception : ce qui est caché et ce qui est refusé');
verifier('pas de chiffre d\'affaires', !$r->get('admin/index.php')->contient('Chiffre d\'affaires'));
verifier('pas de lien Équipe', !$r->contient('admin/equipe.php'));
verifier('le gérant voit le chiffre d\'affaires', $g->get('admin/index.php')->contient('Chiffre d\'affaires'));
verifier('flotte sans bouton Modifier', $r->get('admin/vehicules.php')->contient('Logan') && !$r->contient('Modifier') && !$r->contient('Retirer'));
$r->post('admin/vehicules.php', ['id' => $va, 'action' => 'maintenance'], 'profil.php');
verifier('mise en maintenance refusée', $r->code === 403 && $un('SELECT statut FROM vehicules WHERE id = ?', [$va]) === 'actif');
$r->post('admin/vehicule.php?id=' . $va, ['prix_jour' => 1], 'profil.php');
verifier('changement de prix refusé', $r->code === 403 && (float)$un('SELECT prix_jour FROM vehicules WHERE id = ?', [$va]) === 250.0);
$r->post('admin/equipe.php', ['action' => 'role', 'id_membre' => $idMembre('reception@test.ma'), 'role' => 'gerant'], 'profil.php');
verifier('ne peut pas se nommer gérant', $r->code === 403 && $un('SELECT role FROM agence_membres WHERE id_utilisateur = ?', [$recepA]) === 'reception');
$r->post('admin/reservations.php', ['id' => $ra, 'action' => 'accepter']);
verifier('peut confirmer une demande', $un('SELECT statut_reservation FROM reservations WHERE id = ?', [$ra]) === 'validee');

titre('Séparation entre agences');
$g->post('admin/reservations.php', ['id' => $rb, 'action' => 'terminer']);
verifier('A ne change pas une réservation de B', $un('SELECT statut_reservation FROM reservations WHERE id = ?', [$rb]) === 'validee');
$g->post('admin/equipe.php', ['action' => 'desactiver', 'id_membre' => $idMembre('gerantb@test.ma')]);
verifier('A ne désactive pas un membre de B', (int)$un('SELECT actif FROM agence_membres WHERE id = ?', [$idMembre('gerantb@test.ma')]) === 1);
verifier('A ne voit pas l\'équipe de B', !$g->get('admin/equipe.php')->contient('gerantb@test.ma'));
$nb = $nav('gerantb@test.ma');
verifier('B ne voit pas le journal de A', !$nb->get('admin/journal.php')->contient('Réception A'));

titre('Invitations');
$inviter = fn(Navigateur $n, string $email, string $role = 'reception') => $n->post('admin/equipe.php', ['action' => 'inviter', 'nom' => 'Nouvelle Personne', 'email' => $email, 'role' => $role]);
$oublierEmails();
verifier('CSRF obligatoire', $g->postSansJeton('admin/equipe.php', ['action' => 'inviter', 'nom' => 'X Y', 'email' => 'csrf@test.ma', 'role' => 'gerant'])->code === 403);
$inviter($g, 'nouveau@test.ma');
$l1 = $liens('nouveau@test.ma');
verifier('un email avec un lien', count($l1) === 1);
$fin = (int)$un("SELECT TIMESTAMPDIFF(MINUTE, NOW(), j.expire_at) FROM mot_de_passe_jetons j JOIN utilisateurs u ON u.id = j.id_utilisateur WHERE u.email = 'nouveau@test.ma'");
verifier('lien valable 72 heures', $fin >= 72 * 60 - 2 && $fin <= 72 * 60, (string)$fin);
verifier('jeton haché en base', (int)$un('SELECT COUNT(*) FROM mot_de_passe_jetons WHERE jeton_hash = ?', [substr($l1[0] ?? '', -64)]) === 0);
$inviter($g, 'client@test.ma');
verifier('email déjà utilisé refusé', $g->get('admin/equipe.php')->contient('Un compte existe déjà avec cet email'));
$v->post('mot-de-passe-oublie.php', ['email' => 'nouveau@test.ma']);
verifier('mot de passe oublié sans effet avant acceptation', count($liens('nouveau@test.ma')) === 1);
$jeton = substr($l1[0], -64);
verifier('le lien d\'invitation ne marche pas comme réinitialisation', $v->get("reinitialiser-mot-de-passe.php?jeton=$jeton")->contient('plus valable'));
sleep(1);
$g->post('admin/equipe.php', ['action' => 'renvoyer', 'id_membre' => $idMembre('nouveau@test.ma')]);
$l2 = $liens('nouveau@test.ma');
verifier('renvoi : nouveau lien', count($l2) === 2);
verifier('ancien lien refusé', $v->get($l1[0])->contient('plus valable'));
verifier('nouveau lien accepté', $v->get(end($l2))->contient('nouveau@test.ma'));
$v->post(end($l2), ['jeton' => substr(end($l2), -64), 'nouveau' => MDP, 'confirmation' => 'autre-chose']);
verifier('confirmation différente refusée', $v->contient('ne correspondent pas'));
$v->post(end($l2), ['jeton' => substr(end($l2), -64), 'nouveau' => MDP, 'confirmation' => MDP]);
verifier('compte activé', $v->vers === 'login.php', $v->vers);
verifier('lien à usage unique', $v->get(end($l2))->contient('plus valable'));
$n = $nav('nouveau@test.ma');
verifier('la personne entre dans la bonne agence', $n->vers === 'admin/index.php' && $n->get('admin/index.php')->contient('Agence A'));
$inviter($g, 'expire@test.ma');
$faire("UPDATE mot_de_passe_jetons j JOIN utilisateurs u ON u.id = j.id_utilisateur SET j.expire_at = NOW() - INTERVAL 1 MINUTE WHERE u.email = 'expire@test.ma'");
verifier('lien expiré refusé', $v->get($liens('expire@test.ma')[0])->contient('plus valable'));
verifier('« Invitation expirée » affiché', $g->get('admin/equipe.php')->contient('Invitation expirée'));
$g->post('admin/equipe.php', ['action' => 'annuler', 'id_membre' => $idMembre('expire@test.ma')]);
verifier('annuler libère l\'email', (int)$un("SELECT COUNT(*) FROM utilisateurs WHERE email = 'expire@test.ma'") === 0);

titre('Nombre de comptes par offre');
$inviter($nb, 'b2@test.ma');
$inviter($nb, 'b3@test.ma');
verifier('Starter : 2 comptes, pas 3', (int)$un('SELECT COUNT(*) FROM agence_membres WHERE id_agence = ?', [$b]) === 2);
verifier('Starter : message clair', $nb->get('admin/equipe.php')->contient('tous utilisés'));

titre('Dernier gérant');
$mg = $idMembre('gerant@test.ma');
foreach (['desactiver' => [], 'role' => ['role' => 'reception']] as $act => $plus) {
    $g->post('admin/equipe.php', ['action' => $act, 'id_membre' => $mg] + $plus);
    verifier("$act refusé pour le dernier gérant", $un('SELECT CONCAT(role, actif) FROM agence_membres WHERE id = ?', [$mg]) === 'gerant1');
}
$inviter($nb, 'x@test.ma');
$faire("UPDATE agence_membres SET role = 'gerant' WHERE id = ?", [$idMembre('b2@test.ma')]);
$nb->post('admin/equipe.php', ['action' => 'desactiver', 'id_membre' => $idMembre('gerantb@test.ma')]);
verifier('un gérant seulement invité ne compte pas', (int)$un('SELECT actif FROM agence_membres WHERE id = ?', [$idMembre('gerantb@test.ma')]) === 1);

titre('Changement de rôle et désactivation');
$g->post('admin/equipe.php', ['action' => 'role', 'id_membre' => $idMembre('nouveau@test.ma'), 'role' => 'gerant']);
verifier('rôle appliqué au clic suivant', $n->get('admin/equipe.php')->code === 200);
$oublierEmails();
$g->post('admin/equipe.php', ['action' => 'desactiver', 'id_membre' => $idMembre('nouveau@test.ma')]);
verifier('session coupée au clic suivant', $n->get('admin/index.php')->vers === 'login.php', $n->vers);
verifier('compte gardé, pas supprimé', (int)$un("SELECT COUNT(*) FROM utilisateurs WHERE email = 'nouveau@test.ma'") === 1);
$n->connexion('nouveau@test.ma', MDP);
verifier('connexion refusée', $n->code === 200 && $n->contient('plus actif'));
$v->post('mot-de-passe-oublie.php', ['email' => 'nouveau@test.ma']);
verifier('mot de passe oublié ne rend pas l\'accès', $liens('nouveau@test.ma') === []);
$g->post('admin/equipe.php', ['action' => 'reactiver', 'id_membre' => $idMembre('nouveau@test.ma')]);
verifier('réactivé : reconnexion possible', $nav('nouveau@test.ma')->vers === 'admin/index.php');

titre('Mot de passe oublié : les comptes actifs gardent la fonction');
$v->post('mot-de-passe-oublie.php', ['email' => 'reception@test.ma']);
$lr = $liens('reception@test.ma');
verifier('la réception reçoit un lien', count($lr) === 1);
verifier('un lien de réinitialisation n\'ouvre pas une invitation', $v->get('invitation.php?jeton=' . substr($lr[0] ?? '', -64))->contient('plus valable'));
$v->post($lr[0], ['jeton' => substr($lr[0], -64), 'nouveau' => MDP, 'confirmation' => MDP]);
verifier('mot de passe changé', $v->vers === 'login.php');
verifier('la session déjà ouverte est fermée', $r->get('admin/index.php')->vers === 'login.php', $r->vers);
$r->connexion('reception@test.ma', MDP);

titre('Notifications');
$faire('DELETE FROM notifications');
$c->post("reserver.php?id=$va&debut={$jour(20)}&fin={$jour(21)}", ['id' => $va, 'debut' => $jour(20), 'fin' => $jour(21)]);
$notifies = $un('SELECT COUNT(DISTINCT n.id_utilisateur) FROM notifications n JOIN agence_membres m ON m.id_utilisateur = n.id_utilisateur WHERE m.id_agence = ?', [$a]);
verifier('gérants et réception prévenus', (int)$notifies === 3, (string)$notifies);

titre('Journal');
$r->post("admin/reservation.php?id=$ra", ['section' => 'conducteur', 'conducteur_nom' => 'Secret Nom', 'conducteur_piece' => 'BK998877', 'conducteur_permis' => 'PERMIS5544']);
$r->post("admin/reservation.php?id=$ra", ['section' => 'caution', 'action' => 'encaisser', 'montant' => '3000']);
$g->post("admin/vehicule.php?id=$va", ['marque' => 'Dacia', 'modele' => 'Logan', 'immatriculation' => '11111-A-1', 'carburant' => 'diesel', 'boite_vitesse' => 'manuelle',
    'nb_places' => 5, 'prix_jour' => '300', 'caution' => '3000', 'statut' => 'actif']);
verifier('prix : ancienne et nouvelle valeur', (bool)$un("SELECT COUNT(*) FROM journal WHERE action = 'flotte.modifier' AND id_utilisateur = ? AND details LIKE '%de 250%à 300%'", [$gerantA]));
verifier('auteur de la confirmation', (int)$un("SELECT id_utilisateur FROM journal WHERE action = 'reservation.accepter' AND objet_id = ?", [$ra]) === $recepA);
verifier('caution notée', (int)$un("SELECT COUNT(*) FROM journal WHERE action = 'caution.encaisser' AND objet_id = ?", [$ra]) === 1);
verifier('conducteur noté', (int)$un("SELECT COUNT(*) FROM journal WHERE action = 'contrat.conducteur'") === 1);
verifier('ni CIN, ni permis, ni nom du conducteur', (int)$un("SELECT COUNT(*) FROM journal WHERE CONCAT_WS(' ', details) REGEXP 'BK998877|PERMIS5544|Secret'") === 0);
verifier('le gérant lit le journal', $g->get('admin/journal.php')->contient('Caution encaissée'));
verifier('filtre par membre', !$g->get("admin/journal.php?membre=$gerantA")->contient('Caution encaissée'));
verifier('toutes les actions ont un libellé', !preg_match('/<td>[a-z]+\.[a-z]+<\/td>/', $s->get('plateforme/journal.php')->corps));

titre('Voir comme cette agence');
$s->post('plateforme/voir-agence.php', ['action' => 'entrer', 'agence' => $a], 'plateforme/index.php');
verifier('entrée notée', $s->vers === 'admin/index.php' && (int)$un("SELECT COUNT(*) FROM journal WHERE action = 'plateforme.entrer' AND id_agence = ?", [$a]) === 1);
verifier('bandeau visible', $s->get('admin/reservations.php')->contient('Vous consultez Agence A en lecture seule'));
foreach (['admin/vehicules.php' => ['id' => $va, 'action' => 'maintenance'], 'admin/reservations.php' => ['id' => $ra, 'action' => 'terminer'],
          'admin/equipe.php' => ['action' => 'desactiver', 'id_membre' => $idMembre('reception@test.ma')], 'admin/page-agence.php' => ['description' => 'piratage']] as $p => $champs) {
    $s->post($p, $champs);
    verifier("écriture bloquée sur $p", $s->vers === 'admin/index.php', $s->code . ' ' . $s->vers);
}
verifier('rien n\'a changé', $un('SELECT CONCAT(v.statut, r.statut_reservation, m.actif, COALESCE(a.description, "")) FROM vehicules v, reservations r, agence_membres m, agences a
    WHERE v.id = ? AND r.id = ? AND m.id = ? AND a.id = ?', [$va, $ra, $idMembre('reception@test.ma'), $a]) === 'actifvalidee1');
verifier('plateforme fermée pendant la consultation', $s->get('plateforme/index.php')->vers === 'admin/index.php');
$s->post('plateforme/voir-agence.php', ['action' => 'quitter'], 'admin/index.php');
verifier('sortie notée', $s->vers === 'plateforme/index.php' && (int)$un("SELECT COUNT(*) FROM journal WHERE action = 'plateforme.quitter' AND id_agence = ?", [$a]) === 1);
verifier('l\'agence voit la consultation', $g->get('admin/journal.php')->contient('Consultation de l\'agence'));
$g->post('plateforme/voir-agence.php', ['action' => 'entrer', 'agence' => $b], 'profil.php');
verifier('un gérant ne peut pas consulter une autre agence', $g->code === 403);

titre('Créer une agence');
$oublierEmails();
$s->post('plateforme/agence-nouvelle.php', ['nom' => 'Agence C', 'ville' => 'Agadir', 'id_plan' => 1, 'jours_essai' => 30, 'gerant_nom' => 'Gérant C', 'gerant_email' => 'gerantc@test.ma']);
$idC = (int)$un("SELECT id FROM agences WHERE nom = 'Agence C'");
verifier('agence créée, page équipe ouverte', $idC > 0 && $s->vers === "plateforme/equipe.php?id=$idC", $s->vers);
$lc = $liens('gerantc@test.ma');
verifier('gérant invité par email', count($lc) === 1);
$s->post("plateforme/equipe.php?id=$idC", ['action' => 'annuler', 'id_membre' => $idMembre('gerantc@test.ma')]);
verifier('seule invitation de gérant non annulable', $idMembre('gerantc@test.ma') > 0);
$v->post($lc[0], ['jeton' => substr($lc[0], -64), 'nouveau' => MDP, 'confirmation' => MDP]);
verifier('le gérant C gère son équipe', $nav('gerantc@test.ma')->get('admin/equipe.php')->code === 200);

titre('Abonnement expiré');
$faire("UPDATE agences SET statut_abonnement = 'expire' WHERE id = ?", [$a]);
$r->post('admin/reservations.php', ['id' => $ra, 'action' => 'terminer']);
verifier('réception renvoyée au tableau de bord', $r->vers === 'admin/index.php', $r->vers);
$g->post('admin/reservations.php', ['id' => $ra, 'action' => 'terminer']);
verifier('gérant renvoyé à l\'abonnement', $g->vers === 'admin/abonnement.php', $g->vers);
$inviter($g, 'tard@test.ma');
verifier('invitation bloquée', $idMembre('tard@test.ma') === 0);
$g->post('admin/equipe.php', ['action' => 'desactiver', 'id_membre' => $idMembre('reception@test.ma')]);
verifier('désactivation encore possible', (int)$un('SELECT actif FROM agence_membres WHERE id = ?', [$idMembre('reception@test.ma')]) === 0);

bilan();
