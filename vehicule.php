<?php
require_once __DIR__ . '/config/config.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$v  = $id ? trouver_vehicule_public($pdo, $id) : null;

if (!$v) {
    http_response_code(404);
    $pageTitle = 'Véhicule introuvable';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty-state text-center p-5 rounded-4"><p class="h5">Ce véhicule n\'existe pas ou n\'est plus disponible.</p>'
       . '<a class="btn btn-primary mt-2" href="' . BASE_URL . '/index.php">Retour au catalogue</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

[$debut, $fin, $erreur] = valider_periode($_GET['debut'] ?? null, $_GET['fin'] ?? null);
$disponible = null;
$nbJours = null;
if ($debut !== null) {
    $disponible = vehicule_disponible($pdo, (int)$v['id'], $debut, $fin);
    $nbJours    = nb_jours($debut, $fin);
}

$nom       = $v['marque'] . ' ' . $v['modele'];
$pageTitle = $nom;
$whatsapp  = whatsapp_url($v['whatsapp'], "Bonjour, je suis intéressé(e) par la $nom vue sur " . APP_NAME . '.');
$today     = date('Y-m-d');

require __DIR__ . '/includes/header.php';
?>
<nav aria-label="Fil d'Ariane" class="mb-3">
    <a href="<?= e(catalogue_url(['debut' => $debut, 'fin' => $fin, 'tri' => 'prix_asc', 'page' => 1])) ?>">&larr; Retour au catalogue</a>
</nav>

<div class="row g-4">
    <div class="col-lg-7">
        <?php if ($v['image_url']): ?>
            <img class="vehicle-hero rounded-4 w-100" src="<?= e(BASE_URL . '/' . $v['image_url']) ?>" alt="<?= e($nom) ?>">
        <?php else: ?>
            <div class="vehicle-hero vehicle-placeholder rounded-4" aria-hidden="true"><?= e(vehicule_initiales($v)) ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3">Caractéristiques</h2>
                <dl class="row spec-list mb-0">
                    <dt class="col-6 col-sm-4">Boîte</dt><dd class="col-6 col-sm-8"><?= e(BOITES[$v['boite_vitesse']] ?? $v['boite_vitesse']) ?></dd>
                    <dt class="col-6 col-sm-4">Carburant</dt><dd class="col-6 col-sm-8"><?= e(CARBURANTS[$v['carburant']] ?? $v['carburant']) ?></dd>
                    <dt class="col-6 col-sm-4">Places</dt><dd class="col-6 col-sm-8"><?= (int)$v['nb_places'] ?></dd>
                    <?php if ($v['annee']): ?>
                        <dt class="col-6 col-sm-4">Année</dt><dd class="col-6 col-sm-8"><?= (int)$v['annee'] ?></dd>
                    <?php endif; ?>
                    <dt class="col-6 col-sm-4">Caution</dt><dd class="col-6 col-sm-8"><?= money((float)$v['caution']) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3">Agence</h2>
                <p class="mb-1 fw-semibold"><?= e($v['agence_nom']) ?></p>
                <p class="text-muted mb-3"><?= e(trim(($v['adresse'] ?? '') . ' · ' . $v['ville'], ' ·')) ?></p>
                <?php if ($whatsapp): ?>
                    <a class="btn btn-success btn-sm" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">Contacter sur WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm booking-box">
            <div class="card-body p-4">
                <h1 class="h3 mb-1"><?= e($nom) ?></h1>
                <p class="price mb-3"><?= money((float)$v['prix_jour']) ?><span class="price-unit"> / jour</span></p>

                <?php if ($erreur): ?>
                    <div class="alert alert-warning py-2"><?= e($erreur) ?></div>
                <?php endif; ?>

                <form method="get" action="<?= BASE_URL ?>/vehicule.php" class="mb-3">
                    <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label" for="debut">Départ</label>
                            <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>" value="<?= e($debut ?? '') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="fin">Retour</label>
                            <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>" value="<?= e($fin ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-primary w-100" type="submit">Vérifier la disponibilité</button>
                        </div>
                    </div>
                </form>

                <?php if ($disponible === true): ?>
                    <div class="alert alert-success py-2 mb-3">
                        Disponible pour <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?>.
                        Total : <strong><?= money((float)$v['prix_jour'] * $nbJours) ?></strong>
                    </div>
                <?php elseif ($disponible === false): ?>
                    <div class="alert alert-danger py-2 mb-3">Déjà réservé sur ces dates. Essayez une autre période.</div>
                <?php endif; ?>

                <?php if ($disponible !== false): ?>
                    <a class="btn btn-primary btn-lg w-100" href="<?= e(vehicule_url('reserver.php', (int)$v['id'], $debut, $fin)) ?>">Réserver</a>
                    <?php if (!is_logged_in()): ?>
                        <p class="small text-muted text-center mt-2 mb-0">Vous devrez vous connecter ou créer un compte gratuit.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
