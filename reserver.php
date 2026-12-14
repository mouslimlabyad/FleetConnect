<?php
/**
 * Booking entry point.
 * Sprint 2: access control (guest -> login/register, then back here), period check, price recap.
 * Sprint 3: the confirmation form will create the reservation in a transaction.
 */
require_once __DIR__ . '/config/config.php';

require_login('Connectez-vous ou créez un compte gratuit pour réserver ce véhicule.');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$v  = $id ? trouver_vehicule_public($pdo, $id) : null;
if (!$v) {
    flash('warning', "Ce véhicule n'existe pas ou n'est plus disponible.");
    redirect('index.php');
}

$nom       = $v['marque'] . ' ' . $v['modele'];
$pageTitle = 'Réserver ' . $nom;
$estClient = has_role(ROLE_CLIENT);

[$debut, $fin, $erreur] = valider_periode($_GET['debut'] ?? null, $_GET['fin'] ?? null);
$disponible = $debut !== null ? vehicule_disponible($pdo, (int)$v['id'], $debut, $fin) : null;
$nbJours    = $debut !== null ? nb_jours($debut, $fin) : null;
$total      = $nbJours !== null ? (float)$v['prix_jour'] * $nbJours : null;
$today      = date('Y-m-d');

require __DIR__ . '/includes/header.php';
?>
<nav class="mb-3"><a href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $debut, $fin)) ?>">&larr; Retour au véhicule</a></nav>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-1">Réserver : <?= e($nom) ?></h1>
                <p class="text-muted mb-4"><?= e($v['agence_nom']) ?> · <?= e($v['ville']) ?></p>

                <?php if (!$estClient): ?>
                    <div class="alert alert-info mb-0">
                        Les comptes agence et administrateur ne peuvent pas réserver.
                        Utilisez un compte client pour tester la réservation.
                    </div>
                <?php else: ?>

                    <?php if ($erreur): ?>
                        <div class="alert alert-warning py-2"><?= e($erreur) ?></div>
                    <?php endif; ?>

                    <form method="get" action="<?= BASE_URL ?>/reserver.php" class="mb-4">
                        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                        <div class="row g-2 align-items-end">
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="debut">Départ</label>
                                <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>" value="<?= e($debut ?? '') ?>" required>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="fin">Retour</label>
                                <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>" value="<?= e($fin ?? '') ?>" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <button class="btn btn-outline-primary w-100" type="submit">Calculer</button>
                            </div>
                        </div>
                    </form>

                    <?php if ($disponible === false): ?>
                        <div class="alert alert-danger">Ce véhicule est déjà réservé sur ces dates. Choisissez une autre période.</div>
                    <?php elseif ($disponible === true): ?>
                        <table class="table recap mb-4">
                            <tbody>
                                <tr><th scope="row">Période</th><td>du <?= e(date('d/m/Y', strtotime($debut))) ?> au <?= e(date('d/m/Y', strtotime($fin))) ?></td></tr>
                                <tr><th scope="row">Durée</th><td><?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?> × <?= money((float)$v['prix_jour']) ?></td></tr>
                                <tr><th scope="row">Caution (rendue au retour)</th><td><?= money((float)$v['caution']) ?></td></tr>
                                <tr class="table-light"><th scope="row">Total de la location</th><td class="fw-bold"><?= money($total) ?></td></tr>
                            </tbody>
                        </table>
                        <button class="btn btn-primary btn-lg w-100" type="button" disabled>Confirmer la réservation</button>
                        <p class="small text-muted text-center mt-2 mb-0">La confirmation en ligne arrive au prochain sprint.</p>
                    <?php else: ?>
                        <p class="text-muted mb-0">Choisissez vos dates pour voir le prix total.</p>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
