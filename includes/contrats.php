<?php
/**
 * FleetConnect - Sprint 5: contract, check-in/check-out reports with photos, deposit tracking, vehicle documents.
 * Every function takes the agency id from the session (require_admin_agence) and checks it in SQL.
 */

const ETAT_PHOTOS_MAX   = 8;
const ETAT_DOSSIER      = 'uploads/etats';
const DOCUMENTS_ALERTE_JOURS = 30;
const CAUTION_MAX       = 1000000;     // MAD

const CAUTION_STATUTS = [
    'non_versee' => 'Non versée',
    'encaissee'  => 'Encaissée',
    'restituee'  => 'Restituée',
    'retenue'    => 'Retenue en partie',
];
const PROPRETE = ['propre' => 'Propre', 'correct' => 'Correct', 'sale' => 'Sale'];

/** Contract number shown on documents: FC-2026-00012 */
function contrat_numero(array $r): string
{
    return 'FC-' . date('Y', strtotime($r['created_at'])) . '-' . str_pad((string)$r['id'], 5, '0', STR_PAD_LEFT);
}

/** Fuel level in eighths, as text: 8 -> "Plein", 4 -> "4/8". */
function carburant_libelle(int $huitiemes): string
{
    return match (true) {
        $huitiemes >= 8 => 'Plein',
        $huitiemes <= 0 => 'Réserve',
        default         => $huitiemes . '/8',
    };
}

/** One reservation of this agency with vehicle, client and agency details, or null. */
function reservation_agence(PDO $pdo, int $idAgence, int $idResa): ?array
{
    $stmt = $pdo->prepare(
        "SELECT r.*, v.marque, v.modele, v.immatriculation, v.carburant AS v_carburant, v.boite_vitesse, v.caution AS v_caution,
                v.kilometrage AS v_kilometrage, v.prix_jour,
                COALESCE(u.nom, r.client_nom) AS client_nom, u.email AS client_email, COALESCE(u.telephone, r.client_tel) AS client_tel,
                a.nom AS agence_nom, a.adresse AS agence_adresse, a.ville AS agence_ville, a.telephone AS agence_tel, a.email AS agence_email
         FROM reservations r
         JOIN vehicules v    ON v.id = r.id_vehicule
         LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur
         JOIN agences a      ON a.id = r.id_agence
         WHERE r.id = ? AND r.id_agence = ?"
    );
    $stmt->execute([$idResa, $idAgence]);
    return $stmt->fetch() ?: null;
}

/** ['depart' => report|null, 'retour' => report|null], each with its 'photos'. */
function etats_reservation(PDO $pdo, int $idResa): array
{
    $out = ['depart' => null, 'retour' => null];
    $stmt = $pdo->prepare('SELECT e.*, u.nom AS auteur FROM etats_des_lieux e LEFT JOIN utilisateurs u ON u.id = e.id_auteur WHERE e.id_reservation = ?');
    $stmt->execute([$idResa]);
    foreach ($stmt->fetchAll() as $e) {
        $p = $pdo->prepare('SELECT chemin, created_at FROM etats_photos WHERE id_etat = ? ORDER BY id');
        $p->execute([$e['id']]);
        $e['photos'] = $p->fetchAll();
        $out[$e['type']] = $e;
    }
    return $out;
}

