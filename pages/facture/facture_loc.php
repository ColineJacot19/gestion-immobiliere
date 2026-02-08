<?php

$page_title = "Gestion de la Facturation";
$css_path = "../../assets/stylesheet.css";
$current_page = 'facturation';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Recherche LOCATAIRE 
if (!empty($search_numero_loc) && !$facturation) {
    $stmt = $pdo->prepare("SELECT * FROM locataire WHERE numero_loc = ?");
    $stmt->execute([$search_numero_loc]);
    $locataire = $stmt->fetch();
    
    if (!$locataire) {
        $message .= '<div class="alert alert-warning"> Locataire numéro ' . htmlspecialchars($search_numero_loc) . ' non trouvé</div>';
    } else {
        $message .= '<div class="alert alert-success"> Locataire trouvé : ' . htmlspecialchars($locataire['nom_loc']) . ' ' . htmlspecialchars($locataire['prenom_loc']) . '</div>';
    }
}

// Recherche BÂTIMENT
if (!empty($search_numero_bat) && !$facturation) {
    $stmt = $pdo->prepare("
        SELECT b.*,
               loc.localite,
               s.libelle_situation,
               p.nom_proprio, p.prenom_proprio, p.intitule as intitule_proprio
        FROM batiment b
        LEFT JOIN localite loc ON b.id_localite = loc.id_localite
        LEFT JOIN situation s ON b.id_situation = s.id_situation
        LEFT JOIN proprietaire p ON b.numero_proprio = p.numero_proprio
        WHERE b.numero_batiment = ?
    ");
    $stmt->execute([$search_numero_bat]);
    $batiment = $stmt->fetch();
    
    if (!$batiment) {
        $message .= '<div class="alert alert-warning"> Bâtiment numéro ' . htmlspecialchars($search_numero_bat) . ' non trouvé</div>';
    } else {
        $message .= '<div class="alert alert-success"> Bâtiment trouvé : ' . htmlspecialchars($batiment['nom_batiment']) . ' (' . htmlspecialchars($batiment['id_localite']) . ')</div>';
        // Pré-remplir le propriétaire
    }
}


?>

<div class="main-content">
    
    <div class="form-row justify-content-center">
        
        <div class="col-xl-6 col-lg-8">

            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Facture locataire</h1>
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
                                <label for="search_numero_loc" class="form-label-sm">N° de locataire</label>
                                <input type="number" class="form-control form-control-sm" 
                                       id="search_numero_loc" name="search_numero_loc"
                                       placeholder="Ex: 456" 
                                       value="<?= htmlspecialchars($search_numero_loc) ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="search_numero_bat" class="form-label-sm">N° de bâtiment</label>
                                <input type="number" class="form-control form-control-sm" 
                                       id="search_numero_bat" name="search_numero_bat"
                                       placeholder="Ex: 789" 
                                       value="<?= htmlspecialchars($search_numero_bat) ?>">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($search_numero_loc) && !empty($search_numero_bat)): ?>
                <!-- Actions disponibles -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="../../actions/view_pdf.php?type=facturation&action=view&numero_loc=<?= urlencode($search_numero_loc) ?>&numero_bat=<?= urlencode($search_numero_bat) ?>" 
                                class="btn btn-info text-white"
                                target="_blank" 
                                title="Voir le document formaté avant l'impression">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="../../actions/view_pdf.php?type=facturation&action=print&numero_loc=<?= urlencode($search_numero_loc) ?>&numero_bat=<?= urlencode($search_numero_bat) ?>" 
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