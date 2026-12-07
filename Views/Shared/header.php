<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Shared header for every Marketplace view.
 *
 * Two interfaces share this file:
 *   - Front Office : fixed ink-blue sidebar, topbar controls, marble canvas
 *   - Back Office  : horizontal top bar + marble canvas
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/CodePromo.php';
require_once __DIR__ . '/../../Models/Panier.php';

$pageTitle = isset($pageTitle) ? $pageTitle : 'Marketplace';
$currentPage = isset($currentPage) ? $currentPage : '';
$theme = isset($theme) && $theme === 'medicare' ? 'medicare' : 'default';

// Office is decided by the route table in index.php (MARKETPLACE_OFFICE).
$isBackOffice = defined('MARKETPLACE_OFFICE') && MARKETPLACE_OFFICE === 'back';

if ($isBackOffice) {
    $documentTitle = $pageTitle . ' — MedLink Back Office';
} else {
    $documentTitle = $pageTitle . ' — MedLink Marketplace';
}

// Front Office navigation state, derived from the current page slug.
$isAccueil = ($currentPage === 'accueil');
$isCatalogue = ($currentPage === 'produit');
$isCart = ($currentPage === 'panier');
$isCommandes = ($currentPage === 'commande');
$isFactures = ($currentPage === 'facture');

// Back Office navigation state.
$isDashboard = ($currentPage === 'dashboard');
$isAdminProduits = ($currentPage === 'admin-produit');
$isAdminCommandes = ($currentPage === 'admin-commande');
$isAdminAvis = ($currentPage === 'admin-avis');
$isAdminFactures = ($currentPage === 'admin-facture');

// Cart badge & Front Office indicators.
$currentUserId = marketplace_current_user_id();
$isLoggedIn = $currentUserId !== null;
$cartCount = !$isBackOffice ? Panier::count() : 0;
$orderCount = (!$isBackOffice && $isLoggedIn) ? Commande::countForUser((int) $currentUserId) : 0;
$activePromos = !$isBackOffice
    ? array_values(array_filter(CodePromo::all(), static fn (array $p): bool => !empty($p['actif'])))
    : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title><?php echo e($documentTitle); ?></title>
    <link rel="icon" type="image/png" href="Views/assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Views/assets/css/tokens.css">
    <?php if ($isBackOffice): ?>
        <link rel="stylesheet" href="Views/assets/css/backoffice.css">
    <?php else: ?>
        <link rel="stylesheet" href="Views/assets/css/style.css">
        <link rel="stylesheet" href="Views/assets/css/chatbot.css">
    <?php endif; ?>
    <noscript>
        <style>
            @media (max-width: 900px) {
                .left-sidebar { position: static; width: 100%; height: auto; transform: none; visibility: visible; }
                .sidebar-toggle, .sidebar-overlay { display: none; }
            }
        </style>
    </noscript>
</head>
<body class="<?php echo $isBackOffice ? 'bo-body' : 'fo-body theme-' . e($theme); ?>">

<a class="skip-link" href="#contenu">Aller au contenu principal</a>

