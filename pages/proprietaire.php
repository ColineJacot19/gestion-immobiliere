<?php
$page_title = "Gestion des Propriétaires";
$css_path = "../assets/stylesheet.css";
$current_page = 'propriétaire';
include '../includes/nav.php';
require_once '../config/database.php';

// Récupérer les pays pour le dropdown
$pays = $pdo->query("SELECT code_iso3 as id_pays, nom_pays FROM pays ORDER BY nom_pays")->fetchAll();

// Récupérer les cantons suisses pour le dropdown
$cantons = $pdo->query("SELECT id_canton, nom_canton FROM canton ORDER BY nom_canton")->fetchAll();

// Récupérer les intitulés uniques depuis la table proprietaire
$intitules_prop = $pdo->query("SELECT DISTINCT intitule FROM proprietaire WHERE intitule IS NOT NULL AND intitule != '' ORDER BY intitule")->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les propriétaires 
$proprietaires = $pdo->query("SELECT * FROM proprietaire ORDER BY numero_proprio")->fetchAll(); 
// Variables pour les données du propriétaire
$proprietaire = null;
$search_numero = '';
$message = '';
$error_message = '';

// Si on recherche un propriétaire
if (isset($_GET['search_numero']) && !empty($_GET['search_numero'])) {
    $search_numero = $_GET['search_numero'];
    $stmt = $pdo->prepare("SELECT * FROM proprietaire WHERE numero_proprio = ?");
    $stmt->execute([$search_numero]);
    $proprietaire = $stmt->fetch();
    
    
    if (!$proprietaire) {
        $message = '<div class="alert alert-warning">Propriétaire numéro ' . htmlspecialchars($search_numero) . ' non trouvé</div>';
    } else {
        $message = '<div class="alert alert-success">Propriétaire trouvé : ' . htmlspecialchars($proprietaire['nom_proprio']) . ' ' . htmlspecialchars($proprietaire['prenom_proprio']) . '</div>';
    }
}

// Trouver l'id_pays de la Suisse pour la comparaison JavaScript
$stmt_suisse = $pdo->query("SELECT id_pays FROM pays WHERE nom_pays = 'Suisse' OR code_iso3 = 'CHE' LIMIT 1");
$suisse = $stmt_suisse->fetch();
$id_pays_suisse = $suisse ? $suisse['id_pays'] : null;

?>


