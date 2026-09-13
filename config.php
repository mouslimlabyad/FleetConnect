<?php
$host = 'localhost';
$port = '3309';
$dbname = 'fleetconnect_db';
$username = 'root'; // L'utilisateur par défaut de WampServer
$password = '';     // Pas de mot de passe par défaut sur WampServer

try {
    // Création de la connexion PDO
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);    // Configuration des erreurs pour qu'elles s'affichent clairement
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    //echo "✅ Connexion réussie à la base de données FleetConnect !"; 
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}
?>