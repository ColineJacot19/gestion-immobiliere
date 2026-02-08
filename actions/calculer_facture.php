<?php
session_start(); // Démarrer la session

require_once '../config/database.php';

// Récupérer la configuration
$stmt_config = $pdo->query("SELECT * FROM configuration LIMIT 1");
$configuration = $stmt_config->fetch();

// ============ RÉCUPÉRER TOUTES LES DONNÉES POST ============
$data = $_POST;

// ============ VÉRIFIER LES LOCATAIRES EXCEPTIONNELS ============
$numero_loc = $data['numero_loc'] ?? '';
$is_locataire_exceptionnel = ($numero_loc == '20000' || $numero_loc == '30000');


// ============ CALCULS ============

//  TAXES DE SÉJOUR
$nuitee_adulte = floatval($data['nuitee_adulte'] ?? 0);
$nuitee_enfant = floatval($data['nuitee_enfant'] ?? 0);
$nuitee_enfant_non_soumis = floatval($data['nuitee_enfant_non_soumis'] ?? 0);

$taxe_adulte = !empty($data['taxe_sejour_adulte']) ? 
    floatval($data['taxe_sejour_adulte']) : 
    floatval($configuration['taxe_sejour_adulte_loc'] ?? 0);

$taxe_enfant = !empty($data['taxe_sejour_enfant']) ? 
    floatval($data['taxe_sejour_enfant']) : 
    floatval($configuration['taxe_sejour_enfant_loc'] ?? 0);


$taxe_nuitee_adulte = $nuitee_adulte * $taxe_adulte;
if ($nuitee_enfant_non_soumis >= $nuitee_enfant) {
    $taxe_nuitee_enfant = 0.00;
} else {
    $taxe_nuitee_enfant = ($nuitee_enfant - $nuitee_enfant_non_soumis) * $taxe_enfant;
}

// Mettre à jour les taux dans les données
$data['taxe_sejour_adulte'] = number_format($taxe_nuitee_adulte, 2, '.', '');
$data['taxe_sejour_enfant'] = number_format($taxe_nuitee_enfant, 2, '.', '');

$total_taxe_sejour = $taxe_nuitee_adulte + $taxe_nuitee_enfant;

//  EXTRAS
$prix_lit_bebe = floatval($configuration['lit_bebe'] ?? 0);
$prix_set_linges = floatval($configuration['set_linges_bain'] ?? 0);
$prix_literie = floatval($configuration['literie_rechange'] ?? 0);
$prix_taxe_animal = floatval($configuration['taxe_animal_domestique'] ?? 0);

$qte_lit_bebe = floatval($data['lit_bebe'] ?? 0);
$qte_set_linges = floatval($data['set_linges_bain'] ?? 0);
$qte_literie = floatval($data['literie_rechange'] ?? 0);
$qte_taxe_animal = floatval($data['taxe_animal_domestique'] ?? 0);

$data['lb_total'] = number_format($qte_lit_bebe * $prix_lit_bebe, 2, '.', '');
$data['slb_total'] = number_format($qte_set_linges * $prix_set_linges, 2, '.', '');
$data['ldr_total'] = number_format($qte_literie * $prix_literie, 2, '.', '');
$data['tad_total'] = number_format($qte_taxe_animal * $prix_taxe_animal, 2, '.', '');

$total_extras = floatval($data['lb_total']) + floatval($data['slb_total']) + 
                floatval($data['ldr_total']) + floatval($data['tad_total']);

// PRIX TOTAL
$prix_location = floatval($data['prix_location'] ?? 0);
$assurance = floatval($data['assurance_annulation'] ?? 0);
$intermediaire = floatval($data['intermediaire'] ?? 0);
$rabais = floatval($data['rabais'] ?? 0);
$forfait_divers = floatval($data['forfait_divers'] ?? 0);

$prix_total = $prix_location + $total_taxe_sejour;

$data['prix_total'] = number_format($prix_total, 2, '.', '');

// ASSURANCE ANNULATION

$assurance = floatval($configuration['taxe_assurance']);


//  COMMISSION
$taux_commission = floatval($configuration['commission'] ?? 0);
$commission = floatval($data['commission'] ?? 0);
$linge = floatval($data['linge'] ?? 0);
$nettoyage = floatval($data['nettoyage'] ?? 0);

$commission = (($prix_location - $linge - $nettoyage) * $taux_commission) / 100;
$data['commission'] = number_format($commission, 2, '.', '');

// TAXE HEBERGEMENT

$th = floatval($configuration['taxe_hebergement']);

// SOLDE TT CPTE
$solde = floatval($data['solde'] ?? 0);
$arrhes = floatval($data['arrhes'] ?? 0);
$solde_TTce = $prix_total - $arrhes - $solde;

$data['solde_TTce'] = number_format($solde_TTce, 2, '.', '');

//  MONTANT PROPRIÉTAIRE
$linge = floatval($data['linge'] ?? 0);
$nettoyage = floatval($data['nettoyage'] ?? 0);
$taxe_hebergement = floatval($data['taxe_hebergement'] ?? 0);
$divers = floatval($data['divers'] ?? 0);

$montant_proprio = $prix_location - $commission - $linge - $nettoyage - 
                   $taxe_hebergement - $divers;

$data['a_payer_au_proprio'] = number_format($montant_proprio, 2, '.', '');

// ============ APPLIQUER TARIF ZÉRO POUR LOCATAIRES EXCEPTIONNELS ============
if ($is_locataire_exceptionnel) {
    // Mettre tous les montants calculés à zéro
    $data['taxe_sejour_adulte'] = '0.00';
    $data['taxe_sejour_enfant'] = '0.00';
    $data['lb_total'] = '0.00';
    $data['slb_total'] = '0.00';
    $data['ldr_total'] = '0.00';
    $data['tad_total'] = '0.00';
    $data['prix_total'] = '0.00';
    $data['commission'] = '0.00';
    $data['taxe_hebergement'] = '0.00';
    $data['solde_TTce'] = '0.00';
    $data['a_payer_au_proprio'] = '0.00';
}

// ============ STOCKER DANS LA SESSION ============
$_SESSION['facture_calculee'] = $data;
$_SESSION['calcul_info'] = [
    'total_taxe_sejour' => number_format($total_taxe_sejour, 2, '.', ''),
    'total_extras' => number_format($total_extras, 2, '.', ''),
    'prix_total' => $data['prix_total'],
    'commission' => $data['commission'],
    'montant_proprio' => $data['a_payer_au_proprio'],
    'solde_TTce' => $data['solde_TTce']
];

// ============ REDIRECTION ============
// Construire l'URL de redirection avec les paramètres nécessaires
$redirect = "../pages/facture/intro_facture.php?calculated=1";

// Ajouter les paramètres pour recharger les données
if (!empty($data['numero_facture'])) {
    $redirect .= "&search_numero_facture=" . urlencode($data['numero_facture']);
}
if (!empty($data['numero_loc'])) {
    $redirect .= "&search_numero_loc=" . urlencode($data['numero_loc']);
}
if (!empty($data['numero_batiment'])) {
    $redirect .= "&search_numero_bat=" . urlencode($data['numero_batiment']);
}

header("Location: $redirect");

exit;
