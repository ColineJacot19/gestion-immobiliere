<?php

$page_title = "Gestion de la Facturation";
$css_path = "../../assets/stylesheet.css";
$current_page = 'facturation';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Variable

$search_date_debut = $_GET['search_date_debut'] ?? '';
$search_date_fin = $_GET['search_date_fin'] ?? '';
$message = '';

// Si on recherche des dates
$factures = [];

if (!empty($_GET['search_date_debut']) && !empty($_GET['search_date_fin'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT f.*,
                   l.nom_loc, l.prenom_loc,
                   b.nom_batiment, b.numero_appartement,
                   p.nom_proprio, p.prenom_proprio
            FROM facturation f
            LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
            LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
            LEFT JOIN proprietaire p ON f.numero_proprio = p.numero_proprio
            WHERE f.date_debut >= ? AND f.date_debut <= ?
            ORDER BY f.date_debut ASC
        ");
        $stmt->execute([$search_date_debut, $search_date_fin]);
        $factures = $stmt->fetchAll();
    
        if (empty($factures)) {
            $message = '<div class="alert alert-warning">Aucune facture trouvée pour la période du ' . 
                       htmlspecialchars(date('d/m/Y', strtotime($search_date_debut))) . ' au ' . 
                       htmlspecialchars(date('d/m/Y', strtotime($search_date_fin))) . '</div>';
        } else {
            $message = '<div class="alert alert-success">' . count($factures) . ' facture(s) trouvée(s) pour la période sélectionnée</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Erreur lors de la recherche : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Messages de succès/erreur
if (isset($_GET['success'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    $message = '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
}

?>

<div class="main-content">
    
    <div class="form-row justify-content-center">
        
        <div class="col-xl-6 col-lg-8">

            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Contrôle facturation</h1>
                <div class="d-flex gap-2">
                    <a href="/Immo/pages/facture/facturation.php" class="btn btn-outline-secondary" title="Retour en arrière">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>

            <!-- Recherche rapide par numéro -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form id="form_recherche" method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="search_date_debut" class="form-label-sm">Date de début</label>
                                <input type="date" class="form-control form-control-sm" 
                                       id="search_date_debut" name="search_date_debut"
                                       placeholder="Ex: 123" 
                                       value="<?= htmlspecialchars($search_date_debut) ?>"
                                       required>
                            </div>
                            <div class="col-md-3">
                                <label for="search_date_fin" class="form-label-sm">Date de fin</label>
                                <input type="date" class="form-control form-control-sm" 
                                       id="search_date_fin" name="search_date_fin"
                                       placeholder="Ex: 456" 
                                       value="<?= htmlspecialchars($search_date_fin) ?>"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if (!empty($search_date_debut) && !empty($search_date_fin)): ?>
                                    <a href="?" class="btn btn-outline-secondary">
                                        <i class="bi bi-eraser"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
                
            <?php if (!empty($search_date_debut) && !empty($search_date_fin)): ?>
                <!-- Actions disponibles -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="../../actions/view_pdf.php?type=facturation&action=view&date_debut=<?= urlencode($search_date_debut) ?>&date_fin=<?= urlencode($search_date_fin) ?>" 
                               class="btn btn-info text-white"
                               target="_blank" 
                               title="Voir le document formaté avant l'impression">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="../../actions/view_pdf.php?type=facturation&action=print&date_debut=<?= urlencode($search_date_debut) ?>&date_fin=<?= urlencode($search_date_fin) ?>" 
                               class="btn btn-danger"
                               target="_blank" 
                               title="Imprimer directement le document">
                                <i class="bi bi-printer"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>


<script>
 //Validation des date
 document.getElementById('form_recherche').addEventListener('submit', function(e) {
    const dateDebut = document.getElementById('search_date_debut').value;
    const dateFin = document.getElementById('search_date_fin').value;
    
    if (!dateDebut || !dateFin) {
        e.preventDefault();
        alert('Veuillez sélectionner une date de début et une date de fin');
        return;
    }
    
    if (new Date(dateDebut) > new Date(dateFin)) {
        e.preventDefault();
        alert('La date de début doit être antérieure à la date de fin');
        return;
    }
});

</script>
