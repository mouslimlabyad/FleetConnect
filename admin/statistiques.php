<?php
/** Agency statistics: revenue, bookings, occupancy, per month and per car; CSV export. Offers Pro and Business. */
require_once __DIR__ . '/../config/config.php';
$idAgence   = require_admin_agence($pdo, 'statistiques.voir');
$abonnement = agence_abonnement($pdo, $idAgence);
[$cle, $libelle, $debut, $fin] = stats_periode($_GET['periode'] ?? null);
$autorise = stats_autorisees($abonnement);

if ($autorise && ($_GET['export'] ?? '') === 'csv') {
    journaliser($pdo, 'statistiques.exporter', $idAgence, null, null, $libelle);
    stats_export_csv($pdo, $idAgence, $debut, $fin, (string)$abonnement['nom']);
    exit;
}

$pageTitle = 'Statistiques';
$adminPage = 'statistiques';
require __DIR__ . '/../includes/admin_header.php';

if (!$autorise): ?>
    <div class="admin-head"><div><h1>Statistiques</h1></div></div>
    <div class="glass glass-pad stats-verrou">
        <h2 class="glass-title">Inclus dans les offres Pro et Business</h2>
        <p>Chiffre d'affaires par mois, taux d'occupation de chaque voiture, clients fidèles et export Excel de vos réservations.
           Votre offre actuelle : <strong><?= e($abonnement['plan_nom'] ?? 'aucune') ?></strong>.</p>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/abonnement.php">Voir les offres</a>
    </div>
<?php require __DIR__ . '/../includes/admin_footer.php'; exit; endif;

$s = statistiques_agence($pdo, $idAgence, $debut, $fin);
$maxCa = max(1.0, ...array_map(fn($m) => $m['ca'], $s['mois']));
$moisCourant = date('Y-m');
?>
<div class="admin-head">
    <div>
        <h1>Statistiques</h1>
        <p class="num"><?= e($libelle) ?> : du <?= e($debut->format('d/m/Y')) ?> au <?= e($fin->format('d/m/Y')) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="get" class="d-flex gap-2">
            <label class="visually-hidden" for="periode">Période</label>
            <select class="form-select form-select-sm" id="periode" name="periode" onchange="this.form.submit()">
                <?php foreach (stats_choix_periodes() as $k => $l): ?>
                    <option value="<?= e($k) ?>" <?= $k === $cle ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-sm btn-outline-light" type="submit">Afficher</button></noscript>
        </form>
        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/statistiques.php?periode=<?= e(urlencode($cle)) ?>&amp;export=csv">Exporter les réservations (Excel)</a>
    </div>
</div>
<?php if (has_role(ROLE_SUPER) && !in_array($abonnement['plan_nom'] ?? '', PLANS_STATISTIQUES, true)): ?>
    <p class="cell-sub mb-3">Vue super admin : l'offre <?= e($abonnement['plan_nom'] ?? 'actuelle') ?> de cette agence n'inclut pas les statistiques, son gérant voit une page « offre Pro ».</p>
<?php endif; ?>

<section class="stats-kpis" aria-label="Chiffres clés">
    <div class="glass stat-tile stat-main">
        <span class="stat-label">Chiffre d'affaires</span>
        <span class="stat-value num"><?= money($s['ca']) ?></span>
        <span class="cell-sub"><?= $s['ca_a_venir'] > 0 ? 'dont ' . money($s['ca_a_venir']) . ' de locations à venir' : 'locations confirmées et terminées' ?></span>
    </div>
    <div class="glass stat-tile">
        <span class="stat-label">Locations</span>
        <span class="stat-value num"><?= $s['locations'] ?></span>
        <span class="cell-sub">durée moyenne <?= number_format($s['duree'], 1, ',', '') ?> j</span>
    </div>
    <div class="glass stat-tile">
        <span class="stat-label">Taux d'occupation</span>
        <span class="stat-value num"><?= pourcent($s['occupation']) ?></span>
        <span class="cell-sub"><?= $s['jours_loues'] ?> jours loués sur <?= count($s['vehicules']) * $s['nb_jours'] ?> possibles</span>
    </div>
    <div class="glass stat-tile">
        <span class="stat-label">Panier moyen</span>
        <span class="stat-value num"><?= money(round($s['panier'])) ?></span>
        <span class="cell-sub">par location</span>
    </div>
