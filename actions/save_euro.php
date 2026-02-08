
<?php
session_start();

require_once '../config/database.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Immo/pages/euro.php?error=" . urlencode("Méthode non autorisée"));
    exit;
}

// Récupérer toutes les données du formulaire
$numero_facture = $_POST['numero_facture'] ?? '';
$prix_total = $_POST['prix_total'] ?? 0;
$arrhes = $_POST['arrhes'] ?? 0;
$solde = $_POST['solde'] ?? 0;
$solde_TTce = $_POST['solde_TTce'] ?? 0;
$taux_de_change = $_POST['taux_de_change'] ?? 0;

// Montants payés en Euro (pour chaque ligne du tableau)
$paye_en_euro = $_POST['paye_en_euro'] ?? 0;      // Prix total
$paye_en_euro1 = $_POST['paye_en_euro1'] ?? 0;    // Arrhes
$paye_en_euro2 = $_POST['paye_en_euro2'] ?? 0;    // Solde
$paye_en_euro3 = $_POST['paye_en_euro3'] ?? 0;    // Solde tt cpte

// Montants convertis en Euro et à rendre en SFr (calculés côté client)
$en_euro = $_POST['en_euro'] ?? 0;
$en_sfr = $_POST['en_sfr'] ?? 0;

// Validation : vérifier que le numéro de facture existe
if (empty($numero_facture) || !is_numeric($numero_facture)) {
    header("Location: /Immo/pages/euro.php?error=" . urlencode("Numéro de facture invalide"));
    exit;
}

// Vérifier que la facture existe dans la table facturation
$check_stmt = $pdo->prepare("SELECT numero_facture FROM facturation WHERE numero_facture = ?");
$check_stmt->execute([$numero_facture]);
if (!$check_stmt->fetch()) {
    header("Location: /Immo/pages/euro.php?error=" . urlencode("Cette facture n'existe pas"));
    exit;
}

try {
    // Vérifier si un enregistrement existe déjà pour cette facture
    $check_euro = $pdo->prepare("SELECT numero_facture FROM euro WHERE numero_facture = ?");
    $check_euro->execute([$numero_facture]);
    $exists = $check_euro->fetch();
    
    if ($exists) {
        // UPDATE : Mettre à jour l'enregistrement existant
        $sql = "UPDATE euro SET 
                prix_total = :prix_total,
                arrhes = :arrhes,
                solde = :solde,
                solde_TTce = :solde_TTce,
                taux_de_change = :taux_de_change,
                paye_en_euro = :paye_en_euro,
                paye_en_euro1 = :paye_en_euro1,
                paye_en_euro2 = :paye_en_euro2,
                paye_en_euro3 = :paye_en_euro3,
                en_euro = :en_euro,
                en_sfr = :en_sfr,
                date_modification = CURRENT_TIMESTAMP
                WHERE numero_facture = :numero_facture";
        
        $message = "Calcul Euro mis à jour avec succès";
        
    } else {
        // INSERT : Créer un nouvel enregistrement
        $sql = "INSERT INTO euro (
                numero_facture, prix_total, arrhes, solde, solde_TTce, 
                taux_de_change, paye_en_euro, paye_en_euro1, paye_en_euro2, 
                paye_en_euro3, en_euro, en_sfr
            ) VALUES (
                :numero_facture, :prix_total, :arrhes, :solde, :solde_TTce,
                :taux_de_change, :paye_en_euro, :paye_en_euro1, :paye_en_euro2,
                :paye_en_euro3, :en_euro, :en_sfr
            )";
        
        $message = "Calcul Euro enregistré avec succès";
    }
    
    // Préparer et exécuter la requête
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        ':numero_facture' => $numero_facture,
        ':prix_total' => $prix_total,
        ':arrhes' => $arrhes,
        ':solde' => $solde,
        ':solde_TTce' => $solde_TTce,
        ':taux_de_change' => $taux_de_change,
        ':paye_en_euro' => $paye_en_euro,
        ':paye_en_euro1' => $paye_en_euro1,
        ':paye_en_euro2' => $paye_en_euro2,
        ':paye_en_euro3' => $paye_en_euro3,
        ':en_euro' => $en_euro,
        ':en_sfr' => $en_sfr
    ]);
    
    if ($result) {
        // Redirection avec succès
        header("Location: /Immo/pages/euro.php?numero_facture=$numero_facture&success=" . urlencode($message));
    } else {
        header("Location: /Immo/pages/euro.php?numero_facture=$numero_facture&error=" . urlencode("Erreur lors de l'enregistrement"));
    }
    
} catch (PDOException $e) {
    error_log("Erreur save_euro.php : " . $e->getMessage());
    header("Location: /Immo/pages/euro.php?error=" . urlencode("Erreur technique : " . $e->getMessage()));
}

exit;
?>