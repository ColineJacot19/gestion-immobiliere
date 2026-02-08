<?php

$page_title = "Gestion des Bâtiments";
$css_path = "../assets/stylesheet.css";
$current_page = 'batiment';
include '../includes/nav.php';
require_once '../config/database.php';

// Récupérer les propriétaires et situations
$proprietaires = $pdo->query("SELECT numero_proprio, nom_proprio, prenom_proprio FROM proprietaire ORDER BY numero_proprio")->fetchAll();
$situations = $pdo->query("SELECT id_situation, libelle_situation FROM situation ORDER BY id_situation")->fetchAll();
$localites = $pdo->query("SELECT * FROM localite ORDER BY id_localite")->fetchAll();
$batiments = $pdo->query("SELECT * FROM batiment ORDER BY numero_batiment");

// Variables pour les données du bâtiment
$batiment = null;
$search_numero = '';
$message = '';

// Vérifier s'il y a des propriétaires
if (empty($proprietaires)) {
    $message = '<div class="alert alert-danger">Aucun propriétaire trouvé ! <a href="/Immo/pages/propriétaire.php">Ajoutez d\'abord un propriétaire</a></div>';
}

// Si on recherche un bâtiment
if (isset($_GET['search_numero']) && !empty($_GET['search_numero'])) {
    $search_numero = $_GET['search_numero'];
    $stmt = $pdo->prepare("SELECT * FROM batiment WHERE numero_batiment = ?");
    $stmt->execute([$search_numero]);
    $batiment = $stmt->fetch();
    
    if (!$batiment) {
        $message = '<div class="alert alert-warning"> Bâtiment numéro ' . htmlspecialchars($search_numero) . ' non trouvé</div>';
    } else {
        $message = '<div class="alert alert-success"> Bâtiment trouvé : ' . htmlspecialchars($batiment['nom_batiment']) . ' ' . htmlspecialchars($batiment['id_localite']) . '</div>';
    }
}

?>

