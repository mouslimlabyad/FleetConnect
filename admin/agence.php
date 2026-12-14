<?php
/** super_admin only: choose which agency the back-office works on. */
require_once __DIR__ . '/../config/config.php';
require_role(ROLE_SUPER);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}
csrf_verify();
$id = filter_var($_POST['agence'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$ids = array_map(fn($a) => (int)$a['id'], agences_admin($pdo));
if ($id && in_array($id, $ids, true)) {
    $_SESSION['admin_agence'] = $id;
}
redirect('admin/index.php');