/** Turn a multiple file input ($_FILES['photos']) into a list of single files. */
function fichiers_multiples(?array $f): array
{
    if (!$f || !is_array($f['name'] ?? null)) {
        return [];
    }
    $liste = [];
    foreach ($f['name'] as $i => $nom) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $liste[] = ['name' => $nom, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $liste;
}

/**
 * May this car leave now for this booking? Throws the reason why not, for the agency.
 * Called before storing the photos, then again with the car locked. Never before the planned day: see avancer_depart().
 */
function controler_depart(PDO $pdo, array $v, array $r): void
{
    $today = date('Y-m-d');
    if ($r['statut_reservation'] !== 'validee') {
        throw new ConflitException('L\'état des lieux de départ se fait sur une réservation confirmée.');
    }
    refuser_si_immobilisee($v);
    if ($r['date_debut'] > $today) {
        throw new ConflitException('Le départ est prévu pour le ' . date_fr($r['date_debut']) . '. Pour remettre la voiture aujourd\'hui, avancez d\'abord le départ.');
    }
    refuser_si_occupee($pdo, (int)$v['id'], $today, max($r['date_fin'], $today), (int)$r['id']);
}

/**
 * Record the check-in (depart) or check-out (retour) report.
 * Rules: depart only on a confirmed booking whose car is really there (controler_depart()); retour only after depart,
 * even for a car in maintenance or archived; mileage cannot go backwards.
 * Saving the retour marks the trip as returned (terminee) and updates the vehicle mileage.
 *
 * @return ConflitException|string|null what is wrong, for the user, or null when saved
 */
function enregistrer_etat(PDO $pdo, int $idAgence, int $idAuteur, array $r, string $type, array $in, array $photos, string $racine): ConflitException|string|null
{
    if (!in_array($type, ['depart', 'retour'], true)) {
        return 'Type d\'état des lieux inconnu.';
    }
    $etats = etats_reservation($pdo, (int)$r['id']);
    if ($etats[$type] !== null) {
        return 'Cet état des lieux est déjà enregistré.';
    }
    if ($type === 'retour' && ($etats['depart'] === null || !in_array($r['statut_reservation'], ['validee', 'terminee'], true))) {
        return 'Faites d\'abord l\'état des lieux de départ.';
    }
    if ($type === 'depart') {
        try {
            controler_depart($pdo, vehicule_agence($pdo, $idAgence, (int)$r['id_vehicule']), $r);
        } catch (ConflitException $e) {
            return $e;
        }
    }

    $km = filter_var($in['kilometrage'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2000000]]);
    $carb = filter_var($in['carburant'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 8]]);
    $proprete = (string)($in['proprete'] ?? '');
    $remarques = mb_substr(trim((string)($in['remarques'] ?? '')), 0, 2000);
    if ($km === false || $km === null) return 'Indiquez le kilométrage au compteur.';
    if ($carb === false || $carb === null) return 'Indiquez le niveau de carburant.';
    if (!isset(PROPRETE[$proprete])) return 'Indiquez la propreté.';
    $min = $type === 'retour' ? (int)$etats['depart']['kilometrage'] : (int)($r['v_kilometrage'] ?? 0);
    if ($km < $min) {
        return "Le kilométrage ne peut pas être inférieur à " . number_format($min, 0, ',', "\u{202F}") . ' km.';
    }
    if (count($photos) > ETAT_PHOTOS_MAX) {
        return 'Maximum ' . ETAT_PHOTOS_MAX . ' photos par état des lieux.';
    }

    // Store the photos first; remove them again if anything fails afterwards
    $chemins = [];
    foreach ($photos as $f) {
        [$chemin, $err] = enregistrer_photo($f, $racine, ETAT_DOSSIER);
        if ($err) {
            foreach ($chemins as $c) supprimer_photo($c, $racine);
            return 'Photo « ' . mb_substr((string)$f['name'], 0, 60) . ' » : ' . $err;
        }
        $chemins[] = $chemin;
    }

    try {
        avec_reservation_verrouillee($pdo, $idAgence, (int)$r['id'], function (array $v, array $r) use ($pdo, $idAgence, $idAuteur, $type, $km, $carb, $proprete, $remarques, $chemins): void {
            if ($type === 'depart') {
                controler_depart($pdo, $v, $r);
                if ($km < (int)$v['kilometrage']) {
                    throw new ConflitException('Le kilométrage de cette voiture vient de changer. Vérifiez le compteur et réessayez.');
                }
            } elseif (!in_array($r['statut_reservation'], ['validee', 'terminee'], true)) {
                throw new ConflitException('Cette réservation n\'est plus en cours.');
            }
            $pdo->prepare('INSERT INTO etats_des_lieux (id_reservation, type, kilometrage, carburant, proprete, remarques, id_auteur) VALUES (?,?,?,?,?,?,?)')
                ->execute([(int)$r['id'], $type, $km, $carb, $proprete, $remarques !== '' ? $remarques : null, $idAuteur]);
            $idEtat = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO etats_photos (id_etat, chemin) VALUES (?, ?)');
            foreach ($chemins as $c) {
                $ins->execute([$idEtat, $c]);
            }
            $pdo->prepare('UPDATE vehicules SET kilometrage = GREATEST(COALESCE(kilometrage, 0), ?) WHERE id = ? AND id_agence = ?')
                ->execute([$km, (int)$v['id'], $idAgence]);
            if ($type === 'retour') {
                // Already marked as returned: the first date recorded is kept
                $pdo->prepare("UPDATE reservations SET statut_reservation = 'terminee', rendue_at = COALESCE(rendue_at, ?) WHERE id = ?")
                    ->execute([date('Y-m-d H:i:s'), (int)$r['id']]);
            }
        });
    } catch (Throwable $e) {
        foreach ($chemins as $c) supprimer_photo($c, $racine);
        if ($e instanceof ConflitException) {
            return $e;
        }
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            return 'Cet état des lieux est déjà enregistré.';
        }
        error_log('Check report error: ' . $e->getMessage());
        return 'L\'enregistrement a échoué. Réessayez.';
    }
    journaliser($pdo, 'etat.' . $type, $idAgence, 'reservation', (int)$r['id'], null, $idAuteur);
    return null;
}

