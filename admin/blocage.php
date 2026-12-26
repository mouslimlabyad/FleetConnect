<?php
/** Blocked dates: form to block a car, or (?id=) one block with the button to remove it. */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'planning.bloquer');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$b  = $id ? blocage_agence($pdo, $idAgence, $id) : null;
if ($id && !$b) {
    flash('warning', 'Blocage introuvable.');
    redirect('admin/planning.php');
}

$d       = comptoir_valeurs_url($_GET) + ['motif' => ''];
$conflit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if ($b) {
        $ok = debloquer_dates($pdo, $idAgence, $b);
        flash($ok ? 'success' : 'warning', $ok ? 'Blocage retiré. Les dates sont de nouveau libres.' : 'Blocage introuvable.');
        redirect('admin/planning.php?debut=' . $b['date_debut']);
    }
    foreach ($d as $k => $_) {
        $d[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    }
    try {
        bloquer_dates($pdo, $idAgence, (int)current_user()['id'], $d);
        flash('success', 'Dates bloquées. La voiture n\'est plus proposée sur cette période.');
        redirect('admin/planning.php?debut=' . $d['debut']);
    } catch (ConflitException $e) {
        $conflit = $e;
    }
}

$vehicules = $b ? [] : vehicules_agence($pdo, $idAgence);
$today     = date('Y-m-d');

$pageTitle = $b ? 'Dates bloquées' : 'Bloquer des dates';
$adminPage = 'planning';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1><?= e($pageTitle) ?></h1>
        <p><a href="<?= BASE_URL ?>/admin/planning.php<?= $b ? '?debut=' . e($b['date_debut']) : '' ?>">Retour au planning</a></p>
    </div>
</div>

<?php if ($conflit): ?>
    <div class="alert alert-danger" role="alert"><?= e($conflit->getMessage()) ?><?php if ($conflit->lien): ?> <a class="alert-link" href="<?= e(BASE_URL . '/' . $conflit->lien) ?>">Voir</a><?php endif; ?></div>
<?php endif; ?>

<div class="glass glass-pad">
<?php if ($b): ?>
    <p class="h5 mb-0"><?= e($b['marque'] . ' ' . $b['modele']) ?></p>
    <p class="text-secondary"><?= e($b['immatriculation']) ?></p>
    <p class="num mb-1"><?= e(ucfirst(periode_libelle($b['date_debut'], $b['date_fin']))) ?></p>
    <p class="mb-1">Motif : <?= e(MOTIFS_BLOCAGE[$b['motif']]) ?></p>
    <p class="text-secondary">Bloqué le <?= e(date('d/m/Y', strtotime($b['created_at']))) ?><?= $b['auteur'] ? ' par ' . e($b['auteur']) : '' ?></p>
    <form method="post">
        <?= csrf_field() ?>
        <button class="btn btn-refuse" type="submit">Retirer le blocage</button>
    </form>
<?php elseif (!$vehicules): ?>
    <p class="empty mb-0">Aucune voiture dans la flotte.</p>
<?php else: ?>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-6">
            <label class="form-label" for="id_vehicule">Voiture</label>
            <select class="form-select" id="id_vehicule" name="id_vehicule" required>
                <option value="">Choisir</option>
                <?php foreach ($vehicules as $v): ?>
                    <option value="<?= (int)$v['id'] ?>" <?= (int)$v['id'] === (int)$d['id_vehicule'] ? 'selected' : '' ?>><?= e($v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="motif">Motif (jamais montré aux clients)</label>
            <select class="form-select" id="motif" name="motif" required>
                <option value="">Choisir</option>
                <?php foreach (MOTIFS_BLOCAGE as $cle => $label): ?><option value="<?= $cle ?>" <?= $d['motif'] === $cle ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6">
            <label class="form-label" for="debut">Premier jour bloqué</label>
            <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>" value="<?= e($d['debut']) ?>" required>
        </div>
        <div class="col-6">
            <label class="form-label" for="fin">Dernier jour bloqué</label>
            <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>" value="<?= e($d['fin']) ?>" required>
        </div>
        <div class="col-12"><button class="btn btn-primary" type="submit">Bloquer ces dates</button></div>
    </form>
<?php endif; ?>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js" defer></script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
