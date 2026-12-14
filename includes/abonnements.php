<?php
/**
 * FleetConnect - agency subscriptions (Sprint 6).
 * An agency can sell cars only while its subscription is "in force": status actif (until fin_abonnement)
 * or essai (until fin_essai). The stored status is never rewritten by a visitor: the effective state is computed.
 */

const ABONNEMENT_STATUTS = ['essai' => 'Essai', 'actif' => 'Actif', 'suspendu' => 'Suspendu', 'expire' => 'Expiré'];
const ABONNEMENT_ALERTE_JOURS = 7;

/** SQL condition: the agency (table alias, fixed by the code) has a subscription in force today. */
function sql_abonnement_en_cours(string $alias = 'a'): string
{
    return "(($alias.statut_abonnement = 'actif' AND ($alias.fin_abonnement IS NULL OR $alias.fin_abonnement >= CURDATE()))
          OR ($alias.statut_abonnement = 'essai' AND ($alias.fin_essai IS NULL OR $alias.fin_essai >= CURDATE())))";
}

/** The effective state of an agency row (needs statut_abonnement, fin_essai, fin_abonnement). */
function abonnement_etat(array $a): array
{
    $today  = date('Y-m-d');
    $statut = $a['statut_abonnement'];
    $fin    = $statut === 'essai' ? ($a['fin_essai'] ?? null) : ($statut === 'actif' ? ($a['fin_abonnement'] ?? null) : null);

    $effectif = $statut;
    if (in_array($statut, ['essai', 'actif'], true) && $fin !== null && $fin < $today) {
        $effectif = 'expire';
    }
    $jours = ($fin !== null && $effectif === $statut && in_array($statut, ['essai', 'actif'], true))
        ? (int)((strtotime($fin) - strtotime($today)) / 86400) : null;

    return [
        'statut'  => $effectif,
        'libelle' => ABONNEMENT_STATUTS[$effectif] ?? $effectif,
        'en_cours' => in_array($effectif, ['essai', 'actif'], true),
        'fin'     => $fin,
        'jours'   => $jours,
        'bientot' => $jours !== null && $jours <= ABONNEMENT_ALERTE_JOURS,
    ];
}

/** One agency with its plan and fleet usage, or null. */
function agence_abonnement(PDO $pdo, int $idAgence): ?array
{
    $stmt = $pdo->prepare(
        "SELECT a.id, a.nom, a.ville, a.statut_abonnement, a.fin_essai, a.fin_abonnement, a.id_plan,
                p.nom AS plan_nom, p.prix_mensuel, p.max_vehicules,
                (SELECT COUNT(*) FROM vehicules v WHERE v.id_agence = a.id AND v.statut <> 'archive') AS utilises
         FROM agences a LEFT JOIN plans p ON p.id = a.id_plan WHERE a.id = ?"
    );
    $stmt->execute([$idAgence]);
    $a = $stmt->fetch();
    if (!$a) {
        return null;
    }
    $a['etat'] = abonnement_etat($a);
    return $a;
}

function plans_actifs(PDO $pdo): array
{
    return $pdo->query('SELECT id, nom, prix_mensuel, max_vehicules, description FROM plans WHERE actif = 1 ORDER BY prix_mensuel')->fetchAll();
}

/** Valid Y-m-d date or null (empty); false when the text is not a date. */
function date_ou_null(string $v): string|null|false
{
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : false;
}

/**
 * super_admin: change plan, status and dates of an agency, and keep a history line.
 * Returns an error message, or null when saved.
 */
function modifier_abonnement(PDO $pdo, int $idAgence, array $in, int $idAuteur): ?string
{
    $idPlan = filter_var($in['id_plan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $statut = (string)($in['statut'] ?? '');
    $essai  = date_ou_null((string)($in['fin_essai'] ?? ''));
    $fin    = date_ou_null((string)($in['fin_abonnement'] ?? ''));
    $note   = mb_substr(trim((string)($in['note'] ?? '')), 0, 255);

    if (!isset(ABONNEMENT_STATUTS[$statut])) {
        return 'Statut inconnu.';
    }
    if ($essai === false || $fin === false) {
        return 'Date invalide (format AAAA-MM-JJ).';
    }
    if (!$idPlan) {
        return 'Choisissez une offre.';
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM plans WHERE id = ? AND actif = 1');
    $stmt->execute([$idPlan]);
    if (!(int)$stmt->fetchColumn()) {
        return 'Offre inconnue.';
    }
    if ($statut === 'actif' && $fin === null) {
        return "Un abonnement actif a besoin d'une date de fin.";
    }
    if ($statut === 'essai' && $essai === null) {
        return "Un essai a besoin d'une date de fin.";
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE agences SET id_plan = ?, statut_abonnement = ?, fin_essai = ?, fin_abonnement = ? WHERE id = ?');
        $stmt->execute([$idPlan, $statut, $essai, $fin, $idAgence]);
        if ($stmt->rowCount() === 0) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM agences WHERE id = ?');
            $chk->execute([$idAgence]);
            if (!(int)$chk->fetchColumn()) {
                $pdo->rollBack();
                return 'Agence introuvable.';
            }
        }
        $h = $pdo->prepare('INSERT INTO abonnement_historique (id_agence, id_plan, statut, fin_essai, fin_abonnement, note, id_auteur) VALUES (?,?,?,?,?,?,?)');
        $h->execute([$idAgence, $idPlan, $statut, $essai, $fin, $note !== '' ? $note : null, $idAuteur]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('modifier_abonnement: ' . $e->getMessage());
        return "Impossible d'enregistrer. Réessayez.";
    }
    return null;
}

function historique_abonnement(PDO $pdo, int $idAgence, int $limite = 10): array
{
    $stmt = $pdo->prepare(
        "SELECT h.*, p.nom AS plan_nom, u.nom AS auteur_nom
         FROM abonnement_historique h
         LEFT JOIN plans p ON p.id = h.id_plan
         LEFT JOIN utilisateurs u ON u.id = h.id_auteur
         WHERE h.id_agence = :agence ORDER BY h.id DESC LIMIT :n"
    );
    $stmt->bindValue(":agence", $idAgence, PDO::PARAM_INT);
    $stmt->bindValue(':n', $limite, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Every agency with plan, state and fleet usage (super admin overview). */
function agences_abonnements(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT a.id, a.nom, a.ville, a.statut_abonnement, a.fin_essai, a.fin_abonnement, a.id_plan,
                p.nom AS plan_nom, p.prix_mensuel, p.max_vehicules,
                (SELECT COUNT(*) FROM vehicules v WHERE v.id_agence = a.id AND v.statut <> 'archive') AS utilises
         FROM agences a LEFT JOIN plans p ON p.id = a.id_plan ORDER BY a.nom"
    )->fetchAll();
    foreach ($rows as &$r) {
        $r['etat'] = abonnement_etat($r);
    }
    return $rows;
}

/** Back-office guard for POST requests: an agency without a subscription in force is read-only. */
function exiger_abonnement_pour_ecrire(PDO $pdo, int $idAgence): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || has_role(ROLE_SUPER)) {
        return;
    }
    $a = agence_abonnement($pdo, $idAgence);
    if ($a === null || !$a['etat']['en_cours']) {
        flash('danger', "Votre abonnement n'est plus en cours : l'espace agence est en lecture seule. Contactez " . APP_VENDOR . '.');
        redirect('admin/abonnement.php');
    }
}
