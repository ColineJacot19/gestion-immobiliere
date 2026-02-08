
<?php 

require_once '../config/database.php';
require_once 'crud_fonctions.php';

//requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/configuration.php?error=Méthode non autorisée");
    exit;
}

$id = $_POST['id_configuration'] ?? 1;

$fields = [
    'taxe_sejour_enfant_loc', 'taxe_sejour_adulte_loc',
    'taxe_sejour_enfant_prop', 'taxe_sejour_adulte_prop',
    'commission', 'assurance', 'lit_bebe', 'set_linges_bain',
    'literie_rechange', 'taxe_animal_domestique'
];

try {
    $set_clauses = [];
    $data = [':id' => $id];
    
    foreach ($fields as $field) {
        $set_clauses[] = "$field = :$field";
        $data[":$field"] = $_POST[$field] ?? null;
    }
    
    $sql = "UPDATE configuration SET " . implode(', ', $set_clauses) . " WHERE id_configuration = :id";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($data)) {
        header("Location: ../pages/configuration.php?success=Configuration enregistrée avec succès");
    } else {
        header("Location: ../pages/configuration.php?error=Erreur lors de l'enregistrement");
    }
    
} catch (PDOException $e) {
    error_log("Erreur configuration : " . $e->getMessage());
    header("Location: ../pages/configuration.php?error=Erreur technique");
}

exit;
?>