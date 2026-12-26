<?php
/** Platform (super admin): the journal of every agency. */
require_once __DIR__ . '/../config/config.php';
require_plateforme();

$pageTitle  = 'Journal';
$adminPage  = 'journal';
$urlJournal = 'plateforme/journal.php';
$idAgence   = null;
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head"><div><h1>Journal</h1><p>Les actions de toutes les agences et de la plateforme.</p></div></div>
<?php
require __DIR__ . '/../includes/partials/journal.php';
require __DIR__ . '/../includes/admin_footer.php';
