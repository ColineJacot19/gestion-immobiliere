<?php 

$page_title = "Gestion de la Facturation";
$css_path = "../../assets/stylesheet.css";
$current_page = 'facturation';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Récupérer la date de saison la plus récente
$stmt = $pdo->query("SELECT date_debut_saison FROM date_saison ORDER BY date_debut_saison DESC LIMIT 1");
$date_saison = $stmt->fetch();
$date_actuelle = $date_saison ? $date_saison['date_debut_saison'] : '';

?>

<div class="main-content">
    
    <div class="form-row justify-content-center">
        
        <div class="col-xl-6 col-lg-8">

            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Choix date du début de la saison</h1>
                <div class="d-flex gap-2">
                    <a href="/Immo/pages/facture/facturation.php" class="btn btn-outline-secondary" title="Retour en arrière">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>

            <div class="card">
                
                <div class="card-header">
                    <h5>Ajouter une nouvelle date de saison</h5>
                </div>
                <div class="card-body py-2">
                    <form action="/Immo/actions/save_date_saison.php" method="POST">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="date_debut_saison" class="form-label-sm">Date de début</label>
                                <input type="date" class="form-control form-control-sm" 
                                    id="date_debut_saison" name="date_debut_saison" 
                                    value="<?= htmlspecialchars($date_actuelle) ?>" required >
                            </div>

                            <div class="col-md-3">
                                <button type="submit" class="btn btn-outline-success" title="Ajouter une nouvelle date de saison">
                                    <i class="bi bi-plus-circle"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
            </div>
        </div>
    </div>
</div>