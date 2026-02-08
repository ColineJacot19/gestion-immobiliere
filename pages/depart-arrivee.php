<?php

$page_title = "Gestion des Départs-Arrivées";
$css_path = "../assets/stylesheet.css";
$current_page = 'depart-arrivee';
include '../includes/nav.php';
require_once '../config/database.php';

// Variables
$search_date = $_GET['search_date'] ?? '';
$search_numero_loc = $_GET['search_numero_loc'] ?? '';
$search_numero_bat = $_GET['search_numero_bat'] ?? '';
$departs = [];
$arrivees = [];
$message = '';

// Si une date est recherchée
if (!empty($search_date)) {
    try {
        // Construction des conditions WHERE pour DÉPARTS
        $where_departs = ["f.date_fin = ?"];
        $params_departs = [$search_date];
        
        if (!empty($search_numero_loc)) {
            $where_departs[] = "f.numero_loc = ?";
            $params_departs[] = $search_numero_loc;
        }
        
        if (!empty($search_numero_bat)) {
            $where_departs[] = "f.numero_batiment = ?";
            $params_departs[] = $search_numero_bat;
        }
        
        // Récupérer les DÉPARTS
        $sql_departs = "
            SELECT 
                f.numero_facture,
                f.numero_loc,
                l.nom_loc,
                l.prenom_loc,
                b.nom_batiment,
                b.numero_batiment,
                b.numero_appartement,
                f.lit_bebe,
                f.set_linges_bain,
                f.remarques,
                f.date_debut,
                f.date_fin
            FROM facturation f
            LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
            LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
            WHERE " . implode(" AND ", $where_departs) . "
            ORDER BY b.nom_batiment, l.nom_loc
        ";
        
        $stmt_departs = $pdo->prepare($sql_departs);
        $stmt_departs->execute($params_departs);
        $departs = $stmt_departs->fetchAll();

        // Construction des conditions WHERE pour ARRIVÉES
        $where_arrivees = ["f.date_debut = ?"];
        $params_arrivees = [$search_date];
        
        if (!empty($search_numero_loc)) {
            $where_arrivees[] = "f.numero_loc = ?";
            $params_arrivees[] = $search_numero_loc;
        }
        
        if (!empty($search_numero_bat)) {
            $where_arrivees[] = "f.numero_batiment = ?";
            $params_arrivees[] = $search_numero_bat;
        }
        
        // Récupérer les ARRIVÉES
        $sql_arrivees = "
            SELECT 
                f.numero_facture,
                f.numero_loc,
                l.nom_loc,
                l.prenom_loc,
                b.nom_batiment,
                b.numero_batiment,
                b.numero_appartement,
                f.lit_bebe,
                f.set_linges_bain,
                f.remarques,
                f.date_debut,
                f.date_fin
            FROM facturation f
            LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
            LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
            WHERE " . implode(" AND ", $where_arrivees) . "
            ORDER BY b.nom_batiment, l.nom_loc
        ";
        
        $stmt_arrivees = $pdo->prepare($sql_arrivees);
        $stmt_arrivees->execute($params_arrivees);
        $arrivees = $stmt_arrivees->fetchAll();

        $message = '<div class="alert alert-info">
            Date recherchée : ' . date('d/m/Y', strtotime($search_date)) . '<br>
            ' . count($departs) . ' départ(s) trouvé(s)<br>
            ' . count($arrivees) . ' arrivée(s) trouvée(s)
        </div>';

    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

?>



<div class="main-content">
    <div class="form-row justify-content-center">
        <div class="col-xl-10 col-lg-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Départs - Arrivées</h1>
                <div class="d-flex gap-2">
                    <?php if (!empty($search_date)): ?>
                        <button onclick="window.print()" class="btn btn-outline-primary" title="Imprimer directement les tableaux">
                            <i class="bi bi-printer"></i>
                        </button>
                    <?php endif; ?>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>
            
            <!-- Recherche par date -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="search_date" class="form-label-sm">Date de référence</label>
                                <input type="date" class="form-control form-control-sm" 
                                       id="search_date" name="search_date"
                                       value="<?= htmlspecialchars($search_date) ?>" 
                                       required autofocus>
                            </div>
                            
                            <div class="col-md-5">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if (!empty($search_date)): ?>
                                    <a href="?" class="btn btn-outline-secondary" title="Réinitialiser">
                                        <i class="bi bi-eraser"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($search_date)): ?>
                <!-- Tableau DÉPARTS -->
                <div class="card mb-4" id="tableauDeparts">
                    <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">DÉPARTS - <?= date('d/m/Y', strtotime($search_date)) ?></h5>
                        <button onclick="imprimerTableau('departs')" class="btn btn-light btn-sm no-print" title="Imprimer directement le tableau des arrivées">
                            <i class="bi bi-printer"></i>
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($departs)): ?>
                            <div class="alert alert-info m-3">Aucun départ pour cette date</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-bordered mb-0">
                                    <thead class="table-warning">
                                        <tr>
                                            <th colspan="2" class="text-center">Locataire</th>
                                            <th colspan="2" class="text-center">Bâtiment</th>
                                            <th colspan="2" class="text-center">N° de facture</th>
                                            <th colspan="2" class="text-center">Services sur demande</th>
                                            <th class="text-center">Remarques</th>
                                            <th class="text-center no-print">Factures</th>
                                        </tr>
                                        <tr class="table-light">
                                            <th class="text-center"><small>Nom</small></th>
                                            <th class="text-center"><small>Prénom</small></th>
                                            <th class="text-center"><small>Nom</small></th>
                                            <th class="text-center"><small>N° appt</small></th>
                                            <th class="text-center"><small>N° loc</small></th>
                                            <th class="text-center"><small>N° bât</small></th>
                                            <th class="text-center"><small>Lit bébé</small></th>
                                            <th class="text-center"><small>Set linge</small></th>
                                            <th></th>
                                            <th class="no-print"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($departs as $dep): ?>
                                            <tr>
                                                <td class="text-left"><?= htmlspecialchars($dep['nom_loc'] ?? '-') ?></td>
                                                <td class="text-left"><?= htmlspecialchars($dep['prenom_loc'] ?? '-') ?></td>
                                                <td class="text-left"><?= htmlspecialchars($dep['nom_batiment'] ?? '-') ?></td>
                                                <td class="text-center"><small><?= htmlspecialchars($dep['numero_appartement'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($dep['numero_loc'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($dep['numero_batiment'] ?? '-') ?></small></td>
                                                <td class="text-center"><?= ($dep['lit_bebe'] ?? 0) > 0 ? intval($dep['lit_bebe']) : '0' ?></td>
                                                <td class="text-center"><?= ($dep['set_linges_bain'] ?? 0) > 0 ? intval($dep['set_linges_bain']) : '0' ?></td>
                                                <td><small><?= htmlspecialchars($dep['remarques'] ?? '') ?></small></td>
                                                <td class="text-center no-print">
                                                    <a href="/Immo/pages/facture/intro_facture.php?search_numero_facture=<?= $dep['numero_facture'] ?>" 
                                                       class="btn btn-sm btn-primary" 
                                                       title="Ouvrir la facture">
                                                        📄
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-secondary">
                                        <tr>
                                            <td colspan="8" class="text-end">
                                                <strong>Total : <?= count($departs) ?> départ(s)</strong>
                                                <td class="no-print"></td>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tableau ARRIVÉES -->
                <div class="card" id="tableauArrivees">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">ARRIVÉES - <?= date('d/m/Y', strtotime($search_date)) ?></h5>
                        <button onclick="imprimerTableau('arrivees')" class="btn btn-light btn-sm no-print" title="Imprimer directement le tableau des départs">
                            <i class="bi bi-printer"></i>
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($arrivees)): ?>
                            <div class="alert alert-info m-3">Aucune arrivée pour cette date</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-bordered mb-0">
                                    <thead class="table-warning">
                                        <tr>
                                            <th colspan="2" class="text-center">Locataire</th>
                                            <th colspan="2" class="text-center">Bâtiment</th>
                                            <th colspan="2" class="text-center">N° de facture</th>
                                            <th colspan="2" class="text-center">Services sur demande</th>
                                            <th class="text-center">Remarques</th>
                                            <th class="text-center no-print">Factures</th>
                                        </tr>
                                        <tr class="table-light">
                                            <th class="text-center"><small>Nom</small></th>
                                            <th class="text-center"><small>Prénom</small></th>
                                            <th class="text-center"><small>Nom</small></th>
                                            <th class="text-center"><small>N° appt</small></th>
                                            <th class="text-center"><small>N° loc</small></th>
                                            <th class="text-center"><small>N° bât</small></th>
                                            <th class="text-center"><small>Lit bébé</small></th>
                                            <th class="text-center"><small>Set linge</small></th>
                                            <th></th>
                                            <th class="no-print"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($arrivees as $arr): ?>
                                            <tr>
                                                <td class="text-left"><?= htmlspecialchars($arr['nom_loc'] ?? '-') ?></td>
                                                <td class="text-left"><?= htmlspecialchars($arr['prenom_loc'] ?? '-') ?></td>
                                                <td class="text-left"><?= htmlspecialchars($arr['nom_batiment'] ?? '-') ?></td>
                                                <td class="text-center"><small><?= htmlspecialchars($arr['numero_appartement'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($arr['numero_loc'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($arr['numero_batiment'] ?? '-') ?></small></td>
                                                <td class="text-center"><?= ($arr['lit_bebe'] ?? 0) > 0 ? intval($arr['lit_bebe']) : '0' ?></td>
                                                <td class="text-center"><?= ($arr['set_linges_bain'] ?? 0) > 0 ? intval($arr['set_linges_bain']) : '0' ?></td>
                                                <td><small><?= htmlspecialchars($arr['remarques'] ?? '') ?></small></td>
                                                <td class="text-center no-print">
                                                    <a href="/Immo/pages/facture/intro_facture.php?search_numero_facture=<?= $arr['numero_facture'] ?>" 
                                                       class="btn btn-sm btn-primary" 
                                                       title="Ouvrir la facture">
                                                        📄
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-secondary">
                                        <tr>
                                            <td colspan="8" class="text-end">
                                                <strong>Total : <?= count($arrivees) ?> arrivée(s)</strong>
                                                <td class="no-print"></td>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <h5>Veuillez sélectionner une date de référence</h5>
                    <p class="mb-0">Les départs et arrivées du jour sélectionné s'afficheront automatiquement</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Style compact pour les tableaux */
.table-sm th, 
.table-sm td {
    padding: 0.4rem 0.3rem !important;
    vertical-align: middle;
    font-size: 0.9rem;
}

.table-sm small {
    font-size: 0.8rem;
}

.table-bordered th,
.table-bordered td {
    border: 1px solid #dee2e6;
}

.card-header.bg-danger,
.card-header.bg-success {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.card-header .btn-sm {
    font-size: 0.85rem;
    padding: 0.25rem 0.75rem;
}

/* Style pour le bouton facture avec emoji */
.btn-primary {
    border: 2px solid #0d6efd;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
}

.btn-primary:hover {
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.25);
    transform: translateY(-2px);
    border-color: #0a58ca;
}

.btn-primary:active {
    transform: translateY(0);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
}

/* Styles pour l'impression de la page entière*/
@media print {
    /* Cacher la navbar et autres éléments non nécessaires */
    .navbar,
    nav,
    .btn,
    .card.bg-light,
    .alert,
    h1,
    .no-print {
        display: none !important;
    }
    
    /* Réajuster le contenu principal */
    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
        padding: 0 !important;
    }
    
    /* Style des cartes pour l'impression */
    .card {
        break-inside: avoid;
        page-break-inside: avoid;
        margin-bottom: 2rem;
        box-shadow: none;
        border: 1px solid #000;
    }
    
    .card-header {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        padding: 10px !important;
    }
    
    .card-header h5 {
        display: block !important;
        margin: 0 !important;
    }
    
    .card-body {
        padding: 0 !important;
    }
    
    /* Style des tableaux */
    .table-sm {
        font-size: 9px !important;
    }
    
    .table-sm th, 
    .table-sm td {
        padding: 4px !important;
    }
    
    .table-bordered {
        border: 1px solid #000 !important;
    }
    
    .table-bordered th,
    .table-bordered td {
        border: 1px solid #000 !important;
    }
    
    /* Forcer les couleurs en impression */
    .table-warning {
        background-color: #fff3cd !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .table-light {
        background-color: #f8f9fa !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .table-secondary {
        background-color: #e2e3e5 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    tbody tr:nth-child(even) {
        background-color: #f9f9f9 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

@page {
    margin: 1cm;
    size: A4 landscape;
}
</style>

<script>

// Fonction pour imprimer un tableau spécifique dans une nouvelle fenêtre
function imprimerTableau(type) {
    const date = '<?= !empty($search_date) ? date("d/m/Y", strtotime($search_date)) : "" ?>';
    let titre, couleur, tableauElement;
    
    if (type === 'departs') {
        titre = 'DÉPARTS';
        couleur = '#dc3545';
        tableauElement = document.querySelector('#tableauDeparts .table');
    } else {
        titre = 'ARRIVÉES';
        couleur = '#198754';
        tableauElement = document.querySelector('#tableauArrivees .table');
    }
    
    if (!tableauElement) {
        alert('Aucune donnée à imprimer');
        return;
    }
    
    // Cloner le tableau et supprimer la colonne Action
    const tableauClone = tableauElement.cloneNode(true);
    
    // Supprimer TOUS les éléments avec la classe no-print
    const elementsNoprint = tableauClone.querySelectorAll('.no-print');
    console.log('Éléments à supprimer:', elementsNoprint.length); // Debug
    elementsNoprint.forEach(el => {
        console.log('Suppression de:', el.tagName, el.textContent); // Debug
        el.parentNode.removeChild(el);
    });
    
    // Ajuster le colspan du footer
    const footerCells = tableauClone.querySelectorAll('tfoot td[colspan]');
    footerCells.forEach(cell => {
        const currentColspan = parseInt(cell.getAttribute('colspan'));
        cell.setAttribute('colspan', currentColspan - 1);
        console.log('Colspan ajusté de', currentColspan, 'à', currentColspan - 1); // Debug
    });
    
    const printWindow = window.open('', '_blank');
    
    // Générer le contenu HTML avec des backticks
    const htmlContent = `
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>${titre} - ${date}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, Helvetica, sans-serif;
            padding: 20px;
            background-color: white;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background-color: ${couleur};
            color: white;
            border-radius: 5px;
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header h2 {
            font-size: 18px;
            font-weight: normal;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 auto;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
            font-size: 11px;
        }
        
        thead tr:first-child th {
            background-color: #fff3cd;
            font-weight: bold;
            padding: 8px;
        }
        
        thead tr:nth-child(2) th {
            background-color: #f8f9fa;
            font-size: 9px;
        }
        
        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        tfoot td {
            background-color: #e2e3e5;
            font-weight: bold;
            text-align: right;
            padding: 8px;
        }
        
        small {
            font-size: 9px;
        }
        
        .no-print {
            display: none !important;
        }

        @media print {
            body {
                padding: 10px;
            }
            
            .header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            thead tr:first-child th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            tfoot td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        @page {
            margin: 1cm;
            size: A4 landscape;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>${titre}</h1>
        <h2>${date}</h2>
    </div>
    
    ${tableauElement.outerHTML}
    
    <script>
        window.onload = function() {
            window.print();
        };
    <\/script>
</body>
</html>
    `;
    
    // Écrire le contenu dans la nouvelle fenêtre
    printWindow.document.write(htmlContent);
    printWindow.document.close();
}

// Auto-focus sur le champ date
document.getElementById('search_date')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        this.form.submit();
    }
});
</script>