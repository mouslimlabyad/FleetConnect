<?php
/** super_admin: all agencies, their plan and subscription. Changes are logged in abonnement_historique. */
require_once __DIR__ . '/../config/config.php';
require_role(ROLE_SUPER);
$idAgenceCourante = require_admin_agence($pdo);   // also gives the back-office header an agency to show

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = filter_var($_POST['id_agence'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $erreur = $id ? modifier_abonnement($pdo, (int)$id, $_POST, (int)current_user()['id']) : 'Agence introuvable.';
    if ($erreur === null) {
        flash('success', 'Abonnement mis à jour.');
    } else {
        flash('danger', $erreur);
    }
    redirect('admin/abonnements.php' . ($id ? '#agence-' . $id : ''));
}

$agences = agences_abonnements($pdo);
$plans   = plans_actifs($pdo);

$pageTitle = 'Abonnements';
$adminPage = 'abonnements';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Abonnements</h1>
        <p><?= count($agences) ?> agence<?= count($agences) > 1 ? 's' : '' ?></p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/agence-nouvelle.php">Ajouter une agence</a>
</div>

<?php foreach ($agences as $a): $et = $a['etat']; ?>
<section class="glass glass-pad mb-3" id="agence-<?= (int)$a['id'] ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h2 class="glass-title mb-0"><?= e($a['nom']) ?></h2>
            <span class="cell-sub"><?= e($a['ville']) ?>, <?= (int)$a['utilises'] ?><?php if ($a['max_vehicules'] !== null): ?> sur <?= (int)$a['max_vehicules'] ?><?php endif; ?> voitures</span>
        </div>
        <span class="status status-abo-<?= e($et['statut']) ?>"><?= e($et['libelle']) ?><?php if ($et['jours'] !== null): ?>, <?= (int)$et['jours'] ?> j<?php endif; ?></span>
    </div>
    <form method="post" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="id_agence" value="<?= (int)$a['id'] ?>">
        <div class="col-md-3">
            <label class="form-label" for="plan-<?= (int)$a['id'] ?>">Offre</label>
            <select class="form-select" id="plan-<?= (int)$a['id'] ?>" name="id_plan">
                <?php foreach ($plans as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === (int)$a['id_plan'] ? 'selected' : '' ?>><?= e($p['nom']) ?> (<?= (int)$p['max_vehicules'] ?> voitures)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="statut-<?= (int)$a['id'] ?>">Statut</label>
            <select class="form-select" id="statut-<?= (int)$a['id'] ?>" name="statut">
                <?php foreach (ABONNEMENT_STATUTS as $k => $lib): ?>
                    <option value="<?= e($k) ?>" <?= $k === $a['statut_abonnement'] ? 'selected' : '' ?>><?= e($lib) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="essai-<?= (int)$a['id'] ?>">Fin de l'essai</label>
            <input class="form-control" type="date" id="essai-<?= (int)$a['id'] ?>" name="fin_essai" value="<?= e($a['fin_essai'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label" for="fin-<?= (int)$a['id'] ?>">Fin de l'abonnement</label>
            <input class="form-control" type="date" id="fin-<?= (int)$a['id'] ?>" name="fin_abonnement" value="<?= e($a['fin_abonnement'] ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="note-<?= (int)$a['id'] ?>">Note (paiement reçu...)</label>
            <input class="form-control" type="text" id="note-<?= (int)$a['id'] ?>" name="note" maxlength="255">
        </div>
        <div class="col-12 text-end"><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
</section>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
