<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';

//requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("ERREUR: Méthode non POST");
    header("Location: ../pages/proprietaire.php?error=Méthode non autorisée");
    exit;
}

$action = $_POST['action'] ?? '';

$config = [
    'fields' => ['intitule', 'nom_proprio', 'prenom_proprio', 'adresse_proprio1', 'adresse_proprio2', 
            'npa_proprio', 'localite_proprio', 'id_pays', 'id_canton', 'numero_telephone', 'numero_fax', 
            'email'],
    'required' => ['nom_proprio', 'prenom_proprio'],
    'table' => 'proprietaire',
    'id_field' => 'numero_proprio',
    'redirect' => '/Immo/pages/proprietaire.php'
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

// Vérification des doublons
$nom = trim($_POST['nom_proprio']);
$prenom = trim($_POST['prenom_proprio']);
$current_id = $_POST['numero_proprio'] ?? null;

try {
    if ($action === 'create') {
        // Vérifier si le propriétaire existe déjà
        $check = $pdo->prepare("SELECT numero_proprio FROM proprietaire WHERE nom_proprio = ? AND prenom_proprio = ?");
        $check->execute([$nom, $prenom]);
        
        if ($check->fetch()) {
            header("Location: {$config['redirect']}?error=" . urlencode("Un propriétaire avec ce nom et prénom existe déjà"));
            exit;
        }
    } elseif ($action === 'update' && $current_id) {
        // Vérifier si un autre propriétaire avec ce nom existe (excluant l'actuel)
        $check = $pdo->prepare("SELECT numero_proprio FROM proprietaire WHERE nom_proprio = ? AND prenom_proprio = ? AND numero_proprio != ?");
        $check->execute([$nom, $prenom, $current_id]);
        
        if ($check->fetch()) {
            header("Location: {$config['redirect']}?search_numero=$current_id&error=" . urlencode("Un autre propriétaire avec ce nom et prénom existe déjà"));
            exit;
        }
    }
} catch (PDOException $e) {
    error_log("Erreur vérification doublon : " . $e->getMessage());
}

// Si le pays n'est pas la Suisse, on force id_canton à NULL
if (!empty($_POST['id_pays'])) {
    try {
        $stmt = $pdo->prepare("SELECT nom_pays FROM pays WHERE id_pays = ?");
        $stmt->execute([$_POST['id_pays']]);
        $pays = $stmt->fetch();
        
        // Si le pays n'est pas la Suisse, on supprime l'id_canton
        if (!$pays || (strtolower($pays['nom_pays']) !== 'suisse' && strtolower($pays['nom_pays']) !== 'switzerland')) {
            $_POST['id_canton'] = null;
        }
    } catch (PDOException $e) {
        error_log("Erreur vérification pays : " . $e->getMessage());
    }
}

//Préparation des données
$data = prepare_data($config['fields'], $_POST);

//Convertir les nom en majuscule
if (isset($data['nom_loc'])) {
    $data['nom_loc'] = strtoupper($data['nom_loc']);
}

//Action
try {
    if ($action === 'create') {
        $result = create_record($pdo, $config['table'], $config['fields'], $data);
        if($result['success']) {
            header("Location: {$config['redirect']}?success=Propriétaire créé avec succès (ID: {$result['id']})");
        } else {
            header("Location: {$config['redirect']}?error=Erreur lors de la création");
        }

    } elseif ($action === 'update') {
        $id = $_POST[$config['id_field']] ?? '';

        if (empty($id)) {
            header("Location: {$config['redirect']}?error=Numéro propriétaire manquant pour la modification");
            exit;
        }

        $result = update_record($pdo, $config['table'], $config['fields'], $data, $config['id_field'], $id);
    
        //vérification du résultat et redirect

        if($result['success']) {
            header("Location: {$config['redirect']}?search_numero=$id&success=Propriétaire modifié avec succès");
        } else {
            header("Location: {$config['redirect']}?search_numero=$id&error=Erreur lors de la modification");
        }
    
    } else {
        header("Location: {$config['redirect']}?error=Action non reconnue");

    }

} catch (PDOException $e) {
    // Log de l'erreur (en production, ne pas afficher les détails)
    error_log("Erreur base de données propriétaire : " . $e->getMessage());
    
    $redirect_url = $config['redirect'];
    if ($action === 'update' && !empty($_POST['numero_proprio'])) {
        $redirect_url .= "?search_numero=" . $_POST['numero_proprio'];
    }
   
    
    header("Location: $redirect_url&error=Erreur technique");
} 


exit;