</section>

<section class="glass glass-pad mb-4" aria-labelledby="t-mois">
    <h2 class="glass-title" id="t-mois">Chiffre d'affaires par mois</h2>
    <div class="stats-chart" role="list">
        <?php foreach ($s['mois'] as $m): $k = $m['date']->format('Y-m'); $h = $m['ca'] / $maxCa * 100; ?>
            <div class="stats-col <?= $k === $moisCourant ? 'is-current' : '' ?>" role="listitem"
                 aria-label="<?= e(MOIS_COURTS[(int)$m['date']->format('n') - 1] . ' ' . $m['date']->format('Y') . ' : ' . money($m['ca']) . ', ' . $m['locations'] . ' location(s)') ?>">
                <span class="stats-val num"><?= $m['ca'] > 0 ? e(number_format($m['ca'] / 1000, $m['ca'] >= 10000 ? 0 : 1, ',', '')) . 'k' : '' ?></span>
                <span class="stats-bar" style="height: <?= number_format(max($m['ca'] > 0 ? 2 : 0, $h), 1, '.', '') ?>%"></span>
                <span class="stats-mois"><?= e(MOIS_COURTS[(int)$m['date']->format('n') - 1]) ?><small><?= $m['locations'] ?: '' ?></small></span>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="cell-sub mt-2 mb-0">Montants en milliers de MAD, comptés au mois de départ. Sous chaque mois : nombre de locations.</p>
</section>

<div class="row g-4">
    <section class="col-xl-8" aria-labelledby="t-voitures">
        <div class="glass glass-pad h-100">
            <h2 class="glass-title" id="t-voitures">Par voiture</h2>
            <?php if (!$s['vehicules']): ?>
                <p class="empty mb-0">Aucune voiture dans la flotte.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Voiture</th><th scope="col" class="text-end">Locations</th><th scope="col" class="text-end">Jours</th><th scope="col" class="text-end">CA</th><th scope="col" style="width:30%">Occupation</th></tr></thead>
                    <tbody>
                    <?php foreach ($s['vehicules'] as $v): ?>
                        <tr>
                            <td><a href="<?= BASE_URL ?>/admin/vehicule.php?id=<?= (int)$v['id'] ?>"><?= e($v['marque'] . ' ' . $v['modele']) ?></a>
                                <span class="cell-sub d-block"><?= e($v['immatriculation']) ?><?= $v['statut'] === 'maintenance' ? ', maintenance' : '' ?></span></td>
                            <td class="text-end num"><?= (int)$v['locations'] ?></td>
                            <td class="text-end num"><?= (int)$v['jours'] ?></td>
                            <td class="text-end num"><?= money((float)$v['ca']) ?></td>
                            <td><div class="occ"><span class="occ-bar"><i style="width: <?= number_format(min(100, $v['occupation'] * 100), 1, '.', '') ?>%"></i></span><span class="num"><?= pourcent($v['occupation']) ?></span></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <section class="col-xl-4" aria-labelledby="t-demandes">
        <div class="glass glass-pad mb-4">
            <h2 class="glass-title" id="t-demandes">Demandes en ligne</h2>
            <dl class="stats-dl">
                <div><dt>Taux d'acceptation</dt><dd class="num"><?= pourcent($s['acceptation']) ?></dd></div>
                <div><dt>Confirmées ou terminées</dt><dd class="num"><?= $s['demandes']['acceptees'] ?></dd></div>
                <div><dt>Refusées</dt><dd class="num"><?= $s['demandes']['refusees'] ?></dd></div>
                <div><dt>Annulées par le client</dt><dd class="num"><?= $s['demandes']['annulees'] ?></dd></div>
                <div><dt>Encore à traiter</dt><dd class="num"><?= $s['demandes']['en_attente'] ?></dd></div>
            </dl>
        </div>
        <div class="glass glass-pad">
            <h2 class="glass-title">Clients</h2>
            <dl class="stats-dl">
                <div><dt>Clients différents</dt><dd class="num"><?= $s['clients'] ?></dd></div>
                <div><dt>Revenus au moins 2 fois</dt><dd class="num"><?= $s['fideles'] ?></dd></div>
            </dl>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
