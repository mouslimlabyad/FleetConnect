</main>
<?php if (basename($_SERVER['SCRIPT_NAME']) !== 'application.php'): ?>
<aside class="fc-app-banner" data-bandeau-app hidden aria-label="Application">
    <img src="<?= BASE_URL ?>/assets/icons/icon-192.png" alt="" width="44" height="44">
    <div><strong>FleetConnect sur votre téléphone</strong><span>Réservez en deux gestes, sans passer par le navigateur.</span></div>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/application.php">Installer</a>
    <button type="button" class="fc-app-banner-close" data-fermer-bandeau aria-label="Fermer">&times;</button>
</aside>
<?php endif; ?>
<footer class="fc-footer py-4">
    <div class="container d-flex flex-wrap justify-content-between gap-2 small">
        <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>, un produit <?= e(APP_VENDOR) ?></span>
        <span class="d-flex gap-3"><a href="<?= BASE_URL ?>/application.php">L'application mobile</a><a href="<?= BASE_URL ?>/politique-confidentialite.php">Confidentialité</a></span>
        <span>Agences de location vérifiées au Maroc</span>
    </div>
</footer>
<?php
// Bottom tab bar: only shown inside the installed app on a phone (see style.css, display-mode: standalone)
$ici = basename($_SERVER['SCRIPT_NAME']);
$onglets = [['index.php', 'Voitures', 'M3 13l2-6a2 2 0 0 1 2-1.4h10A2 2 0 0 1 19 7l2 6v5h-2.5M3 13v5h2.5M3 13h18M8 18h8M5.5 18a1.5 1.5 0 1 0 3 0 1.5 1.5 0 0 0-3 0m10 0a1.5 1.5 0 1 0 3 0 1.5 1.5 0 0 0-3 0']];
if (has_role(ROLE_CLIENT)) {
    $onglets[] = ['mes-reservations.php', 'Réservations', 'M7 3v3m10-3v3M4 8h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1m4 9 2 2 4-4'];
    $onglets[] = ['notifications.php', 'Alertes', 'M6 16V11a6 6 0 1 1 12 0v5l2 2H4zm4 4h4'];
} elseif (has_role(ROLE_SUPER)) {
    $onglets[] = ['plateforme/index.php', 'Plateforme', 'M4 20V6l8-3 8 3v14M9 20v-5h6v5M8 9h1m6 0h1M8 12h1m6 0h1'];
} elseif (has_role(ROLE_AGENCE)) {
    $onglets[] = ['admin/index.php', 'Agence', 'M4 20V6l8-3 8 3v14M9 20v-5h6v5M8 9h1m6 0h1M8 12h1m6 0h1'];
}
$onglets[] = is_logged_in()
    ? ['profil.php', 'Compte', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8m-7 8a7 7 0 0 1 14 0']
    : ['login.php', 'Connexion', 'M10 17l5-5-5-5m5 5H3m12-9h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4'];
?>
<nav class="fc-tabbar" aria-label="Navigation de l'application">
    <?php foreach ($onglets as [$href, $nom, $d]): $actif = $ici === basename($href) && !str_contains($href, '/'); ?>
        <a href="<?= BASE_URL ?>/<?= $href ?>"<?= $actif ? ' aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="<?= $d ?>" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span><?= $nom ?><?php if ($href === 'notifications.php' && !empty($nbNotif)): ?> <b class="badge-count"><?= (int)$nbNotif ?></b><?php endif; ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<script src="<?= BASE_URL ?>/assets/js/pwa.js" data-base="<?= e(BASE_URL) ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/date-fr.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
