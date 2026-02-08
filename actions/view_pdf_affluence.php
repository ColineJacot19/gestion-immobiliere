
<?php

require_once '../config/database.php';

$action = $_GET['action'] ?? 'view';
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';

// Validation des paramètres
if (empty($date_debut) || empty($date_fin)) {
    die('Veuillez spécifier les dates de début et de fin');
}

// Fonction pour récupérer les données groupées par locataire
function getAffluenceData($pdo, $date_debut, $date_fin) {
    $sql = "
        SELECT 
            l.numero_loc,
            l.nom_loc,
            l.prenom_loc,
            l.adresse_loc1,
            l.npa_loc,
            l.localite_loc,
            b.numero_batiment,
            b.nom_batiment,
            b.numero_appartement,
            f.date_debut,
            f.date_fin,
            f.prix_location
        FROM facturation f
        LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
        LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
        WHERE (
            f.date_debut >= ? AND f.date_debut <= ?
        )
        ORDER BY l.nom_loc, l.prenom_loc, f.date_debut
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date_debut, $date_fin],);
    
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Grouper par locataire
    $grouped = [];
    foreach ($locations as $loc) {
        $key = $loc['numero_loc'];
        if (!isset($grouped[$key])) {
            $grouped[$key] = [
                'locataire' => [
                    'numero_loc' => $loc['numero_loc'],
                    'nom_loc' => $loc['nom_loc'],
                    'prenom_loc' => $loc['prenom_loc'],
                    'adresse_loc1' => $loc['adresse_loc1'],
                    'npa_loc' => $loc['npa_loc'],
                    'localite_loc' => $loc['localite_loc']
                ],
                'locations' => []
            ];
        }
        $grouped[$key]['locations'][] = $loc;
    }

    return [
        'grouped' => $grouped,
        'date_debut' => $date_debut,
        'date_fin' => $date_fin
    ];
}

$data = getAffluenceData($pdo, $date_debut, $date_fin);

// Configuration de l'impression automatique
$autoPrint = '';
if ($action === 'print') {
    $autoPrint = 'window.onload = function() { window.print(); };';
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/Immo/assets/view_pdf_decompte_stylesheet.css">
    <title>Affluence</title>
    
</head>
<body>
    <!-- Boutons de contrôle -->
    <div class="controls">
        <button class="btn btn-print" onclick="window.print()">Imprimer</button>
        <a href="javascript:window.close()" class="btn btn-close">Fermer</a>
    </div>
    
    <div class="container">
        <!-- En-tête -->
        <div class="header-left">
            <h1>Affluence</h1>
            <div class="period">
                pour la période du <?= date('d.m.Y', strtotime($data['date_debut'])) ?> 
                au <?= date('d.m.Y', strtotime($data['date_fin'])) ?>
            </div>
        </div>
<!-- Tableau -->
        <table>
            <thead>
                <tr>
                    <th colspan="3" class="group-header">Locataire</th>
                    <th colspan="3" class="group-header">Adresse</th>
                    <th colspan="3" class="group-header">Logement</th>
                    <th colspan="2" class="group-header">Date du séjour</th>
                    <th class="group-header">Prix</th>
                </tr>
                
            </thead>
            <tbody>
                <?php 
                $total_general = 0;
                foreach($data['grouped'] as $group): 
                    $locataire = $group['locataire'];
                    $locations = $group['locations'];
                    $total_locataire = 0;
                    

                    // Première ligne avec les infos du locataire
                    $first = true;
                    foreach ($locations as $loc):
                        $total_locataire += $loc['prix_location'];
                ?>
                <tr>
                    <?php if ($first): ?>
                        <td rowspan="<?= count($locations) ?>" class="text-left"><?= htmlspecialchars($locataire['nom_loc']) ?></td>
                        <td rowspan="<?= count($locations) ?>" class="text-left"><?= htmlspecialchars($locataire['prenom_loc']) ?></td>
                        <td rowspan="<?= count($locations) ?>"><?= htmlspecialchars($locataire['numero_loc']) ?></td>
                        <td rowspan="<?= count($locations) ?>" class="text-left"><?= htmlspecialchars($locataire['adresse_loc1']) ?></td>
                        <td rowspan="<?= count($locations) ?>"><?= htmlspecialchars($locataire['npa_loc']) ?></td>
                        <td rowspan="<?= count($locations) ?>" class="text-left"><?= htmlspecialchars($locataire['localite_loc']) ?></td>
                        <?php $first = false; ?>
                    <?php endif; ?>
                    <td><?= htmlspecialchars($loc['numero_batiment']) ?></td>
                    <td class="text-left"><?= htmlspecialchars($loc['nom_batiment']) ?></td>
                    <td class="text-left"><?= htmlspecialchars($loc['numero_appartement']) ?></td>
                    <td><?= date('d.m.Y', strtotime($loc['date_debut'])) ?></td>
                    <td><?= date('d.m.Y', strtotime($loc['date_fin'])) ?></td>
                    <td class="text-right"><?= number_format($loc['prix_location'], 2, ',', ' ') ?></td>
                </tr>
                    <?php endforeach; ?>
                
                <!-- Ligne de sous-total -->
                <tr class="subtotal-row">
                    <td colspan="10" class="text-left"><strong>Somme</strong></td>
                    <td class="text-right"><strong><?= number_format($total_locataire, 2, ',', ' ') ?></strong></td>
                </tr>
                <?php 
                    $total_general += $total_locataire;
                endforeach; 
                ?>
                
                
                <tr class="total-row">
                    <td colspan="10" class="text-center"><strong>Total général</strong></td>
                    <td class="text-right"><strong><?= number_format($total_general, 2, '.', '') ?></strong></td>
                </tr>
            </tbody>
        </table>

        <!-- Pied de page -->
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