<div class="main-content">

    <div class="form-row justify-content-center">

        <div class="col-xl-6 col-lg-8">
            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Gestion des Propriétaires</h1>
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
                                    <?php foreach($proprietaires as $proprio): ?>
                                        <option value="<?php echo $proprio['numero_proprio'] ?>" 
                                            <?php echo ($proprietaire && $proprietaire['numero_proprio'] == $proprio['numero_proprio']) ? 'selected' : '' ?>>
                                           <?php 
                                                // Aligner le numéro à droite (5 caractères avec espaces)
                                                $numero = str_pad($proprio['numero_proprio'], 5, ' ', STR_PAD_LEFT);
                                                echo $numero . ' | ' . htmlspecialchars($proprio['nom_proprio']) . ' ' . htmlspecialchars($proprio['prenom_proprio']);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                            <button type="submit" class="btn btn-primary" title="Rechercher">
                                <i class="bi bi-search"></i>
                            </button>
                            <a href="../actions/view_pdf.php?type=proprietaire&action=view" class="btn btn-info text-white"
                                target="_blank" title="Voir le document formaté avant l'impression">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="../actions/view_pdf.php?type=proprietaire&action=print" class="btn btn-danger"
                                target="_blank" title="Imprimer directement le document">
                                <i class="bi bi-printer"></i>
                            </a>
                        </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Message d'erreur -->
            <?php if (isset($_GET['error'])): ?>
            <script>
                window.addEventListener('load', function() {
                    alert(" <?= addslashes(htmlspecialchars($_GET['error'])) ?>");
                });
            </script>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <?= $proprietaire ? 'Modifier le propriétaire #' . $proprietaire['numero_proprio'] : 'Nouveau propriétaire' ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form action="/Immo/actions/save_proprietaire.php" method="POST" class="needs-validation" novalidate>
                        <?php if ($proprietaire): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="numero_proprio" value="<?= $proprietaire['numero_proprio'] ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                        <?php endif; ?>

                        <!-- Informations personnelles -->
                        
                        <div class="form-row-double">
                            <div class="form-group col">
                                <label for="intitule" class="form-label-sm">Titre</label>
    
                                <select class="form-select form-select-sm" id="intitule_select_prop" onchange="toggleCustomIntituleProp()">
                                    <option value="">-</option>
                                    <?php foreach($intitules_prop as $intitule): ?>
                                        <option value="<?= htmlspecialchars($intitule) ?>" 
                                                <?= ($proprietaire['intitule'] ?? '') === $intitule ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($intitule) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="autre">Autre...</option>
                                </select>
                                
                                <!-- Champ caché pour saisir un nouveau titre -->
                                <input type="text" class="form-control form-control-sm mt-2" 
                                    id="intitule_custom_prop" 
                                    placeholder="Saisir un nouveau titre" 
                                    style="display: none;"
                                    maxlength="20">
                                
                                <!-- Champ caché qui sera soumis -->
                                <input type="hidden" name="intitule" id="intitule_value_prop" value="<?= htmlspecialchars($proprietaire['intitule'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                                <label for="nom" class="form-label-sm">Nom</label>
                                <input type="text" class="form-control form-control-sm" 
                                    id="nom" name="nom_proprio" 
                                    value="<?= htmlspecialchars($proprietaire['nom_proprio'] ?? '') ?>"
                                    required>
                            </div>

                            <div class="form-group col">
                                <label for="prenom" class="form-label-sm">Prénom</label>
                                <input type="text" class="form-control form-control-sm" 
                                    id="prenom" name="prenom_proprio" 
                                    value="<?= htmlspecialchars($proprietaire['prenom_proprio'] ?? '') ?>"
                                    required>
                            </div>
                        </div>
                        
                        <!-- Message d'avertissement pour doublon -->
                        <div id="duplicate-warning" class="alert alert-warning d-none" role="alert">
                            Un propriétaire avec ce nom et prénom existe déjà !
                        </div>

                        <!-- Adresse -->
                        <div class="row mb-4">
                            <div class="col-lg">
                                <label for="adresse1" class="form-label-sm">Adresse 1</label>
                                <input type="text" class="form-control form-control-sm" 
                                    id="adresse1" name="adresse_proprio1" 
                                    value="<?= htmlspecialchars($proprietaire['adresse_proprio1'] ?? '') ?>">
                            </div>
                            <div class="col-lg">
                                <label for="adresse2" class="form-label-sm">Adresse 2</label>
                                <input type="text" class="form-control form-control-sm" 
                                    id="adresse2" name="adresse_proprio2" 
                                    value="<?= htmlspecialchars($proprietaire['adresse_proprio2'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-row-double">
                            <div class="form-group col">
                                <label for="npa" class="form-label-sm">NPA</label>
                                <input type="text" class="form-control form-control-sm" 
                                    id="npa" name="npa_proprio" 
                                    value="<?= htmlspecialchars($proprietaire['npa_proprio'] ?? '') ?>">
                            </div>
                            <div class="form-group col">
                                <label for="localite" class="form-label-sm">Localité</label>
                                <input type="text" class="form-control form-control-sm" 
                                    id="localite" name="localite_proprio" 
                                    value="<?= htmlspecialchars($proprietaire['localite_proprio'] ?? '') ?>">
                            </div>
                            <div class="form-group col-md-3">
                                <label for="pays" class="form-label-sm">Pays</label>
                                <select class="form-select form-select-sm" id="pays" name="id_pays">
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($pays as $p): ?>
                                        <option value="<?= htmlspecialchars($p['id_pays']) ?>" 
                                            <?php if (isset($proprietaire['id_pays']) && $proprietaire['id_pays'] == $p['id_pays']) echo 'selected'; ?>>
                                            <?= htmlspecialchars($p['nom_pays']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Champ Canton (affiché seulement si Suisse) -->
                            <div class="form-row" id="canton-row" style="display: none;">
                                <div class="form-group col-md">
                                    <label for="canton" class="form-label-sm">Canton</label>
                                    <select class="form-select form-select-sm" id="canton" name="id_canton">
                                        <option value="">Sélectionner un canton...</option>
                                        <?php
                                        // Récupérer les cantons
                                        $cantons = $pdo->query("SELECT id_canton, nom_canton FROM canton ORDER BY nom_canton")->fetchAll();
                                        foreach($cantons as $c): 
                                        ?>
                                            <option value="<?= $c['id_canton'] ?>" 
                                                <?= isset($proprietaire['id_canton']) && $proprietaire['id_canton'] == $c['id_canton'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['nom_canton']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        

                        <!-- Contact -->
                        <div class="form-row-double">
                            <div class="form-group col">
                                <label for="telephone" class="form-label-sm">Téléphone</label>
                                <input type="tel" class="form-control form-control-sm" 
                                    id="telephone" name="numero_telephone" 
                                    value="<?= htmlspecialchars($proprietaire['numero_telephone'] ?? '') ?>">
                            </div>
                            <div class="form-group col">
                                <label for="fax" class="form-label-sm">Fax</label>
                                <input type="tel" class="form-control form-control-sm" 
                                    id="fax" name="numero_fax" 
                                    value="<?= htmlspecialchars($proprietaire['numero_fax'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-lg-8">
                                <label for="email" class="form-label-sm">Email</label>
                                <input type="email" class="form-control form-control-sm" 
                                    id="email" name="email" 
                                    value="<?= htmlspecialchars($proprietaire['email'] ?? '') ?>">
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Actions sur ce propriétaire :</small>
                                <div class="d-flex gap-2">
                                    <?php if ($proprietaire): ?>
                                        <button type="submit" class="btn btn-warning" title="Confirmé les changements effectués">
                                            <i class="bi bi-pencil"></i> 
                                        </button>
                                        <a href="/Immo/actions/delete_proprietaire.php?id=<?= $proprietaire['numero_proprio'] ?>"
                                            class="btn btn-danger" 
                                            onclick="return confirm('Supprimer ce propriétaire ?')">
                                            <i class="bi bi-trash" title="Supprimer"></i> 
                                        </a>
                                        <a href="?" class="btn btn-outline-secondary">
                                            <i class="bi bi-eraser" title="Réinitialiser"></i> 
                                        </a>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-outline-success" title="Ajouter un nouveau propriétaire">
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

// ID du pays Suisse (récupéré depuis PHP)
const ID_PAYS_SUISSE = <?= json_encode($id_pays_suisse) ?>;

// Fonction pour afficher/masquer le champ canton
function toggleCantonField() {
    const paysSelect = document.getElementById('pays');
    const cantonGroup = document.getElementById('canton-group');
    const cantonSelect = document.getElementById('canton');
    
    if (paysSelect.value == ID_PAYS_SUISSE) {
        cantonGroup.style.display = 'block';
    } else {
        cantonGroup.style.display = 'none';
        cantonSelect.value = ''; // Réinitialiser la sélection du canton
    }
}

// Appeler la fonction au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    toggleCantonField();
    
    // Ajouter un écouteur d'événement sur le changement de pays
    document.getElementById('pays').addEventListener('change', toggleCantonField);
});


