
<?php

require_once '../config/database.php';

$type = $_GET['type'] ?? 'decompte_loc';
$action = $_GET['action'] ?? 'view';
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';
$numero_proprio = $_GET['numero_proprio'] ?? '';

// Validation des paramètres
if (empty($date_debut) || empty($date_fin)) {
    die('Veuillez spécifier les dates de début et de fin');
}

// récupérer le taux de commission depuis la configuration 
$stmt_config = $pdo->query("SELECT commission FROM configuration LIMIT 1");
$config = $stmt_config->fetch();
$taux_commission = $config['commission'] ?? 0;


// Fonction pour récupérer les données du décompte propriétaire
function getDecompteProprioData($pdo, $date_debut, $date_fin, $numero_proprio) {
    // Récupérer les infos du propriétaire
    $stmt_proprio = $pdo->prepare("
        SELECT numero_proprio, intitule, nom_proprio, prenom_proprio
        FROM proprietaire
        WHERE numero_proprio = ?
    ");
    $stmt_proprio->execute([$numero_proprio]);
    $proprio = $stmt_proprio->fetch();
    
    if (!$proprio) {
        return null;
    }
    
    // Récupérer les locations du propriétaire dans la période
    $stmt_locations = $pdo->prepare("
        SELECT 
            f.date_debut,
            f.date_fin,
            f.numero_loc,
            l.nom_loc,
            b.nom_batiment,
            b.numero_appartement,
            f.prix_location,
            f.linge,
            f.linge_proprio,
            f.nettoyage,
            f.net_proprio,
            f.commission,
            f.taxe_hebergement as th,
            f.forfait_divers,
            f.a_payer_au_proprio,
            f.date_pmt_proprio,
            f.virement_proprio,
            f.solde,
            f.intermediaire,
            f.intermediairetexte,
            f.rabais,
            f.rabaistexte,
            f.nombre_personnes,
            (f.prix_location - COALESCE(f.linge_proprio, 0) - COALESCE(f.nettoyage_proprio, 0) - COALESCE(f.commission, 0) - COALESCE(f.taxe_hebergement, 0) - COALESCE(f.forfait_divers, 0)) as total_net
        FROM facturation f
        LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
        LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
        WHERE f.numero_proprio = ?
        AND (
            (f.date_debut BETWEEN ? AND ?) OR
            (f.date_fin BETWEEN ? AND ?) OR
            (f.date_debut <= ? AND f.date_fin >= ?)
        )
        ORDER BY f.date_debut, b.nom_batiment
    ");
    
    $stmt_locations->execute([
        $numero_proprio,
        $date_debut, $date_fin,
        $date_debut, $date_fin,
        $date_debut, $date_fin
    ]);
    
    $locations = $stmt_locations->fetchAll();
    
    // Calculer le nombre total de personnes
    $total_personnes = 0;
    foreach ($locations as $loc) {
        $total_personnes += $loc['nombre_personnes'] ?? 0;
    }
    
    return [
        'proprio' => $proprio,
        'locations' => $locations,
        'nb_personnes' => $total_personnes,
        'date_debut' => $date_debut,
        'date_fin' => $date_fin
    ];
}

// Fonction pour récupérer toutes les locations (tous propriétaires)
function getDecompteTotalData($pdo, $date_debut, $date_fin) {
    $stmt_locations = $pdo->prepare("
        SELECT 
            f.date_debut,
            f.date_fin,
            f.numero_loc,
            CONCAT(l.nom_loc, ' ', l.prenom_loc) as locataire,
            b.nom_batiment,
            b.numero_appartement,
            f.prix_location,
            f.linge,
            f.linge_proprio,
            f.nettoyage,
            f.net_proprio,
            f.commission,
            f.taxe_hebergement as th,
            f.forfait_divers,
            f.a_payer_au_proprio,
            f.date_pmt_proprio,
            f.virement_proprio,
            f.solde,
            f.intermediaire,
            f.intermediairetexte,
            f.rabais,
            f.rabaistexte,
            f.nombre_personnes,
            p.numero_proprio,
            CONCAT(p.nom_proprio, ' ', p.prenom_proprio) as nom_proprio
        FROM facturation f
        LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
        LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
        LEFT JOIN proprietaire p ON f.numero_proprio = p.numero_proprio
        WHERE (
            (f.date_debut BETWEEN ? AND ?) OR
            (f.date_fin BETWEEN ? AND ?) OR
            (f.date_debut <= ? AND f.date_fin >= ?)
        )
        ORDER BY f.date_debut, b.nom_batiment
    ");
    
    $stmt_locations->execute([
        $date_debut, $date_fin,
        $date_debut, $date_fin,
        $date_debut, $date_fin
    ]);
    
    $locations = $stmt_locations->fetchAll();
    
    // Calculer le nombre total de personnes
    $total_personnes = 0;
    foreach ($locations as $loc) {
        $total_personnes += $loc['nombre_personnes'] ?? 0;
    }
    
    return [
        'locations' => $locations,
        'nb_personnes' => $total_personnes,
        'date_debut' => $date_debut,
        'date_fin' => $date_fin
    ];
}

// Fonction pour récupérer les totaux par propriétaire
function getDecompteProprioGroupData($pdo, $date_debut, $date_fin) {
    $stmt = $pdo->prepare("
        SELECT 
            p.numero_proprio,
            p.nom_proprio, 
            p.prenom_proprio,
            SUM(f.linge_proprio) as total_linge,
            SUM(f.nettoyage) as total_nettoyage,
            SUM(f.a_payer_au_proprio) as location
        FROM facturation f
        LEFT JOIN proprietaire p ON f.numero_proprio = p.numero_proprio
        WHERE (
            (f.date_debut BETWEEN ? AND ?) OR
            (f.date_fin BETWEEN ? AND ?) OR
            (f.date_debut <= ? AND f.date_fin >= ?)
        )
        GROUP BY p.numero_proprio
        ORDER BY p.numero_proprio
    ");
    
    $stmt->execute([
        $date_debut, $date_fin,
        $date_debut, $date_fin,
        $date_debut, $date_fin
    ]);
    
    $proprietaires = $stmt->fetchAll();
    
    return [
        'proprietaires' => $proprietaires,
        'date_debut' => $date_debut,
        'date_fin' => $date_fin
    ];
}

// Récupérer les données selon le type
$data = null;
$title = '';


switch($type) {
    case 'decompte_loc':
        if (empty($numero_proprio)) {
            die('Veuillez spécifier le numéro du propriétaire');
        }
        $data = getDecompteProprioData($pdo, $date_debut, $date_fin, $numero_proprio);
        if (!$data) {
            die('Propriétaire non trouvé');
        }
        $title = 'DÉCOMPTE trimestriel des locations';
        break;
        
    case 'decompte_loc_rabais':
        if (empty($numero_proprio)) {
            die('Veuillez spécifier le numéro du propriétaire');
        }
        $data = getDecompteProprioData($pdo, $date_debut, $date_fin, $numero_proprio);
        if (!$data) {
            die('Propriétaire non trouvé');
        }
        $title = 'DÉCOMPTE des locations';
        break;
        
    case 'decompte_total':
        $data = getDecompteTotalData($pdo, $date_debut, $date_fin);
        $title = 'DÉCOMPTE total des locations';
        break;

    case 'decompte_proprio':
        $data = getDecompteProprioGroupData($pdo, $date_debut, $date_fin);
        $title = 'DÉCOMPTE total par propriétaire';
        break;

    case 'decompte_etat':
        if (empty($numero_proprio)) {
            die('Veuillez spécifier le numéro du propriétaire pour ce type de décompte');
        }
        $data = getDecompteProprioData($pdo, $date_debut, $date_fin, $numero_proprio);
        if (!$data) {
            die('Propriétaire non trouvé');
        }
        $title = 'État des réservations';
        break;
        
    default:
        die('Type de rapport invalide');
}

// Si action = 'print', on lance automatiquement l'impression
$autoPrint = ($action === 'print') ? 'window.onload = function() { window.print(); }' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/view_pdf_decompte_stylesheet.css">
    <title><?= htmlspecialchars($title) ?></title>
</head>
<body>
    <!-- Boutons de contrôle -->
    <div class="controls">
        <button class="btn btn-print" onclick="window.print()">Imprimer</button>
        <a href="javascript:window.close()" class="btn btn-close">Fermer</a>
    </div>
    
    <div class="container">
        <!-- En-tête -->
        <div class="header">
            <div class="header-left">
                <h1><?= htmlspecialchars($title) ?></h1>
                <div class="period">
                    pour la période du <?= date('d.m.Y', strtotime($data['date_debut'])) ?> 
                    au <?= date('d.m.Y', strtotime($data['date_fin'])) ?>
                </div>
            </div>
            <?php if (isset($data['proprio'])): ?>
            <div class="header-right">
                <div class="row">
                    <span class="label">N° du propriétaire :</span>
                    <span class="value"><?= htmlspecialchars($data['proprio']['numero_proprio']) ?></span>
                </div>
                <div class="row">
                    <span class="label">Nom :</span>
                    <span class="value"><?= htmlspecialchars($data['proprio']['nom_proprio']) ?></span>
                </div>
                <div class="row">
                    <span class="label">Prénom :</span>
                    <span class="value"><?= htmlspecialchars($data['proprio']['prenom_proprio']) ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Tableau selon le type -->

        <?php if ($type === 'decompte_loc'): ?>
            <table>
                <thead>
                    <tr>
                        <th rowspan="2">Date<br>début</th>
                        <th rowspan="2">Date<br>fin</th>
                        <th colspan="2">Locataire</th>
                        <th colspan="2">Chalet / Appartement</th>
                        <th rowspan="2">Prix<br>location</th>
                        <th colspan="2">Retenue</th>
                        <th colspan="2">Commission<br>agence</th>
                        <th rowspan="2">TH</th>
                        <th rowspan="2">Divers</th>
                        <th colspan="3">Propriétaire</th>
                        <th rowspan="2">Solde</th>
                    </tr>
                    <tr>
                        <th>N°</th>
                        <th>Nom</th>
                        <th>Nom</th>
                        <th>N°</th>
                        <th>Linge</th>
                        <th>Nettoyage</th>
                        <th>%</th>
                        <th>Total</th>
                        <th>A payer</th>
                        <th>Date pmt</th>
                        <th>Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Total initialisation
                    $total_prix = 0;
                    $total_linge = 0;
                    $total_nettoyage = 0;
                    $total_commission = 0;
                    $total_th = 0;
                    $total_divers = 0;
                    $total_a_payer = 0;
                    $total_montant = 0;
                    $total_solde = 0;
                    $total_linge_proprio = 0;
                    $total_nettoyage_proprio = 0;

                    foreach($data['locations'] as $loc): 
                        $total_prix += $loc['prix_location'];
                        $total_linge += $loc['linge'];
                        $total_nettoyage += $loc['nettoyage'];
                        global $taux_commission;
                        $commission_montant = $loc['commission'];
                        $total_commission += $commission_montant;
                        $total_th += $loc['th'];
                        $total_divers += $loc['forfait_divers'];
                        $total_a_payer += $loc['a_payer_au_proprio'];
                        $total_montant += $loc['virement_proprio'];
                        // Calculer le solde = à payer - montant payé
                        $solde_calcule = $loc['a_payer_au_proprio'] - $loc['virement_proprio'];
                        $total_solde += $solde_calcule;
                        $total_nettoyage_proprio += $loc['net_proprio'];
                        $total_linge_proprio += $loc['linge_proprio'];
                        $total_paiement = $total_nettoyage_proprio + $total_linge_proprio;
                        $total_net = $total_a_payer - $total_paiement;
                    ?>
                    <tr>
                        <td><?= date('d.m.Y', strtotime($loc['date_debut'])) ?></td>
                        <td><?= date('d.m.Y', strtotime($loc['date_fin'])) ?></td>
                        <td><?= htmlspecialchars($loc['numero_loc']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($loc['nom_loc']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($loc['nom_batiment']) ?></td>
                        <td><?= htmlspecialchars($loc['numero_appartement']) ?></td>
                        <td class="text-right"><?= number_format($loc['prix_location'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($loc['linge'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($loc['nettoyage'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($taux_commission, 0, '.', '') ?>%</td>
                        <td class="text-right"><?= number_format($commission_montant, 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($loc['th'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($loc['forfait_divers'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($loc['a_payer_au_proprio'], 2, '.', '') ?></td>
                        <td><?= $loc['date_pmt_proprio'] ? date('d.m.Y', strtotime($loc['date_pmt_proprio'])) : '' ?></td>
                        <td class="text-right"><?= number_format($loc['virement_proprio'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($solde_calcule, 2, '.', '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <!-- Ligne de totaux -->
                    <tr class="total-row">
                        <td colspan="6" class="text-center"><strong>Total</strong></td>
                        <td class="text-right"><strong><?= number_format($total_prix, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_linge, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_nettoyage, 2, '.', '') ?></strong></td>
                        <td></td>
                        <td class="text-right"><strong><?= number_format($total_commission, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_th, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_divers, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_a_payer, 2, '.', '') ?></strong></td>
                        <td></td>
                        <td class="text-right"><strong><?= number_format($total_montant, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_solde, 2, '.', '') ?><strong></td>
                    </tr>
                </tbody>
            </table>

            <!-- Section récapitulatif -->
            
            <div class="summary-section">
                <div class="summary-box">
                    <h3>Décompte des entretiens par propriétaire </h3>
                    <div class="summary-item">
                        <span><strong>Nombre de personnes : </span> <?= htmlspecialchars($data['nb_personnes']) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Paiement total linge =</span>
                        <strong><?= number_format($total_linge_proprio, 2, '.', '') ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Paiement total nettoyage =</span>
                        <strong><?= number_format($total_nettoyage_proprio, 2, '.', '') ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Paiement total =</span>
                        <strong><?= number_format($total_linge_proprio + $total_nettoyage_proprio, 2, '.', '') ?></strong>
                    </div>
                    <div class="summary-total">
                        <span>Total net en votre faveur =</span> 
                        <strong><?= number_format($total_net, 2, '.', '') ?></strong>
                    </div>
                </div>
            </div>
            


        <?php elseif ($type === 'decompte_loc_rabais'): ?>
            <table>
                <thead>
                    <tr>
                        <th rowspan="2">Date<br>début</th>
                        <th rowspan="2">Date<br>fin</th>
                        <th rowspan="2">Locataire</th>
                        <th colspan="2">Chalet / Appartement</th>
                        <th rowspan="2">Prix<br>public</th>
                        <th colspan="2">Intermédiaire</th>
                        <th colspan="2">Rabais</th>
                        <th colspan="2">Location<br>effective</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_prix = 0;
                    $total_intermediaire = 0;
                    $total_rabais = 0;
                    $total_location_effective = 0;
                    
                    foreach($data['locations'] as $loc): 
                        $prix_public = ($loc['prix_location'] + $loc['intermediaire'] + $loc['rabais']);
                        $location_effective = $prix_public - ($loc['intermediaire'] ?? 0) - ($loc['rabais'] ?? 0);
                        
                    ?>
                    <tr>
                        <td><?= date('d.m.Y', strtotime($loc['date_debut'])) ?></td>
                        <td><?= date('d.m.Y', strtotime($loc['date_fin'])) ?></td>
                        <td class="text-center"><?= htmlspecialchars($loc['nom_loc']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($loc['nom_batiment']) ?></td>
                        <td><?= htmlspecialchars($loc['numero_appartement']) ?></td>
                        <td class="text-right"><?= number_format($prix_public, 2, '.', '') ?></td>
                        <td class="text-right" style="width: 60px;"><?= number_format($loc['intermediaire'] ?? 0, 2, '.', '') ?></td>
                        <td class="text-right" style="font-size: 9px; width: 100px;"><?= htmlspecialchars($loc['intermediairetexte'] ?? '') ?></td>
                        <td class="text-right" style="width: 60px;"><?= number_format($loc['rabais'] ?? 0, 2, '.', '') ?></td>
                        <td class="text-right" style="font-size: 9px; width: 100px;"><?= htmlspecialchars($loc['rabaistexte'] ?? '') ?></td>
                        <td class="text-right"><?= number_format($location_effective, 2, '.', '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        
        
        <?php elseif ($type === 'decompte_total'): ?>
            <table>
                <thead>
                    <tr>
                        <th></th>
                        <th>Prix<br>location</th>
                        <th>Linge</th>
                        <th>Nettoyage</th>
                        <th>Commission</th>
                        <th>TH</th>
                        <th>Divers</th>
                        <th colspan="3">Propriétaire</th>
                        <th>Solde</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>à payer</th>
                        <th>Date pmt</th>
                        <th>Virement</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php 
                    $total_prix = 0;
                    $total_linge = 0;
                    $total_nettoyage = 0;
                    $total_commission = 0;
                    $total_th = 0;
                    $total_divers = 0;
                    $total_a_payer = 0;
                    $total_montant = 0;
                    $total_solde = 0;
                    $total_net_proprio = 0;
                    $total_linge_proprio = 0;

                    foreach($data['locations'] as $loc): 
                        $total_prix += $loc['prix_location'];
                        $total_linge += $loc['linge'];
                        $total_nettoyage += $loc['nettoyage'];
                        global $taux_commission;
                        $commission_montant = $loc['commission'];
                        $total_commission += $commission_montant;
                        $total_th += $loc['th'];
                        $total_divers += $loc['forfait_divers'];
                        $total_a_payer += $loc['a_payer_au_proprio'];
                        $total_montant += $loc['virement_proprio'];
                        
                        $solde_calcule = $loc['a_payer_au_proprio'] - $loc['virement_proprio'];
                        $total_solde += $solde_calcule;
                        // Calcule entretiens
                        $total_net_proprio += $loc['net_proprio'];
                        $total_linge_proprio += $loc['linge_proprio'];
                        $total_entretien = $total_net_proprio + $total_linge_proprio;
                        
                    ?>
                    <?php endforeach; ?>
                    
                    <tr class="total-row">
                        <td colspan="1" class="text-center"><strong>Total</strong></td>
                        <td class="text-right"><strong><?= number_format($total_prix, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_linge, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_nettoyage, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_commission, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_th, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_divers, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_a_payer, 2, '.', '') ?></strong></td>
                        <td></td>
                        <td class="text-right"><strong><?= number_format($total_montant, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($total_solde, 2, '.', '') ?><strong></td>
                    </tr>
                </tbody>
            </table>

            <div class="summary-section">
                <div class="summary-box">
                    <h3>Décompte des entretiens par propriétaire </h3>
                    <div class="summary-item">
                        <span><strong>Nombre de personnes : </span> <?= htmlspecialchars($data['nb_personnes']) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Paiement total linge =</span>
                        <strong><?= number_format($total_linge_proprio, 2, '.', '') ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Paiement total nettoyage =</span>
                        <strong><?= number_format($total_net_proprio, 2, '.', '') ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Paiement total =</span>
                        <strong><?= number_format($total_entretien, 2, '.', '') ?></strong>
                    </div>
                </div>
            </div>

        <?php elseif ($type === 'decompte_proprio'): ?>
            <!-- Décompte total par propriétaire (résumé groupé) -->
            <table>
                <thead>
                    <tr>
                        <th colspan="3">Propriétaire</th>
                        <th colspan="4">Montant</th>
                        
                    </tr>

                    <tr>
                        <th>N°</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Linge</th>
                        <th>Nettoyage</th>
                        <th>Location</th>
                        <th>Total</th>
                    </tr>

                </thead>
                <tbody>
                    <?php 
                    
                    $grand_total_linge = 0;
                    $grand_total_nettoyage = 0;
                    $grand_total_a_payer = 0;
                    $grand_total_final = 0;
                    
                    foreach($data['proprietaires'] as $proprio):
                        $grand_total_linge += $proprio['total_linge'];
                        $grand_total_nettoyage += $proprio['total_nettoyage'];
                        $grand_total_a_payer += $proprio['location'];
                        $grand_total_final = $grand_total_linge + $grand_total_nettoyage + $grand_total_a_payer;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($proprio['numero_proprio']) ?></td>
                        <td class="text-left"><?= htmlspecialchars($proprio['nom_proprio']) ?></td>
                        <td class="text-left"><?= htmlspecialchars($proprio['prenom_proprio']) ?></td>
                        <td class="text-right"><?= number_format($proprio['total_linge'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($proprio['total_nettoyage'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($proprio['location'], 2, '.', '') ?></td>
                        <td class="text-right"><?= number_format($proprio['total_linge'] + $proprio['total_nettoyage'] + $proprio['location'], 2, '.', '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr class="total-row">
                        <td colspan="3" class="text-center"><strong>Total</strong></td>
                        <td class="text-right"><strong><?= number_format($grand_total_linge, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($grand_total_nettoyage, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($grand_total_a_payer, 2, '.', '') ?></strong></td>
                        <td class="text-right"><strong><?= number_format($grand_total_final, 2, '.', '') ?></strong></td>
                    </tr>
                </tbody>
            </table>
            

        <?php elseif ($type === 'decompte_etat'): ?>
            <!-- État des réservations -->
            <table>
                <thead>
                    <tr>
                        <th>Date début</th>
                        <th>Date fin</th>
                        <th>Locataire</th>
                        <th>Nom bâtiment / Appartement</th>
                        <th>Nbr de personnes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data['locations'] as $loc): ?>
                    <tr>
                        <td><?= date('d.m.Y', strtotime($loc['date_debut'])) ?></td>
                        <td><?= date('d.m.Y', strtotime($loc['date_fin'])) ?></td>
                        <td class="text-center" style="width:250px"><?= htmlspecialchars($loc['nom_loc']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($loc['nom_batiment']) ?> / <?= htmlspecialchars($loc['numero_appartement']) ?></td>
                        <td class="text-right" style="width:20px"><?= number_format($loc['nombre_personnes'], 2, '.', '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- Pied de page -->
        <?= include '../includes/footer.php'; ?>
        <div class="footer">
            Les Haudères, le <?= date('d.m.Y') ?>
        </div>
    </div>
    
    <script>
        <?= $autoPrint ?>
        
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            if (e.key === 'Escape') {
                window.close();
            }
        });
    </script>
</body>
</html>