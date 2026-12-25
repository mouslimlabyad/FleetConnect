<?php
require_once __DIR__ . '/config/config.php';

// Logout only via POST + CSRF token (prevents forced logout from another site)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_verify();

vue_agence_quitter($pdo);             // closes "view as this agency" in the journal, if open
logout_user();
session_start();                       // fresh session for the flash message
flash('info', 'Vous avez été déconnecté.');
redirect('login.php');
