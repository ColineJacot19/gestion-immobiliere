<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';

$id = $_GET['id'] ?? '';


//fonction de suppression

$result = delete_record(
    $pdo,
    'facturation',    //table
    'numero_facture',   //champ ID
    $id,            //valeur ID
    ['numero_facture', 'numero_loc', 'numero_batiment'] 
);

if ($result['success']) {
    $details = "Facture #{$result['record']['numero_facture']} (Loc: {$result['record']['numero_loc']}, Bât: {$result['record']['numero_batiment']})";
    header("Location: ../pages/facturation.php?success=" . urlencode("$details supprimée avec succès"));
} else {
    header("Location: ../pages/facturation.php?error=" . urlencode($result['error']));
}

exit;
?>