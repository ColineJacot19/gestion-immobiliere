<?php
session_start();

$page_title = "Gestion de l'Euro";
$css_path = "../assets/stylesheet.css";
$current_page = 'euro';
include '../includes/nav.php';
require_once '../config/database.php';

// DEBUG: Afficher ce qui est reçu
error_log("GET params: " . print_r($_GET, true));

// Gérer le taux de change séparément
// Si un nouveau taux est fourni via POST, le sauvegarder
if (isset($_POST['taux_euro']) && $_POST['taux_euro'] !== '') {
    $_SESSION['taux_euro'] = $_POST['taux_euro'];
}

// Récupérer le taux de change (par défaut 1.05 si jamais défini)
$taux_euro = $_SESSION['taux_euro'] ?? '1.05';

// Messages de succès/erreur
$message = '';
if (isset($_GET['success'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    $message = '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
}

// Si aucun paramètre GET n'est fourni, réinitialiser SEULEMENT les données de facture
if (empty($_GET)) {
    unset($_SESSION['facture_euro']);
}

// Variables par défaut
$prix_total = '0.00';
$arrhes = '0.00';
$solde = '0.00';
$solde_ttce = '0.00';
$numero_facture = '';
$calcul_euro_existant = null;

// CHARGER LES DONNÉES DEPUIS LA BASE SI numero_facture est fourni
if (isset($_GET['numero_facture']) && !empty($_GET['numero_facture'])) {
    $numero_facture = $_GET['numero_facture'];
    
    // Essayer de charger le calcul Euro existant
    $stmt = $pdo->prepare("SELECT * FROM euro WHERE numero_facture = ?");
    $stmt->execute([$numero_facture]);
    $calcul_euro_existant = $stmt->fetch();
    
    if ($calcul_euro_existant) {
        // Utiliser les données de la base
        $prix_total = $calcul_euro_existant['prix_total'] ?? '0.00';
        $arrhes = $calcul_euro_existant['arrhes'] ?? '0.00';
        $solde = $calcul_euro_existant['solde'] ?? '0.00';
        $solde_ttce = $calcul_euro_existant['solde_TTce'] ?? '0.00';
        $taux_euro = $calcul_euro_existant['taux_de_change'] ?? $taux_euro;
    } else {
        // Pas de calcul existant, utiliser les paramètres GET
        $prix_total = $_GET['prix_total'] ?? '0.00';
        $arrhes = $_GET['arrhes'] ?? '0.00';
        $solde = $_GET['solde'] ?? '0.00';
        $solde_ttce = $_GET['solde_ttce'] ?? '0.00';
    }
} else {
    // Récupérer depuis GET ou SESSION
    $prix_total = isset($_GET['prix_total']) && $_GET['prix_total'] !== '' ? $_GET['prix_total'] : ($_SESSION['facture_euro']['prix_total'] ?? '0.00');
    $arrhes = isset($_GET['arrhes']) && $_GET['arrhes'] !== '' ? $_GET['arrhes'] : ($_SESSION['facture_euro']['arrhes'] ?? '0.00');
    $solde = isset($_GET['solde']) && $_GET['solde'] !== '' ? $_GET['solde'] : ($_SESSION['facture_euro']['solde'] ?? '0.00');
    $solde_ttce = isset($_GET['solde_ttce']) && $_GET['solde_ttce'] !== '' ? $_GET['solde_ttce'] : ($_SESSION['facture_euro']['solde_ttce'] ?? '0.00');
    $numero_facture = isset($_GET['numero_facture']) && $_GET['numero_facture'] !== '' ? $_GET['numero_facture'] : ($_SESSION['facture_euro']['numero_facture'] ?? '');
}

// DEBUG: Afficher les valeurs finales
error_log("Valeurs finales - Prix: $prix_total, Arrhes: $arrhes, Solde: $solde, Solde TTC: $solde_ttce, Taux: $taux_euro");

// Stocker dans la session pour persistance (sans le taux qui est géré séparément)
$_SESSION['facture_euro'] = [
    'prix_total' => $prix_total,
    'arrhes' => $arrhes,
    'solde' => $solde,
    'solde_ttce' => $solde_ttce,
    'numero_facture' => $numero_facture
];

?>
<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-10 col-lg-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Euro</h1>
                <div class="d-flex gap-2">
                    <?php if (!empty($numero_facture) && $numero_facture !== '0.00'): ?>
                        <a href="/Immo/pages/facture/intro_facture.php?search_numero_facture=<?= htmlspecialchars($numero_facture) ?>" class="btn btn-outline-secondary">
                            Retour à la facture
                        </a>
                    <?php endif; ?>
                    <a href="/Immo/pages/facture/facturation.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> facturation
                    </a>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>
            
            <div class="card mb-4">
                
                <!-- Configuration -->
                <div class="form-row-double">
                    <div class="form-group col-md">
                        <div class="card-header">
                            <h5 class="mb-0">Taux de change</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2">
                                <span>Un Euro équivaut à</span>
                                <input class="form-control form-control-sm" type="number" id="taux_euro" style="width: 80px;" step="0.01" value="<?= htmlspecialchars($taux_euro) ?>" placeholder="0.00">
                                <span>SFr.</span>
                                <button type="button" class="btn btn-sm btn-success" onclick="sauvegarderTaux()" title="Sauvegarder le taux">
                                    <i class="bi bi-save"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group col-md">
                        <div class="card-header">
                            <h5 class="mb-0">Calcul du change</h5>   
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span style="min-width: 120px;">Montant en SFr.</span>
                                <input class="form-control form-control-sm" type="number" id="sfr_input" style="width: 80px;" step="0.01" placeholder="0.00">
                                <span>=</span>
                                <input class="form-control form-control-sm" type="number" id="euro_result" style="width: 80px;" step="0.01" readonly placeholder="0.00">
                                <span>Euro</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span style="min-width: 120px;">Montant en Euro</span>
                                <input class="form-control form-control-sm" type="number" id="euro_input" style="width: 80px;" step="0.01" placeholder="0.00">
                                <span>=</span>
                                <input class="form-control form-control-sm" type="number" id="sfr_result" style="width: 80px;" step="0.01" readonly placeholder="0.00">
                                <span>SFr.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tableau -->
                <div class="card-header">
                    <h5>Calcul des factures en Euro</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm table-bordered mb-0">
                            <thead class="table-warning">
                                <tr>
                                    <th class="text-center"></th>
                                    <th colspan="2" class="text-center">Montant de la facture</th>
                                    <th class="text-center">Montant payé</th>
                                    <th colspan="2" class="text-center">Montant à rendre</th>
                                </tr>
                                <tr class="table-light">
                                    <th class="text-center"></th>
                                    <th class="text-center"><small>SFr</small></th>
                                    <th class="text-center"><small>Euro</small></th>
                                    <th class="text-center"><small>Euro</small></th>
                                    <th class="text-center"><small>Euro</small></th>
                                    <th class="text-center"><small>SFr</small></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-left">Prix total</td>
                                    <td><input class="form-control form-control-sm montant-sfr" type="number" step="0.01" id="prix_total_sfr" data-row="prix_total" value="<?= htmlspecialchars($prix_total) ?>" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm montant-euro" type="number" step="0.01" id="prix_total_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm paye-euro" type="number" step="0.01" id="prix_total_paye" data-row="prix_total" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-euro" type="number" step="0.01" id="prix_total_rendre_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-sfr" type="number" step="0.01" id="prix_total_rendre_sfr" readonly placeholder="0.00"></td>
                                </tr>
                                <tr>
                                    <td class="text-left">Arrhes</td>
                                    <td><input class="form-control form-control-sm montant-sfr" type="number" step="0.01" id="arrhes_sfr" data-row="arrhes" value="<?= htmlspecialchars($arrhes) ?>" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm montant-euro" type="number" step="0.01" id="arrhes_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm paye-euro" type="number" step="0.01" id="arrhes_paye" data-row="arrhes" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-euro" type="number" step="0.01" id="arrhes_rendre_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-sfr" type="number" step="0.01" id="arrhes_rendre_sfr" readonly placeholder="0.00"></td>
                                </tr>
                                <tr>
                                    <td class="text-left">Solde</td>
                                    <td><input class="form-control form-control-sm montant-sfr" type="number" step="0.01" id="solde_sfr" data-row="solde" value="<?= htmlspecialchars($solde) ?>" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm montant-euro" type="number" step="0.01" id="solde_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm paye-euro" type="number" step="0.01" id="solde_paye" data-row="solde" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-euro" type="number" step="0.01" id="solde_rendre_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-sfr" type="number" step="0.01" id="solde_rendre_sfr" readonly placeholder="0.00"></td>
                                </tr>
                                <tr>
                                    <td class="text-left">Solde tt cpte</td>
                                    <td><input class="form-control form-control-sm montant-sfr" type="number" step="0.01" id="solde_ttce_sfr" data-row="solde_ttce" value="<?= htmlspecialchars($solde_ttce) ?>" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm montant-euro" type="number" step="0.01" id="solde_ttce_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm paye-euro" type="number" step="0.01" id="solde_ttce_paye" data-row="solde_ttce" placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-euro" type="number" step="0.01" id="solde_ttce_rendre_euro" readonly placeholder="0.00"></td>
                                    <td><input class="form-control form-control-sm rendre-sfr" type="number" step="0.01" id="solde_ttce_rendre_sfr" readonly placeholder="0.00"></td>
                                </tr>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="6" class="text-end">
                                        <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-save"></i></button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Fonction pour sauvegarder le taux de change
function sauvegarderTaux() {
    const taux = document.getElementById('taux_euro').value;
    
    if (!taux || parseFloat(taux) <= 0) {
        alert('Veuillez entrer un taux valide');
        return;
    }
    
    // Créer un formulaire invisible pour envoyer le taux en POST
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'taux_euro';
    input.value = taux;
    
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

// Calcul automatique du taux de change
document.addEventListener('DOMContentLoaded', function() {
    const tauxEuro = document.getElementById('taux_euro');
    const sfrInput = document.getElementById('sfr_input');
    const euroResult = document.getElementById('euro_result');
    const euroInput = document.getElementById('euro_input');
    const sfrResult = document.getElementById('sfr_result');
    
    // Sauvegarder automatiquement le taux quand on change de champ
    tauxEuro.addEventListener('blur', function() {
        if (this.value && parseFloat(this.value) > 0) {
            sauvegarderTaux();
        }
    });
    
    // Conversion SFr -> Euro
    sfrInput.addEventListener('input', function() {
        const taux = parseFloat(tauxEuro.value) || 1;
        const montantSfr = parseFloat(this.value) || 0;
        const montantEuro = montantSfr / taux;
        euroResult.value = montantEuro.toFixed(2);
    });
    
    // Conversion Euro -> SFr
    euroInput.addEventListener('input', function() {
        const taux = parseFloat(tauxEuro.value) || 1;
        const montantEuro = parseFloat(this.value) || 0;
        const montantSfr = montantEuro * taux;
        sfrResult.value = montantSfr.toFixed(2);
    });
    
    // Recalculer si le taux change
    tauxEuro.addEventListener('input', function() {
        // Recalculer SFr -> Euro si un montant existe
        if (sfrInput.value) {
            const taux = parseFloat(this.value) || 1;
            const montantSfr = parseFloat(sfrInput.value) || 0;
            euroResult.value = (montantSfr / taux).toFixed(2);
        }
        
        // Recalculer Euro -> SFr si un montant existe
        if (euroInput.value) {
            const taux = parseFloat(this.value) || 1;
            const montantEuro = parseFloat(euroInput.value) || 0;
            sfrResult.value = (montantEuro * taux).toFixed(2);
        }
        
        // Recalculer tous les montants du tableau
        calculerTableau();
    });
    
    // ========== CALCULS DU TABLEAU ==========
    
    function calculerTableau() {
        const taux = parseFloat(tauxEuro.value) || 1;
        const rows = document.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const montantSfr = row.querySelector('.montant-sfr');
            const montantEuro = row.querySelector('.montant-euro');
            const payeEuro = row.querySelector('.paye-euro');
            const rendreEuro = row.querySelector('.rendre-euro');
            const rendreSfr = row.querySelector('.rendre-sfr');
            
            // Convertir SFr -> Euro
            if (montantSfr && montantSfr.value) {
                const sfr = parseFloat(montantSfr.value) || 0;
                montantEuro.value = (sfr / taux).toFixed(2);
            }
            
            // Calculer le montant à rendre
            if (montantEuro && payeEuro) {
                const facture = parseFloat(montantEuro.value) || 0;
                const paye = parseFloat(payeEuro.value) || 0;
                const rendre = paye - facture;
                
                rendreEuro.value = rendre.toFixed(2);
                rendreSfr.value = (rendre * taux).toFixed(2);
            }
        });
    }
    
    // Convertir montant SFr -> Euro quand on modifie
    document.querySelectorAll('.montant-sfr').forEach(input => {
        input.addEventListener('input', function() {
            const taux = parseFloat(tauxEuro.value) || 1;
            const sfr = parseFloat(this.value) || 0;
            const row = this.closest('tr');
            const euroField = row.querySelector('.montant-euro');
            euroField.value = (sfr / taux).toFixed(2);
            
            // Recalculer le montant à rendre
            calculerRendu(row);
        });
    });
    
    // Calculer montant à rendre quand on saisit le montant payé
    document.querySelectorAll('.paye-euro').forEach(input => {
        input.addEventListener('input', function() {
            const row = this.closest('tr');
            calculerRendu(row);
        });
    });
    
    function calculerRendu(row) {
        const taux = parseFloat(tauxEuro.value) || 1;
        const montantEuro = parseFloat(row.querySelector('.montant-euro').value) || 0;
        const payeEuro = parseFloat(row.querySelector('.paye-euro').value) || 0;
        const rendreEuro = row.querySelector('.rendre-euro');
        const rendreSfr = row.querySelector('.rendre-sfr');
        
        const rendre = payeEuro - montantEuro;
        rendreEuro.value = rendre.toFixed(2);
        rendreSfr.value = (rendre * taux).toFixed(2);
    }
    
    // Initialiser les calculs au chargement
    calculerTableau();
});
</script>