<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';


//requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("ERREUR: Méthode non POST");
    header("Location: /Immo/pages/facture/intro_facture.php?error=Méthode non autorisée");
    exit;
}

$action = $_POST['action'] ?? '';

$config = [
    'fields' => ['numero_loc', 'date_debut', 'date_fin', 'numero_batiment', 'numero_proprio',
        'prix_location', 'assurance_annulation', 'nuitee_adulte', 'taxe_sejour_adulte',
        'nuitee_enfant', 'nuitee_enfant_non_soumis', 'taxe_sejour_enfant', 'prix_total',
        'date_arrhes', 'arrhes', 'date_solde', 'solde', 'date_solde_TTce', 'solde_TTce',
        'commission', 'taxe_hebergement', 'linge', 'nettoyage', 'divers',
        'lit_bebe', 'lb_total', 'set_linges_bain', 'slb_total', 'literie_rechange',
        'ldr_total', 'taxe_animal_domestique', 'tad_total', 'date_pmt_proprio',
        'virement_proprio', 'a_payer_au_proprio', 'nombre_personnes', 'forfait_divers',
        'nom_concierge', 'nom_con', 'nettoyage_proprio', 'linge_proprio', 'net_proprio',
        'iter', 'remarques', 'intermediaire', 'rabais', 'intermediairetexte', 'rabaistexte'],
    'required' => ['numero_loc', 'numero_batiment', 'numero_proprio'],
    'table' => 'facturation',
    'id_field' => 'numero_facture',
    'redirect' => '/Immo/pages/facture/intro_facture.php'
];

// Validation des champs obligatoires
$errors = validate_required_fields($config['required'], $_POST);
if (!empty($errors)) {
    $error_string = implode(', ', $errors);
    $redirect_params = $action === 'update' && !empty($_POST['numero_proprio']) ? 
        "?search_numero=" . $_POST['numero_proprio'] . "&error=" : "?error=";
    header("Location: {$config['redirect']}{$redirect_params}" . urlencode($error_string));
    exit;
}


//Préparation des données
$data = prepare_data($config['fields'], $_POST);


//Action
try {
    if ($action === 'create') {
        $result = create_record($pdo, $config['table'], $config['fields'], $data);
        if($result['success']) {
            header("Location: {$config['redirect']}?success=Facture crée avec succées (ID: {$result['id']})");
        } else {
            header("Location: {$config['redirect']}?error=Erreur lors de la création");
        }

    } elseif ($action === 'update') {
        $id = $_POST[$config['id_field']] ?? '';

        if (empty($id)) {
            header("Location: {$config['redirect']}?error=Numéro facture manquant pour la modification");
            exit;
        }

        $result = update_record($pdo, $config['table'], $config['fields'], $data, $config['id_field'], $id);
    
        //vérification du résultat et redirect

        if($result['success']) {
            header("Location: {$config['redirect']}?search_numero=$id&success=Facture modifiée avec succées");
        } else {
            header("Location: {$config['redirect']}?search_numero=$id&error=Erreur lors de la modification");
        }
    
    } else {
        header("Location: {$config['redirect']}?error=Action non reconnue");

    }

} catch (PDOException $e) {
    
    // Log complet de l'erreur pour le debug
    error_log("Erreur base de données facturation : " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());
    
    $redirect_url = $config['redirect'];
    if ($action === 'update' && !empty($_POST['numero_facture'])) {
        $redirect_url .= "?search_numero_facture=" . $_POST['numero_facture'];
    }
    
    // Messages d'erreur plus spécifiques selon le type d'erreur
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        $error_msg = "Erreur : Cette donnée existe déjà";
    } elseif (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        $error_msg = "Erreur : Donnée liée invalide (vérifiez le locataire, bâtiment ou propriétaire)";
    } elseif (strpos($e->getMessage(), "Unknown column") !== false) {
        $error_msg = "Erreur : Colonne inexistante dans la base de données - " . $e->getMessage();
    } else {
        // TEMPORAIRE : Afficher l'erreur complète pour debug
        $error_msg = "Erreur BDD : " . $e->getMessage();
    }
   
    
    header("Location: $redirect_url?error=Erreur technique");
} 


exit;
