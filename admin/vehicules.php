<?php
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, $_SERVER['REQUEST_METHOD'] === 'POST' ? 'flotte.modifier' : 'flotte.voir');
$modifier = peut($pdo, 'flotte.modifier');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $v  = $id ? vehicule_agence($pdo, $idAgence, $id) : null;      // must belong to this agency
    $action = (string)($_POST['action'] ?? '');
    if (!$v || $v['statut'] === 'archive') {
        flash('warning', 'Voiture introuvable.');
    } elseif ($action === 'maintenance' || $action === 'activer') {
        $nouveau = $action === 'maintenance' ? 'maintenance' : 'actif';
        $pdo->prepare('UPDATE vehicules SET statut = ? WHERE id = ? AND id_agence = ?')->execute([$nouveau, $id, $idAgence]);
        journaliser($pdo, 'flotte.' . $action, $idAgence, 'vehicule', $id, $v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation']);
        flash('success', $nouveau === 'maintenance'
            ? 'Voiture en maintenance : elle n\'apparaît plus sur le site.'
            : 'Voiture remise en location.');
    } elseif ($action === 'retirer') {
        $q = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE id_vehicule = ? AND statut_reservation IN ('en_attente','validee') AND date_fin >= ?");
        $q->execute([$id, date('Y-m-d')]);
        $sortie = $pdo->prepare('SELECT COUNT(*) FROM vehicules v WHERE v.id = :id AND ' . sql_voiture_sortie('v', ':auj'));
        $sortie->execute([':id' => $id]);
        if ((int)$sortie->fetchColumn() > 0) {
            flash('warning', 'Cette voiture n\'est pas encore rentrée. Enregistrez son retour avant de la retirer du parc.');
        } elseif ((int)$q->fetchColumn() > 0) {
            flash('warning', 'Cette voiture a des réservations à venir. Traitez-les avant de la retirer du parc.');
        } else {
            // Archived, not deleted: past reservations keep their history
            $pdo->prepare("UPDATE vehicules SET statut = 'archive' WHERE id = ? AND id_agence = ?")->execute([$id, $idAgence]);
            journaliser($pdo, 'flotte.retirer', $idAgence, 'vehicule', $id, $v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation']);
            flash('success', 'Voiture retirée du parc. Son historique de réservations est conservé.');
        }
    }
    redirect('admin/vehicules.php');
}

$vehicules = vehicules_agence($pdo, $idAgence);
$limite    = limite_flotte($pdo, $idAgence);

$pageTitle = 'Flotte';
$adminPage = 'vehicules';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Flotte</h1>
        <p><?= count($vehicules) ?> voiture<?= count($vehicules) > 1 ? 's' : '' ?><?php if ($limite['max'] !== null): ?>, offre <?= e($limite['plan']) ?> jusqu'à <?= $limite['max'] ?><?php endif; ?></p>
    </div>
    <?php if ($modifier): ?><a class="btn btn-primary" href="<?= BASE_URL ?>/admin/vehicule.php">Ajouter une voiture</a><?php endif; ?>
</div>

<div class="glass glass-pad">
    <?php if (!$vehicules): ?>
        <p class="empty mb-0">Aucune voiture. Ajoutez la première pour qu'elle apparaisse sur le site.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th></th><th>Voiture</th><th>Immatriculation</th><th class="text-end">Prix / jour</th><th class="text-end">Caution</th><th>Statut</th><?php if ($modifier): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($vehicules as $v): ?>
                    <tr>
                        <td>
                            <?php if ($v['image_url']): ?>
                                <img class="thumb" src="<?= e(BASE_URL . '/' . $v['image_url']) ?>" alt="">
                            <?php else: ?>
                                <span class="thumb d-inline-block" aria-hidden="true"></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($v['marque'] . ' ' . $v['modele']) ?><span class="cell-sub"><?= e(BOITES[$v['boite_vitesse']] ?? '') ?>, <?= e(CARBURANTS[$v['carburant']] ?? '') ?>, <?= (int)$v['nb_places'] ?> places<?= $v['annee'] ? ', ' . (int)$v['annee'] : '' ?></span></td>
                        <td class="num"><?= e($v['immatriculation']) ?></td>
                        <td class="text-end"><?= e(money((float)$v['prix_jour'])) ?></td>
                        <td class="text-end"><?= e(money((float)$v['caution'])) ?></td>
                        <td>
                            <span class="status status-<?= e($v['statut']) ?>"><?= $v['statut'] === 'actif' ? 'En location' : 'Maintenance' ?></span>
                            <?php if ((int)$v['resa_a_venir'] > 0): ?><span class="cell-sub"><?= (int)$v['resa_a_venir'] ?> réservation<?= (int)$v['resa_a_venir'] > 1 ? 's' : '' ?> à venir</span><?php endif; ?>
                        </td>
                        <?php if ($modifier): ?>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                                <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/vehicule.php?id=<?= (int)$v['id'] ?>">Modifier</a>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $v['statut'] === 'actif' ? 'maintenance' : 'activer' ?>">
                                    <button class="btn btn-sm btn-outline-light" type="submit"><?= $v['statut'] === 'actif' ? 'Mettre en maintenance' : 'Remettre en location' ?></button>
                                </form>
                                <form method="post" onsubmit="return confirm('Retirer cette voiture du parc ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                    <input type="hidden" name="action" value="retirer">
                                    <button class="btn btn-sm btn-refuse" type="submit">Retirer</button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
