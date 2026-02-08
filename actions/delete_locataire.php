<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';

$id = $_GET['id'] ?? '';


//fonction de suppression

$result = delete_record(
    $pdo,
    'locataire',    //table
    'numero_loc',   //champ ID
    $id,            //valeur ID
    ['nom_loc', 'prenom_loc'] 
);

if ($result['success']) {
    $nom_complet = $result['record']['nom_loc'] . ' ' . $result['record']['prenom_loc'];
    header("Location: ../pages/locataire.php?success=Locataire $nom_complet supprimé avec succès");
} else {
    header("Location: ../pages/locataire.php?error=" . urlencode($result['error']));
}

exit;
?>