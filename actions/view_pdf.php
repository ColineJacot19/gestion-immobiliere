<?php


require_once '../config/database.php';

$type = $_GET['type'] ?? 'locataire';
$action = $_GET['action'] ?? 'view';
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';

// Fonction pour récupérer les données selon le type
function getData($pdo, $type, $date_debut = '', $date_fin = '') {
    switch($type) {
        case 'locataire':
            $stmt = $pdo->query("
                SELECT l.*, p.nom_pays 
                FROM locataire l 
                LEFT JOIN pays p ON l.id_pays = p.code_iso3 
                ORDER BY l.nom_loc
            ");
            return [
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'title' => 'Liste des Locataires',
                'columns' => ['N°', 'Titre', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Pays']
            ];
            
        case 'batiment':
            $stmt = $pdo->query("
                SELECT b.numero_batiment,
                       b.numero_appartement,
                       b.nom_batiment,
                       l.localite,
                       b.superficie_m2,
                       b.nombre_pieces,
                       b.nombre_chambres,
                       b.nombre_locataires,
                       CONCAT(p.nom_proprio, ' ', p.prenom_proprio) as proprietaire,
                       s.libelle_situation
                FROM batiment b
                LEFT JOIN proprietaire p ON b.numero_proprio = p.numero_proprio
                LEFT JOIN situation s ON b.id_situation = s.id_situation
                LEFT JOIN localite l ON b.id_localite = l.id_localite
                ORDER BY b.nom_batiment
            ");
            return [
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'title' => 'Liste des Bâtiments',
                'columns' => ['N°', 'N° Appt', 'Nom Bâtiment', 'Localité', 'Superficie', 'Pièces', 'Chambres', 'Max Loc.', 'Propriétaire', 'Situation']
            ];
            
        case 'proprietaire':
            $stmt = $pdo->query("
                SELECT p.numero_proprio,
                       p.intitule,
                       p.nom_proprio, 
                       p.prenom_proprio,
                       p.email,
                       p.numero_telephone,
                       pays.nom_pays,
                       COUNT(b.numero_batiment) as nb_batiments
                FROM proprietaire p
                LEFT JOIN pays ON p.id_pays = pays.code_iso3
                LEFT JOIN batiment b ON p.numero_proprio = b.numero_proprio
                GROUP BY p.numero_proprio
                ORDER BY p.nom_proprio
            ");
            return [
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'title' => 'Liste des Propriétaires',
                'columns' => ['N°', 'Titre', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Pays', 'Nb Bâtiments']
            ];
        
        case 'facturation':
             $sql = "
                SELECT f.date_debut,
                       f.date_fin,
                       b.nom_batiment, 
                       b.numero_appartement,
                       l.nom_loc,
                       f.prix_total,
                       f.date_arrhes,
                       f.arrhes,
                       f.date_solde,
                       f.solde,
                       f.date_solde_TTce,
                       f.solde_TTce
                FROM facturation f
                LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
                LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
                LEFT JOIN proprietaire p ON f.numero_proprio = p.numero_proprio
            ";
            
            $params = [];
            $title = 'Récapitulatif factures';
            
            if (!empty($date_debut) && !empty($date_fin)) {
                $sql .= " WHERE f.date_debut >= ? AND f.date_debut <= ?";
                $params = [$date_debut, $date_fin];
                $title .= ' - Du ' . date('d/m/Y', strtotime($date_debut)) . ' au ' . date('d/m/Y', strtotime($date_fin));
            }
            
            $sql .= " ORDER BY f.date_debut ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            return [
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'title' => $title,
                'columns' => ['Arrivée', 'Départ', 'Bâtiment', 'N° Appt', 'Locataire', 'Prix total',
                             'Date arrhes', 'Arrhes', 'Date solde', 'Solde', 'Dte STC', 'Solde TC']
            ];
    }
}

$result = getData($pdo, $type, $date_debut, $date_fin);
if (!$result) {
    die('Type invalide');
}

$data = $result['data'];
$title = $result['title'];
$columns = $result['columns'];

// Si action = 'print', on lance automatiquement l'impression
$autoPrint = ($action === 'print') ? 'window.onload = function() { window.print(); }' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/view_pdf_stylesheet.css">
    <title><?= htmlspecialchars($title) ?></title>
</head>
<body>
    <!-- Boutons de contrôle -->
    <div class="controls">
        <button class="btn btn-print" onclick="window.print()"> Imprimer</button>
        <a href="javascript:window.close()" class="btn btn-close"> Fermer</a>
    </div>
    
    <div class="container">
        <!-- En-tête -->
        <div class="header">
            <h1><?= htmlspecialchars($title) ?></h1>
            <div class="meta">
                <p>Généré le <?= date('d/m/Y à H:i:s') ?></p>
            </div>
        </div>
        
        <?php if (empty($data)): ?>
            <div class="no-data">
                Aucune donnée à afficher
            </div>
        <?php else: ?>
            <!-- Tableau de données -->
            <table>
                <thead>
                    <tr>
                        <?php foreach($columns as $col): ?>
                            <th><?= htmlspecialchars($col) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($type === 'locataire'): ?>
                        <?php foreach($data as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['numero_loc'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['intitule'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nom_loc'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['prenom_loc'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['numero_telephone'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nom_pays'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        
                    <?php elseif ($type === 'batiment'): ?>
                        <?php foreach($data as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['numero_batiment'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['numero_appartement'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nom_batiment'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['localite'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['superficie_m2'] ?? '') ?> m²</td>
                                <td><?= htmlspecialchars($row['nombre_pieces'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nombre_chambres'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nombre_locataires'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['proprietaire'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['libelle_situation'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        
                    <?php elseif ($type === 'proprietaire'): ?>
                        <?php foreach($data as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['numero_proprio'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['intitule'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nom_proprio'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['prenom_proprio'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['numero_telephone'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nom_pays'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nb_batiments'] ?? '0') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    
                    <?php elseif ($type === 'facturation'): ?>
                        <?php 
                        $total_prix = 0;
                        $total_arrhes = 0;
                        $total_solde = 0;
                        $total_solde_ttc = 0;
                        ?>
                        <?php foreach($data as $row): ?>
                            <?php
                            $total_prix += $row['prix_total'] ?? 0;
                            $total_arrhes += $row['arrhes'] ?? 0;
                            $total_solde += $row['solde'] ?? 0;
                            $total_solde_ttc += $row['solde_TTce'] ?? 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['date_debut'] ? date ('d/m/Y', strtotime($row['date_debut'])) : '') ?></td>
                                <td><?= htmlspecialchars($row['date_fin'] ? date ('d/m/Y', strtotime($row['date_fin'])) : '') ?></td>
                                <td class="text-left"><?= htmlspecialchars($row['nom_batiment'] ?? '') ?></td>
                                <td class="text-left"><?= htmlspecialchars($row['numero_appartement'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['nom_loc'] ?? '') ?></td>
                                <td class="text-right"><?= number_format($row['prix_total'] ?? 0, 2, '.', '\'') ?></td>
                                <td><?= htmlspecialchars($row['date_arrhes'] ? date('d/m/Y', strtotime($row['date_arrhes'])) : '') ?></td>
                                <td class="text-right"><?= number_format($row['arrhes'] ?? 0, 2, '.', '\'') ?></td>
                                <td><?= htmlspecialchars($row['date_solde'] ? date('d/m/Y', strtotime($row['date_solde'])) : '') ?></td>
                                <td class="text-right"><?= number_format($row['solde'] ?? 0, 2, '.', '\'') ?></td>
                                <td><?= htmlspecialchars($row['date_solde_TTce'] ? date('d/m/Y', strtotime($row['date_solde_TTce'])) : '') ?></td>
                                <td class="text-right"><?= number_format($row['solde_TTce'] ?? 0, 2, '.', '\'') ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Ligne de totaux -->
                        <tr class="total-row">
                            <td colspan="5" class="text-right"><strong>TOTAUX:</strong></td>
                            <td class="text-right"><strong><?= number_format($total_prix, 2, '.', '\'') ?></strong></td>
                            <td></td>
                            <td class="text-right"><strong><?= number_format($total_arrhes, 2, '.', '\'') ?></strong></td>
                            <td></td>
                            <td class="text-right"><strong><?= number_format($total_solde, 2, '.', '\'') ?></strong></td>
                            <td></td>
                            <td class="text-right"><strong><?= number_format($total_solde_ttc, 2, '.', '\'') ?></strong></td>
                        </tr>
                    

                    
                         
                    <?php endif; ?>            
                </tbody>  
            </table>   
                                 
            <!-- Pied de page -->
            <?= include '../includes/footer.php'; ?>
        <?php endif; ?>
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