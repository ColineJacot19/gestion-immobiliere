<?php

$page_title = "accueil";
$css_path = "assets/stylesheet.css";
include 'includes/nav.php';
require_once 'config/database.php';

// Récupérer les départs et arrivées du jour
$date_aujourd_hui = date('Y-m-d');

try {
    // Récupérer les DÉPARTS du jour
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
        WHERE f.date_fin = ?
        ORDER BY b.nom_batiment, l.nom_loc
    ";
    
    $stmt_departs = $pdo->prepare($sql_departs);
    $stmt_departs->execute([$date_aujourd_hui]);
    $departs = $stmt_departs->fetchAll();

    // Récupérer les ARRIVÉES du jour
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
        WHERE f.date_debut = ?
        ORDER BY b.nom_batiment, l.nom_loc
    ";
    
    $stmt_arrivees = $pdo->prepare($sql_arrivees);
    $stmt_arrivees->execute([$date_aujourd_hui]);
    $arrivees = $stmt_arrivees->fetchAll();

} catch (PDOException $e) {
    $departs = [];
    $arrivees = [];
    error_log("Erreur chargement données accueil : " . $e->getMessage());
}
?>

<script>
// Ajouter la classe page-accueil au body
document.body.classList.add('page-accueil');
</script>


<style>
@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

/* Logo centré sur TOUT l'écran */
.logo-container {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 10001;
    pointer-events: none;
    margin-left: 0 !important;
    display: block; /* Toujours visible */
}

.logo-container img {
    width: 300px;
    height: auto;
    display: block;
}

/* Animation initiale */
.logo-container.animate-fade img {
    animation: fadeIn 1.5s ease-in forwards;
}

/* Classe pour l'animation de slide */
.logo-container.slide {
    transition: all 1.5s ease-in-out;
}

/* Classe pour le fade-out */
.logo-container.fade-out {
    opacity: 0;
    transition: opacity 0.5s ease-out;
}

/* Masquer complètement après animation */
.logo-container.hidden {
    display: none;
}

/* Masquer le contenu principal pendant l'animation */
.main-content-wrapper {
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.8s ease-in, visibility 0s 0.8s;
}

.main-content-wrapper.show {
    opacity: 1;
    visibility: visible;
    transition: opacity 0.8s ease-in, visibility 0s 0s;
}

/* Affichage direct sans animation */
.main-content-wrapper.no-animation {
    opacity: 1 !important;
    visibility: visible !important;
    transition: none !important;
}

/* Styles pour les tableaux */
.table-sm th, 
.table-sm td {
    padding: 0.4rem 0.3rem !important;
    vertical-align: middle;
    font-size: 0.9rem;
}

.table-sm small {
    font-size: 0.8rem;
}

