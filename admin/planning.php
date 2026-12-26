<?php
/** Fleet calendar: which car is booked when, over 14 days. */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'planning.voir');

$debut = planning_debut($_GET['debut'] ?? null);
$p     = planning_agence($pdo, $idAgence, $debut);
$today = date('Y-m-d');
$joursCourts = ['lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim'];
$lien = fn(DateTimeImmutable $d) => BASE_URL . '/admin/planning.php?debut=' . $d->format('Y-m-d');

$pageTitle = 'Planning';
$adminPage = 'planning';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Planning de la flotte</h1>
        <p class="num">Du <?= e($debut->format('d/m/Y')) ?> au <?= e(end($p['jours'])->format('d/m/Y')) ?></p>
    </div>
    <nav class="d-flex flex-wrap gap-2" aria-label="Changer de période">
        <a class="btn btn-sm btn-outline-light" href="<?= e($lien($debut->modify('-' . PLANNING_JOURS . ' days'))) ?>">Période précédente</a>
        <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/planning.php">Aujourd'hui</a>
        <a class="btn btn-sm btn-outline-light" href="<?= e($lien($debut->modify('+' . PLANNING_JOURS . ' days'))) ?>">Période suivante</a>
        <form method="get" class="d-flex gap-2">
            <label class="visually-hidden" for="debut">Aller au</label>
            <input class="form-control form-control-sm" type="date" id="debut" name="debut" value="<?= e($debut->format('Y-m-d')) ?>">
            <button class="btn btn-sm btn-primary" type="submit">Aller</button>
        </form>
    </nav>
</div>

<div class="glass glass-pad">
    <?php if (!$p['vehicules']): ?>
        <p class="empty mb-0">Aucune voiture dans la flotte.<?php if (peut($pdo, 'flotte.modifier')): ?> <a href="<?= BASE_URL ?>/admin/vehicule.php">Ajouter une voiture</a><?php endif; ?></p>
    <?php else: ?>
    <div class="planning-scroll">
        <table class="planning">
            <thead>
                <tr>
                    <th scope="col" class="planning-car">Voiture</th>
                    <?php foreach ($p['jours'] as $j): $iso = $j->format('Y-m-d'); ?>
                        <th scope="col" class="<?= $iso === $today ? 'is-today' : '' ?> <?= (int)$j->format('N') >= 6 ? 'is-weekend' : '' ?>">
                            <span><?= $joursCourts[(int)$j->format('N') - 1] ?></span><?= $j->format('d') ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($p['vehicules'] as $v): ?>
                <tr>
                    <th scope="row" class="planning-car">
                        <?php if (peut($pdo, 'flotte.modifier')): ?><a href="<?= BASE_URL ?>/admin/vehicule.php?id=<?= (int)$v['id'] ?>"><?= e($v['marque'] . ' ' . $v['modele']) ?></a><?php else: ?><strong><?= e($v['marque'] . ' ' . $v['modele']) ?></strong><?php endif; ?>
                        <span class="cell-sub"><?= e($v['immatriculation']) ?><?= $v['statut'] === 'maintenance' ? ', maintenance' : '' ?></span>
                    </th>
                    <?php foreach (planning_segments($p['cases'][(int)$v['id']]) as [$b, $n]): ?>
                        <?php if ($b === null): ?>
                            <?php for ($i = 0; $i < $n; $i++): ?><td class="<?= $v['statut'] === 'maintenance' ? 'is-maint' : '' ?>"></td><?php endfor; ?>
                        <?php else: ?>
                            <td colspan="<?= $n ?>" class="has-bar">
                                <a class="bar bar-<?= e($b['statut_reservation']) ?>" href="<?= BASE_URL ?>/admin/reservation.php?id=<?= (int)$b['id'] ?>"
                                   title="<?= e($b['client_nom'] . ', du ' . date('d/m', strtotime($b['date_debut'])) . ' au ' . date('d/m', strtotime($b['date_fin'])) . ' (' . (STATUTS_AGENCE[$b['statut_reservation']] ?? 'En retard, pas encore rendue') . ')') ?>">
                                    <?= e($b['client_nom']) ?>
                                </a>
                            </td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <ul class="planning-legend">
        <li><span class="bar bar-en_attente"></span> À traiter</li>
        <li><span class="bar bar-validee"></span> Confirmée</li>
        <li><span class="bar bar-retard"></span> En retard, pas encore rendue</li>
        <li><span class="bar bar-terminee"></span> Terminée</li>
        <li><span class="legend-maint"></span> Maintenance</li>
    </ul>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