<div class="main-content">
    
    <div class="form-row justify-content-center">
        
        <div class="col-xl-6 col-lg-8">

            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Gestion des Bâtiments</h1>
                <a href="/Immo/index.php" class="btn btn-outline-danger">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>

            <!-- Recherche rapide par numéro -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form method="GET">
                        <div class="row align-items-end">
                        
                            <div class="col-md-6">
                                <label for="search_numero" class="form-label-sm">Rechercher par numéro</label>
                                <select class="form-select" name="search_numero" id="search_numero" >
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($batiments as $bat): ?>
                                        <option value="<?php echo $bat['numero_batiment'] ?>" 
                                            <?php echo ($batiment && $batiment['numero_batiment'] == $bat['numero_batiment']) ? 'selected' : '' ?>>
                                           <?php 
                                                // Aligner le numéro à droite (5 caractères avec espaces)
                                                $numero = str_pad($bat['numero_batiment'], 5, ' ', STR_PAD_LEFT);
                                                echo $numero . ' | ' . htmlspecialchars($bat['nom_batiment']) . ' ' . htmlspecialchars($bat['numero_appartement']);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                                <a href="../actions/view_pdf.php?type=batiment&action=view" class="btn btn-info text-white"
                                    target="_blank" title="Voir le document formaté avant l'impression">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="../actions/view_pdf.php?type=batiment&action=print" class="btn btn-danger"
                                    target="_blank" title="Imprimer directement le document">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <?= $batiment ? 'Modifier le bâtiment #' . $batiment['numero_batiment'] : 'Nouveau bâtiment' ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form action="/Immo/actions/save_batiment.php" method="POST" class="needs-validation" novalidate>
                        <?php if ($batiment): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="numero_batiment" value="<?= $batiment['numero_batiment'] ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                        <?php endif; ?>
        
        
                        <!-- Informations -->

                        <div class="form-row-double">
                            <div class="form-group col">
                                <label for="nom" class="form-label-sm">Nom du bâtiment</label>
                                <input type="text" class="form-control form-control-sm " 
                                    id="nom" name="nom_batiment" value="<?php echo htmlspecialchars($batiment['nom_batiment'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                                <label for="prenom" class="form-label-sm">N° d'appartement</label>
                                <input type="text" class="form-control form-control-sm " 
                                    id="numero" name="numero_appartement" value="<?php echo htmlspecialchars($batiment['numero_appartement'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-row-double">
                            <div class="form-group col">
                                <label for="nom" class="form-label-sm">Situation</label>
                                <select class="form-select" name="id_situation" id="id_situation">
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($situations as $sit): ?>
                                        <option value="<?php echo $sit['id_situation'] ?>" 
                                            <?php echo ($batiment && $batiment['id_situation'] == $sit['id_situation']) ? 'selected' : '' ?>>
                                            <?php echo htmlspecialchars($sit['libelle_situation']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group col">
                                <label for="prenom" class="form-label-sm">Propriétaire</label>
                                <select class="form-select" name="numero_proprio" id="numero_proprio" required>
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($proprietaires as $prop): ?>
                                        <option value="<?php echo $prop['numero_proprio'] ?>" 
                                            <?php echo ($batiment && $batiment['numero_proprio'] == $prop['numero_proprio']) ? 'selected' : '' ?>>
                                           <?php 
                                                // Aligner le numéro à droite (5 caractères avec espaces)
                                                $numero = str_pad($prop['numero_proprio'], 5, ' ', STR_PAD_LEFT);
                                                echo $numero . ' | ' . htmlspecialchars($prop['nom_proprio']) . ' ' . htmlspecialchars($prop['prenom_proprio']);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row-double">
                            <div class="form-group col">
                                <label for="id_localite" class="form-label-sm">Localité</label>
                                <select class="form-select" id="id_localite" name="id_localite">
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($localites as $loc): ?>
                                        <option value="<?php echo $loc['id_localite'] ?>" 
                                            <?php echo ($batiment && $batiment['id_localite'] == $loc['id_localite']) ? 'selected' : '' ?>>
                                            <?php echo htmlspecialchars($loc['localite']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>   
                            </div>
                            
                            <div class="form-group col">
                                <label for="date_renovation" class="form-label-sm">Date rénovation</label>
                                <input type="date" class="form-control form-control-sm" 
                                    id="date_renovation" name="date_renovation" 
                                    value="<?= isset($batiment['date_renovation']) && $batiment['date_renovation'] ? htmlspecialchars($batiment['date_renovation']) : '' ?>">
                            </div>
                        </div>

                        
                        <!-- SECTION MIXTE : Inputs à gauche, Checkboxes à droite -->

                        <div class="row mb-8">
                            <!-- Colonne GAUCHE : 4 inputs numériques empilés -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="superficie" class="form-label-sm">Superficie (m²)</label>
                                    <input type="number" step="0.01" class="form-control form-control-sm" 
                                        id="superficie_m2" name="superficie_m2" 
                                        value="<?= htmlspecialchars($batiment['superficie_m2'] ?? '') ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="pieces" class="form-label-sm">Nombre de pièces</label>
                                    <input type="number" class="form-control form-control-sm" 
                                        id="nombre_pieces" name="nombre_pieces" 
                                        value="<?= htmlspecialchars($batiment['nombre_pieces'] ?? '') ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="chambres" class="form-label-sm">Nombre de chambres</label>
                                    <input type="number" class="form-control form-control-sm" 
                                        id="nombre_chambres" name="nombre_chambres" 
                                        value="<?= htmlspecialchars($batiment['nombre_chambres'] ?? '') ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="nbr_loc" class="form-label-sm">Nombre max de locataires</label>
                                    <input type="number" class="form-control form-control-sm" 
                                        id="nombre_locataires" name="nombre_locataires" 
                                        value="<?= htmlspecialchars($batiment['nombre_locataires'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Colonne DROITE : Checkboxes en 2 colonnes -->
                            <div class="col-md">
                                <div class="checkbox-two-columns">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="ascenseur" name="ascenseur" value="1"
                                            <?= isset($batiment['ascenseur']) && $batiment['ascenseur'] == 1 ? 'checked' : '' ?>>
                                        <label for="ascenseur" class="form-check-label">Ascenseur</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="garage" name="garage" value="1"
                                            <?= isset($batiment['garage']) && $batiment['garage'] == 1 ? 'checked' : '' ?>>
                                        <label for="garage" class="form-check-label">Garage</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="jardin_terrasse" name="jardin_terrasse" value="1"
                                            <?= isset($batiment['jardin_terrasse']) && $batiment['jardin_terrasse'] == 1 ? 'checked' : '' ?>>
                                        <label for="jardin_terrasse" class="form-check-label">Jardin/Terrasse</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="balcon" name="balcon" value="1"
                                            <?= isset($batiment['balcon']) && $batiment['balcon'] == 1 ? 'checked' : '' ?>>
                                        <label for="balcon" class="form-check-label">Balcon</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="fourneau" name="fourneau" value="1"
                                            <?= isset($batiment['fourneau']) && $batiment['fourneau'] == 1 ? 'checked' : '' ?>>
                                        <label for="fourneau" class="form-check-label">Fourneau pierre olaire</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="cheminee_francaise" name="cheminee_francaise" value="1"
                                            <?= isset($batiment['cheminee_francaise']) && $batiment['cheminee_francaise'] == 1 ? 'checked' : '' ?>>
                                        <label for="cheminee_francaise" class="form-check-label">Cheminée française</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="telephone" name="telephone" value="1"
                                            <?= isset($batiment['telephone']) && $batiment['telephone'] == 1 ? 'checked' : '' ?>>
                                        <label for="telephone" class="form-check-label">Téléphone</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="mediaspot" name="mediaspot" value="1"
                                            <?= isset($batiment['mediaspot']) && $batiment['mediaspot'] == 1 ? 'checked' : '' ?>>
                                        <label for="mediaspot" class="form-check-label">Médiaspot/satellite</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="lave_linge" name="lave_linge" value="1"
                                            <?= isset($batiment['lave_linge']) && $batiment['lave_linge'] == 1 ? 'checked' : '' ?>>
                                        <label for="lave_linge" class="form-check-label">Lave-linge</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="lave_vaisselle" name="lave_vaisselle" value="1"
                                            <?= isset($batiment['lave_vaisselle']) && $batiment['lave_vaisselle'] == 1 ? 'checked' : '' ?>>
                                        <label for="lave_vaisselle" class="form-check-label">Lave-vaisselle</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="wc_separe" name="wc_separe" value="1"
                                            <?= isset($batiment['wc_separe']) && $batiment['wc_separe'] == 1 ? 'checked' : '' ?>>
                                        <label for="wc_separe" class="form-check-label">WC séparé</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="salle_bain" name="salle_bain" value="1"
                                            <?= isset($batiment['salle_bain']) && $batiment['salle_bain'] == 1 ? 'checked' : '' ?>>
                                        <label for="salle_bain" class="form-check-label">Baignoire</label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                            id="douche" name="douche" value="1"
                                            <?= isset($batiment['douche']) && $batiment['douche'] == 1 ? 'checked' : '' ?>>
                                        <label for="douche" class="form-check-label">Douche</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="d-flex gap-2">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-muted"> Actions sur ce bâtiment :</small>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <?php if ($batiment): ?>
                                            <!--Modification-->
                                            <button type="submit" class="btn btn-warning">
                                                <i class="bi bi-pencil" title="Confirmer les changements effectués"></i>
                                            </button>
                                            <a href="/Immo/actions/delete_batiment.php?id=<?= $batiment['numero_batiment'] ?>"
                                                class="btn btn-danger" 
                                                onclick="return confirm('Supprimer ce batiment?')">
                                                <i class="bi bi-trash" title="Supprimer"></i>
                                            </a>
                                            <a href="?" class="btn btn-outline-secondary">
                                                <i class="bi bi-eraser" title="Réinitialiser"></i>
                                            </a>
                                        <?php else: ?>
                                            <!--Creation-->
                                            <button type="submit" class="btn btn-outline-success" title="Ajouter un nouveau bâtiment">
                                                <i class="bi bi-plus-circle"></i>
                                            </button>
                                            <button type="reset" class="btn btn-outline-secondary" title="Réinitialiser" onclick="clearForm()">
                                                <i class="bi bi-eraser"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div> 
        

<script>
//Clear Form

function clearForm() {
    document.querySelector('form[action="../actions/save_batiment.php"]').reset();
    document.querySelectorAll('.border-warning').forEach(el => {
        el.classlist.remove('border-warning');
    });
}

// Validation Bootstrap
(function (){
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('need-validation');
        Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false ) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false );
})();

// Recherche en temps réel quand on tape Entrée
document.getElementById('search_numero').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        this.form.submit();
    }
});

// Auto-sélection du texte du champ de recherche au focus
document.getElementById('search_numero').addEventListener('focus', function() {
    this.select();
});

</script>