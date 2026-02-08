<?php

$page_title = "Décompte";
$css_path = "../../assets/stylesheet.css";
$current_page = 'decompte';
include '../../includes/nav.php';
require_once '../../config/database.php';

?>


<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-6 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Décompte</h1>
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
                        <a href="/Immo/pages/decompte/remarque.php" class="btn btn-outline-dark btn-no-hover">
                            Remarque
                        </a>
                        <a href="/Immo/pages/decompte/decompte_proprio.php" class="btn btn-outline-dark btn-no-hover">
                            Décompte propriétaire
                        </a>
                        <a href="/Immo/pages/decompte/affluence.php" class="btn btn-outline-dark btn-no-hover">
                            Affluence
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
    