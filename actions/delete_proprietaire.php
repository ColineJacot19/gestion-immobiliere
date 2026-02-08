<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';

$id = $_GET['id'] ?? '';


//fonction de suppression

$result = delete_record(
    $pdo,
    'proprietaire',    //table
    'numero_proprio',   //champ ID
    $id,            //valeur ID
    ['nom_proprio', 'prenom_proprio'] 
);

if ($result['success']) {
    $nom_complet = $result['record']['nom_proprio'] . ' ' . $result['record']['prenom_proprio'];
    header("Location: ../pages/propriétaire.php?success=Propriétaire $nom_complet supprimé avec succès");
} else {
    header("Location: ../pages/propriétaire.php?error=" . urlencode($result['error']));
}

exit;
?>