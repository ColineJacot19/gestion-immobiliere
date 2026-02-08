<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';

$id = $_GET['id'] ?? '';


//fonction de suppression

$result = delete_record(
    $pdo,
    'batiment',    //table
    'numero_batiment',   //champ ID
    $id,            //valeur ID
    ['numero_appartement', 'nom_batiment'] 
);

if ($result['success']) {
    $nom_complet = $result['record']['nom_batiment'] . ' ' . $result['record']['numero_appartement'];
    header("Location: ../pages/batiment.php?success=Bâtiment $nom_complet supprimé avec succès");
} else {
    header("Location: ../pages/batiment.php?error=" . urlencode($result['error']));
}

exit;
?>