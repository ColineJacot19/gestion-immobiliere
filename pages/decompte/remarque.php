<?php

$page_title = "Gestion des Remarques";
$css_path = "../../assets/stylesheet.css";
$current_page = 'decompte';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Récupérer tous les propriétaires
$proprietaires = $pdo->query("SELECT numero_proprio, nom_proprio, prenom_proprio FROM proprietaire ORDER BY numero_proprio")->fetchAll();

// Variables
$remarque = null;
$search_numero = '';
$proprietaire_info = null;

// Si on recherche un propriétaire
if (isset($_GET['search_numero']) && !empty($_GET['search_numero'])) {
    $search_numero = $_GET['search_numero'];
    
    // Récupérer les infos du propriétaire avec sa remarque si elle existe
    $stmt = $pdo->prepare("
        SELECT p.*, r.id_remarque, r.text_remarque 
        FROM proprietaire p
        LEFT JOIN remarque_proprio r ON p.numero_proprio = r.numero_proprio
        WHERE p.numero_proprio = ?
    ");
    $stmt->execute([$search_numero]);
    $proprietaire_info = $stmt->fetch();
    
    if ($proprietaire_info) {
        $remarque = $proprietaire_info['text_remarque'] ?? '';
    }
}

?>

<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-6 col-lg-8">
            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Remarque pour propriétaire</h1>
                <div class="d-flex gap-2">
                    <a href="/Immo/pages/decompte/decompte.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>

            <!-- Recherche du propriétaire -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-8">
                                <label for="search_numero" class="form-label-sm">Sélectionner un propriétaire</label>
                                <select class="form-select form-select-sm" id="search_numero" name="search_numero" onchange="this.form.submit()">
                                    <option value="">-- Choisir un propriétaire --</option>
                                    <?php foreach($proprietaires as $prop): ?>
                                        <option value="<?= $prop['numero_proprio'] ?>" <?= $search_numero == $prop['numero_proprio'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($prop['numero_proprio'] . ' | ' . $prop['nom_proprio'] . ' ' . $prop['prenom_proprio']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($proprietaire_info): ?>
            <!-- Formulaire de remarque -->
            <div class="card">
                <div class="card-header">
                    <h5>Remarque pour <?= htmlspecialchars($proprietaire_info['nom_proprio'] . ' ' . $proprietaire_info['prenom_proprio']) ?></h5>
                </div>
                <div class="card-body">
                    <form action="../actions/save_remarque.php" method="POST">
                        <input type="hidden" name="numero_proprio" value="<?= $proprietaire_info['numero_proprio'] ?>">
                        <input type="hidden" name="id_remarque" value="<?= $proprietaire_info['id_remarque'] ?? '' ?>">
                        
                        <div class="mb-3">
                            <label for="remarque" class="form-label">Remarque</label>
                            <textarea class="form-control" name="text_remarque" id="remarque" rows="5" 
                                placeholder="Entrez une remarque pour ce propriétaire..."><?= htmlspecialchars($remarque) ?></textarea>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">Actions :</small>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success">
                                    <?= $remarque ? '<i class="bi bi-pencil" title="Confirmer les changements effectués"></i>' : '<i class="bi bi-plus-circle" title"Ajouter une nouvelle remarque"></i>' ?>
                                </button>
                                <?php if ($remarque): ?>
                                    <a href="../actions/delete_remarque.php?numero_proprio=<?= $proprietaire_info['numero_proprio'] ?>&id_remarque=<?= $proprietaire_info['id_remarque'] ?>"
                                       class="btn btn-danger"
                                       onclick="return confirm('Supprimer cette remarque ?')">
                                        <i class="bi bi-trash" title="Supprimer"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
// Auto-submit quand on change de propriétaire dans le select
document.getElementById('search_numero').addEventListener('change', function() {
    if(this.value) {
        this.form.submit();
    }
});
</script>