/** New dates and price if this booking starts today: the added days at the car's daily price, on top of the agreed total. */
function depart_avance(array $r, string|float $prixJour): array
{
    $today = date('Y-m-d');
    $jours = nb_jours($today, $r['date_fin']);
    $total = en_centimes($r['prix_total']) + ($jours - (int)$r['nb_jours']) * en_centimes($prixJour);
    return ['date_debut' => $today, 'nb_jours' => $jours, 'prix_total' => montant_sql($total)];
}

/**
 * Bring a confirmed booking forward to today, before handing the car over: the contract, the price and the calendar
 * then say the same thing as reality. $prixVu is the new total the agency saw and agreed to.
 */
function avancer_depart(PDO $pdo, int $idAgence, int $idResa, string $prixVu): ConflitException|string|null
{
    try {
        $detail = avec_reservation_verrouillee($pdo, $idAgence, $idResa, function (array $v, array $r) use ($pdo, $prixVu): string {
            $today = date('Y-m-d');
            if ($r['statut_reservation'] !== 'validee' || $r['date_debut'] <= $today || etats_reservation($pdo, (int)$r['id'])['depart'] !== null) {
                throw new ConflitException('Seul le départ d\'une réservation confirmée, prévu plus tard, peut être avancé.');
            }
            refuser_si_immobilisee($v);
            refuser_si_occupee($pdo, (int)$v['id'], $today, $r['date_fin'], (int)$r['id']);
            $n = depart_avance($r, $v['prix_jour']);
            if ($n['nb_jours'] > RESERVATION_MAX_JOURS) {
                throw new ConflitException('La durée maximale est de ' . RESERVATION_MAX_JOURS . ' jours.');
            }
            if ($n['prix_total'] !== $prixVu) {
                throw new ConflitException('Le prix de cette voiture vient de changer. Vérifiez le nouveau total et réessayez.');
            }
            $pdo->prepare('UPDATE reservations SET date_debut = ?, nb_jours = ?, prix_total = ? WHERE id = ?')
                ->execute([$n['date_debut'], $n['nb_jours'], $n['prix_total'], (int)$r['id']]);
            return 'départ du ' . date_fr($r['date_debut']) . ' au ' . date_fr($today) . ', prix de ' . money((float)$r['prix_total']) . ' à ' . money((float)$n['prix_total']);
        });
    } catch (ConflitException $e) {
        return $e;
    }
    journaliser($pdo, 'reservation.avancer', $idAgence, 'reservation', $idResa, $detail);
    if (($r = reservation_pour_notif($pdo, $idResa)) && $r['id_utilisateur'] !== null) {
        notifier($pdo, (int)$r['id_utilisateur'], 'Départ avancé à aujourd\'hui par ' . $r['agence_nom'] . ' : ' . resume_reservation($r) . '.', 'mes-reservations.php#resa-' . $idResa);
    }
    return null;
}