.card-header.bg-danger,
.card-header.bg-success {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
</style>

<!-- Logo animé -->
<div class="logo-container" id="logoContainer">
    <img src="/IMMO/assets/images/logo.png" alt="Logo" id="animatedLogo" style="opacity: 0;">
</div>

<div class="main-content">
    <!-- Contenu principal -->
    <div class="main-content-wrapper" id="mainContentWrapper">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1>Accueil - <?= date('d/m/Y') ?></h1>
                    <a href="/Immo/pages/depart-arrivee.php?search_date=<?= $date_aujourd_hui ?>" 
                       class="btn btn-outline-primary">
                        <i class="bi bi-arrow-right"></i> Aller à Départs/Arrivées
                    </a>
                </div>

                <!-- Tableau DÉPARTS -->
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">DÉPARTS - Aujourd'hui (<?= count($departs) ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($departs)): ?>
                            <div class="alert alert-info m-3">Aucun départ aujourd'hui</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-bordered mb-0">
                                    <thead class="table-warning">
                                        <tr>
                                            <th colspan="2" class="text-center">Locataire</th>
                                            <th colspan="2" class="text-center">Bâtiment</th>
                                            <th colspan="2" class="text-center">N° de facture</th>
                                            <th colspan="2" class="text-center">Services</th>
                                            <th class="text-center">Remarques</th>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($departs as $dep): ?>
                                            <tr>
                                                <td class="text-center"><?= htmlspecialchars($dep['nom_loc'] ?? '-') ?></td>
                                                <td class="text-center"><?= htmlspecialchars($dep['prenom_loc'] ?? '-') ?></td>
                                                <td class="text-center"><?= htmlspecialchars($dep['nom_batiment'] ?? '-') ?></td>
                                                <td class="text-center"><small><?= htmlspecialchars($dep['numero_appartement'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($dep['numero_loc'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($dep['numero_batiment'] ?? '-') ?></small></td>
                                                <td class="text-center"><?= ($dep['lit_bebe'] ?? 0) > 0 ? htmlspecialchars($dep['lit_bebe']) : '-' ?></td>
                                                <td class="text-center"><?= ($dep['set_linges_bain'] ?? 0) > 0 ? htmlspecialchars($dep['set_linges_bain']) : '-' ?></td>
                                                <td><small><?= htmlspecialchars($dep['remarques'] ?? '') ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tableau ARRIVÉES -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">ARRIVÉES - Aujourd'hui (<?= count($arrivees) ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($arrivees)): ?>
                            <div class="alert alert-info m-3">Aucune arrivée aujourd'hui</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-bordered mb-0">
                                    <thead class="table-warning">
                                        <tr>
                                            <th colspan="2" class="text-center">Locataire</th>
                                            <th colspan="2" class="text-center">Bâtiment</th>
                                            <th colspan="2" class="text-center">N° de facture</th>
                                            <th colspan="2" class="text-center">Services</th>
                                            <th class="text-center">Remarques</th>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($arrivees as $arr): ?>
                                            <tr>
                                                <td class="text-center"><?= htmlspecialchars($arr['nom_loc'] ?? '-') ?></td>
                                                <td class="text-center"><?= htmlspecialchars($arr['prenom_loc'] ?? '-') ?></td>
                                                <td class="text-center"><?= htmlspecialchars($arr['nom_batiment'] ?? '-') ?></td>
                                                <td class="text-center"><small><?= htmlspecialchars($arr['numero_appartement'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($arr['numero_loc'] ?? '-') ?></small></td>
                                                <td class="text-center"><small><?= htmlspecialchars($arr['numero_batiment'] ?? '-') ?></small></td>
                                                <td class="text-center"><?= ($arr['lit_bebe'] ?? 0) > 0 ? htmlspecialchars($arr['lit_bebe']) : '-' ?></td>
                                                <td class="text-center"><?= ($arr['set_linges_bain'] ?? 0) > 0 ? htmlspecialchars($arr['set_linges_bain']) : '-' ?></td>
                                                <td><small><?= htmlspecialchars($arr['remarques'] ?? '') ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    console.log('🚀 Script démarré');
    
    const hasVisited = sessionStorage.getItem('hasVisitedHome');
    const logoContainer = document.getElementById('logoContainer');
    const mainContent = document.getElementById('mainContentWrapper');
    const navbarLogo = document.querySelector('.navbar-logo');
    const animatedLogo = document.getElementById('animatedLogo');
    
    console.log('État initial:', { hasVisited });
    
    if (!hasVisited) {
        console.log('🎬 PREMIÈRE VISITE');
        sessionStorage.setItem('hasVisitedHome', 'true');
        
        // FORCER l'affichage du logo
        animatedLogo.style.opacity = '1';
        logoContainer.classList.add('animate-fade');
        
        console.log('Logo devrait être visible maintenant');
        
        // Attendre le fade-in
        setTimeout(function() {
            console.log('🎯 Début du slide');
            
            const navbarLogoRect = navbarLogo.getBoundingClientRect();
            const logoContainerRect = logoContainer.getBoundingClientRect();
            
            const deltaX = navbarLogoRect.left - logoContainerRect.left + (navbarLogoRect.width / 2) - (logoContainerRect.width / 2);
            const deltaY = navbarLogoRect.top - logoContainerRect.top + (navbarLogoRect.height / 2) - (logoContainerRect.height / 2);
            const scaleFactor = navbarLogoRect.width / animatedLogo.offsetWidth;
            
            logoContainer.classList.add('slide');
            logoContainer.style.transform = `translate(calc(-50% + ${deltaX}px), calc(-50% + ${deltaY}px)) scale(${scaleFactor})`;
            
            setTimeout(function() {
                console.log('✨ Fade-out');
                
                logoContainer.classList.add('fade-out');
                navbarLogo.style.opacity = '1';
                navbarLogo.style.transition = 'opacity 0.5s ease-in';
                mainContent.classList.add('show');
                
                setTimeout(function() {
                    logoContainer.classList.add('hidden');
                    console.log('🏁 Terminé');
                }, 500);
                
            }, 1500);
        }, 1500);
        
    } else {
        console.log('⚡ VISITE SUIVANTE');
        logoContainer.classList.add('hidden');
        navbarLogo.style.opacity = '1';
        mainContent.classList.add('no-animation');
    }
})();
</script>