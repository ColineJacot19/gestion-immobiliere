<?php

$page_title = "Gestion des Taxes de Séjour";
$css_path = "../assets/stylesheet.css";
$current_page = 'taxe';
include '../includes/nav.php';
require_once '../config/database.php';


// Variables
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';
$message = '';

// Récupérer toutes les localités avec leur numero_TS
$stmt = $pdo->query("
    SELECT 
        numero_TS,
        GROUP_CONCAT(localite ORDER BY localite SEPARATOR ', ') as noms_localites,
        GROUP_CONCAT(id_localite ORDER BY localite SEPARATOR ',') as ids_localites,
        COUNT(*) as nb_localites
    FROM localite 
    GROUP BY numero_TS
    ORDER BY numero_TS
");
$groupes_ts = $stmt->fetchAll();

// Définir les noms de localités spécifiques pour chaque numero_TS
$noms_localites_specifiques = [
    1 => 'Arolla',
    2 => 'Evolène',
    3 => 'Les Haudères',
    4 => 'Sur Les Rocs'
];

// Vérifier si des dates sont fournies
if (!empty($date_debut) && !empty($date_fin)) {
    // Valider que date_debut <= date_fin
    if (strtotime($date_debut) > strtotime($date_fin)) {
        $message = '<div class="alert alert-warning">La date de début doit être antérieure ou égale à la date de fin !</div>';
    } else {
        $message = '<div class="alert alert-success">Période sélectionnée : du ' . 
                   date('d/m/Y', strtotime($date_debut)) . ' au ' . 
                   date('d/m/Y', strtotime($date_fin)) . '</div>';
    }
}

?>

<?php  $message; ?>

<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-6 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Décompte des taxes de séjours</h1>
                <a href="/Immo/index.php" class="btn btn-outline-danger">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
            <!-- Recherche rapide par numéro -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form method="GET" id="search-form">
                        <div class="row align-items-end">
                        
                            <div class="col-md-3">
                                <label for="date_debut" class="form-label-sm">Date de début</label>
                                <input type="date" class="form-control form-control-sm" id="date_debut" name="date_debut"
                                        value="<?php echo htmlspecialchars($date_debut) ?>" autofocus>
                            </div>
                            <div class="col-md-3">
                                <label for="date_fin" class="form-label-sm">Date de fin</label>
                                <input type="date" class="form-control form-control-sm" id="date_fin" name="date_fin"
                                        value="<?php echo htmlspecialchars($date_fin) ?>">
                            </div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($date_debut) && !empty($date_fin) && strtotime($date_debut) <= strtotime($date_fin)): ?>
            
            <!-- Décompte par semaine -->
            <div class="card">
                <div class="card-header">
                    <h5>Décompte par Semaine </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php 
                        $colors = ['primary', 'danger', 'warning', 'success', 'info', 'dark', 'secondary'];
                        $color_index = 0;
                        
                        foreach($groupes_ts as $groupe): 
                            $color = $colors[$color_index % count($colors)];
                            $color_index++;
                            
                            // Utiliser le nom spécifique pour cette localité
                            $nom_localite = $noms_localites_specifiques[$groupe['numero_TS']] ?? $groupe['noms_localites'];
                            
                            // Construire l'URL pour le PDF avec le nom de localité
                            $pdf_url = "../actions/view_pdf_taxe.php?type=semaine&numero_ts=" . urlencode($groupe['numero_TS']) . 
                                      "&localite_nom=" . urlencode($nom_localite) .
                                      "&date_debut=" . $date_debut . "&date_fin=" . $date_fin . "&action=view";
                            $pdf_url_print = str_replace('action=view', 'action=print', $pdf_url);
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="btn-group w-100" role="group">
                                    <a href="<?= $pdf_url ?>" 
                                       class="btn btn-outline-<?= $color ?> text-start flex-grow-1"
                                       target="_blank">
                                        <div>
                                            <div class="fw-bold">
                                                Aperçu des taxes de séjour de <?= htmlspecialchars($nom_localite) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?php if ($groupe['nb_localites'] > 1): ?>
                                                    <span class="badge bg-secondary ms-1"><?= $groupe['nb_localites'] ?> communes</span>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Bouton pour toutes les communes -->
                        <div class="col-md-6 col-lg-4">
                            <?php 
                            $pdf_url_all = "../actions/view_pdf_taxe.php?type=semaine&numero_ts=all" . 
                                          "&localite_nom=de%20la%20r%C3%A9gion%20d%27Evol%C3%A8ne" .
                                          "&date_debut=" . $date_debut . "&date_fin=" . $date_fin . "&action=view";
                            $pdf_url_all_print = str_replace('action=view', 'action=print', $pdf_url_all);
                            ?>
                            <div class="btn-group w-100" role="group">
                                <a href="<?= $pdf_url_all ?>" 
                                   class="btn btn-outline-dark text-start flex-grow-1"
                                   target="_blank">
                                    <div>
                                        <div class="fw-bold">Aperçu des taxes de séjour de la commune</div>
                                        <small>Vue d'ensemble</small>
                                    </div>
                                </a>
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Décompte par logement -->
            <div class="card mb-4">
                <div class="card-header ">
                    <h5 class="mb-0">Décompte par Logement</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php 
                        $color_index = 0;
                        foreach($groupes_ts as $groupe): 
                            $color = $colors[$color_index % count($colors)];
                            $color_index++;
                            
                            // Utiliser le nom spécifique pour cette localité
                            $nom_localite = $noms_localites_specifiques[$groupe['numero_TS']] ?? $groupe['noms_localites'];
                            
                            // Construire l'URL pour le PDF (type=logement) avec le nom de localité
                            $pdf_url = "../actions/view_pdf_taxe.php?type=logement&numero_ts=" . urlencode($groupe['numero_TS']) . 
                                      "&localite_nom=" . urlencode($nom_localite) .
                                      "&date_debut=" . $date_debut . "&date_fin=" . $date_fin . "&action=view";
                            $pdf_url_print = str_replace('action=view', 'action=print', $pdf_url);
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="btn-group w-100" role="group">
                                    <a href="<?= $pdf_url ?>" 
                                       class="btn btn-outline-<?= $color ?> text-start flex-grow-1"
                                       target="_blank">
                                        <div>
                                            <div class="fw-bold">
                                                Aperçu des taxes de séjour de <?= htmlspecialchars($nom_localite) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?php if ($groupe['nb_localites'] > 1): ?>
                                                    <span class="badge bg-secondary ms-1"><?= $groupe['nb_localites'] ?> communes</span>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Bouton pour tous les logements -->
                        <div class="col-md-6 col-lg-4">
                            <?php 
                            $pdf_url_all = "../actions/view_pdf_taxe.php?type=logement&numero_ts=all" . 
                                          "&localite_nom=de%20la%20r%C3%A9gion%20d%27Evol%C3%A8ne" .
                                          "&date_debut=" . $date_debut . "&date_fin=" . $date_fin . "&action=view";
                            $pdf_url_all_print = str_replace('action=view', 'action=print', $pdf_url_all);
                            ?>
                            <div class="btn-group w-100" role="group">
                                <a href="<?= $pdf_url_all ?>" 
                                   class="btn btn-outline-dark text-start flex-grow-1"
                                   target="_blank">
                                    <div>
                                        <div class="fw-bold">Aperçu des taxes de séjour de la commune</div>
                                        <small>Vue d'ensemble</small>
                                    </div>
                                </a>
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- Message si aucune période n'est sélectionnée -->
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-calendar-range text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3 text-muted">Sélectionnez une période</h4>
                    <p class="text-muted">
                        Veuillez définir une date de début et une date de fin pour consulter les décomptes de taxes de séjour.
                    </p>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>


<script>
// Validation des dates
document.querySelector('form').addEventListener('submit', function(e) {
    const dateDebut = document.getElementById('date_debut').value;
    const dateFin = document.getElementById('date_fin').value;
    
    if (dateDebut && dateFin && new Date(dateDebut) > new Date(dateFin)) {
        e.preventDefault();
        alert('La date de début doit être antérieure ou égale à la date de fin !');
    }
});
</script>

<style>
.btn-group .btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1rem;
    min-height: 70px;
}

.btn-group .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}

.card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    border-bottom: 2px solid rgba(0,0,0,0.1);
}

.badge {
    font-size: 0.7rem;
}
</style>
