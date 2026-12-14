<?php
/**
 * Public page of one agency: its cars, with real availability by dates.
 * The agency shares this link on Instagram, WhatsApp and Google: customers who come from it book directly.
 */
require_once __DIR__ . '/config/config.php';

$agence = trouver_agence_publique($pdo, (string)($_GET['a'] ?? ''));
if (!$agence) {
    http_response_code(404);
    $pageTitle = 'Agence introuvable';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container pt-4"><div class="empty-state text-center p-5"><p class="h5">Cette agence n\'existe pas ou n\'est plus proposée.</p>'
       . '<a class="btn btn-primary mt-2" href="' . BASE_URL . '/index.php">Voir toutes les voitures</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$f = lire_filtres($_GET, []);                 // dates, sort and page only (no city on this page)
$f['agence'] = (int)$agence['id'];
$resultat  = rechercher_vehicules($pdo, $f);
$vehicules = $resultat['vehicules'];
$avecDates = $f['debut'] !== null;
$nbJours   = $avecDates ? nb_jours($f['debut'], $f['fin']) : null;
$today     = date('Y-m-d');

$lienPage  = url_absolue(agence_url($agence['slug']));
$whatsapp  = whatsapp_url($agence['whatsapp'] ?: $agence['telephone'], "Bonjour, je vous contacte depuis votre page " . APP_NAME . '.');
$partage   = 'https://wa.me/?text=' . rawurlencode($agence['nom'] . ' : location de voitures à ' . $agence['ville'] . ". Réservez en ligne : $lienPage");
$initiale  = mb_strtoupper(mb_substr($agence['nom'], 0, 1));

$pageTitle       = $agence['nom'] . ', location de voitures à ' . $agence['ville'];
$metaDescription = $agence['description'] ?: ((int)$agence['nb_vehicules'] . ' voitures à louer à ' . $agence['ville'] . '. Disponibilité réelle et prix total affichés.');
$metaImage       = $agence['logo_url'] ? url_absolue(BASE_URL . '/' . $agence['logo_url']) : null;

/** Pagination links keep the agency and the dates. */
$pageUrl = function (int $p) use ($agence, $f): string {
    $q = ['a' => $agence['slug']];
    if ($f['debut'] !== null) { $q['debut'] = $f['debut']; $q['fin'] = $f['fin']; }
    if ($f['tri'] !== 'prix_asc') { $q['tri'] = $f['tri']; }
    if ($p > 1) { $q['page'] = $p; }
    return BASE_URL . '/agence.php?' . http_build_query($q);
};

require __DIR__ . '/includes/header.php';
?>
<section class="agency-hero">
    <div class="container">
        <div class="d-flex flex-wrap gap-4 align-items-center">
            <?php if ($agence['logo_url']): ?>
                <img class="agency-logo" src="<?= e(BASE_URL . '/' . $agence['logo_url']) ?>" alt="Logo de <?= e($agence['nom']) ?>">
            <?php else: ?>
                <div class="agency-logo" aria-hidden="true"><?= e($initiale) ?></div>
            <?php endif; ?>
            <div class="flex-grow-1">
                <h1 class="mb-1"><?= e($agence['nom']) ?></h1>
                <p class="agency-meta"><?= e($agence['adresse'] ?: $agence['ville']) ?><?php if ($agence['horaires']): ?><br><?= e($agence['horaires']) ?><?php endif; ?></p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($whatsapp): ?><a class="btn btn-primary" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a><?php endif; ?>
                <a class="btn btn-light-outline" href="<?= e($partage) ?>" target="_blank" rel="noopener">Partager la page</a>
            </div>
        </div>
        <?php if ($agence['description']): ?><p class="agency-desc mt-3 mb-0"><?= e($agence['description']) ?></p><?php endif; ?>
    </div>
</section>

<div class="container">
    <form class="agency-search" method="get" action="<?= BASE_URL ?>/agence.php">
        <input type="hidden" name="a" value="<?= e($agence['slug']) ?>">
        <div>
            <label class="form-label" for="debut">Départ</label>
            <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>" value="<?= e($f['debut'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="fin">Retour</label>
            <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>" value="<?= e($f['fin'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="tri">Trier par</label>
            <select class="form-select" id="tri" name="tri">
                <?php foreach (TRIS as $val => [$label]): ?><option value="<?= $val ?>" <?= $f['tri'] === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-dark" type="submit">Voir les voitures libres</button>
    </form>

    <?php if ($f['erreur']): ?><div class="alert alert-warning"><?= e($f['erreur']) ?></div><?php endif; ?>

    <div class="results-head">
        <h2 class="results-count"><?= $resultat['total'] ?> voiture<?= $resultat['total'] > 1 ? 's' : '' ?><?= $avecDates ? ' libre' . ($resultat['total'] > 1 ? 's' : '') : '' ?></h2>
        <?php if ($avecDates): ?>
            <span class="results-period num">du <?= e(date('d/m/Y', strtotime($f['debut']))) ?> au <?= e(date('d/m/Y', strtotime($f['fin']))) ?>, <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?></span>
        <?php endif; ?>
    </div>

    <div class="row g-3 g-xl-4">
        <?php foreach ($vehicules as $v): ?>
            <?php require __DIR__ . '/includes/partials/carte_vehicule.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php if (!$vehicules): ?>
        <div class="empty-state text-center p-5">
            <p class="h5 mb-1">Aucune voiture libre<?= $avecDates ? ' à ces dates' : '' ?>.</p>
            <p class="text-muted mb-0">Essayez d'autres dates ou écrivez à l'agence.</p>
        </div>
    <?php endif; ?>

    <?php if ($resultat['pages'] > 1): ?>
        <nav class="mt-4" aria-label="Pages de résultats">
            <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= $resultat['pages']; $p++): ?>
                    <li class="page-item <?= $p === $resultat['page'] ? 'active' : '' ?>"><a class="page-link" href="<?= e($pageUrl($p)) ?>"><?= $p ?></a></li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
