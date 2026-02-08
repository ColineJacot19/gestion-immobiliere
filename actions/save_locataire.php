<?php


require_once '../config/database.php';
require_once 'crud_fonctions.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("ERREUR: Méthode non POST");
    header("Location: /Immo/pages/locataire.php?error=Méthode non autorisée");
    exit;
}

$action = $_POST['action'] ?? '';

$config = [
    'fields' => ['intitule', 'nom_loc', 'prenom_loc', 'adresse_loc1', 'adresse_loc2', 
            'npa_loc', 'localite_loc', 'id_pays', 'id_canton', 'numero_telephone', 'numero_fax', 
            'email', 'dernier_sejour'],
    'required' => ['nom_loc', 'prenom_loc'],
    'table' => 'locataire',
    'id_field' => 'numero_loc',
    'redirect' => '/Immo/pages/locataire.php'
];

// Validation
$errors = validate_required_fields($config['required'], $_POST);
if (!empty($errors)) {
    $error_string = implode(', ', $errors);
    header("Location: {$config['redirect']}?error=" . urlencode($error_string));
    exit;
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

// Préparation
$data = prepare_data($config['fields'], $_POST);

//Convertir les nom en majuscule
if (isset($data['nom_loc'])) {
    $data['nom_loc'] = strtoupper($data['nom_loc']);
}

try {
    if ($action === 'create') {
        
        $result = create_record($pdo, $config['table'], $config['fields'], $data);
    
        if($result['success']) {
            $redirect = "{$config['redirect']}?success=" . urlencode("Locataire créé avec succès (ID: {$result['id']})");
            header("Location: " . $redirect);
        } else {
            $redirect = "{$config['redirect']}?error=" . urlencode("Erreur lors de la création");
            header("Location: " . $redirect);
        }

    } elseif ($action === 'update') {
        $id = $_POST[$config['id_field']] ?? '';
        
        if (empty($id)) {
            header("Location: {$config['redirect']}?error=" . urlencode("Numéro locataire manquant"));
            exit;
        }

        $result = update_record($pdo, $config['table'], $config['fields'], $data, $config['id_field'], $id);
        
        
        if($result['success']) {
            $message = $result['affected_rows'] > 0 ? 'Modifié avec succès' : 'Aucune modification';
            $redirect = "{$config['redirect']}?search_numero=$id&success=" . urlencode($message);
            header("Location: " . $redirect);
        } else {
            $redirect = "{$config['redirect']}?search_numero=$id&error=" . urlencode("Erreur modification");
            header("Location: " . $redirect);
        }
    
    } else {
        header("Location: {$config['redirect']}?error=" . urlencode("Action non reconnue"));
    }

} catch (PDOException $e) {
    error_log("EXCEPTION PDO: " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());
    
    $redirect_url = $config['redirect'] . "?error=";
    
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        $error_msg = "Cette donnée existe déjà";
    } elseif (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        $error_msg = "Donnée liée invalide";
    } else {
        $error_msg = "Erreur: " . $e->getMessage();
    }
    
    error_log("Redirection erreur vers: " . $redirect_url . $error_msg);
    header("Location: " . $redirect_url . urlencode($error_msg));
    
} catch (Exception $e) {
    error_log("EXCEPTION GÉNÉRALE: " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());
    
    header("Location: {$config['redirect']}?error=" . urlencode("Erreur : " . $e->getMessage()));
}

exit;
?>