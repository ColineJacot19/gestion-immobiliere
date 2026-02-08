<?php
session_start();

$page_title = "Gestion de la Facturation";
$css_path = "../../assets/stylesheet.css";
$current_page = 'facturation';
include '../../includes/nav.php';
require_once '../../config/database.php';

// Récupérer les locataires et bâtiment
$locataires = $pdo->query("SELECT numero_loc, nom_loc, prenom_loc FROM locataire ORDER BY numero_loc")->fetchAll();
$batiments = $pdo->query("SELECT * FROM batiment ORDER BY numero_batiment")->fetchAll();


// Variables pour les données
$facturation = null;
$locataire = null;
$batiment = null;
$proprietaire = null;
$search_numero_facture = $_GET['search_numero_facture'] ?? '';
$search_numero_loc = $_GET['search_numero_loc'] ?? '';
$search_numero_bat = $_GET['search_numero_bat'] ?? '';
$message = '';


// Recherche FACTURE
if (!empty($search_numero_facture)) {
    $stmt = $pdo->prepare("
        SELECT f.*,
               l.nom_loc, l.prenom_loc, l.intitule as intitule_loc,
               b.nom_batiment, b.numero_appartement,
               loc.localite,
               s.libelle_situation,
               p.nom_proprio, p.prenom_proprio, p.intitule as intitule_proprio
        FROM facturation f
        LEFT JOIN locataire l ON f.numero_loc = l.numero_loc
        LEFT JOIN batiment b ON f.numero_batiment = b.numero_batiment
        LEFT JOIN localite loc ON b.id_localite = loc.id_localite
        LEFT JOIN situation s ON b.id_situation = s.id_situation
        LEFT JOIN proprietaire p ON f.numero_proprio = p.numero_proprio
        WHERE f.numero_facture = ?
    ");
    $stmt->execute([$search_numero_facture]);
    $facturation = $stmt->fetch();
    
    if (!$facturation) {
        $message .= '<div class="alert alert-warning"> Facture numéro ' . htmlspecialchars($search_numero_facture) . ' non trouvée</div>';
    } else {
        $message .= '<div class="alert alert-success"> Facture #' . htmlspecialchars($facturation['numero_facture']) . ' chargée</div>';
        // Pré-remplir les infos liées
        $locataire = $facturation;
        $batiment = $facturation;
        $proprietaire = $facturation;
    }
}
// RÉCUPÉRER LES VALEURS CALCULÉES DEPUIS LA SESSION
$valeurs_calculees = [];
$calcul_info = [];

if (isset($_GET['calculated']) && $_GET['calculated'] == '1' && isset($_SESSION['facture_calculee'])) {
    $valeurs_calculees = $_SESSION['facture_calculee'];
    $calcul_info = $_SESSION['calcul_info'] ?? [];
}

// Recherche LOCATAIRE 
if (!empty($search_numero_loc) && !$facturation) {
    $stmt = $pdo->prepare("SELECT * FROM locataire WHERE numero_loc = ?");
    $stmt->execute([$search_numero_loc]);
    $locataire = $stmt->fetch();
    
    if (!$locataire) {
        $message .= '<div class="alert alert-warning"> Locataire numéro ' . htmlspecialchars($search_numero_loc) . ' non trouvé</div>';
    } else {
        $message .= '<div class="alert alert-success"> Locataire trouvé : ' . htmlspecialchars($locataire['nom_loc']) . ' ' . htmlspecialchars($locataire['prenom_loc']) . '</div>';
    }
}

// Recherche BÂTIMENT
if (!empty($search_numero_bat) && !$facturation) {
    $stmt = $pdo->prepare("
        SELECT b.*,
               loc.localite,
               s.libelle_situation,
               p.nom_proprio, p.prenom_proprio, p.intitule as intitule_proprio
        FROM batiment b
        LEFT JOIN localite loc ON b.id_localite = loc.id_localite
        LEFT JOIN situation s ON b.id_situation = s.id_situation
        LEFT JOIN proprietaire p ON b.numero_proprio = p.numero_proprio
        WHERE b.numero_batiment = ?
    ");
    $stmt->execute([$search_numero_bat]);
    $batiment = $stmt->fetch();
    
    if (!$batiment) {
        $message .= '<div class="alert alert-warning"> Bâtiment numéro ' . htmlspecialchars($search_numero_bat) . ' non trouvé</div>';
    } else {
        $message .= '<div class="alert alert-success"> Bâtiment trouvé : ' . htmlspecialchars($batiment['nom_batiment']) . ' (' . htmlspecialchars($batiment['id_localite']) . ')</div>';
        // Pré-remplir le propriétaire
        $proprietaire = $batiment;
    }
}


// Messages de succès/erreur depuis les actions (sauvegarde/suppression)
if (isset($_GET['success'])) {
    $message .= '<div class="alert alert-success"> ' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    $message .= '<div class="alert alert-danger"> ' . htmlspecialchars($_GET['error']) . '</div>';
}

// Fonction pour formater les nombres avec 2 décimales pour l'affichage
function format_display($value, $decimals = 2) {
    if ($value === null || $value === '') {
        return '';
    }
    return number_format((float)$value, $decimals, '.', '');
}

?>

<?php $message ?>

<div class="main-content">
    
    <div class="form-row justify-content-center">
        
        <div class="col-xl-8 col-lg-10">

            <!-- En-tête avec titre et bouton Fermer -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Gestion des Factures</h1>
                <div class="d-flex gap-2">
                    <a href="/Immo/pages/facture/facturation.php" class="btn btn-outline-secondary" title="Retour en arrière">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <a href="/Immo/index.php" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>

            <!-- Recherche rapide par numéro -->
            <div class="card mb-4 bg-light">
                <div class="card-body py-2">
                    <form id="form_recherche" method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="search_numero_facture" class="form-label-sm">N° de facture</label>
                                <input type="number" class="form-control form-control-sm" 
                                       id="search_numero_facture" name="search_numero_facture"
                                       placeholder="Ex: 123" 
                                       value="<?= htmlspecialchars($search_numero_facture) ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="search_numero_loc" class="form-label-sm">N° de locataire</label>
                                <select class="form-select" name="search_numero_loc" id="search_numero_loc" >
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($locataires as $loc): ?>
                                        <option value="<?php echo $loc['numero_loc'] ?>" 
                                            <?php echo ($locataire && $locataire['numero_loc'] == $loc['numero_loc']) ? 'selected' : '' ?>>
                                           <?php 
                                                // Aligner le numéro à droite (5 caractères avec espaces)
                                                $numero = str_pad($loc['numero_loc'], 5, ' ', STR_PAD_LEFT);
                                                echo $numero . ' | ' . htmlspecialchars($loc['nom_loc']) . ' ' . htmlspecialchars($loc['prenom_loc']);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="search_numero_bat" class="form-label-sm">N° de bâtiment</label>
                                <select class="form-select" name="search_numero_bat" id="search_numero_bat" >
                                    <option value="">Sélectionner...</option>
                                    <?php foreach($batiments as $bat): ?>
                                        <option value="<?php echo $bat['numero_batiment'] ?>" 
                                            <?php echo ($batiment && $batiment['numero_batiment'] == $bat['numero_batiment']) ? 'selected' : '' ?>>
                                           <?php 
                                                // Aligner le numéro à droite (5 caractères avec espaces)
                                                $numero = str_pad($bat['numero_batiment'], 5, ' ', STR_PAD_LEFT);
                                                echo $numero . ' | ' . htmlspecialchars($bat['nom_batiment']) . ' ' . htmlspecialchars($bat['numero_appartement']);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary" title="Rechercher">
                                    <i class="bi bi-search"></i>
                                </button>
                                
                                <button type="button" class="btn btn btn-warning" onclick="ouvrirCalculEuro()" title="Calculer en Euro">
                                    <i class="bi bi-currency-euro"></i>
                                </button>
                                    
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Info principal -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <?= $facturation ? 'Modifier la facture #' . $facturation['numero_facture'] : 'Nouvelle facture' ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form id="form_facturation" action="/Immo/actions/save_facturation.php" method="POST" class="needs-validation" novalidate>
                        <?php if ($facturation): ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" id="numero_facture" name="numero_facture" value="<?= $facturation['numero_facture'] ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="create">
                            <input type="hidden" id="numero_facture" name="numero_facture" value="">
                        <?php endif; ?>

                        <!-- Première ligne -->
                        <div class="form-row-double">
                                <!-- Info locataire -->
                            <div class="card-header col-md">
                                <h6>Locataire</h6>
                            
                                <label for="numero_loc" class="form-label-sm">N° de locataire</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="numero_loc" name="numero_loc" required 
                                    readonly value="<?= htmlspecialchars($valeurs_calculees['numero_loc'] ?? $facturation['numero_loc'] ?? $locataire['numero_loc'] ?? '') ?>">
                                <label class="form-label-sm">Nom</label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($locataire['nom_loc'] ?? '') ?>">
                                <label  class="form-label-sm">Prénom</label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($locataire['prenom_loc'] ?? '') ?>">
                            
                            </div>

                            <!-- Info bâtiment -->
                            <div class="card-header col-md">
                                <h6>Bâtiment</h6>
                            
                                <label for="numero_batiment" class="form-label-sm">N° de bâtiment</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="numero_batiment" name="numero_batiment" 
                                    readonly value="<?= htmlspecialchars($valeurs_calculees['numero_batiment'] ?? $facturation['numero_batiment'] ?? $batiment['numero_batiment'] ?? '') ?>">
                            
                                <label class="form-label-sm">N° d'appartement</label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($batiment['numero_appartement'] ?? '') ?>">
                            
                                <label class="form-label-sm">Situation</label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($batiment['libelle_situation'] ?? '') ?>">
                            
                                <label class="form-label-sm">Nom du bâtiment</label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($batiment['nom_batiment'] ?? '') ?>">
                            
                                <label class="form-label-sm">Localité</label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($batiment['localite'] ?? '') ?>">
                                
                                
                            </div>

                            <!-- Info propriétaire -->
                            <div class="card-header col-md">
                                <h6>Propriétaire</h6>
                            
                                <label for="numero_proprio" class="form-label-sm">N° du propriétaire </label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="numero_proprio" name="numero_proprio" 
                                    readonly value="<?= htmlspecialchars($valeurs_calculees['numero_proprio'] ?? $facturation['numero_proprio'] ?? $batiment['numero_proprio'] ?? '') ?>">
                            
                                <label class="form-label-sm">Nom </label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($batiment['nom_proprio'] ?? '') ?>">
                            
                                <label class="form-label-sm">Prénom </label>
                                <input type="text" class="form-control form-control-sm " 
                                    readonly value="<?php echo htmlspecialchars($batiment['prenom_proprio'] ?? '') ?>">
                                
                            </div>
                        <!-- Période -->
                            <div class="card-header col-md">
                                <h6>Période de location</h6>
                                
                                <label for="date_debut" class="form-label-sm">Date début</label>
                                <input type="date" class="form-control form-control-sm " 
                                    id="date_debut" name="date_debut" 
                                    value="<?php echo htmlspecialchars($valeurs_calculees['date_debut'] ?? $facturation['date_debut'] ?? '') ?>">

                                <label for="date_fin" class="form-label-sm">Date fin</label>
                                <input type="date" class="form-control form-control-sm " 
                                    id="date_fin" name="date_fin" 
                                    value="<?php echo htmlspecialchars($valeurs_calculees['date_fin'] ?? $facturation['date_fin'] ?? '') ?>">
                            
                            </div>
                        </div>
        
                        <!-- Troisième ligne -->
                        <div class="form-row-double">

                            <div class="card-header col-md">
                                <h6>Taxes</h6>
                                <label for="nuitee_adulte" class="form-label-sm">Nuitée adulte</label>
                                <input type="number" class="form-control form-control-sm " step="0.01"
                                    id="nuitee_adulte" name="nuitee_adulte" 
                                    value="<?= format_display($valeurs_calculees['nuitee_adulte'] ?? $facturation['nuitee_adulte'] ?? '') ?>">

                                <label for="taxe_sejour_adulte" class="form-label-sm">Taxe séjour adulte</label>
                                <input type="number" class="form-control form-control-sm " step="0.01"
                                    id="taxe_sejour_adulte" name="taxe_sejour_adulte" readonly  
                                    value="<?= format_display($valeurs_calculees['taxe_sejour_adulte'] ?? $facturation['taxe_sejour_adulte'] ?? '') ?>">

                                <label for="nuitee_enfant" class="form-label-sm">Nuitée enfant</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="nuitee_enfant" name="nuitee_enfant" 
                                    value="<?php echo htmlspecialchars($valeurs_calculees['nuitee_enfant'] ?? $facturation['nuitee_enfant'] ?? '') ?>">

                                <label for="nuitee_enfant_non_soumis" class="form-label-sm">Nuitée enfant non soumis</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="nuitee_enfant_non_soumis" name="nuitee_enfant_non_soumis" 
                                    value="<?php echo htmlspecialchars($valeurs_calculees['nuitee_enfant_non_soumis'] ?? $facturation['nuitee_enfant_non_soumis'] ?? '') ?>">

                                <label for="taxe_sejour_enfant" class="form-label-sm">Taxe séjour enfant</label>
                                <input type="number" class="form-control form-control-sm " step="0.01"
                                    id="taxe_sejour_enfant" name="taxe_sejour_enfant" readonly
                                    value="<?= format_display($valeurs_calculees['taxe_sejour_enfant'] ?? $facturation['taxe_sejour_enfant'] ?? '') ?>">
                                    
                                


                            </div>
                            <div class="card-header col-md">
                                <h6>Prix et rabais</h6>
                                <label for="prix_location" class="form-label-sm">Prix location</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="prix_location" name="prix_location" 
                                    value="<?= format_display($valeurs_calculees['prix_location'] ?? $facturation['prix_location'] ?? '') ?>">
                            
                                <label for="assurance_annulation" class="form-label-sm">Assurance annulation</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="assurance_annulation" name="assurance_annulation" 
                                    value="<?= format_display($valeurs_calculees['assurance_annulation'] ?? $facturation['assurance_annulation'] ?? '') ?>">

                                <label for="intermediaire" class="form-label-sm">Intermédiaire</label>
                                <div class="form-row-double">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="intermediaire" name="intermediaire" 
                                        value="<?= format_display($valeurs_calculees['intermediaire'] ?? $facturation['intermediaire'] ?? '') ?>">
                                    <input type="text" class="form-control form-control-sm" 
                                            id="intermediairetexte" name="intermediairetexte" 
                                            value="<?php echo htmlspecialchars($facturation['intermediairetexte'] ?? '') ?>">
                                </div>
                                
                                <label for="rabais" class="form-label-sm">Rabais</label>
                                <div class="form-row-double">   
                                    <input type="number" class="form-control form-control-sm " 
                                        id="rabais" name="rabais" 
                                        value="<?= format_display($valeurs_calculees['rabaistexte'] ?? $facturation['rabaistexte'] ?? '') ?>">
                                    <input type="text" class="form-control form-control-sm " 
                                            id="rabaistexte" name="rabaistexte" 
                                            value="<?php echo htmlspecialchars($facturation['rabaistexte'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="card-header col-md">
                                <h6>Paiement</h6>
                                <label for="prix_total" class="form-label-sm">Prix total</label>
                                <input type="number" class="form-control form-control-sm" step="0.01"
                                    id="prix_total" name="prix_total" readonly
                                    value="<?= format_display($valeurs_calculees['prix_total'] ?? $facturation['prix_total'] ?? '') ?>">
                                <label for="date_arrhes" class="form-label-sm">Date arrhes</label>
                                <input type="date" class="form-control form-control-sm " 
                                    id="date_arrhes" name="date_arrhes" value="<?php echo htmlspecialchars($facturation['date_arrhes'] ?? '') ?>">
                            
                                <label for="arrhes" class="form-label-sm">Arrhes</label>
                                <input type="text" class="form-control form-control-sm " 
                                    id="arrhes" name="arrhes" value="<?= format_display($facturation['arrhes'] ?? '') ?>">

                                <label for="date_solde" class="form-label-sm">Date solde</label>
                                <input type="date" class="form-control form-control-sm " 
                                    id="date_solde" name="date_solde" value="<?php echo htmlspecialchars($facturation['date_solde'] ?? '') ?>">

                                <label for="solde" class="form-label-sm">Solde</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="solde" name="solde" value="<?= format_display($facturation['solde'] ?? '') ?>">
                            
                                <label for="date_solde_TTce" class="form-label-sm">Date solde tt cpte</label>
                                <input type="date" class="form-control form-control-sm " 
                                    id="date_solde_TTce" name="date_solde_TTce" value="<?php echo htmlspecialchars($facturation['date_solde_TTce'] ?? '') ?>">
                            
                                <label for="solde_TTce" class="form-label-sm">Solde tt cpte</label>
                                <input type="text" class="form-control form-control-sm " readonly
                                    id="solde_TTce" name="solde_TTce" value="<?= format_display($facturation['solde_TTce'] ?? '') ?>">
                                
                            </div>
                        </div>

                        <!-- Quatrième ligne -->
                        <div class="form-row-double">
                            <div class="card-header col-md">
                                <h6>Frais de gestion</h6>
                                <label for="linge" class="form-label-sm">Linge</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="linge" name="linge" value="<?= format_display($valeurs_calculees['linge'] ?? $facturation['linge'] ?? '') ?>">
                                    
                                <label for="nettoyage" class="form-label-sm">Nettoyage</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="nettoyage" name="nettoyage" value="<?= format_display($valeurs_calculees['nettoyage'] ?? $facturation['nettoyage'] ?? '') ?>">
                            
                                <label for="commission" class="form-label-sm">Commission</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="commission" name="commission" readonly
                                    value="<?= format_display($valeurs_calculees['commission'] ?? $facturation['commission'] ?? $configuration['commission'] ?? '') ?>">

                                <label for="taxe_hebergement" class="form-label-sm">Taxe hébergement</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="taxe_hebergement" name="taxe_hebergement" readonly
                                    value="<?= format_display($valeurs_calculees['taxe_hebergement'] ?? $facturation['taxe_hebergement'] ?? '') ?>">

                                <label for="divers" class="form-label-sm">Divers</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="divers" name="divers" value="<?= format_display($valeurs_calculees['divers'] ?? $facturation['divers'] ?? '') ?>">
                            
                                
                            </div>
                            <div class="card-header col-md">
                                <h6>Paiement au propriétaire</h6>
                                <label for="a_payer_au_proprio" class="form-label-sm">Montant à payer</label>
                                <input type="number" class="form-control form-control-sm " readonly
                                    id="a_payer_au_proprio" name="a_payer_au_proprio" value="<?= format_display($valeurs_calculees['a_payer_au_proprio'] ?? $facturation['a_payer_au_proprio'] ?? '') ?>">
                            
                                <label for="date_pmt_proprio" class="form-label-sm">Date du paiement</label>
                                <input type="date" class="form-control form-control-sm " 
                                    id="date_pmt_proprio" name="date_pmt_proprio" value="<?php echo htmlspecialchars($facturation['date_pmt_proprio'] ?? '') ?>">

                                <label for="virement_proprio" class="form-label-sm">Montant payé</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="virement_proprio" name="virement_proprio" value="<?= format_display($facturation['virement_proprio'] ?? '') ?>">
                                
                            </div>
                            <div class="card-header col-md">
                                <h6>Extras</h6>

                                <label for="nombre_personnes" class="form-label-sm">Nombre de personnes</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="nombre_personnes" name="nombre_personnes" 
                                    value="<?php echo htmlspecialchars($valeurs_calculees['nombre_personnes'] ?? $facturation['nombre_personnes'] ?? '') ?>">

                                <label for="nettoyage_proprio" class="form-label-sm">Nettoyage proprio</label>
                                    <select class="form-select form-select-sm" id="nettoyage_proprio" name="nettoyage_proprio">
                                        <option value="">Non spécifié</option>
                                        <option value="0" <?= ($facturation['nettoyage_proprio'] ?? '') === 0 && isset($facturation['nettoyage_proprio']) ? 'selected' : '' ?>>Oui</option>
                                        <option value="1" <?= ($facturation['nettoyage_proprio'] ?? '') === 1 ? 'selected' : '' ?>>Non</option>
                                    </select>

                                <label for="lit_bebe" class="form-label-sm">Lit de bébé</label>
                                <div class="form-row-double">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="lit_bebe" name="lit_bebe" 
                                        value="<?= format_display($valeurs_calculees['lit_bebe'] ?? $facturation['lit_bebe'] ?? '') ?>">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="lb_total" name="lb_total" readonly
                                        value="<?= format_display($valeurs_calculees['lb_total'] ?? $facturation['lb_total'] ?? '') ?>">
                                </div>

                                <label for="set_linges_bain" class="form-label-sm">Set linges de bain</label>
                                <div class="form-row-double">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="set_linges_bain" name="set_linges_bain" 
                                        value="<?= format_display($valeurs_calculees['set_linges_bain'] ?? $facturation['set_linges_bain'] ?? '') ?>">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="slb_total" name="slb_total" readonly
                                        value="<?= format_display($valeurs_calculees['slb_total'] ?? $facturation['slb_total'] ?? '') ?>">
                                </div>

                                <label for="literie_rechange" class="form-label-sm">Literie de rechange</label>
                                <div class="form-row-double">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="literie_rechange" name="literie_rechange" 
                                        value="<?= format_display($valeurs_calculees['literie_rechange'] ?? $facturation['literie_rechange'] ?? '') ?>">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="ldr_total" name="ldr_total" readonly
                                        value="<?= format_display($valeurs_calculees['ldr_total'] ?? $facturation['ldr_total'] ?? '') ?>">
                                </div>

                                <label for="tad" class="form-label-sm">Taxe animal</label>
                                <div class="form-row-double">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="tad" name="taxe_animal_domestique" 
                                        value="<?= format_display($valeurs_calculees['taxe_animal_domestique'] ?? $facturation['taxe_animal_domestique'] ?? '') ?>">
                                    <input type="number" class="form-control form-control-sm " 
                                        id="tad" name="tad_total" readonly
                                        value="<?= format_display($valeurs_calculees['tad_total'] ?? $facturation['tad_total'] ?? '') ?>">
                                </div>

                                <label for="forfait_divers" class="form-label-sm">Forfait divers</label>
                                <input type="number" class="form-control form-control-sm " 
                                    id="forfait_divers" name="forfait_divers" 
                                    value="<?= format_display($valeurs_calculees['forfait_divers'] ?? $facturation['forfait_divers'] ?? '') ?>">
                            
                            </div>
                        </div>
                        

                        <!-- Cinquième ligne -->
                         <div class="form-row-double">
                            <div class="card-header col-md">
                                <h6>Remarque</h6>
                                <input type="text" class="form-control form-control-sm " 
                                    id="remarques" name="remarques" value="<?php echo htmlspecialchars($valeurs_calculees['remarques'] ?? $facturation['remarques'] ?? '') ?>">
                            </div>
                         </div>       


                        <!-- Boutons d'action -->
                        <div class="d-flex gap-2">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-muted"> Actions sur cette facture :</small>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <?php if ($facturation): ?>
                                            <!--Modification-->
                                            <button type="submit" class="btn btn-warning" title="Confirmer les changements effectués">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="/Immo/actions/delete_facturation.php?id=<?= $facturation['numero_facture'] ?>"
                                                class="btn btn-danger" 
                                                onclick="return confirm('Supprimer cette facture?')">
                                                <i class="bi bi-trash" title="Supprimer"></i>
                                            </a>
                                            <a href="?" class="btn btn-outline-secondary">
                                                <i class="bi bi-eraser" title="Réinitialiser"></i>
                                            </a>
                                        <?php else: ?>
                                            <!--Creation-->
                                            
                                            <button type="button" class="btn btn-outline-primary" onclick="calculerFacture()" title="Calculer tous les montants">
                                                <i class="bi bi-calculator"></i>
                                            </button>
        
                                            <button type="submit" class="btn btn-outline-success" title="Ajouter une nouvelle facture">
                                                <i class="bi bi-plus-circle"></i>
                                            </button>

                                            <a href="?" class="btn btn-outline-secondary">
                                                <i class="bi bi-eraser" title="Réinitialiser"></i>
                                            </a>
                                            
                                        <?php endif; ?>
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
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Recherche en temps réel avec touche Entrée
const searchInputs = [
    'search_numero_facture', 
    'search_numero_loc', 
    'search_numero_bat'
];

searchInputs.forEach(inputId => {
    const input = document.getElementById(inputId);
    if (input) {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.form.submit();
            }
        });
        
        // Auto-sélection au focus
        input.addEventListener('focus', function() {
            this.select();
        });
    }
});



