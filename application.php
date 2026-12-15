<?php
/** "L'application": install FleetConnect on the phone (Android / iPhone / computer). */
require_once __DIR__ . '/config/config.php';
$pageTitle = "L'application mobile";
$metaDescription = "Installez FleetConnect sur votre téléphone : réservez une voiture de location au Maroc et suivez vos réservations, comme dans une application.";
require __DIR__ . '/includes/header.php';
?>
<section class="app-hero">
    <div class="container">
        <div class="row align-items-end g-4">
            <div class="col-lg-7 pb-lg-5">
                <h1>FleetConnect dans votre poche</h1>
                <p class="mt-3">Les voitures des agences vérifiées, vos réservations et les réponses des agences, depuis l'écran d'accueil de votre téléphone. Gratuit, sans passer par un store, moins de 1 Mo.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <div data-installer hidden><button type="button" class="btn btn-primary btn-lg">Installer l'application</button></div>
                    <p class="mb-0 text-white" data-installee hidden><strong>L'application est installée sur cet appareil.</strong></p>
                    <a class="btn btn-outline-light btn-lg" href="#installer">Comment l'installer</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="app-phone" aria-hidden="true">
                    <div class="bar"><i></i>FleetConnect</div>
                    <div class="card-m"><b></b><div><span></span><span></span><em></em></div></div>
                    <div class="card-m"><b></b><div><span></span><span></span><em></em></div></div>
                    <div class="card-m"><b></b><div><span></span><span></span><em></em></div></div>
                    <div class="tabs"><i></i><i></i><i></i><i></i></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container py-5" id="installer">
    <div class="row g-4">
        <section class="col-md-6">
            <div class="panel p-4 h-100">
                <h2 class="h4 mb-3">Android (Chrome, Samsung Internet)</h2>
                <ol class="app-steps">
                    <li><span>Ouvrez cette page dans Chrome.</span></li>
                    <li><span>Touchez « Installer l'application » en haut de la page, ou le menu <strong>⋮</strong> puis « Installer l'application ».</span></li>
                    <li><span>Confirmez : l'icône FleetConnect apparaît sur l'écran d'accueil.</span></li>
                </ol>
            </div>
        </section>
        <section class="col-md-6">
            <div class="panel p-4 h-100">
                <h2 class="h4 mb-3">iPhone et iPad (Safari)</h2>
                <p class="alert alert-warning py-2 small" data-ios hidden>Vous êtes sur iPhone : suivez ces trois étapes dans Safari.</p>
                <ol class="app-steps">
                    <li><span>Ouvrez cette page dans <strong>Safari</strong>.</span></li>
                    <li><span>Touchez le bouton <strong>Partager</strong> (le carré avec une flèche vers le haut).</span></li>
                    <li><span>Choisissez « <strong>Sur l'écran d'accueil</strong> », puis « Ajouter ».</span></li>
                </ol>
            </div>
        </section>
    </div>
    <section class="mt-5">
        <h2 class="h4 mb-3">Ce que l'application change</h2>
        <div class="row g-3">
            <div class="col-md-4"><div class="panel p-3 h-100"><strong>Plein écran</strong><p class="text-muted mb-0 mt-1">Pas de barre d'adresse : un menu en bas de l'écran avec les voitures, vos réservations, vos alertes et votre compte.</p></div></div>
            <div class="col-md-4"><div class="panel p-3 h-100"><strong>Rapide</strong><p class="text-muted mb-0 mt-1">Le design et les photos déjà vues restent sur le téléphone : les pages s'ouvrent plus vite, même en 3G.</p></div></div>
            <div class="col-md-4"><div class="panel p-3 h-100"><strong>Toujours à jour</strong><p class="text-muted mb-0 mt-1">Disponibilités et réservations viennent toujours du serveur. Sans réseau, l'application vous le dit au lieu d'afficher une erreur.</p></div></div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
