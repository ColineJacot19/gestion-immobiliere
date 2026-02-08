<?php

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Immo/pages/remarque.php?error=Méthode non autorisée");
    exit;
}

$numero_proprio = $_POST['numero_proprio'] ?? '';
$text_remarque = trim($_POST['text_remarque'] ?? '');

if (empty($numero_proprio)) {
    header("Location: /Immo/pages/remarque.php?error=Propriétaire manquant");
    exit;
}

try {
    // Vérifier si une remarque existe déjà pour ce propriétaire
    $stmt = $pdo->prepare("SELECT id_remarque FROM remarque_proprio WHERE numero_proprio = ?");
    $stmt->execute([$numero_proprio]);
    $existing_remarque = $stmt->fetch();
    
    // Si la remarque est vide, on supprime
    if (empty($text_remarque)) {
        if ($existing_remarque) {
            $stmt = $pdo->prepare("DELETE FROM remarque_proprio WHERE numero_proprio = ?");
            $stmt->execute([$numero_proprio]);
        }
        
        header("Location: ../pages/remarque.php?search_numero=$numero_proprio");
        exit;
    }
    
    // Si une remarque existe déjà, on fait un UPDATE
    if ($existing_remarque) {
        $stmt = $pdo->prepare("UPDATE remarque_proprio SET text_remarque = ? WHERE numero_proprio = ?");
        $stmt->execute([$text_remarque, $numero_proprio]);
        
        header("Location: ../pages/remarque.php?search_numero=$numero_proprio");
        exit;
    }
    
    // Sinon, on crée une nouvelle remarque (INSERT)
    $stmt = $pdo->prepare("INSERT INTO remarque_proprio (numero_proprio, text_remarque) VALUES (?, ?)");
    $stmt->execute([$numero_proprio, $text_remarque]);
    
    header("Location: ../pages/remarque.php?search_numero=$numero_proprio");
    
} catch (PDOException $e) {
    error_log("Erreur remarque : " . $e->getMessage());
    header("Location: ../pages/remarque.php?search_numero=$numero_proprio&error=" . urlencode("Erreur technique : " . $e->getMessage()));
}

exit;