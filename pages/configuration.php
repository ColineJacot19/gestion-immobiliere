<?php

$page_title = "Configuration";
$css_path = "../assets/stylesheet.css";
$current_page = 'configuration';
include '../includes/nav.php';
require_once '../config/database.php';



// Récupérer les données de configuration existantes
$stmt = $pdo->query("SELECT * FROM configuration LIMIT 1");
$configuration = $stmt->fetch();

?>



<div class="main-content">
    
    <div class="form-row justify-content-center">
        
        <div class="col-xl-6 col-lg-8">
            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Configuration</h1>
                <a href="/Immo/index.php" class="btn btn-outline-danger">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>

            

            <div class="card">
                <div class="card-body">
                    <form action="../actions/save_configuration.php" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_configuration" value="<?= $configuration['id_configuration'] ?>">
                        
                        
                        <!-- Liste de configuration -->

                        <div class="form-row-double">
                            <div class="form-group col">
                            <label for="taxe_enf_loc" class="form-label-sm">Taxe séjour enfant locataire</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="taxe_enf_loc" name="taxe_sejour_enfant_loc" 
                                value="<?php echo htmlspecialchars($configuration['taxe_sejour_enfant_loc'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                            <label for="taxe_ad_loc" class="form-label-sm">Taxe séjour adulte locataire</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="taxe_ad_loc" name="taxe_sejour_adulte_loc" value="<?php echo htmlspecialchars($configuration['taxe_sejour_adulte_loc'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-row-double">
                            <div class="form-group col">
                            <label for="nom" class="form-label-sm">Taxe séjour enfant propriétaire</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="taxe_enf_prop" name="taxe_sejour_enfant_prop" value="<?php echo htmlspecialchars($configuration['taxe_sejour_enfant_prop'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                            <label for="taxe_ad_prop" class="form-label-sm">Taxe séjour adulte propriétaire</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="taxe_ad_prop" name="taxe_sejour_adulte_prop" value="<?php echo htmlspecialchars($configuration['taxe_sejour_adulte_prop'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-row-double">
                            <div class="form-group col">
                            <label for="commission" class="form-label-sm">Commission agence</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="commission" name="commission" value="<?php echo htmlspecialchars($configuration['commission'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                            <label for="taxe_assurance" class="form-label-sm">Taux assurance annulation</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="taxe_assurance" name="assurance" value="<?php echo htmlspecialchars($configuration['assurance'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-row-double">
                            <div class="form-group col">
                            <label for="lit_bebe" class="form-label-sm">Lit de bébé</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="lit_bebe" name="lit_bebe" value="<?php echo htmlspecialchars($configuration['lit_bebe'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                            <label for="set_linges_bain" class="form-label-sm">Set linges de bain</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="set_linges_bain" name="set_linges_bain" value="<?php echo htmlspecialchars($configuration['set_linges_bain'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-row-double">
                            <div class="form-group col">
                            <label for="literie_rechange" class="form-label-sm">Literie de rechange</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="literie_rechange" name="literie_rechange" value="<?php echo htmlspecialchars($configuration['literie_rechange'] ?? '') ?>">
                            </div>

                            <div class="form-group col">
                            <label for="taxe_animal" class="form-label-sm">Taxe animal domestique</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" 
                                id="taxe_animal" name="taxe_animal_domestique" value="<?php echo htmlspecialchars($configuration['taxe_animal_domestique'] ?? '') ?>">
                            </div>
                        </div>

                        <!-- Bouton d'action -->
                        <div class="card bg-light mt-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Action :</small>
                                    <button type="submit" class="btn btn-success" title="Sauvegarder les changements effectués">
                                        <i class="bi bi-save"></i>
                                    </button>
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

</script>