<?php
/**
 * Rental contract, printable. The agency prints it or saves it as PDF from the browser
 * (Ctrl+P, "Enregistrer au format PDF"): no PDF library needed on the server.
 */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'contrats.gerer');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$r  = $id ? reservation_agence($pdo, $idAgence, $id) : null;
if (!$r || !in_array($r['statut_reservation'], ['validee', 'terminee'], true)) {
    flash('warning', 'Le contrat est disponible pour une réservation confirmée.');
    redirect('admin/reservations.php');
}
$etats  = etats_reservation($pdo, (int)$r['id']);
$numero = contrat_numero($r);
$d      = fn(?string $date) => $date ? date('d/m/Y', strtotime($date)) : '';
$vide   = '<span class="blank"></span>';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Contrat <?= e($numero) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/contrat.css" rel="stylesheet">
</head>
<body>
<div class="toolbar">
    <button type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button>
    <a href="<?= BASE_URL ?>/admin/reservation.php?id=<?= (int)$r['id'] ?>">Retour à la réservation</a>
</div>

<article class="sheet">
    <header class="sheet-head">
        <div>
            <p class="agency"><?= e($r['agence_nom']) ?></p>
            <p class="small"><?= e($r['agence_adresse'] ?? $r['agence_ville']) ?><br><?= e($r['agence_tel'] ?? '') ?><?= $r['agence_email'] ? '<br>' . e($r['agence_email']) : '' ?></p>
        </div>
        <div class="right">
            <h1>Contrat de location</h1>
            <p class="num">N° <?= e($numero) ?><br>Établi le <?= e(date('d/m/Y')) ?></p>
        </div>
    </header>

    <section class="cols">
        <div>
            <h2>Locataire et conducteur</h2>
            <table>
                <tr><th>Client</th><td><?= e($r['client_nom']) ?></td></tr>
                <tr><th>Téléphone</th><td><?= e($r['client_tel'] ?? '') ?: $vide ?></td></tr>
                <tr><th>Conducteur</th><td><?= $r['conducteur_nom'] ? e($r['conducteur_nom']) : $vide ?></td></tr>
                <tr><th>CIN / passeport</th><td><?= $r['conducteur_piece'] ? e($r['conducteur_piece']) : $vide ?></td></tr>
                <tr><th>Permis</th><td><?= $r['conducteur_permis'] ? e($r['conducteur_permis']) : $vide ?></td></tr>
            </table>
        </div>
        <div>
            <h2>Véhicule</h2>
            <table>
                <tr><th>Modèle</th><td><?= e($r['marque'] . ' ' . $r['modele']) ?></td></tr>
                <tr><th>Immatriculation</th><td><?= e($r['immatriculation']) ?></td></tr>
                <tr><th>Boîte, carburant</th><td><?= e(BOITES[$r['boite_vitesse']] ?? '') ?>, <?= e(CARBURANTS[$r['v_carburant']] ?? '') ?></td></tr>
            </table>
        </div>
    </section>

    <section>
        <h2>Durée et prix</h2>
        <table class="grid">
            <thead><tr><th>Départ</th><th>Retour</th><th>Durée</th><th>Prix par jour</th><th>Total</th></tr></thead>
            <tbody><tr class="num">
                <td><?= e($d($r['date_debut'])) ?></td>
                <td><?= e($d($r['date_fin'])) ?></td>
                <td><?= (int)$r['nb_jours'] ?> jour<?= (int)$r['nb_jours'] > 1 ? 's' : '' ?></td>
                <td><?= e(money((float)$r['prix_total'] / max(1, (int)$r['nb_jours']))) ?></td>
                <td><strong><?= e(money((float)$r['prix_total'])) ?></strong></td>
            </tr></tbody>
        </table>
        <p class="small">Caution : <?= e(money((float)($r['caution_montant'] ?? $r['v_caution']))) ?>, <?= e(mb_strtolower(CAUTION_STATUTS[$r['caution_statut']])) ?>. Elle est rendue au retour du véhicule, déduction faite des dommages, du carburant manquant et des frais prévus ci-dessous.</p>
    </section>

    <section>
        <h2>État du véhicule</h2>
        <table class="grid">
            <thead><tr><th></th><th>Kilométrage</th><th>Carburant</th><th>Propreté</th><th>Remarques</th></tr></thead>
            <tbody>
            <?php foreach (['depart' => 'Départ', 'retour' => 'Retour'] as $t => $label): $e = $etats[$t]; ?>
                <tr>
                    <th><?= $label ?></th>
                    <td class="num"><?= $e ? number_format((int)$e['kilometrage'], 0, ',', "\u{202F}") . ' km' : $vide ?></td>
                    <td><?= $e ? e(carburant_libelle((int)$e['carburant'])) : $vide ?></td>
                    <td><?= $e ? e(PROPRETE[$e['proprete']]) : $vide ?></td>
                    <td><?= $e && $e['remarques'] ? e($e['remarques']) : ($e ? 'Aucune' : $vide) ?><?= $e && $e['photos'] ? ' (' . count($e['photos']) . ' photo' . (count($e['photos']) > 1 ? 's' : '') . ' datée' . (count($e['photos']) > 1 ? 's' : '') . ')' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>Conditions principales</h2>
        <ol class="terms">
            <li>Le véhicule est rendu à la date et au lieu prévus, avec le même niveau de carburant qu'au départ.</li>
            <li>Le locataire est responsable des amendes, péages et infractions commises pendant la location.</li>
            <li>Tout dommage, accident ou vol est signalé immédiatement à l'agence.</li>
            <li>Seul le conducteur désigné ci-dessus est autorisé à conduire le véhicule.</li>
            <li>Les conditions générales complètes de l'agence s'appliquent.</li>
        </ol>
    </section>

    <section class="cols signatures">
        <div><p>Pour l'agence</p><div class="sign"></div></div>
        <div><p>Le locataire, « lu et approuvé »</p><div class="sign"></div></div>
    </section>
    <footer class="small">Contrat généré par <?= e(APP_NAME) ?>. Les données personnelles servent uniquement à l'exécution du contrat.</footer>
</article>
</body>
</html>