function calculerFacture() {
    console.log('Début du calcul...');
    
    // IMPORTANT : Utiliser l'ID pour cibler le bon formulaire
    const form = document.getElementById('form_facturation');
    
    if (!form) {
        console.error('Formulaire introuvable');
        alert('Erreur : Formulaire introuvable (id="form_facturation")');
        return;
    }
    
    
    // Validation des champs obligatoires
    const numeroLoc = form.querySelector('#numero_loc')?.value;
    const numeroBat = form.querySelector('#numero_batiment')?.value;
    const numeroProprio = form.querySelector('#numero_proprio')?.value;
    
    console.log('Champs obligatoires:', {
        numero_loc: numeroLoc,
        numero_batiment: numeroBat,
        numero_proprio: numeroProprio
    });
    
    if (!numeroLoc || !numeroBat || !numeroProprio) {
        alert('Veuillez remplir les champs obligatoires :\n\n• N° locataire\n• N° bâtiment\n• N° propriétaire');
        return;
    }
    
    
    // Créer un formulaire temporaire
    const tempForm = document.createElement('form');
    tempForm.method = 'POST';
    tempForm.action = '../../actions/calculer_facture.php';
    tempForm.style.display = 'none';
    
    // Copier toutes les données
    const formData = new FormData(form);
    let fieldCount = 0;
    
    formData.forEach((value, key) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        tempForm.appendChild(input);
        fieldCount++;
    });
    
    
    // Soumettre
    document.body.appendChild(tempForm);
    tempForm.submit();
}

