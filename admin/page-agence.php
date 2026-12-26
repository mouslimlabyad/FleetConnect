<?php
/** The agency edits its public page (texts, contact, logo) and gets the link to share. */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'page.modifier');
$racine   = dirname(__DIR__);

$stmt = $pdo->prepare('SELECT * FROM agences WHERE id = ?');
$stmt->execute([$idAgence]);
$agence  = $stmt->fetch();
$d       = $agence;
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $d = array_merge($agence, [
        'description' => trim((string)($_POST['description'] ?? '')),
        'horaires'    => trim((string)($_POST['horaires'] ?? '')),
        'adresse'     => trim((string)($_POST['adresse'] ?? '')),
        'telephone'   => trim((string)($_POST['telephone'] ?? '')),
        'whatsapp'    => trim((string)($_POST['whatsapp'] ?? '')),
        'email'       => strtolower(trim((string)($_POST['email'] ?? ''))),
    ]);
    if (mb_strlen($d['description']) > 600) $erreurs['description'] = '600 caractères maximum.';
    if (mb_strlen($d['horaires']) > 120)    $erreurs['horaires'] = '120 caractères maximum.';
    if (mb_strlen($d['adresse']) > 255)     $erreurs['adresse'] = '255 caractères maximum.';
    foreach (['telephone' => 'Téléphone', 'whatsapp' => 'WhatsApp'] as $k => $label) {
        if ($d[$k] !== '' && !preg_match('/^\+?[0-9 ]{8,20}$/', $d[$k])) $erreurs[$k] = "$label invalide (chiffres, espaces et + uniquement).";
    }
    if ($d['email'] !== '' && (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150)) $erreurs['email'] = 'Email invalide.';

    $logo = null;
    if (!$erreurs) {
        [$logo, $err] = enregistrer_photo($_FILES['logo'] ?? ['error' => UPLOAD_ERR_NO_FILE], $racine, 'uploads/logos');
        if ($err) $erreurs['logo'] = $err;
    }
    if (!$erreurs) {
        $ancien = $agence['logo_url'];
        $nouveau = $logo ?? (!empty($_POST['supprimer_logo']) ? null : $ancien);
        $pdo->prepare('UPDATE agences SET description = ?, horaires = ?, adresse = ?, telephone = ?, whatsapp = ?, email = ?, logo_url = ? WHERE id = ?')
            ->execute([
                $d['description'] ?: null, $d['horaires'] ?: null, $d['adresse'] ?: null,
                $d['telephone'] ?: null, $d['whatsapp'] ?: null, $d['email'] ?: null, $nouveau, $idAgence,
            ]);
        if ($ancien && $ancien !== $nouveau) {
            supprimer_photo($ancien, $racine);
        }
        journaliser($pdo, 'page.modifier', $idAgence, 'agence', $idAgence);
        flash('success', 'Page publique mise à jour.');
        redirect('admin/page-agence.php');
    }
}

$lien    = url_absolue(agence_url($agence['slug']));
$partage = 'https://wa.me/?text=' . rawurlencode($agence['nom'] . ' : réservez nos voitures en ligne, disponibilité réelle et prix total. ' . $lien);
$visible = agence_abonnement($pdo, $idAgence)['etat']['en_cours'] ?? false;

$pageTitle = 'Ma page publique';
$adminPage = 'page';
require __DIR__ . '/../includes/admin_header.php';
$champ = fn(string $n) => isset($erreurs[$n]) ? ' is-invalid' : '';
$aide  = function (string $n) use ($erreurs): void { if (isset($erreurs[$n])) echo '<div class="invalid-feedback">' . e($erreurs[$n]) . '</div>'; };
?>
<div class="admin-head">
    <div>
        <h1>Ma page publique</h1>
        <p>La page à partager sur Instagram, WhatsApp et Google : vos clients y voient vos voitures libres et réservent directement.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(agence_url($agence['slug'])) ?>" target="_blank" rel="noopener">Voir ma page</a>
</div>

<section class="glass glass-pad mb-4">
    <h2 class="glass-title">Lien à partager</h2>
    <?php if (!$visible): ?><div class="alert alert-warning">Votre abonnement n'est pas en cours : la page n'est pas visible par les clients.</div><?php endif; ?>
    <div class="d-flex flex-wrap gap-2">
        <input class="form-control share-url flex-grow-1" id="lien" value="<?= e($lien) ?>" readonly aria-label="Lien de votre page">
        <button class="btn btn-outline-light" type="button" id="copier">Copier le lien</button>
        <a class="btn btn-accept" href="<?= e($partage) ?>" target="_blank" rel="noopener">Partager sur WhatsApp</a>
    </div>
    <p class="small text-secondary mt-2 mb-0">Astuce : mettez ce lien dans la bio Instagram et dans votre fiche Google Business.</p>
</section>

<form class="glass glass-pad" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <h2 class="glass-title">Contenu de la page</h2>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="description">Présentation (600 caractères maximum)</label>
            <textarea class="form-control<?= $champ('description') ?>" id="description" name="description" rows="3" maxlength="600" placeholder="Agence familiale depuis 2012, livraison à l'aéroport..."><?= e((string)$d['description']) ?></textarea>
            <?php $aide('description'); ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="adresse">Adresse</label>
            <input class="form-control<?= $champ('adresse') ?>" id="adresse" name="adresse" maxlength="255" value="<?= e((string)$d['adresse']) ?>">
            <?php $aide('adresse'); ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="horaires">Horaires</label>
            <input class="form-control<?= $champ('horaires') ?>" id="horaires" name="horaires" maxlength="120" value="<?= e((string)$d['horaires']) ?>" placeholder="Tous les jours, 8 h 30 - 20 h">
            <?php $aide('horaires'); ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="telephone">Téléphone</label>
            <input class="form-control<?= $champ('telephone') ?>" id="telephone" name="telephone" maxlength="20" value="<?= e((string)$d['telephone']) ?>">
            <?php $aide('telephone'); ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="whatsapp">WhatsApp</label>
            <input class="form-control<?= $champ('whatsapp') ?>" id="whatsapp" name="whatsapp" maxlength="20" value="<?= e((string)$d['whatsapp']) ?>" placeholder="+212 6...">
            <?php $aide('whatsapp'); ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="email">Email</label>
            <input class="form-control<?= $champ('email') ?>" id="email" name="email" type="email" maxlength="150" value="<?= e((string)$d['email']) ?>">
            <?php $aide('email'); ?>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="logo">Logo (JPG, PNG ou WEBP, 2 Mo maximum)</label>
            <input class="form-control<?= $champ('logo') ?>" id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
            <?php $aide('logo'); ?>
        </div>
        <div class="col-md-4 d-flex align-items-end gap-3">
            <?php if ($agence['logo_url']): ?>
                <img class="thumb" src="<?= e(BASE_URL . '/' . $agence['logo_url']) ?>" alt="Logo actuel">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="supprimer_logo" name="supprimer_logo" value="1">
                    <label class="form-check-label" for="supprimer_logo">Supprimer le logo</label>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <button class="btn btn-primary mt-4" type="submit">Enregistrer la page</button>
</form>
<script>
    document.getElementById('copier').addEventListener('click', async (ev) => {
        const champ = document.getElementById('lien');
        try { await navigator.clipboard.writeText(champ.value); } catch (e) { champ.select(); document.execCommand('copy'); }
        ev.target.textContent = 'Lien copié';
    });
</script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