<!-- Jeu d'icônes SVG embarqué : aucune dépendance externe. -->
<svg class="svg-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-store" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 9.5 4.6 4h14.8L21 9.5"/>
        <path d="M4 9.5h16V20H4z"/>
        <path d="M9.5 20v-5.5h5V20"/>
    </symbol>
    <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 5v14M5 12h14"/>
        <rect x="3" y="3" width="18" height="18" rx="3"/>
    </symbol>
    <symbol id="i-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 4h2.2l2.3 10.5h9.6L19 7H6"/>
        <circle cx="9" cy="19" r="1.6"/>
        <circle cx="17" cy="19" r="1.6"/>
    </symbol>
    <symbol id="i-inbox" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 13h4.5l1.8 3h5.4l1.8-3H21"/>
        <path d="M5.5 5h13l2.5 8v6H3v-6z"/>
    </symbol>
    <symbol id="i-receipt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/>
        <path d="M9 8h6M9 12h6M9 16h3"/>
    </symbol>
    <symbol id="i-star" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.2 5.9-.9z"/>
    </symbol>
    <symbol id="i-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/>
        <rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/>
        <rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/>
        <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5"/>
    </symbol>
    <symbol id="i-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="8.5" r="3.8"/>
        <path d="M4.5 21c1.2-4 4-6 7.5-6s6.3 2 7.5 6"/>
    </symbol>
    <symbol id="i-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 10.5 9-7 9 7"/>
        <path d="M5.5 9.5V21h13V9.5"/>
        <path d="M9.5 21v-6h5v6"/>
    </symbol>
    <symbol id="i-leaf" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 4c-8 0-14 3.5-14 10a6 6 0 0 0 6 6c6.5 0 8-6 8-16z"/>
        <path d="M4 21c1.5-5.5 5-9.5 10.5-12"/>
    </symbol>
    <symbol id="i-heart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 20.5S3.5 15.4 3.5 9.4A4.9 4.9 0 0 1 12 6.2a4.9 4.9 0 0 1 8.5 3.2c0 6-8.5 11.1-8.5 11.1z"/>
    </symbol>
    <symbol id="i-life" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="9"/>
        <circle cx="12" cy="12" r="3.8"/>
        <path d="m5.6 5.6 3.7 3.7M14.7 14.7l3.7 3.7M18.4 5.6l-3.7 3.7M9.3 14.7l-3.7 3.7"/>
    </symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="5" width="18" height="16" rx="2.5"/>
        <path d="M3 10h18M8 3v4M16 3v4"/>
        <path d="M8 14h.01M12 14h.01M16 14h.01M8 17.5h.01M12 17.5h.01"/>
    </symbol>
    <symbol id="i-chart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 20V4M4 20h16"/>
        <path d="M8 16v-5M12 16V7M16 16v-8M20 16v-3"/>
    </symbol>
    <symbol id="i-box" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 7.5 9-4.5 9 4.5-9 4.5z"/>
        <path d="M3 7.5V16l9 4.5 9-4.5V7.5"/>
        <path d="M12 12v8.5"/>
    </symbol>
    <symbol id="i-chevron-down" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m6 9 6 6 6-6"/>
    </symbol>
    <symbol id="i-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
    </symbol>
    <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 12s3.8-6.5 10-6.5S22 12 22 12s-3.8 6.5-10 6.5S2 12 2 12z"/>
        <circle cx="12" cy="12" r="3"/>
    </symbol>
</svg>

<?php if ($isBackOffice): ?>

<!-- ======================================================================
     Back Office shell — horizontal top bar + marble canvas
     ====================================================================== -->
<div class="bo-shell fo-main">
    <header class="bo-topbar">
        <div class="bo-topbar-inner">
            <a class="bo-brand" href="index.php?page=dashboard" aria-label="MedLink Back Office — tableau de bord">
                <img src="Views/assets/img/logo.png" alt="" class="bo-brand-logo" width="50" height="39">
                <span class="bo-brand-tag">Marketplace</span>
            </a>

            <nav class="bo-nav" id="boNav" aria-label="Navigation back office">
                <a href="index.php?page=dashboard" class="bo-nav-link"<?php echo $isDashboard ? ' aria-current="page"' : ''; ?>>
                    <svg class="bo-nav-icon" aria-hidden="true" focusable="false"><use href="#i-chart"></use></svg>
                    <span>Tableau de bord</span>
                </a>
                <a href="index.php?page=admin-produit" class="bo-nav-link"<?php echo $isAdminProduits ? ' aria-current="page"' : ''; ?>>
                    <svg class="bo-nav-icon" aria-hidden="true" focusable="false"><use href="#i-box"></use></svg>
                    <span>Mes produits</span>
                </a>
                <a href="index.php?page=admin-commande" class="bo-nav-link"<?php echo $isAdminCommandes ? ' aria-current="page"' : ''; ?>>
                    <svg class="bo-nav-icon" aria-hidden="true" focusable="false"><use href="#i-inbox"></use></svg>
                    <span>Commandes</span>
                </a>
                <a href="index.php?page=admin-avis" class="bo-nav-link"<?php echo $isAdminAvis ? ' aria-current="page"' : ''; ?>>
                    <svg class="bo-nav-icon" aria-hidden="true" focusable="false"><use href="#i-star"></use></svg>
                    <span>Avis</span>
                </a>
                <a href="index.php?page=admin-facture" class="bo-nav-link"<?php echo $isAdminFactures ? ' aria-current="page"' : ''; ?>>
                    <svg class="bo-nav-icon" aria-hidden="true" focusable="false"><use href="#i-receipt"></use></svg>
                    <span>Factures</span>
                </a>
            </nav>

            <div class="bo-topbar-actions">
                <?php if ($isLoggedIn): ?>
                    <a class="bo-store-link" href="<?php echo e(MARKETPLACE_LOGOUT_URL); ?>">
                        <svg aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
                        <span>Déconnexion</span>
                    </a>
                <?php else: ?>
                    <a class="bo-store-link" href="<?php echo e(MARKETPLACE_LOGIN_URL); ?>">
                        <svg aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
                        <span>Se connecter</span>
                    </a>
                <?php endif; ?>
            </div>

            <button type="button" class="bo-nav-toggle" id="boNavToggle"
                    aria-controls="boNav" aria-expanded="false" aria-label="Ouvrir la navigation">
                <span class="bo-toggle-bar"></span>
                <span class="bo-toggle-bar"></span>
                <span class="bo-toggle-bar"></span>
            </button>
        </div>
    </header>

    <main id="contenu" class="bo-main">

