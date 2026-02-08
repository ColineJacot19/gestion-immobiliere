
<?php

require_once '../config/database.php';
require_once 'crud_fonctions.php';


//requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Immo/pages/batiment.php?error=Méthode non autorisée");
    exit;
}

$action = $_POST['action'] ?? '';

$config = [
    'fields' => ['numero_appartement', 'nom_batiment','id_situation', 'numero_proprio', 'id_localite', 'date_renovation', 'superficie_m2', 
            'nombre_pieces', 'nombre_chambres', 'nombre_locataires', 'ascenseur', 'garage', 
            'jardin_terrasse', 'balcon', 'fourneau', 'cheminee_francaise', 'telephone', 'television',
            'mediaspot', 'lave_linge', 'lave_vaisselle', 'wc_separe', 'salle_bain', 'douche' 
            ],
    'required' => ['numero_proprio', 'nom_batiment'],
    'table' => 'batiment',
    'id_field' => 'numero_batiment',
    'redirect' => '/Immo/pages/batiment.php'
];

//Changer les checkboxes an 0/1

$checkbox_fields = [
    'ascenseur', 'garage', 'jardin_terrasse', 'balcon',
    'fourneau', 'cheminee_francaise',
    'lave_linge', 'lave_vaisselle', 'telephone', 'television',
    'mediaspot', 'wc_separe', 'salle_bain', 'douche'
];

foreach ($checkbox_fields as $checkbox) {
    $_POST[$checkbox] = (isset($_POST[$checkbox]) && ($_POST[$checkbox] === '1' || $_POST[$checkbox] === 1)) ? 1 : 0;
}

//Préparation des données
$data = prepare_data($config['fields'], $_POST);

//Action
try {
    if ($action === 'create') {
        $result = create_record($pdo, $config['table'], $config['fields'], $data);
        if($result['success']) {
            header("Location: {$config['redirect']}?success=Bâtiment créé avec succès (ID: {$result['id']})");
        } else {
            header("Location: {$config['redirect']}?error=Erreur lors de la création");
        }

    } elseif ($action === 'update') {
        $id = $_POST[$config['id_field']] ?? '';

        if (empty($id)) {
            header("Location: {$config['redirect']}?error=Numéro bâtiment manquant pour la modification");
            exit;
        }

        $result = update_record($pdo, $config['table'], $config['fields'], $data, $config['id_field'], $_POST[$config['id_field']]);
    
        //vérification du résultat et redirect

        if($result['success']) {
            header("Location: {$config['redirect']}?search_numero=$id&success=Bâtiment modifié avec succès");
        } else {
            header("Location: {$config['redirect']}?search_numero=$id&error=Erreur lors de la modification");
        }
    
    } else {

        header("Location: {$config['redirect']}?error=Action non reconnue");
    }

} catch (PDOException $e) {
    // Log de l'erreur (en production, ne pas afficher les détails)
    error_log("Erreur base de données bâtiment : " . $e->getMessage());
    
    $redirect_url = $config['redirect'];
    if ($action === 'update' && !empty($_POST['numero_batiment'])) {
        $redirect_url .= "?search_numero=" . $_POST['numero_batiment'];
    }
    
    header("Location: $redirect_url&error=Erreur technique");
} 


exit;