function clearForm() {
    document.querySelector('form[action="../actions/save_proprietaire.php"]').reset();
    document.querySelectorAll('.border-warning').forEach(el => {
        el.classlist.remove('border-warning');
    });
}

function toggleCustomIntituleProp() {
    const select = document.getElementById('intitule_select_prop');
    const input = document.getElementById('intitule_custom_prop');
    const hiddenInput = document.getElementById('intitule_value_prop');
    
    if (select.value === 'autre') {
        // Afficher le champ de saisie personnalisé
        input.style.display = 'block';
        input.focus();
        
        // Mettre à jour la valeur cachée quand on tape
        input.addEventListener('input', function() {
            hiddenInput.value = this.value;
        });
    } else {
        // Utiliser la valeur du select
        input.style.display = 'none';
        hiddenInput.value = select.value;
    }
}

// Fonction pour afficher/masquer le canton
function toggleCanton() {
    const paysSelect = document.getElementById('pays');
    const cantonRow = document.getElementById('canton-row');
    const cantonSelect = document.getElementById('canton');
    
    // Vérifier si Suisse est sélectionné (code CHE)
    if (paysSelect.value === 'CHE') {
        cantonRow.style.display = 'flex';
        cantonSelect.required = true;
    } else {
        cantonRow.style.display = 'none';
        cantonSelect.required = false;
        cantonSelect.value = ''; // Vider le canton si pas Suisse
    }
}

// Exécuter au chargement de la page
window.addEventListener('load', function() {
    toggleCanton();
});

// Initialiser la valeur au chargement
document.addEventListener('DOMContentLoaded', function() {
    const select = document.getElementById('intitule_select_prop');
    const hiddenInput = document.getElementById('intitule_value_prop');
    
    select.addEventListener('change', function() {
        if (this.value !== 'autre') {
            hiddenInput.value = this.value;
        }
    });
});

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

