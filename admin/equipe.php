<?php
/** The manager invites, changes and deactivates the members of the agency. */
require_once __DIR__ . '/../config/config.php';
// Deactivating someone stays possible without a subscription: it protects the agency's data
$idAgence = require_admin_agence($pdo, 'equipe.gerer', ($_POST['action'] ?? '') === 'desactiver');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    traiter_equipe($pdo, $idAgence, 'admin/equipe.php');
}

$pageTitle = 'Équipe';
$adminPage = 'equipe';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Équipe</h1>
        <p>Un compte par personne : chacun a son mot de passe, et vous choisissez ce qu'il peut faire.</p>
    </div>
</div>
<?php
require __DIR__ . '/../includes/partials/equipe.php';
require __DIR__ . '/../includes/admin_footer.php';
