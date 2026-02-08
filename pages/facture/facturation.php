<?php

$page_title = "Gestion de la Facturation";
$css_path = "../../assets/stylesheet.css";
$current_page = 'facturation';
include '../../includes/nav.php';
require_once '../../config/database.php';


?>


<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-6 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Facturation</h1>
                <a href="/Immo/index.php" class="btn btn-outline-danger">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
            

            
            <div class="card">
                <div class="card-header">
                    <h5>Actions disponibles</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="/Immo/pages/facture/intro_facture.php" class="btn btn-outline-dark btn-no-hover">
                            Introduction facture
                        </a>
                        <a href="/Immo/pages/facture/controle_facture.php" class="btn btn-outline-dark btn-no-hover">
                            Contrôle facturation
                        </a>
                        <a href="/Immo/pages/facture/facture_loc.php" class="btn btn-outline-dark btn-no-hover">
                            Facture locataire
                        </a>
                        <a href="/Immo/pages/facture/date_debut_saison.php" class="btn btn-outline-dark btn-no-hover">
                            Date début de saison
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
    