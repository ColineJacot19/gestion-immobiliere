<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php $page_title ?? 'Gestion Immobilière' ?></title>
    <link rel="stylesheet" href="<?= $css_path ?? 'assets/stylesheet.css' ?>">
    <link rel="stylesheet" href="/IMMO/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
</head>

<body class="<?= ($current_page ?? '') === 'accueil' ? 'page-accueil' : '' ?>">
    <nav class="navbar">
        
        <div class="navbar-logo-container">
            <?php 
            // Déterminer le bon chemin selon le niveau de profondeur
            $logo_path = '/IMMO/assets/images/logo.png';
            ?>
            <img src="<?= $logo_path ?>" alt="Logo" class="navbar-logo">
        </div>

        <ul class="navbar-nav"> 
        
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'accueil' ? 'active' : '' ?>" 
                href="/IMMO/index.php"> 
                    Accueil</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'proprietaire' ? 'active' : '' ?>" 
                href="/IMMO/pages/proprietaire.php"> 
                    Propriétaire / Concièrge</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'locataire' ? 'active' : '' ?>" 
                href="/IMMO/pages/locataire.php"> 
                    Locataire</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'batiment' ? 'active' : '' ?>" 
                href="/IMMO/pages/batiment.php"> 
                    Bâtiment</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'facturation' ? 'active' : '' ?>" 
                href="/IMMO/pages/facture/facturation.php"> 
                    Facturation</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'depart-arrivee' ? 'active' : '' ?>" 
                href="/IMMO/pages/depart-arrivee.php"> 
                    Départs / Arrivées</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'taxe' ? 'active' : '' ?>" 
                href="/IMMO/pages/taxe.php"> 
                    Taxe de séjour</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'decompte' ? 'active' : '' ?>" 
                href="/IMMO/pages/decompte/decompte.php"> 
                    Décompte</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'euro' ? 'active' : '' ?>" 
                href="/IMMO/pages/euro.php"> 
                    Euro</a></li>
            <li class="nav-item"><a class="nav-link <?= ($current_page ?? '') === 'configuration' ? 'active' : '' ?>" 
                href="/IMMO/pages/configuration.php"> 
                    Configuration</a></li>
        </ul>
        
    </nav>
</body>