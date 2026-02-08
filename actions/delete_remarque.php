<?php

require_once '../config/database.php';

$numero_proprio = $_GET['numero_proprio'] ?? '';

if (empty($numero_proprio)) {
    header("Location: /Immo/pages/remarque.php?error=Paramètres manquants");
    exit;
}

try {
    // Supprimer la remarque via numero_proprio
    $stmt = $pdo->prepare("DELETE FROM remarque_proprio WHERE numero_proprio = ?");
    $stmt->execute([$numero_proprio]);
    
    header("Location: /Immo/pages/remarque.php?search_numero=$numero_proprio");
    
} catch (PDOException $e) {
    error_log("Erreur suppression remarque : " . $e->getMessage());
    header("Location: /Immo/pages/remarque.php?search_numero=$numero_proprio&error=" . urlencode("Erreur lors de la suppression"));
}

exit;