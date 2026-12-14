<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Location de voitures';
$villes    = villes_disponibles($pdo);
$f         = lire_filtres($_GET, $villes);
$resultat  = rechercher_vehicules($pdo, $f);
$vehicules = $resultat['vehicules'];
$avecDates = $f['debut'] !== null;
$nbJours   = $avecDates ? nb_jours($f['debut'], $f['fin']) : null;
$today     = date('Y-m-d');

require __DIR__ . '/includes/header.php';
?>
<section class="hero rounded-4 p-4 p-lg-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-5">
            <p class="hero-kicker mb-2">Agences vérifiées au Maroc</p>
            <h1 class="hero-title mb-3">Louez la bonne voiture, aux bonnes dates.</h1>
            <p class="hero-text mb-0">Disponibilité réelle, prix total affiché avant de réserver, réponse directe de l'agence.</p>
        </div>
        <div class="col-lg-7">
            <form class="search-card card border-0 shadow-sm" method="get" action="<?= BASE_URL ?>/index.php">
                <div class="card-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="ville">Ville</label>
                            <select class="form-select" id="ville" name="ville">
                                <option value="">Toutes</option>
                                <?php foreach ($villes as $v): ?>
                                    <option value="<?= e($v) ?>" <?= $f['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="debut">Départ</label>
                            <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>"
                                   value="<?= e($f['debut'] ?? ($_GET['debut'] ?? '')) ?>">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="fin">Retour</label>
                            <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>"
                                   value="<?= e($f['fin'] ?? ($_GET['fin'] ?? '')) ?>">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary w-100 btn-lg" type="submit">Voir les voitures disponibles</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<?php if ($f['erreur']): ?>
    <div class="alert alert-warning"><?= e($f['erreur']) ?> Les résultats ci-dessous ne tiennent pas compte des dates.</div>
<?php endif; ?>

<div class="row g-4">
    <aside class="col-lg-3">
        <form class="card border-0 shadow-sm filters" method="get" action="<?= BASE_URL ?>/index.php">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3">Filtres</h2>
                <?php foreach (['ville', 'debut', 'fin'] as $k): if ($f[$k] !== null): ?>
                    <input type="hidden" name="<?= $k ?>" value="<?= e($f[$k]) ?>">
                <?php endif; endforeach; ?>

                <label class="form-label" for="prix_max">Prix max / jour (MAD)</label>
                <input class="form-control mb-3" type="number" min="1" step="10" id="prix_max" name="prix_max"
                       value="<?= e($f['prix_max'] !== null ? (string)$f['prix_max'] : '') ?>" placeholder="ex. 400">

                <label class="form-label" for="boite">Boîte de vitesse</label>
                <select class="form-select mb-3" id="boite" name="boite">
                    <option value="">Toutes</option>
                    <?php foreach (BOITES as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $f['boite'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label" for="carburant">Carburant</label>
                <select class="form-select mb-3" id="carburant" name="carburant">
                    <option value="">Tous</option>
                    <?php foreach (CARBURANTS as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $f['carburant'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label" for="places">Places minimum</label>
                <select class="form-select mb-3" id="places" name="places">
                    <option value="">Indifférent</option>
                    <?php foreach ([4, 5, 7] as $n): ?>
                        <option value="<?= $n ?>" <?= $f['places'] === $n ? 'selected' : '' ?>><?= $n ?> places et +</option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label" for="tri">Trier par</label>
                <select class="form-select mb-3" id="tri" name="tri">
                    <?php foreach (TRIS as $val => [$label]): ?>
                        <option value="<?= $val ?>" <?= $f['tri'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <button class="btn btn-dark w-100" type="submit">Appliquer</button>
                <a class="btn btn-link w-100 mt-1" href="<?= BASE_URL ?>/index.php">Réinitialiser</a>
            </div>
        </form>
    </aside>

    <section class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline mb-3 gap-2">
            <h2 class="h5 mb-0">
                <?= $resultat['total'] ?> véhicule<?= $resultat['total'] > 1 ? 's' : '' ?>
                <?= $avecDates ? 'disponible' . ($resultat['total'] > 1 ? 's' : '') : '' ?>
            </h2>
            <?php if ($avecDates): ?>
                <span class="text-muted small">
                    Du <?= e(date('d/m/Y', strtotime($f['debut']))) ?> au <?= e(date('d/m/Y', strtotime($f['fin']))) ?>
                    (<?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?>)
                </span>
            <?php else: ?>
                <span class="text-muted small">Choisissez vos dates pour voir la disponibilité et le prix total.</span>
            <?php endif; ?>
        </div>

        <div class="row g-4">
        <?php foreach ($vehicules as $v): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <article class="card vehicle-card h-100 border-0 shadow-sm">
                    <?php if ($v['image_url']): ?>
                        <img class="vehicle-img card-img-top" src="<?= e(BASE_URL . '/' . $v['image_url']) ?>"
                             alt="<?= e($v['marque'] . ' ' . $v['modele']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="vehicle-img vehicle-placeholder" aria-hidden="true"><?= e(vehicule_initiales($v)) ?></div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h3 class="h5 mb-1"><?= e($v['marque'] . ' ' . $v['modele']) ?></h3>
                        <p class="text-muted small mb-2"><?= e($v['agence_nom']) ?> · <?= e($v['ville']) ?></p>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge chip"><?= e(BOITES[$v['boite_vitesse']] ?? $v['boite_vitesse']) ?></span>
                            <span class="badge chip"><?= e(CARBURANTS[$v['carburant']] ?? $v['carburant']) ?></span>
                            <span class="badge chip"><?= (int)$v['nb_places'] ?> places</span>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0 pt-0">
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <div>
                                <div class="price"><?= money((float)$v['prix_jour']) ?><span class="price-unit"> / jour</span></div>
                                <?php if ($avecDates): ?>
                                    <div class="small text-muted">Total : <strong><?= money((float)$v['prix_jour'] * $nbJours) ?></strong></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-grid gap-2 d-sm-flex">
                            <a class="btn btn-outline-secondary flex-fill" href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>">Détails</a>
                            <a class="btn btn-primary flex-fill" href="<?= e(vehicule_url('reserver.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>">Réserver</a>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
        </div>

        <?php if (!$vehicules): ?>
            <div class="empty-state text-center p-5 rounded-4">
                <p class="h6 mb-1">Aucun véhicule ne correspond à votre recherche.</p>
                <p class="text-muted mb-3">Essayez d'autres dates ou retirez un filtre.</p>
                <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/index.php">Voir tout le catalogue</a>
            </div>
        <?php endif; ?>

        <?php if ($resultat['pages'] > 1): ?>
            <nav class="mt-4" aria-label="Pagination">
                <ul class="pagination justify-content-center">
                    <?php for ($p = 1; $p <= $resultat['pages']; $p++): ?>
                        <li class="page-item <?= $p === $resultat['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(catalogue_url($f, ['page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </section>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
