<?php


require_once '../config/database.php';

// Récupérer les paramètres
$action = $_GET['action'] ?? 'view';
$type = $_GET['type'] ?? 'semaine'; // 'semaine' ou 'logement'
$numero_ts = $_GET['numero_ts'] ?? '';
$localite_nom = $_GET['localite_nom'] ?? '';
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';


// Validation
if (empty($date_debut) || empty($date_fin)) {
    die('Erreur : Dates manquantes');
}

// Récupérer la configuration des taux
$stmt_config = $pdo->query("SELECT * FROM configuration LIMIT 1");
$config = $stmt_config->fetch();
$taux_adulte_loc = $config['taxe_sejour_adulte_loc'] ?? 0;
$taux_enfant_loc = $config['taxe_sejour_enfant_loc'] ?? 0;

// ----- Configuration Titre -----//
// Construire le titre et la requête selon numero_TS
if ($numero_ts === 'all') {
    $titre = "de la région d'Evolène";
    $where_localite = "";
    $params_localite = [];
} else {
    // Utiliser le nom de localité passé en paramètre, sinon récupérer de la BD
    if (!empty($localite_nom)) {
        // Nom spécifique
        $titre = $localite_nom;
    } else {
        // Fallback
        $stmt_loc = $pdo->prepare("
           SELECT 
                GROUP_CONCAT(localite ORDER BY localite SEPARATOR ', ') as noms_localites,
                numero_TS
            FROM localite 
            WHERE numero_TS = ?
            GROUP BY numero_TS
        ");
        $stmt_loc->execute([$numero_ts]);
        $localite = $stmt_loc->fetch();

        if (!$localite) {
            die('Erreur : Numéro TS invalide');
        }

        $titre = $localite['noms_localites'] . " (TS-" . $localite['numero_TS'] . ")";
    }

    $where_localite = "AND loc.numero_TS = ?";
    $params_localite = [$numero_ts];
}


$titre_complet = "Décompte des taxes de séjour et d'hébergement SD " . $titre . 
                    " - Du " . date('d/m/Y', strtotime($date_debut)) . 
                    " au " . date('d/m/Y', strtotime($date_fin));


// ----- CONFIGURATION FACTURE -----//

// Requête pour récupérer les données de facturation
$sql = "
    SELECT 
        f.numero_facture,
        f.date_debut,
        f.date_fin,
        f.nuitee_adulte,
        f.taxe_sejour_adulte,
        f.nuitee_enfant,
        f.nuitee_enfant_non_soumis,
        f.taxe_sejour_enfant,
        f.est_proprietaire,
        f.taxe_hebergement,
        f.numero_loc,
        f.numero_batiment,
        loc.numero_TS,
        loc.localite,
        lt.id_pays,
        lt.id_canton,
        b.nom_batiment,
        b.numero_appartement,
        lt.nom_loc,
        lt.prenom_loc
    FROM facturation f
    INNER JOIN batiment b ON f.numero_batiment = b.numero_batiment
    INNER JOIN localite loc ON b.id_localite = loc.id_localite
    LEFT JOIN locataire lt ON f.numero_loc = lt.numero_loc
    LEFT JOIN pays p ON lt.id_pays = p.code_iso3
    LEFT JOIN canton c ON lt.id_canton = c.id_canton
    WHERE (
        f.date_fin >= ? AND f.date_fin <= ?
    )
    $where_localite
    ORDER BY b.nom_batiment, b.numero_appartement, f.date_fin, lt.nom_loc
";

// APRÈS
$params_query = array_merge(
    [$date_debut, $date_fin],
    $params_localite
);

$stmt = $pdo->prepare($sql);
$stmt->execute($params_query);
$sejours = $stmt->fetchAll();

// Calculs et groupements

$total_adultes_nuitees = 0;
$total_enfants_nuitees = 0;
$total_exoneres_nuitees = 0;
$total_taxe_adultes = 0;
$total_taxe_enfants = 0;
$total_montant_taxe = 0;
$groupes = [];

foreach ($sejours as $sejour) {
    // Initialise les données
    $adultes_nuitees = $sejour['nuitee_adulte'];
    $enfants_nuitees = $sejour['nuitee_enfant'];
    $exoneres_nuitees = $sejour['nuitee_enfant_non_soumis'];

    // Totals nuitées par semaine
    $total_adultes_nuitees += $adultes_nuitees;
    $total_enfants_nuitees += $enfants_nuitees;
    $total_exoneres_nuitees += $exoneres_nuitees;

    // Total taxes 
    $taxe_total = $sejour['taxe_sejour_adulte'] + $sejour['taxe_sejour_enfant'];

    // Total général des taxes de séjour
    $total_taxe_adultes += $sejour['taxe_sejour_adulte'];
    $total_taxe_enfants += $sejour['taxe_sejour_enfant'];
    

    // Total général des th
    $total_th_adultes = 0;
    $total_th_enfants = 0;
    

   
    // Groupement
    if ($type === 'semaine') {
        // Calculer le numéro de semaine par rapport à l'année
        $semaine_num = date('W', strtotime($sejour['date_fin']));
        $annee = date('o', strtotime($sejour['date_fin']));
        $key = $annee . '-' . str_pad($semaine_num, 2, '0', STR_PAD_LEFT);
        $label_semaine = "Semaine " . $semaine_num;
        $label = $label_semaine;
    } else {
        // Calculer le numéro de semaine par rapport à l'année
        $semaine_num = date('W', strtotime($sejour['date_fin']));
        $annee = date('o', strtotime($sejour['date_fin']));
        $key = $annee . '-' . str_pad($semaine_num, 2, '0', STR_PAD_LEFT);
        $label_semaine = "Semaine " . $semaine_num;
        $key = $sejour['nom_batiment'] . '_' . 
          str_pad($sejour['numero_appartement'], 5, '0', STR_PAD_LEFT) . '_' .
          str_pad($sejour['numero_batiment'], 5, '0', STR_PAD_LEFT);
        $label_app = $sejour['nom_batiment'] . ' ' . $sejour['numero_appartement'];
        $label = $label_app;
    }

    if (!isset($groupes[$key])) {
        $groupes[$key] = [
            'label' => $label,
            'label_semaine' => $label_semaine,
            'nom_batiment' => $sejour['nom_batiment'] ?? '',
            'numero_appartement' => $sejour['numero_appartement'] ?? '',
            'sejours' => [],
            'total_nuitees' => 0,
            'total_adultes_nuitees' => 0,
            'total_enfants_nuitees' => 0,
            'total_exoneres_nuitees' => 0,
            'total_montant_taxe' => 0
        ];
    }

    $sejour['adultes_nuitees'] = $adultes_nuitees;
    $sejour['enfants_nuitees'] = $enfants_nuitees;
    $sejour['exoneres_nuitees'] = $exoneres_nuitees;
    $sejour['taxe_total'] = $taxe_total;

    $groupes[$key]['sejours'][] = $sejour;
    $groupes[$key]['total_adultes_nuitees'] += $adultes_nuitees;
    $groupes[$key]['total_enfants_nuitees'] += $enfants_nuitees;
    $groupes[$key]['total_exoneres_nuitees'] += $exoneres_nuitees;
    $groupes[$key]['total_montant_taxe'] += $taxe_total;
}

ksort($groupes);

// Calculer une seule fois 
$total_taxe = $total_taxe_adultes + $total_taxe_enfants;
$total_th = $total_th_adultes + $total_th_enfants;
$total_faveur = $total_taxe + $total_th;

// Si action = 'print', on lance automatiquement l'impression
$autoPrint = ($action === 'print') ? 'window.onload = function() { window.print(); }' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/view_pdf_stylesheet.css">
    <title><?= htmlspecialchars($titre_complet) ?></title>
    
</head>
<body>
    <script><?= $autoPrint ?></script>
    
    <!-- Boutons de contrôle -->
    <div class="controls">
        <button class="btn btn-print" onclick="window.print()"> Imprimer </button>
        <a href="javascript:window.close()" class="btn btn-close"> Fermer </a>
    </div>
    
    <div class="container">
        <!-- En-tête -->
        <div class="header">
            <h1><?= htmlspecialchars($titre_complet) ?></h1>
        </div>
        
        
        <?php if (empty($sejours)): ?>
            <div class="no-data">
                Aucune donnée à afficher pour cette période
            </div>
        <?php else: ?>
            
            <!-- Tableau des séjours du groupe -->
            <table>
                <?php if ($type === 'semaine'): ?> 
                    <thead>
                    
                        <tr>
                            <th></th>
                            <th>Bâtiment</th>
                            <th>Appartement</th>
                            <th>Locataire</th>
                            <th>Pays / Canton</th>
                            <th class="text-center" colspan="3">Nuitées</th>
                            <th class="text-right">Total TS</th>
                        </tr>

                        <tr>
                            <th colspan="5"></th>
                            <th>adultes</th>
                            <th>enfants</th>
                            <th>exonérés</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    
                    <?php foreach ($groupes as $groupe): ?>
                        <tr>
                            <td>
                               <?= htmlspecialchars($groupe['label_semaine']) ?>
                            </td>
                        </tr>
                        <?php foreach ($groupe['sejours'] as $sejour): ?>
                            <tr>
                                <td></td>
                                <td>
                                    <?= htmlspecialchars($sejour['nom_batiment']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sejour['numero_appartement']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sejour['nom_loc'])?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sejour['id_pays']) ?> 
                                    <?php if($sejour['id_pays'] == 'CHE' ):?>
                                        / <?= htmlspecialchars($sejour['id_canton'])?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= $sejour['nuitee_adulte'] ?>
                                </td>
                                <td class="text-center">
                                    <?= $sejour['nuitee_enfant'] ?>
                                </td>
                                <td class="text-center">
                                    <?= $sejour['nuitee_enfant_non_soumis'] ?>
                                </td>
                                <td class="text-right"><strong><?= number_format($sejour['taxe_total'], 2, '.', ' ') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Sous-total du groupe -->
                        <tr class="group-total" style="background-color: #dfe0e1ff;">
                            <td class="text-right" style="font-size: 14px;"><strong>Total</strong></td>
                            <td colspan="4"></td>
                            <td class="text-center"><?= $groupe['total_adultes_nuitees'] ?></td>
                            <td class="text-center"><?= $groupe['total_enfants_nuitees'] ?></td>
                            <td class="text-center"><?= $groupe['total_exoneres_nuitees'] ?></td>
                            <td class="text-right"><strong><?= number_format($groupe['total_montant_taxe'], 2, '.', ' ') ?> CHF</strong></td>
                        </tr>
                        <?php endforeach; ?>                   
                    
                    </tbody>

                <?php elseif ($type === 'logement'): ?>
                    <?php foreach ($groupes as $groupe): ?>
                        <thead>
                            <tr>
                                <th colspan="7" class="text-left" 
                                style="text-align: left !important; background-color: white; border-top: 2px solid black; border-bottom: 2px solid black; color: black; font-weight:bold; font-size: 18px;">
                                Nom du bâtiment : <?= htmlspecialchars($groupe['label']) ?> </th>
                            </tr>

                            <tr>
                                <th></th>
                                <th>Locataire</th>
                                <th>Pays / Canton</th>
                                <th class="text-center" colspan="3">Nuitées</th>
                                <th class="text-right">Total TS</th>
                            </tr>

                            <tr>
                                <th colspan="3"></th>
                                <th>adultes</th>
                                <th>enfants</th>
                                <th>exonérés</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                    
                        <?php 
                        // Grouper les séjours par semaine
                        $sejours_par_semaine = [];
                        foreach ($groupe['sejours'] as $sejour) {
                            $semaine = date('W', strtotime($sejour['date_fin']));
                            $semaine_label = "Semaine " . $semaine;
                            if (!isset($sejours_par_semaine[$semaine_label])) {
                                $sejours_par_semaine[$semaine_label] = [];
                            }
                            $sejours_par_semaine[$semaine_label][] = $sejour;
                        }
                        ?>
                        <?php foreach ($sejours_par_semaine as $semaine_label => $sejours_semaine): ?>
                            <tr style="background-color: #f0f0f0;">
                                <td colspan="7" style="font-weight: bold; padding: 8px; text-align: left;">
                                    <?= htmlspecialchars($semaine_label) ?>
                                </td>
                            </tr>
                        <?php foreach ($sejours_semaine as $sejour): ?>
                            <tr>
                                <td></td>
                                <td>
                                    <?= htmlspecialchars($sejour['nom_loc'])?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sejour['id_pays']) ?> 
                                    <?php if($sejour['id_pays'] == 'CHE' ):?>
                                        / <?= htmlspecialchars($sejour['id_canton'])?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= $sejour['nuitee_adulte'] ?>
                                </td>
                                <td class="text-center">
                                    <?= $sejour['nuitee_enfant'] ?>
                                </td>
                                <td class="text-center">
                                    <?= $sejour['nuitee_enfant_non_soumis'] ?>
                                </td>
                                <td class="text-right"><strong><?= number_format($sejour['taxe_total'], 2, '.', ' ') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php endforeach; ?>

                        <!-- Sous-total du groupe -->
                        <tr class="group-total" style="background-color: #dfe0e1ff;">
                            <td class="text-right" style="font-size: 14px;"><strong>Total</strong></td>
                            <td colspan="2"></td>
                            <td class="text-center"><?= $groupe['total_adultes_nuitees'] ?></td>
                            <td class="text-center"><?= $groupe['total_enfants_nuitees'] ?></td>
                            <td class="text-center"><?= $groupe['total_exoneres_nuitees'] ?></td>
                            <td class="text-right"><strong><?= number_format($groupe['total_montant_taxe'], 2, '.', ' ') ?> CHF</strong></td>
                        </tr>
                    <?php endforeach; ?>                   
                    
                    </tbody>
                <?php endif; ?>
            </table>
    
            
        <!-- Section des totaux -->
        <div style="margin-top: 40px; border-top: 2px solid #000; padding-top: 20px;">
            
            <!-- Total général des nuitées -->
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                <tbody>
                    <tr>
                        <td style="width: 50%; padding: 8px; font-style: italic; font-weight: bold;">
                            Total général des nuitées
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= $total_adultes_nuitees ?>
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= $total_enfants_nuitees ?>
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= $total_exoneres_nuitees ?>
                        </td>
                        
                    </tr>
                </tbody>
            </table>

            <!-- Montant total des taxes de séjour -->
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
                <tbody>
                    <tr>
                        <td style="width: 50%; padding: 8px; font-style: italic; font-weight: bold;">
                            Montant total des taxes de séjour :
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= number_format($total_taxe_adultes, 2, '.', ' ') ?>
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= number_format($total_taxe_enfants, 2, '.', ' ') ?>
                        </td>
                        <td style="width: 8%; padding: 8px; text-align: right; font-style: italic;">
                            Total
                        </td>
                        <td style="width: 8%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= number_format($total_taxe, 2, '.', ' ') ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Montant total des taxes d'hébergement -->
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                <tbody>
                    <tr>
                        <td style="width: 50%; padding: 8px; font-style: italic; font-weight: bold;">
                            Montant total des taxes d'hébergement :
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= number_format($total_th_adultes / 2, 2, '.', ' ') ?>
                        </td>
                        <td style="width: 16%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= number_format($total_th_enfants / 2, 2, '.', ' ') ?>
                        </td>
                        <td style="width: 8%; padding: 8px; text-align: right; font-style: italic;">
                            Total
                        </td>
                        <td style="width: 8%; padding: 8px; text-align: center; border: 1px solid #000;">
                            <?= number_format($total_th, 2, '.', ' ') ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Montant total en votre faveur -->
            <table style="width: 100%; border-collapse: collapse; border-top: 2px solid #000; border-bottom: 2px solid #000;">
                <tbody>
                    <tr>
                        <td style="width: 75%; padding: 15px; font-style: italic; font-weight: bold; font-size: 16px;">
                            Montant total en votre faveur :
                        </td>
                        <td style="width: 25%; padding: 15px; text-align: center; border: 1px solid #000; font-weight: bold; font-size: 16px;">
                            <?= number_format($total_faveur, 2, '.', ' ') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
            
        <div>                              
            <?= include '../includes/footer.php'; ?>
        </div>
    </div>
</body>
</html>






