<?php

// Configuration base de données
// IMPORTANT : Copier ce fichier en 'database.php' et remplir avec vos identifiants

$host = 'localhost:3306';
$dbname = 'immobilier';
$username = 'root';
$password = ''; // Mettre votre mot de passe ici

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "❌ Erreur de connexion : " . $e->getMessage();
}