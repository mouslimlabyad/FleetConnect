<?php
/**
 * Booking page.
 * GET : access control (guest -> login/register, then back here), period check, price recap.
 * POST: confirmation, creates a pending reservation in a transaction (creer_reservation()).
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
$erreurConfirmation = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!$estClient) {
        http_response_code(403);
        exit('Accès refusé.');
    }
    try {
        $idResa = creer_reservation($pdo, (int)current_user()['id'], (int)$v['id'],
                                    (string)($_POST['debut'] ?? ''), (string)($_POST['fin'] ?? ''));
        flash('success', "Demande envoyée à l'agence pour la $nom. Vous serez prévenu dès qu'elle répond.");
        redirect('mes-reservations.php?nouvelle=' . $idResa);
    } catch (ReservationException $e) {
        $erreurConfirmation = $e->getMessage();
    }
}

$source = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
[$debut, $fin, $erreur] = valider_periode($source['debut'] ?? null, $source['fin'] ?? null);
$disponible = $debut !== null ? vehicule_disponible($pdo, (int)$v['id'], $debut, $fin) : null;
$nbJours    = $debut !== null ? nb_jours($debut, $fin) : null;
$total      = $nbJours !== null ? (float)$v['prix_jour'] * $nbJours : null;
$today      = date('Y-m-d');

require __DIR__ . '/includes/header.php';
?>
<div class="container pt-4">
<nav class="mb-3"><a href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $debut, $fin)) ?>">Retour à la voiture</a></nav>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="panel">
            <div class="p-4">
                <h1 class="h4 mb-1">Réserver : <?= e($nom) ?></h1>
                <p class="text-muted mb-4"><?= e($v['agence_nom']) ?>, <?= e($v['ville']) ?></p>

                <?php if (!$estClient): ?>
                    <div class="alert alert-info mb-0">
                        Les comptes agence et administrateur ne peuvent pas réserver.
                        Utilisez un compte client pour tester la réservation.
                    </div>
                <?php else: ?>

                    <?php if ($erreurConfirmation): ?>
                        <div class="alert alert-danger py-2" role="alert"><?= e($erreurConfirmation) ?></div>
                    <?php elseif ($erreur): ?>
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
                                <button class="btn btn-ghost w-100" type="submit">Calculer le prix</button>
                            </div>
                        </div>
                    </form>

                    <?php if ($disponible === false): ?>
                        <?php if (!$erreurConfirmation): ?>
                            <div class="alert alert-danger">Cette voiture est déjà réservée sur ces dates. Choisissez une autre période.</div>
                        <?php endif; ?>
                        <a class="btn btn-ghost" href="<?= e(catalogue_url(['debut' => $debut, 'fin' => $fin, 'tri' => 'prix_asc', 'page' => 1])) ?>">Voir les voitures libres à ces dates</a>
                    <?php elseif ($disponible === true): ?>
                        <table class="table recap mb-4">
                            <tbody>
                                <tr><th scope="row">Période</th><td>du <?= e(date('d/m/Y', strtotime($debut))) ?> au <?= e(date('d/m/Y', strtotime($fin))) ?></td></tr>
                                <tr><th scope="row">Durée</th><td><?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?> × <?= money((float)$v['prix_jour']) ?></td></tr>
                                <tr><th scope="row">Caution (rendue au retour)</th><td><?= money((float)$v['caution']) ?></td></tr>
                                <tr class="total"><th scope="row">Total de la location</th><td><?= money($total) ?></td></tr>
                            </tbody>
                        </table>
                        <form method="post" action="<?= e(vehicule_url('reserver.php', (int)$v['id'], null, null)) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="debut" value="<?= e($debut) ?>">
                            <input type="hidden" name="fin" value="<?= e($fin) ?>">
                            <button class="btn btn-primary btn-lg w-100" type="submit">Confirmer la réservation</button>
                        </form>
                        <p class="small text-muted text-center mt-2 mb-0">
                            L'agence confirme votre demande. Vous payez et laissez la caution au moment de récupérer la voiture.
                        </p>
                    <?php else: ?>
                        <p class="text-muted mb-0">Choisissez vos dates pour voir le prix total.</p>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