/**
 * Give this booking another car of the agency, when its own cannot leave. Decided by a person, never automatic.
 * Dates and total price do not change. The client is told.
 */
function changer_voiture(PDO $pdo, int $idAgence, int $idResa, int $idNouvelle): ConflitException|string|null
{
    if ($idNouvelle < 1) {
        return 'Choisissez une voiture de remplacement.';
    }
    try {
        $detail = avec_reservation_verrouillee($pdo, $idAgence, $idResa, function (array $v, array $r, ?array $n) use ($pdo): string {
            if (!in_array($r['statut_reservation'], ['en_attente', 'validee'], true) || $r['date_fin'] < date('Y-m-d') || etats_reservation($pdo, (int)$r['id'])['depart'] !== null) {
                throw new ConflitException('La voiture ne peut être changée que sur une réservation pas encore commencée.');
            }
            if (!$n || (int)$n['id'] === (int)$v['id']) {
                throw new ConflitException('Choisissez une autre voiture de votre flotte.');
            }
            refuser_si_immobilisee($n);
            refuser_si_occupee($pdo, (int)$n['id'], max($r['date_debut'], date('Y-m-d')), $r['date_fin'], (int)$r['id']);
            $pdo->prepare('UPDATE reservations SET id_vehicule = ? WHERE id = ?')->execute([(int)$n['id'], (int)$r['id']]);
            return $v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation'] . ' remplacée par ' . $n['marque'] . ' ' . $n['modele'] . ', ' . $n['immatriculation'];
        }, $idNouvelle);
    } catch (ConflitException $e) {
        return $e;
    }
    journaliser($pdo, 'reservation.voiture', $idAgence, 'reservation', $idResa, $detail);
    if (($r = reservation_pour_notif($pdo, $idResa)) && $r['id_utilisateur'] !== null) {
        notifier($pdo, (int)$r['id_utilisateur'], $r['agence_nom'] . ' a changé la voiture de votre réservation, au même prix : ' . resume_reservation($r) . '.', 'mes-reservations.php#resa-' . $idResa);
    }
    return null;
}

/** Driver identity written on the contract. Returns an error message or null. */
function maj_conducteur(PDO $pdo, int $idAgence, int $idResa, array $in): ?string
{
    $nom    = trim((string)($in['conducteur_nom'] ?? ''));
    $piece  = strtoupper(trim((string)($in['conducteur_piece'] ?? '')));
    $permis = strtoupper(trim((string)($in['conducteur_permis'] ?? '')));
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) return 'Nom du conducteur : 2 à 120 caractères.';
    if (!preg_match('/^[A-Z0-9\-\/ ]{4,40}$/', $piece))  return 'N° de CIN ou de passeport invalide.';
    if (!preg_match('/^[A-Z0-9\-\/ ]{4,40}$/', $permis)) return 'N° de permis invalide.';
    $stmt = $pdo->prepare("UPDATE reservations SET conducteur_nom = ?, conducteur_piece = ?, conducteur_permis = ?
                           WHERE id = ? AND id_agence = ? AND statut_reservation IN ('validee','terminee')");
    $stmt->execute([$nom, $piece, $permis, $idResa, $idAgence]);
    if ($stmt->rowCount() === 1) {
        journaliser($pdo, 'contrat.conducteur', $idAgence, 'reservation', $idResa);   // never the CIN or licence number
    }
    return null;
}

/**
 * Deposit: encaisser (received) -> restituer (fully given back) | retenir (part kept, with a reason).
 * Returns an error message or null.
 */
