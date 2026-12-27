<?php
/** Add or edit a vehicle of the current agency (with photo upload). */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'flotte.modifier');
$racine   = dirname(__DIR__);

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$existant = $id ? vehicule_agence($pdo, $idAgence, $id) : null;
if ($id && (!$existant || $existant['statut'] === 'archive')) {
    flash('warning', 'Voiture introuvable.');
    redirect('admin/vehicules.php');
}

$limite  = limite_flotte($pdo, $idAgence);
$plein   = !$existant && $limite['max'] !== null && $limite['utilises'] >= $limite['max'];
$d       = $existant ?? ['marque' => '', 'modele' => '', 'immatriculation' => '', 'annee' => '', 'carburant' => 'diesel',
                         'boite_vitesse' => 'manuelle', 'nb_places' => 5, 'prix_jour' => '', 'caution' => '', 'statut' => 'actif', 'image_url' => null,
                         'kilometrage' => '', 'assurance_fin' => '', 'visite_technique_fin' => '', 'vignette_annee' => ''];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if ($plein) {
        $erreurs['_'] = "Votre offre {$limite['plan']} permet {$limite['max']} voitures. Passez à l'offre supérieure pour en ajouter.";
    } else {
        [$d, $erreurs] = valider_vehicule($_POST);
        $d['image_url'] = $existant['image_url'] ?? null;
        $supprimerPhoto = !empty($_POST['supprimer_photo']);

        if (!$erreurs) {
            [$photo, $erreurPhoto] = enregistrer_photo($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], $racine);
            if ($erreurPhoto) {
                $erreurs['photo'] = $erreurPhoto;
            }
        }
        if (!$erreurs) {
            $ancienne = $existant['image_url'] ?? null;
            if ($photo !== null) {
                $d['image_url'] = $photo;
            } elseif ($supprimerPhoto) {
                $d['image_url'] = null;
            }
            $valeurs = [$d['marque'], $d['modele'], $d['immatriculation'], $d['annee'] !== '' ? (int)$d['annee'] : null,
                        $d['carburant'], $d['boite_vitesse'], (int)$d['nb_places'], $d['prix_jour'],
                        $d['caution'], $d['statut'], $d['image_url'],
                        $d['kilometrage'] !== '' ? (int)$d['kilometrage'] : null,
                        $d['assurance_fin'] !== '' ? $d['assurance_fin'] : null,
                        $d['visite_technique_fin'] !== '' ? $d['visite_technique_fin'] : null,
                        $d['vignette_annee'] !== '' ? (int)$d['vignette_annee'] : null];
            try {
                if ($existant) {
                    $sql = 'UPDATE vehicules SET marque=?, modele=?, immatriculation=?, annee=?, carburant=?, boite_vitesse=?,
                            nb_places=?, prix_jour=?, caution=?, statut=?, image_url=?, kilometrage=?, assurance_fin=?,
                            visite_technique_fin=?, vignette_annee=? WHERE id=? AND id_agence=? AND statut <> \'archive\'';
                    $pdo->prepare($sql)->execute([...$valeurs, $existant['id'], $idAgence]);
                    journaliser($pdo, 'flotte.modifier', $idAgence, 'vehicule', (int)$existant['id'],
                                $d['marque'] . ' ' . $d['modele'] . ', ' . $d['immatriculation'] . ' : ' . journal_vehicule_diff($existant, $d));
                    flash('success', 'Voiture mise à jour.');
                    if ($d['statut'] !== $existant['statut']) signaler_conflits($pdo, $idAgence, (int)$existant['id']);
                } else {
                    $sql = 'INSERT INTO vehicules (marque, modele, immatriculation, annee, carburant, boite_vitesse, nb_places,
                            prix_jour, caution, statut, image_url, kilometrage, assurance_fin, visite_technique_fin, vignette_annee, id_agence, date_entree)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                    $pdo->prepare($sql)->execute([...$valeurs, $idAgence, date('Y-m-d')]);
                    journaliser($pdo, 'flotte.ajouter', $idAgence, 'vehicule', (int)$pdo->lastInsertId(),
                                $d['marque'] . ' ' . $d['modele'] . ', ' . $d['immatriculation'] . ', ' . money((float)$d['prix_jour']) . ' par jour');
                    flash('success', 'Voiture ajoutée. Elle est visible sur le site si son statut est « En location ».');
                }
                if ($ancienne && $ancienne !== $d['image_url']) {
                    supprimer_photo($ancienne, $racine);
                }
                redirect('admin/vehicules.php');
            } catch (PDOException $e) {
                if ($photo !== null) {
                    supprimer_photo($photo, $racine);           // do not keep orphan files
                }
                if ($e->getCode() === '23000') {
                    $erreurs['immatriculation'] = 'Cette immatriculation existe déjà dans votre flotte.';
                } else {
                    error_log('Vehicle save error: ' . $e->getMessage());
                    $erreurs['_'] = "L'enregistrement a échoué. Réessayez.";
                }
            }
        }
    }
}

$pageTitle = $existant ? 'Modifier la voiture' : 'Ajouter une voiture';
$adminPage = 'vehicules';
require __DIR__ . '/../includes/admin_header.php';

$champ = function (string $nom) use ($erreurs): string {
    return isset($erreurs[$nom]) ? ' is-invalid' : '';
};
$aide = function (string $nom) use ($erreurs): void {
    if (isset($erreurs[$nom])) echo '<div class="invalid-feedback">' . e($erreurs[$nom]) . '</div>';
};
?>
<div class="admin-head">
    <div>
        <h1><?= e($pageTitle) ?></h1>
        <p><a href="<?= BASE_URL ?>/admin/vehicules.php">Retour à la flotte</a></p>
    </div>