<?php else: ?>

<!-- ======================================================================
     Front Office shell — fixed 205px ink-blue sidebar, topbar, marble canvas
     ====================================================================== -->
<div class="app-shell">
    <aside class="left-sidebar" id="sidebar" aria-label="Navigation principale">
        <div class="sidebar-header">
            <a href="index.php?page=accueil" class="sidebar-brand">
                <img src="Views/assets/img/logo.png" alt="MedLink" class="sidebar-logo" width="46" height="39">
                <span class="sidebar-brand-title">MARKETPLACE</span>
            </a>
        </div>

        <nav class="sidebar-nav" aria-label="Menu principal">
            <p class="nav-group-label">MODULES MEDLINK</p>
            <ul class="nav-list">
                <li class="nav-item">
                    <span class="nav-link is-soon" aria-disabled="true" title="Module bientôt disponible">
                        <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-home"></use></svg>
                        <span>Accueil</span>
                        <span class="nav-badge-soon">À venir</span>
                    </span>
                </li>
                <li class="nav-item">
                    <span class="nav-link is-soon" aria-disabled="true" title="Module bientôt disponible">
                        <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-leaf"></use></svg>
                        <span>Nutrition</span>
                        <span class="nav-badge-soon">À venir</span>
                    </span>
                </li>
                <li class="nav-item">
                    <span class="nav-link is-soon" aria-disabled="true" title="Module bientôt disponible">
                        <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-heart"></use></svg>
                        <span>Santé mentale</span>
                        <span class="nav-badge-soon">À venir</span>
                    </span>
                </li>
                <li class="nav-item">
                    <span class="nav-link is-soon" aria-disabled="true" title="Module bientôt disponible">
                        <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-life"></use></svg>
                        <span>Assistance</span>
                        <span class="nav-badge-soon">À venir</span>
                    </span>
                </li>
                <li class="nav-item">
                    <span class="nav-link is-soon" aria-disabled="true" title="Module bientôt disponible">
                        <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-calendar"></use></svg>
                        <span>Rendez-vous</span>
                        <span class="nav-badge-soon">À venir</span>
                    </span>
                </li>

                <!-- Active module pill + indented submenu -->
                <li class="nav-item nav-item-module">
                    <a href="index.php?page=accueil" class="nav-module-pill" aria-expanded="true">
                        <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-store"></use></svg>
                        <span>Marketplace</span>
                        <svg class="nav-chevron" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                    </a>

                    <ul class="nav-submenu" aria-label="Sous-menu Marketplace">
                        <li>
                            <a href="index.php?page=accueil" class="nav-sublink"<?php echo $isAccueil ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-subicon" aria-hidden="true" focusable="false"><use href="#i-home"></use></svg>
                                <span>Accueil</span>
                            </a>
                        </li>
                        <li>
                            <a href="index.php?page=produit" class="nav-sublink"<?php echo $isCatalogue ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-subicon" aria-hidden="true" focusable="false"><use href="#i-grid"></use></svg>
                                <span>Catalogue</span>
                            </a>
                        </li>
                        <li>
                            <a href="index.php?page=commande" class="nav-sublink"<?php echo $isCommandes ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-subicon" aria-hidden="true" focusable="false"><use href="#i-inbox"></use></svg>
                                <span>Mes commandes</span>
                                <?php if ($orderCount > 0): ?>
                                    <span class="nav-badge" aria-label="<?php echo e((string) $orderCount); ?> commande(s)"><?php echo e((string) $orderCount); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li>
                            <a href="index.php?page=panier" class="nav-sublink"<?php echo $isCart ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-subicon" aria-hidden="true" focusable="false"><use href="#i-cart"></use></svg>
                                <span>Mon panier</span>
                                <?php if ($cartCount > 0): ?>
                                    <span class="nav-badge" aria-label="<?php echo e((string) $cartCount); ?> article(s)"><?php echo e((string) $cartCount); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li>
                            <a href="index.php?page=facture" class="nav-sublink"<?php echo $isFactures ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-subicon" aria-hidden="true" focusable="false"><use href="#i-receipt"></use></svg>
                                <span>Mes factures</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

            <p class="nav-group-label">COMPTE</p>
            <ul class="nav-list">
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a href="<?php echo e(MARKETPLACE_LOGOUT_URL); ?>" class="nav-link">
                            <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
                            <span>Déconnexion</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="<?php echo e(MARKETPLACE_LOGIN_URL); ?>" class="nav-link">
                            <svg class="nav-icon" aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
                            <span>Se connecter</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="sidebar-foot">
            <p>MedLink — Plateforme santé</p>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <div class="app-column fo-main">
        <!-- Top utility bar -->
        <header class="fo-topbar">
            <div class="fo-topbar-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle"
                        aria-controls="sidebar" aria-expanded="false" aria-label="Ouvrir le menu">
                    <span class="toggle-bar"></span>
                    <span class="toggle-bar"></span>
                    <span class="toggle-bar"></span>
                </button>
            </div>

            <div class="fo-topbar-actions">
                <div class="lang-switch" role="group" aria-label="Langue d'affichage">
                    <button type="button" class="lang-pill is-active" data-lang="fr" aria-pressed="true">FR</button>
                    <button type="button" class="lang-pill" data-lang="ar" aria-pressed="false">AR</button>
                    <button type="button" class="lang-pill" data-lang="en" aria-pressed="false">EN</button>
                </div>

                <button type="button" class="senior-mode-btn" id="seniorModeBtn" aria-pressed="false">
                    <svg aria-hidden="true" focusable="false"><use href="#i-eye"></use></svg>
                    <span>Mode senior</span>
                </button>

                <div class="notif-wrap">
                    <button type="button" class="notif-bell-btn" id="notifBtn"
                            aria-haspopup="true" aria-expanded="false" aria-label="Notifications">
                        <svg aria-hidden="true" focusable="false"><use href="#i-bell"></use></svg>
                        <span class="notif-dot" aria-hidden="true"></span>
                    </button>
                    <div class="notif-popover" id="notifPopover" role="region" aria-label="Notifications Marketplace" hidden>
                        <p class="notif-popover-title">Notifications</p>
                        <ul class="notif-list">
                            <li>Livraison offerte dès <?php echo e(formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE)); ?> HT.</li>
                            <?php foreach ($activePromos as $activePromo): ?>
                                <li>Code promo actif : <strong><?php echo e($activePromo['code'] ?? ''); ?></strong> (-<?php echo (int) ($activePromo['pourcentage'] ?? 0); ?> %).</li>
                            <?php endforeach; ?>
                            <?php if ($cartCount > 0): ?>
                                <li><a href="index.php?page=panier"><?php echo e((string) $cartCount); ?> article(s) dans votre panier.</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </header>

        <main id="contenu" class="module-main">
<?php endif; ?>
