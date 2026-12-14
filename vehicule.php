<?php
require_once __DIR__ . '/config/config.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$v  = $id ? trouver_vehicule_public($pdo, $id) : null;

if (!$v) {
    http_response_code(404);
    $pageTitle = 'Véhicule introuvable';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container pt-4"><div class="empty-state text-center p-5"><p class="h5">Cette voiture n\'existe pas ou n\'est plus proposée.</p>'
       . '<a class="btn btn-primary mt-2" href="' . BASE_URL . '/index.php">Voir les voitures</a></div></div>';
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
<div class="container pt-4">
<nav aria-label="Fil d'Ariane" class="mb-3">
    <a href="<?= e(catalogue_url(['debut' => $debut, 'fin' => $fin, 'tri' => 'prix_asc', 'page' => 1])) ?>">Retour aux voitures</a>
</nav>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="vehicle-hero"><?= vehicule_media($v) ?></div>

        <div class="panel mt-4">
            <div class="p-4">
                <h2 class="panel-title">Caractéristiques</h2>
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

        <div class="panel mt-4">
            <div class="p-4">
                <h2 class="panel-title">L'agence</h2>
                <p class="mb-1 fw-semibold"><a class="text-reset" href="<?= e(agence_url($v['agence_slug'])) ?>"><?= e($v['agence_nom']) ?></a></p>
                <p class="text-muted mb-3"><?= e(trim(($v['adresse'] ?? '') !== '' ? $v['adresse'] : $v['ville'])) ?></p>
                <?php if ($whatsapp): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">Écrire à l'agence sur WhatsApp</a>
                    <a class="btn btn-link btn-sm" href="<?= e(agence_url($v['agence_slug'])) ?>">Toutes les voitures de l'agence</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel booking-box">
            <div class="p-4">
                <h1 class="h3 mb-1"><?= e($nom) ?></h1>
                <p class="text-muted mb-2"><?= e($v['agence_nom']) ?>, <?= e($v['ville']) ?></p>
                <p class="price mb-4"><?= money((float)$v['prix_jour']) ?> <span class="price-unit">/ jour</span></p>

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
                            <button class="btn btn-ghost w-100" type="submit">Vérifier ces dates</button>
                        </div>
                    </div>
                </form>

                <?php if ($disponible === true): ?>
                    <div class="alert alert-success py-2 mb-3">
                        <span class="badge-free">Libre</span> Disponible pour <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?>.
                        Total : <strong><?= money((float)$v['prix_jour'] * $nbJours) ?></strong>
                    </div>
                <?php elseif ($disponible === false): ?>
                    <div class="alert alert-danger py-2 mb-3"><span class="badge-busy">Occupée</span> Déjà réservé sur ces dates. Essayez une autre période.</div>
                <?php endif; ?>

                <?php if ($disponible !== false): ?>
                    <a class="btn btn-primary btn-lg w-100" href="<?= e(vehicule_url('reserver.php', (int)$v['id'], $debut, $fin)) ?>">Réserver cette voiture</a>
                    <?php if (!is_logged_in()): ?>
                        <p class="small text-muted text-center mt-2 mb-0">Vous devrez vous connecter ou créer un compte gratuit.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
