<?php
/** The subscription of the current agency: plan, state, usage. Read-only for the agency (no online payment yet). */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo);

$ab    = agence_abonnement($pdo, $idAgence);
$plans = plans_actifs($pdo);
$etat  = $ab['etat'];
$pct   = ($ab['max_vehicules'] ?? 0) > 0 ? min(100, (int)round(100 * $ab['utilises'] / $ab['max_vehicules'])) : 0;
$historique = has_role(ROLE_SUPER) ? historique_abonnement($pdo, $idAgence) : [];

$pageTitle = 'Abonnement';
$adminPage = 'abonnement';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Abonnement</h1>
        <p><?= e($ab['nom']) ?>, <?= e($ab['ville']) ?></p>
    </div>
    <?php if (has_role(ROLE_SUPER)): ?>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/abonnements.php">Gérer les abonnements</a>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="glass kpi">
        <div class="kpi-label">Offre</div>
        <div class="kpi-value"><?= e($ab['plan_nom'] ?? 'Aucune') ?></div>
        <?php if ($ab['prix_mensuel'] !== null): ?><div class="kpi-label mt-2 mb-0"><?= e(money((float)$ab['prix_mensuel'])) ?> par mois</div><?php endif; ?>
    </div></div>
    <div class="col-md-4"><div class="glass kpi <?= (!$etat['en_cours'] || $etat['bientot']) ? 'kpi-alert' : '' ?>">
        <div class="kpi-label">Statut</div>
        <div class="kpi-value"><span class="status status-abo-<?= e($etat['statut']) ?>"><?= e($etat['libelle']) ?></span></div>
        <div class="kpi-label mt-2 mb-0">
            <?php if ($etat['fin'] !== null): ?>
                <?= $etat['en_cours'] ? 'Jusqu\'au' : 'Terminé le' ?> <?= e(date('d/m/Y', strtotime($etat['fin']))) ?>
                <?php if ($etat['jours'] !== null): ?>(<?= (int)$etat['jours'] ?> jour<?= $etat['jours'] > 1 ? 's' : '' ?>)<?php endif; ?>
            <?php else: ?>Sans date de fin<?php endif; ?>
        </div>
    </div></div>
    <div class="col-md-4"><div class="glass kpi">
        <div class="kpi-label">Voitures</div>
        <div class="kpi-value num"><?= (int)$ab['utilises'] ?><?php if ($ab['max_vehicules'] !== null): ?> <small>sur <?= (int)$ab['max_vehicules'] ?></small><?php endif; ?></div>
        <?php if ($ab['max_vehicules'] !== null): ?><div class="meter" role="img" aria-label="<?= $pct ?> % de la limite utilisée"><span style="width: <?= $pct ?>%"></span></div><?php endif; ?>
    </div></div>
</div>

<?php if (!$etat['en_cours']): ?>
    <div class="alert alert-danger">Votre abonnement n'est plus en cours. Vos voitures ne sont plus proposées sur le site et l'espace agence est en lecture seule.</div>
<?php endif; ?>

<section class="glass glass-pad mb-4">
    <h2 class="glass-title">Les offres</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Offre</th><th>Voitures</th><th class="text-end">Prix par mois</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($plans as $p): ?>
                <tr>
                    <td><?= e($p['nom']) ?><span class="cell-sub"><?= e($p['description'] ?? '') ?></span></td>
                    <td class="num">jusqu'à <?= (int)$p['max_vehicules'] ?></td>
                    <td class="text-end"><?= e(money((float)$p['prix_mensuel'])) ?></td>
                    <td class="text-end"><?php if ((int)$p['id'] === (int)$ab['id_plan']): ?><span class="status status-actif">Votre offre</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="small text-secondary mt-3 mb-0">Pour changer d'offre ou renouveler, contactez <?= e(APP_VENDOR) ?>. Le paiement se fait hors de la plateforme pour le moment. Les prix sont provisoires.</p>
</section>

<?php if ($historique): ?>
<section class="glass glass-pad">
    <h2 class="glass-title">Historique des changements</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Date</th><th>Offre</th><th>Statut</th><th>Fin</th><th>Par</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($historique as $h): ?>
                <tr>
                    <td class="num"><?= e(date('d/m/Y H:i', strtotime($h['created_at']))) ?></td>
                    <td><?= e($h['plan_nom'] ?? '') ?></td>
                    <td><?= e(ABONNEMENT_STATUTS[$h['statut']] ?? $h['statut']) ?></td>
                    <td class="num"><?= e($h['statut'] === 'essai' ? ($h['fin_essai'] ?? '') : ($h['fin_abonnement'] ?? '')) ?></td>
                    <td><?= e($h['auteur_nom'] ?? '') ?></td>
                    <td><?= e($h['note'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
