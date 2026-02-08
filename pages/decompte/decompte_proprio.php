<?php

$page_title = "Gestion des décomptes des propriétaires";
$css_path = "../../assets/stylesheet.css";
$current_page = 'decompte';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Variables
$search_date_debut = $_GET['search_date_debut'] ?? '';
$search_date_fin = $_GET['search_date_fin'] ?? '';
$search_numero_proprio = $_GET['search_numero_proprio'] ?? '';
$message = '';

//récupérer les proprio pour le dropdown
$proprietaires = $pdo->query("SELECT numero_proprio, nom_proprio, prenom_proprio FROM proprietaire ORDER BY numero_proprio")->fetchAll();

?>



<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-6 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Décompte propriétaire</h1>
                <div class="d-flex gap-2">
                    <a href="/Immo/pages/decompte/decompte.php" class="btn btn-outline-secondary" title="Retour en arrière">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>
            <!-- Recherche rapide par dates -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form method="GET" id="form_recherche">
                        <div class="row align-items-end">
                        
                            <div class="col-md-3">
                                <label for="search_date_debut" class="form-label-sm">Date de début</label>
                                <input type="date" class="form-control form-control-sm" id="search_date_debut" name="search_date_debut"
                                        value="<?php echo htmlspecialchars($search_date_debut) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="search_date_fin" class="form-label-sm">Date de fin</label>
                                <input type="date" class="form-control form-control-sm" id="search_date_fin" name="search_date_fin"
                                        value="<?php echo htmlspecialchars($search_date_fin) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Décompte location</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2">
                        <label for="search_numero_proprio" class="form-label-sm">N° Propriétaire</label>
                        <select class="form-select form-select-sm" 
                                id="search_numero_proprio" name="search_numero_proprio">
                            <option value="">Sélectionner un propriétaire...</option>
                            <?php foreach($proprietaires as $prop): ?>
                                <option value="<?= $prop['numero_proprio'] ?>" 
                                        <?= $search_numero_proprio == $prop['numero_proprio'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prop['numero_proprio']) ?> - 
                                    <?= htmlspecialchars($prop['nom_proprio']) ?> 
                                    <?= htmlspecialchars($prop['prenom_proprio']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="card-body form-row-double">
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_loc', 'print', needsProprio = true)" class="btn btn-outline-info w-100">
                                Impression du décompte des locations
                            </button>
                        </div>
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_loc', 'view', needsProprio = true)" class="btn btn-outline-danger w-100">
                                Aperçu du décompte des locations
                            </button>
                        </div>
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_loc_rabais', 'print', needsProprio = true)" class="btn btn-outline-info w-100">
                                Impression du décompte des locations (Rabais, Intermédiaire)
                            </button>
                        </div>
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_loc_rabais', 'view', needsProprio = true)" class="btn btn-outline-danger w-100">
                                Aperçu du décompte des locations (Rabais, Intermédiaire)
                            </button>
                    </div>
                    
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5>Décompte total</h5>
                    </div>
                    <div class="card-body form-row-double">
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_total', 'print', needsProprio = false)" class="btn btn-outline-info w-100">
                                Impression du décompte des locations
                            </button>
                        </div>
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_total', 'view', needsProprio = false)" class="btn btn-outline-danger w-100">
                                Aperçu du décompte des locations
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5>Décompte total par propriétaire</h5>
                    </div>
                    <div class="card-body form-row-double">
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_proprio', 'print', needsProprio = false)" class="btn btn-outline-info w-100">
                                Impression du décompte des locations
                            </button>
                        </div>
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_proprio', 'view', needsProprio = false)" class="btn btn-outline-danger w-100">
                                Aperçu du décompte des locations
                            </button>
                        </div>
                        
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5>Etat des réservations</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2">
                        <label for="search_numero_proprio_etat" class="form-label-sm">N° Propriétaire</label>
                        <select class="form-select form-select-sm" 
                                id="search_numero_proprio_etat" name="search_numero_proprio_etat">
                            <option value="">Sélectionner un propriétaire...</option>
                            <?php foreach($proprietaires as $prop): ?>
                                <option value="<?= $prop['numero_proprio'] ?>" 
                                        <?= $search_numero_proprio == $prop['numero_proprio'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prop['numero_proprio']) ?> - 
                                    <?= htmlspecialchars($prop['nom_proprio']) ?> 
                                    <?= htmlspecialchars($prop['prenom_proprio']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>    

                    <div class="card-body form-row-double">
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_etat', 'print', needsProprio = true, 'search_numero_proprio_etat')" class="btn btn-outline-info w-100">
                                Impression du décompte des réservations
                            </button>
                        </div>
                        <div class="form-group col-md">
                            <button onclick="generateReport('decompte_etat', 'view', needsProprio = true, 'search_numero_proprio_etat')" class="btn btn-outline-danger w-100">
                                Aperçu du décompte des réservations
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

function generateReport(type, action, needsProprio = true, proprioSelectId = 'search_numero_proprio') {
    const dateDebut = document.getElementById('search_date_debut').value;
    const dateFin = document.getElementById('search_date_fin').value;
    const numeroProprio = document.getElementById(proprioSelectId).value;
    

    // Validation
    if (!dateDebut || !dateFin) {
        alert('Veuillez sélectionner les dates de début et de fin');
        document.getElementById('search_date_debut').focus();
        return false;
    }
    
    if (needsProprio && !numeroProprio) {
        alert('Veuillez sélectionner un propriétaire');
        document.getElementById(proprioSelectId).focus();
        return false;
    }
    
    // Construction de l'URL
    let url = '/Immo/actions/view_pdf_decompte.php?';
    url += 'type=' + encodeURIComponent(type);
    url += '&action=' + encodeURIComponent(action);
    url += '&date_debut=' + encodeURIComponent(dateDebut);
    url += '&date_fin=' + encodeURIComponent(dateFin);
    
    if (needsProprio) {
        url += '&numero_proprio=' + encodeURIComponent(numeroProprio);
    }
    
    // Ouvrir dans un nouvel onglet
    window.open(url, '_blank');
}

// Auto-focus sur date début si vide
document.addEventListener('DOMContentLoaded', function() {
    const dateDebut = document.getElementById('search_date_debut');
    if (dateDebut && !dateDebut.value) {
        dateDebut.focus();
    }
});

</script>