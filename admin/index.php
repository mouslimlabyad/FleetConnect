<?php
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, null);

$stats     = stats_agence($pdo, $idAgence);
$demandes  = reservations_agence($pdo, $idAgence, 'en_attente', 5);
$prochains = array_slice(array_filter(
    reservations_agence($pdo, $idAgence, 'validee', 50),
    fn($r) => $r['date_fin'] >= date('Y-m-d')
), 0, 6);
$limite = limite_flotte($pdo, $idAgence);
$documents = documents_a_renouveler($pdo, $idAgence);
$mois   = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'][(int)date('n') - 1];

$pageTitle = 'Tableau de bord';
$adminPage = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Tableau de bord</h1>
        <p>Aujourd'hui, <?= e(date('d/m/Y')) ?></p>
    </div>
    <?php if (peut($pdo, 'flotte.modifier')): ?><a class="btn btn-primary" href="<?= BASE_URL ?>/admin/vehicule.php">Ajouter une voiture</a><?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="glass kpi <?= $stats['en_attente'] ? 'kpi-alert' : '' ?>">
            <div class="kpi-label">Demandes à traiter</div>
            <div class="kpi-value"><?= $stats['en_attente'] ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="glass kpi">
            <div class="kpi-label">Voitures louées aujourd'hui</div>
            <div class="kpi-value"><?= $stats['en_cours'] ?> <small>/ <?= $stats['actifs'] ?></small></div>
        </div>
    </div>
    <?php if (peut($pdo, 'statistiques.voir')): ?>
    <div class="col-6 col-xl-3">
        <div class="glass kpi">
            <div class="kpi-label">Chiffre d'affaires de <?= e($mois) ?></div>
            <div class="kpi-value"><?= e(money($stats['ca_mois'])) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="glass kpi">
            <div class="kpi-label">Occupation de la flotte en <?= e($mois) ?></div>
            <div class="kpi-value"><?= $stats['occupation'] ?> <small>%</small></div>
            <div class="meter" role="img" aria-label="<?= $stats['occupation'] ?> % des jours loués"><span style="width: <?= min(100, $stats['occupation']) ?>%"></span></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <section class="col-xl-7">
        <div class="glass glass-pad h-100">
            <h2 class="glass-title">Demandes en attente</h2>
            <?php if (!$demandes): ?>
                <p class="empty mb-0">Aucune demande à traiter.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Client</th><th>Voiture</th><th>Dates</th><th class="text-end">Total</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($demandes as $r): ?>
                            <tr>
                                <td><?= e($r['client_nom']) ?><span class="cell-sub"><?= e($r['client_tel'] ?? $r['client_email']) ?></span></td>
                                <td><?= e($r['marque'] . ' ' . $r['modele']) ?></td>
                                <td class="num"><?= e(date('d/m', strtotime($r['date_debut']))) ?> au <?= e(date('d/m', strtotime($r['date_fin']))) ?></td>
                                <td class="text-end"><?= e(money((float)$r['prix_total'])) ?></td>
                                <td class="text-end"><a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/reservations.php?statut=en_attente#resa-<?= (int)$r['id'] ?>">Traiter</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <section class="col-xl-5">
        <div class="glass glass-pad h-100">
            <h2 class="glass-title">Prochains départs et retours</h2>
            <?php if (!$prochains): ?>
                <p class="empty mb-0">Aucune location confirmée à venir.</p>
            <?php else: ?>
                <table class="table">
                    <tbody>
                    <?php foreach ($prochains as $r): $enCours = $r['date_debut'] <= date('Y-m-d'); ?>
                        <tr>
                            <td><?= e($r['marque'] . ' ' . $r['modele']) ?><span class="cell-sub"><?= e($r['client_nom']) ?></span></td>
                            <td class="text-end num">
                                <?= $enCours ? 'Retour le ' . e(date('d/m', strtotime($r['date_fin']))) : 'Départ le ' . e(date('d/m', strtotime($r['date_debut']))) ?>
                                <span class="cell-sub"><?= $enCours ? 'En location' : 'Confirmée' ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <p class="small text-secondary mt-3 mb-0">
                Flotte : <?= $stats['actifs'] ?> voiture<?= $stats['actifs'] > 1 ? 's' : '' ?> active<?= $stats['actifs'] > 1 ? 's' : '' ?>, <?= $stats['maintenance'] ?> en maintenance.
                <?php if ($limite['max'] !== null): ?>Offre <?= e($limite['plan']) ?> : <?= $limite['utilises'] ?> sur <?= $limite['max'] ?> voitures.<?php endif; ?>
            </p>
        </div>
    </section>
</div>
<?php if ($documents): ?>
<section class="glass glass-pad mt-4">
    <h2 class="glass-title">Documents à renouveler</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Voiture</th><th>Document</th><th>Échéance</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($documents as $doc): $v = $doc['vehicule']; ?>
                <tr>
                    <td><?= e($v['marque'] . ' ' . $v['modele']) ?><span class="cell-sub"><?= e($v['immatriculation']) ?></span></td>
                    <td><?= e($doc['document']) ?></td>
                    <td class="num <?= $doc['expire'] ? 'doc-expired' : 'doc-soon' ?>">
                        <?= $doc['date'] ? e(date('d/m/Y', strtotime($doc['date']))) : 'Non payée' ?>
                        <span class="cell-sub"><?= $doc['expire'] ? 'Expiré' : 'Dans ' . (int)ceil((strtotime($doc['date']) - strtotime('today')) / 86400) . ' j' ?></span>
                    </td>
                    <td class="text-end"><?php if (peut($pdo, 'flotte.modifier')): ?><a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/vehicule.php?id=<?= (int)$v['id'] ?>">Mettre à jour</a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