function ouvrirCalculEuro() {
    console.log('=== DÉBUT DEBUG ===');
    
    // Vérifier si le champ existe
    const factureField = document.getElementById('numero_facture');
    console.log('Champ numero_facture trouvé:', factureField);
    console.log('Valeur du champ:', factureField?.value);
    console.log('Type de valeur:', typeof factureField?.value);
    
    // Récupérer les valeurs des champs, avec 0.00 par défaut si vide
    const prixTotal = document.getElementById('prix_total')?.value || '0.00';
    const arrhes = document.getElementById('arrhes')?.value || '0.00';
    const solde = document.getElementById('solde')?.value || '0.00';
    const soldeTTce = document.getElementById('solde_TTce')?.value || '0.00';
    
    // Récupérer le numéro de facture
    let numeroFacture = document.getElementById('numero_facture')?.value || '';
    
    // Si vide ou que des espaces, ne pas l'envoyer
    numeroFacture = numeroFacture.trim();
    
    console.log('Valeurs récupérées:', {
        prixTotal,
        arrhes,
        solde,
        soldeTTce,
        numeroFacture: numeroFacture || '(vide)'
    });
    
    // Construire l'URL avec les paramètres
    let url = '/Immo/pages/euro.php?' + 
        'prix_total=' + encodeURIComponent(prixTotal) +
        '&arrhes=' + encodeURIComponent(arrhes) +
        '&solde=' + encodeURIComponent(solde) +
        '&solde_ttce=' + encodeURIComponent(soldeTTce);
    
    // Ajouter numero_facture seulement s'il existe
    if (numeroFacture) {
        url += '&numero_facture=' + encodeURIComponent(numeroFacture);
    }
    
    console.log('URL générée:', url);
    console.log('=== FIN DEBUG ===');
    
    // Ouvrir la page euro dans un nouvel onglet
    window.open(url, '_blank');
}

</script>