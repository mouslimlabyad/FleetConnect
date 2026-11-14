<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Catalogue';

// Only active vehicles of agencies with a valid subscription
$sql = "SELECT v.*, a.nom AS agence_nom, a.ville
        FROM vehicules v
        JOIN agences a ON a.id = v.id_agence
        WHERE v.statut = 'actif' AND a.actif = 1
          AND a.statut_abonnement IN ('essai','actif')
        ORDER BY v.prix_jour ASC";
$vehicules = $pdo->query($sql)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4">Nos véhicules disponibles</h1>
<div class="row g-4">
<?php foreach ($vehicules as $v): ?>
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card vehicle-card h-100">
            <div class="card-body">
                <h2 class="h5"><?= e($v['marque'] . ' ' . $v['modele']) ?></h2>
                <p class="text-muted mb-2"><?= e($v['agence_nom']) ?> - <?= e($v['ville']) ?></p>
                <span class="badge text-bg-secondary"><?= e($v['boite_vitesse']) ?></span>
                <span class="badge text-bg-secondary"><?= e($v['carburant']) ?></span>
                <span class="badge text-bg-secondary"><?= (int)$v['nb_places'] ?> places</span>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <strong><?= money((float)$v['prix_jour']) ?> / jour</strong>
                <a href="#" class="btn btn-primary btn-sm disabled">Réserver</a>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$vehicules): ?>
    <p class="text-muted">Aucun véhicule disponible pour le moment.</p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
