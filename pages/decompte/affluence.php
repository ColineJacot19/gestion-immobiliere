<?php

$page_title = "Gestion Affluence";
$css_path = "../../assets/stylesheet.css";
$current_page = 'decompte';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Variables
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';
$affluences = [];
$message = '';

// Si les dates sont recherchée
if (!empty($date_debut) && !empty($date_fin)) {
    try {
        // Récupérer les locations
        $sql = "
            SELECT 
                l.numero_loc,
                l.nom_loc,
                l.prenom_loc,
                l.adresse_loc1,
                l.npa_loc,
                l.localite_loc,
                b.nom_batiment,
                b.numero_batiment,
                s.libelle_situation,
                f.numero_facture,
                f.prix_facture
                f.date_debut,
                f.date_fin
            FROM facturation f
            LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
            LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
            LEFT JOIN situation s ON b.id_situation = s.id_situation
            WHERE (
                (f.date_debut BETWEEN ? AND ?) OR
                (f.date_fin BETWEEN ? AND ?) OR
                (f.date_debut <= ? AND f.date_fin >= ?)
            )
            ORDER BY f.date_debut b.nom_batiment, l.nom_loc
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $date_debut, $date_fin, //pour date_debut
            $date_debut, $date_fin, //pour date_fin
            $date_debut, $date_fin  // pour séjours qui englobe la période
        ]);
        $affluences = $stmt->fetchAll();

        $message = '<div class="alert alert-info">
            Période : du ' . date('d/m/Y', strtotime($date_debut)) . ' au ' . date('d/m/Y', strtotime($date_fin)) . '<br>
            ' . count($affluences) . ' location(s) trouvée(s)
        </div>';

    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Messages de succès/erreur
if (isset($_GET['success'])) {
    $message .= '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    $message .= '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
}

?>

<?php $message ?>


<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-6 col-lg-8">
            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Choix des dates limites pour les affluences</h1>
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
                    <form method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="date_debut" class="form-label-sm">Date de début</label>
                                <input type="date" class="form-control form-control-sm" id="date_debut" name="date_debut"
                                        value="<?php echo htmlspecialchars($date_debut) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="date_fin" class="form-label-sm">Date de fin</label>
                                <input type="date" class="form-control form-control-sm" id="date_fin" name="date_fin"
                                        value="<?php echo htmlspecialchars($date_fin) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary" title="Recherche">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if (!empty($date_debut) && !empty($date_fin)): ?>
                                    <a href="?" class="btn btn-outline-secondary">
                                        <i class="bi bi-eraser" title="Réinitialiser"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <?php if (!empty($date_debut) && !empty($date_fin)): ?>
                        <a href="/Immo/actions/view_pdf_affluence.php?action=view&date_debut=<?= $date_debut ?>&date_fin=<?= $date_fin ?>" 
                        class="btn btn-info text-white" target="_blank" title="Voir le document formaté avant l'impression">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="/Immo/actions/view_pdf_affluence.php?action=print&date_debut=<?= $date_debut ?>&date_fin=<?= $date_fin ?>" 
                        class="btn btn-danger" target="_blank" title="Imprimer directement le document">
                            <i class="bi bi-printer"></i>
                        </a>
                    <?php else: ?>
                        <p class="mb-0 text-muted">Sélectionnez une période pour générer le rapport</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
