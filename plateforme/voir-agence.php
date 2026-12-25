<?php
/** Platform (super admin): start or stop "voir comme cette agence" (read-only, both written in the journal). */
require_once __DIR__ . '/../config/config.php';
require_role(ROLE_SUPER);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('plateforme/index.php');
}
csrf_verify();

if (($_POST['action'] ?? '') === 'entrer') {
    $id = filter_var($_POST['agence'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id && vue_agence_entrer($pdo, $id)) {
        redirect('admin/index.php');
    }
    flash('danger', 'Impossible d\'ouvrir cette agence. Réessayez.');
    redirect('plateforme/index.php');
}
vue_agence_quitter($pdo);
redirect('plateforme/index.php');
