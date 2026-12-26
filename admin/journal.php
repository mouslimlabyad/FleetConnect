<?php
/** The manager reads who did what in the agency. */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'journal.voir');

$pageTitle  = 'Journal';
$adminPage  = 'journal';
$urlJournal = 'admin/journal.php';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head"><div><h1>Journal</h1><p>Qui a fait quoi, et quand, dans votre agence.</p></div></div>
<?php
require __DIR__ . '/../includes/partials/journal.php';
require __DIR__ . '/../includes/admin_footer.php';
