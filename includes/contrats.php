<?php
/**
 * FleetConnect - Sprint 5: contract, check-in/check-out reports with photos, deposit tracking, vehicle documents.
 * Every function takes the agency id from the session (require_admin_agence) and checks it in SQL.
 */

const ETAT_PHOTOS_MAX   = 8;
const ETAT_DOSSIER      = 'uploads/etats';
const DOCUMENTS_ALERTE_JOURS = 30;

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
 * Record the check-in (depart) or check-out (retour) report.
 * Rules: depart only on a confirmed booking; retour only after depart; mileage cannot go backwards.
 * Saving the retour marks the trip as returned (terminee) and updates the vehicle mileage.
 *
 * @return string|null error message for the user, or null when saved
 */
function enregistrer_etat(PDO $pdo, int $idAgence, int $idAuteur, array $r, string $type, array $in, array $photos, string $racine): ?string
{
    if (!in_array($type, ['depart', 'retour'], true)) {
        return 'Type d\'état des lieux inconnu.';
    }
    $etats = etats_reservation($pdo, (int)$r['id']);
    if ($etats[$type] !== null) {
        return 'Cet état des lieux est déjà enregistré.';
    }
    if ($type === 'depart' && $r['statut_reservation'] !== 'validee') {
        return 'L\'état des lieux de départ se fait sur une réservation confirmée.';
    }
    if ($type === 'retour' && ($etats['depart'] === null || !in_array($r['statut_reservation'], ['validee', 'terminee'], true))) {
        return 'Faites d\'abord l\'état des lieux de départ.';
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

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO etats_des_lieux (id_reservation, type, kilometrage, carburant, proprete, remarques, id_auteur) VALUES (?,?,?,?,?,?,?)')
            ->execute([(int)$r['id'], $type, $km, $carb, $proprete, $remarques !== '' ? $remarques : null, $idAuteur]);
        $idEtat = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO etats_photos (id_etat, chemin) VALUES (?, ?)');
        foreach ($chemins as $c) {
            $ins->execute([$idEtat, $c]);
        }
        $pdo->prepare('UPDATE vehicules SET kilometrage = GREATEST(COALESCE(kilometrage, 0), ?) WHERE id = ? AND id_agence = ?')
            ->execute([$km, (int)$r['id_vehicule'], $idAgence]);
        if ($type === 'retour') {
            $pdo->prepare("UPDATE reservations SET statut_reservation = 'terminee' WHERE id = ? AND id_agence = ? AND statut_reservation = 'validee'")
                ->execute([(int)$r['id'], $idAgence]);
        }
        $pdo->commit();
        journaliser($pdo, 'etat.' . $type, $idAgence, 'reservation', (int)$r['id'], null, $idAuteur);
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        foreach ($chemins as $c) supprimer_photo($c, $racine);
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            return 'Cet état des lieux est déjà enregistré.';
        }
        error_log('Check report error: ' . $e->getMessage());
        return 'L\'enregistrement a échoué. Réessayez.';
    }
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
    $montant = str_replace(',', '.', trim((string)($in['montant'] ?? '')));
    switch ($action) {
        case 'encaisser':
            if (!is_numeric($montant) || (float)$montant <= 0 || (float)$montant > 1000000) return 'Montant de la caution invalide.';
            $sql = "UPDATE reservations SET caution_statut = 'encaissee', caution_montant = ? WHERE id = ? AND id_agence = ?
                    AND caution_statut = 'non_versee' AND statut_reservation IN ('validee','terminee')";
            $params = [round((float)$montant, 2), (int)$r['id'], $idAgence];
            break;
        case 'restituer':
            $sql = "UPDATE reservations SET caution_statut = 'restituee', caution_retenue = 0, caution_motif = NULL
                    WHERE id = ? AND id_agence = ? AND caution_statut = 'encaissee'";
            $params = [(int)$r['id'], $idAgence];
            break;
        case 'retenir':
            $motif = mb_substr(trim((string)($in['motif'] ?? '')), 0, 255);
            if (!is_numeric($montant) || (float)$montant <= 0 || (float)$montant > (float)$r['caution_montant']) {
                return 'Le montant retenu doit être entre 0 et ' . money((float)$r['caution_montant']) . '.';
            }
            if (mb_strlen($motif) < 3) return 'Indiquez le motif de la retenue (dégât, carburant, retard...).';
            $sql = "UPDATE reservations SET caution_statut = 'retenue', caution_retenue = ?, caution_motif = ?
                    WHERE id = ? AND id_agence = ? AND caution_statut = 'encaissee'";
            $params = [round((float)$montant, 2), $motif, (int)$r['id'], $idAgence];
            break;
        default:
            return 'Action inconnue.';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ($stmt->rowCount() !== 1) {
        return 'Action impossible dans l\'état actuel de la caution.';
    }
    journaliser($pdo, 'caution.' . $action, $idAgence, 'reservation', (int)$r['id'], $action === 'restituer' ? null : money((float)$montant));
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