</div>

<?php if (isset($erreurs['_'])): ?><div class="alert alert-danger"><?= e($erreurs['_']) ?></div><?php endif; ?>
<?php if ($plein && !isset($erreurs['_'])): ?>
    <div class="alert alert-warning">Votre offre <?= e($limite['plan']) ?> permet <?= $limite['max'] ?> voitures, toutes utilisées.</div>
<?php endif; ?>

<form class="glass glass-pad" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="marque">Marque</label>
            <input class="form-control<?= $champ('marque') ?>" id="marque" name="marque" maxlength="60" required value="<?= e((string)$d['marque']) ?>" placeholder="Dacia">
            <?php $aide('marque'); ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="modele">Modèle</label>
            <input class="form-control<?= $champ('modele') ?>" id="modele" name="modele" maxlength="60" required value="<?= e((string)$d['modele']) ?>" placeholder="Logan">
            <?php $aide('modele'); ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="immatriculation">Immatriculation</label>
            <input class="form-control<?= $champ('immatriculation') ?>" id="immatriculation" name="immatriculation" maxlength="30" required value="<?= e((string)$d['immatriculation']) ?>" placeholder="12345-A-6">
            <?php $aide('immatriculation'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="annee">Année</label>
            <input class="form-control<?= $champ('annee') ?>" id="annee" name="annee" inputmode="numeric" value="<?= e((string)$d['annee']) ?>" placeholder="2024">
            <?php $aide('annee'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="carburant">Carburant</label>
            <select class="form-select<?= $champ('carburant') ?>" id="carburant" name="carburant">
                <?php foreach (CARBURANTS as $val => $label): ?><option value="<?= $val ?>" <?= $d['carburant'] === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <?php $aide('carburant'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="boite_vitesse">Boîte</label>
            <select class="form-select<?= $champ('boite_vitesse') ?>" id="boite_vitesse" name="boite_vitesse">
                <?php foreach (BOITES as $val => $label): ?><option value="<?= $val ?>" <?= $d['boite_vitesse'] === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <?php $aide('boite_vitesse'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="nb_places">Places</label>
            <input class="form-control<?= $champ('nb_places') ?>" id="nb_places" name="nb_places" type="number" min="2" max="9" value="<?= e((string)$d['nb_places']) ?>">
            <?php $aide('nb_places'); ?>
        </div>
        <div class="col-6 col-md-4">
            <label class="form-label" for="prix_jour">Prix par jour (MAD)</label>
            <input class="form-control<?= $champ('prix_jour') ?>" id="prix_jour" name="prix_jour" inputmode="decimal" required value="<?= e(prix_champ($d['prix_jour'])) ?>" placeholder="300">
            <?php $aide('prix_jour'); ?>
        </div>
        <div class="col-6 col-md-4">
            <label class="form-label" for="caution">Caution (MAD)</label>
            <input class="form-control<?= $champ('caution') ?>" id="caution" name="caution" inputmode="decimal" value="<?= e(prix_champ($d['caution'])) ?>" placeholder="4000">
            <?php $aide('caution'); ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="statut">Statut</label>
            <select class="form-select<?= $champ('statut') ?>" id="statut" name="statut">
                <option value="actif" <?= $d['statut'] === 'actif' ? 'selected' : '' ?>>En location (visible sur le site)</option>
                <option value="maintenance" <?= $d['statut'] === 'maintenance' ? 'selected' : '' ?>>Maintenance (masquée)</option>
            </select>
            <?php $aide('statut'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="kilometrage">Kilométrage</label>
            <input class="form-control<?= $champ('kilometrage') ?>" id="kilometrage" name="kilometrage" inputmode="numeric" value="<?= e((string)($d['kilometrage'] ?? '')) ?>" placeholder="42000">
            <?php $aide('kilometrage'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="assurance_fin">Fin d'assurance</label>
            <input class="form-control<?= $champ('assurance_fin') ?>" id="assurance_fin" name="assurance_fin" type="date" value="<?= e((string)($d['assurance_fin'] ?? '')) ?>">
            <?php $aide('assurance_fin'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="visite_technique_fin">Prochaine visite technique</label>
            <input class="form-control<?= $champ('visite_technique_fin') ?>" id="visite_technique_fin" name="visite_technique_fin" type="date" value="<?= e((string)($d['visite_technique_fin'] ?? '')) ?>">
            <?php $aide('visite_technique_fin'); ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="vignette_annee">Vignette payée pour</label>
            <input class="form-control<?= $champ('vignette_annee') ?>" id="vignette_annee" name="vignette_annee" inputmode="numeric" value="<?= e((string)($d['vignette_annee'] ?? '')) ?>" placeholder="<?= date('Y') ?>">
            <?php $aide('vignette_annee'); ?>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="photo">Photo (JPG, PNG ou WEBP, 2 Mo maximum)</label>
            <input class="form-control<?= $champ('photo') ?>" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
            <?php $aide('photo'); ?>
        </div>
        <div class="col-md-4 d-flex align-items-end gap-3">
            <?php if (!empty($d['image_url'])): ?>
                <img class="thumb" src="<?= e(BASE_URL . '/' . $d['image_url']) ?>" alt="Photo actuelle">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="supprimer_photo" name="supprimer_photo" value="1">
                    <label class="form-check-label" for="supprimer_photo">Supprimer la photo</label>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit" <?= $plein ? 'disabled' : '' ?>><?= $existant ? 'Enregistrer les modifications' : 'Ajouter la voiture' ?></button>
        <a class="btn btn-outline-light" href="<?= BASE_URL ?>/admin/vehicules.php">Annuler</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
