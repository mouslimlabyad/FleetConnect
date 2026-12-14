<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Location de voitures au Maroc';
$villes    = villes_disponibles($pdo);
$f         = lire_filtres($_GET, $villes);
$resultat  = rechercher_vehicules($pdo, $f);
$vehicules = $resultat['vehicules'];
$avecDates = $f['debut'] !== null;
$nbJours   = $avecDates ? nb_jours($f['debut'], $f['fin']) : null;
$today     = date('Y-m-d');
$total     = $resultat['total'];
$filtresActifs = count(array_filter([$f['boite'], $f['carburant'], $f['places'], $f['prix_max']], fn($x) => $x !== null));

require __DIR__ . '/includes/header.php';
?>
<section class="road">
    <div class="container">
        <h1 class="road-title">Trouvez une voiture libre à vos dates.</h1>
        <p class="road-text">Des agences locales vérifiées. Le prix total et la caution sont affichés avant de réserver.</p>

        <form class="search-bar" method="get" action="<?= BASE_URL ?>/index.php" role="search">
            <div class="search-field">
                <label for="ville">Ville</label>
                <select class="form-select" id="ville" name="ville">
                    <option value="">Toutes les villes</option>
                    <?php foreach ($villes as $v): ?>
                        <option value="<?= e($v) ?>" <?= $f['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="search-field">
                <label for="debut">Départ</label>
                <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>"
                       value="<?= e($f['debut'] ?? (string)($_GET['debut'] ?? '')) ?>">
            </div>
            <div class="search-field">
                <label for="fin">Retour</label>
                <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>"
                       value="<?= e($f['fin'] ?? (string)($_GET['fin'] ?? '')) ?>">
            </div>
            <button class="btn btn-primary" type="submit">Voir les voitures libres</button>
        </form>
    </div>
</section>

<div class="container">
    <?php if ($f['erreur']): ?>
        <div class="alert alert-warning"><?= e($f['erreur']) ?> Les résultats ne tiennent pas compte des dates.</div>
    <?php endif; ?>

    <div class="row g-4">
        <section class="col-lg-9 order-1 order-lg-2" aria-labelledby="resultats">
            <div class="results-head">
                <h2 class="results-count" id="resultats">
                    <?= $total ?> voiture<?= $total > 1 ? 's' : '' ?><?= $avecDates ? ' libre' . ($total > 1 ? 's' : '') : '' ?>
                </h2>
                <?php if ($avecDates): ?>
                    <span class="results-period num">
                        du <?= e(date('d/m/Y', strtotime($f['debut']))) ?> au <?= e(date('d/m/Y', strtotime($f['fin']))) ?>,
                        <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?>
                    </span>
                <?php else: ?>
                    <span class="results-period">Choisissez vos dates pour voir le prix total.</span>
                <?php endif; ?>
            </div>

            <div class="row g-3 g-xl-4">
            <?php foreach ($vehicules as $v): ?>
                <div class="col-12 col-sm-6 col-xl-4">
                    <article class="vehicle-card">
                        <a class="vehicle-media d-block" href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>" tabindex="-1" aria-hidden="true">
                            <?= vehicule_media($v) ?>
                            <?php if ($avecDates): ?><span class="badge-free">Libre</span><?php endif; ?>
                        </a>
                        <div class="vehicle-body">
                            <h3 class="vehicle-name">
                                <a class="text-reset text-decoration-none" href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>"><?= e($v['marque'] . ' ' . $v['modele']) ?></a>
                            </h3>
                            <p class="vehicle-agency"><?= e($v['agence_nom']) ?>, <?= e($v['ville']) ?></p>
                            <span class="chip"><?= e(BOITES[$v['boite_vitesse']] ?? $v['boite_vitesse']) ?></span>
                            <span class="chip"><?= e(CARBURANTS[$v['carburant']] ?? $v['carburant']) ?></span>
                            <span class="chip"><?= (int)$v['nb_places'] ?> places</span>
                        </div>
                        <div class="vehicle-foot">
                            <div class="price"><?= money((float)$v['prix_jour']) ?> <span class="price-unit">/ jour</span></div>
                            <?php if ($avecDates): ?>
                                <div class="price-total">Total pour <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?> : <strong><?= money((float)$v['prix_jour'] * $nbJours) ?></strong></div>
                            <?php endif; ?>
                            <a class="btn btn-primary" href="<?= e(vehicule_url('reserver.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>">Réserver</a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
            </div>

            <?php if (!$vehicules): ?>
                <div class="empty-state text-center p-5">
                    <p class="h5 mb-1">Aucune voiture ne correspond à cette recherche.</p>
                    <p class="text-muted mb-3">Changez les dates ou retirez un filtre.</p>
                    <a class="btn btn-ghost" href="<?= BASE_URL ?>/index.php">Voir toutes les voitures</a>
                </div>
            <?php endif; ?>

            <?php if ($resultat['pages'] > 1): ?>
                <nav class="mt-4" aria-label="Pages de résultats">
                    <ul class="pagination justify-content-center">
                        <?php for ($p = 1; $p <= $resultat['pages']; $p++): ?>
                            <li class="page-item <?= $p === $resultat['page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(catalogue_url($f, ['page' => $p])) ?>" <?= $p === $resultat['page'] ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </section>

        <aside class="col-lg-3 order-2 order-lg-1">
            <details class="filters" id="filtres" <?= $filtresActifs ? 'open' : '' ?>>
                <summary>Affiner la recherche<?= $filtresActifs ? ' (' . $filtresActifs . ')' : '' ?></summary>
                <form class="filters-body" method="get" action="<?= BASE_URL ?>/index.php">
                    <?php foreach (['ville', 'debut', 'fin'] as $k): if ($f[$k] !== null): ?>
                        <input type="hidden" name="<?= $k ?>" value="<?= e($f[$k]) ?>">
                    <?php endif; endforeach; ?>

                    <label class="form-label" for="prix_max">Prix maximum par jour (MAD)</label>
                    <input class="form-control mb-3" type="number" min="1" step="10" id="prix_max" name="prix_max"
                           value="<?= e($f['prix_max'] !== null ? (string)$f['prix_max'] : '') ?>" placeholder="400">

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

                    <label class="form-label" for="places">Places</label>
                    <select class="form-select mb-3" id="places" name="places">
                        <option value="">Peu importe</option>
                        <?php foreach ([4, 5, 7] as $n): ?>
                            <option value="<?= $n ?>" <?= $f['places'] === $n ? 'selected' : '' ?>><?= $n ?> places ou plus</option>
                        <?php endforeach; ?>
                    </select>

                    <label class="form-label" for="tri">Trier par</label>
                    <select class="form-select mb-3" id="tri" name="tri">
                        <?php foreach (TRIS as $val => [$label]): ?>
                            <option value="<?= $val ?>" <?= $f['tri'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button class="btn btn-dark w-100" type="submit">Appliquer les filtres</button>
                    <a class="btn btn-link w-100 mt-1 text-muted" href="<?= e(catalogue_url(['ville' => $f['ville'], 'debut' => $f['debut'], 'fin' => $f['fin'], 'tri' => 'prix_asc', 'page' => 1])) ?>">Effacer les filtres</a>
                </form>
            </details>
        </aside>
    </div>
</div>
<script>
    // Filters open by default on large screens, folded under the results on phones.
    if (window.matchMedia('(min-width: 992px)').matches) document.getElementById('filtres').open = true;
</script>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
