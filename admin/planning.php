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
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/location-nouvelle.php">Nouvelle location</a>
        <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/blocage.php">Bloquer des dates</a>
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
                    <?php $k = 0; foreach (planning_segments($p['cases'][(int)$v['id']]) as [$b, $n]): $iso = $p['jours'][$k]->format('Y-m-d'); $k += $n; ?>
                        <?php if ($b === null): ?>
                            <td <?= $v['statut'] === 'maintenance' ? 'class="is-maint" title="Voiture en maintenance"' : '' ?>>
                                <?php if ($iso >= $today): // same actions as the buttons above, so out of the keyboard path ?>
                                    <a class="case-libre" tabindex="-1" href="<?= BASE_URL ?>/admin/<?= $v['statut'] === 'actif' ? 'location-nouvelle' : 'blocage' ?>.php?vehicule=<?= (int)$v['id'] ?>&amp;debut=<?= $iso ?>"
                                       title="<?= $v['statut'] === 'actif' ? 'Nouvelle location ou dates bloquées' : 'Bloquer des dates' ?>, <?= e(date('d/m', strtotime($iso))) ?>"><span class="visually-hidden">Libre le <?= e(date('d/m', strtotime($iso))) ?></span></a>
                                <?php endif; ?>
                            </td>
                        <?php elseif ($b['statut_reservation'] === 'blocage'): ?>
                            <td colspan="<?= $n ?>" class="has-bar">
                                <a class="bar bar-blocage" href="<?= BASE_URL ?>/admin/blocage.php?id=<?= (int)$b['id'] ?>"
                                   title="<?= e('Bloquée ' . periode_libelle($b['date_debut'], $b['date_fin']) . ' (' . MOTIFS_BLOCAGE[$b['motif']] . ')') ?>"><?= e(MOTIFS_BLOCAGE[$b['motif']]) ?></a>
                            </td>
                        <?php else: ?>
                            <td colspan="<?= $n ?>" class="has-bar">
                                <a class="bar bar-<?= e($b['statut_reservation']) ?>" href="<?= BASE_URL ?>/admin/reservation.php?id=<?= (int)$b['id'] ?>"
                                   title="<?= e($b['client_nom'] . ', du ' . date('d/m', strtotime($b['date_debut'])) . ' au ' . date('d/m', strtotime($b['date_fin'])) . ' (' . STATUTS_PLANNING[$b['statut_reservation']] . ')') ?>">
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
        <li><span class="legend-libre"></span> Disponible</li>
        <li><span class="bar bar-en_attente"></span> En attente de votre réponse</li>
        <li><span class="bar bar-validee"></span> Confirmée, pas encore partie</li>
        <li><span class="bar bar-en_cours"></span> Chez le client</li>
        <li><span class="bar bar-retard"></span> En retard, pas encore rendue</li>
        <li><span class="bar bar-terminee"></span> Terminée</li>
        <li><span class="bar bar-blocage"></span> Dates bloquées</li>
        <li><span class="legend-maint"></span> Maintenance</li>
    </ul>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