function maj_caution(PDO $pdo, int $idAgence, array $r, string $action, array $in): ?string
{
    $centimes = lire_centimes((string)($in['montant'] ?? ''), CAUTION_MAX);
    switch ($action) {
        case 'encaisser':
            if (!$centimes) {
                return 'Le montant de la caution doit être supérieur à zéro, avec deux décimales au maximum (exemple : 1500,50), et ne pas dépasser ' . money(CAUTION_MAX) . '.';
            }
            $sql = "UPDATE reservations SET caution_statut = 'encaissee', caution_montant = ? WHERE id = ? AND id_agence = ?
                    AND caution_statut = 'non_versee' AND statut_reservation IN ('validee','terminee')";
            $params = [montant_sql($centimes), (int)$r['id'], $idAgence];
            break;
        case 'restituer':
            $sql = "UPDATE reservations SET caution_statut = 'restituee', caution_retenue = 0, caution_motif = NULL
                    WHERE id = ? AND id_agence = ? AND caution_statut = 'encaissee'";
            $params = [(int)$r['id'], $idAgence];
            break;
        case 'retenir':
            $motif = mb_substr(trim((string)($in['motif'] ?? '')), 0, 255);
            if (!$centimes || $centimes > en_centimes($r['caution_montant'])) {
                return 'Le montant retenu doit être supérieur à zéro, avec deux décimales au maximum, et ne pas dépasser la caution encaissée (' . money((float)$r['caution_montant']) . ').';
            }
            if (mb_strlen($motif) < 3) return 'Indiquez le motif de la retenue (dégât, carburant, retard...).';
            // The amount received is checked again here: never more than what was really taken
            $sql = "UPDATE reservations SET caution_statut = 'retenue', caution_retenue = ?, caution_motif = ?
                    WHERE id = ? AND id_agence = ? AND caution_statut = 'encaissee' AND caution_montant >= ?";
            $params = [montant_sql($centimes), $motif, (int)$r['id'], $idAgence, montant_sql($centimes)];
            break;
        default:
            return 'Action inconnue.';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ($stmt->rowCount() !== 1) {
        return 'Action impossible dans l\'état actuel de la caution.';
    }
    journaliser($pdo, 'caution.' . $action, $idAgence, 'reservation', (int)$r['id'], $action === 'restituer' ? null : money($centimes / 100));
    return null;
}

/**
 * Vehicles whose insurance or technical inspection expires within DOCUMENTS_ALERTE_JOURS days (or has expired),
 * and vehicles without this year's vignette. Archived vehicles are ignored.
 */
function documents_a_renouveler(PDO $pdo, int $idAgence): array
{
    $today = date('Y-m-d');
    $limite = date('Y-m-d', strtotime('+' . DOCUMENTS_ALERTE_JOURS . ' days'));
    $stmt = $pdo->prepare("SELECT id, marque, modele, immatriculation, assurance_fin, visite_technique_fin, vignette_annee
                           FROM vehicules WHERE id_agence = ? AND statut <> 'archive'");
    $stmt->execute([$idAgence]);
    $alertes = [];
    foreach ($stmt->fetchAll() as $v) {
        foreach (['assurance_fin' => 'Assurance', 'visite_technique_fin' => 'Visite technique'] as $col => $label) {
            if ($v[$col] !== null && $v[$col] <= $limite) {
                $alertes[] = ['vehicule' => $v, 'document' => $label, 'date' => $v[$col], 'expire' => $v[$col] < $today];
            }
        }
        if ($v['vignette_annee'] !== null && (int)$v['vignette_annee'] < (int)date('Y')) {
            $alertes[] = ['vehicule' => $v, 'document' => 'Vignette ' . date('Y'), 'date' => null, 'expire' => true];
        }
    }
    usort($alertes, fn($a, $b) => [$b['expire'], $a['date'] ?? ''] <=> [$a['expire'], $b['date'] ?? '']);
    return $alertes;
}
