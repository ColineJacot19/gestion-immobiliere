<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $date_debut_saison = $_POST['date_debut_saison'];

        // Insérer la nouvelle date
        $stmt = $pdo->prepare("INSERT INTO date_saison (date_debut_saison) VALUES (?)");
        $stmt->execute([$date_debut_saison]);

        header('Location: /Immo/pages/facture/date_debut_saison.php?success=1');
        exit;

    } catch (PDOException $e) {
        header('Location: /Immo/pages/facture/date_debut_saison.php?error=1');
        exit;
    }
}
?>