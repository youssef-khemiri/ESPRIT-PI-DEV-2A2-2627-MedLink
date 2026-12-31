<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Shared document head for every Marketplace view.
 *
 * This file owns only the parts that both interfaces have in common: the
 * <head>, the skip link, the SVG icon sprite and the body class. The office
 * shell itself is delegated to a dedicated navigation partial:
 *
 *   - Front Office : Views/Shared/navigation_front.php (horizontal top header)
 *   - Back Office  : Views/Shared/navigation_back.php  (fixed left sidebar)
 *
 * Editing one side never touches the other.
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
$isVendre = ($currentPage === 'vendre');
$isCart = ($currentPage === 'panier');
$isCommandes = ($currentPage === 'commande');
$isFactures = ($currentPage === 'facture');

// Back Office navigation state.
$isDashboard = ($currentPage === 'dashboard');
$isAdminProduits = ($currentPage === 'admin-produit');
$isAdminPublications = ($currentPage === 'admin-publication');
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
    <link rel="icon" type="image/png" href="<?php echo e(marketplace_asset_url('Views/assets/img/logo.png')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(marketplace_asset_url('Views/assets/css/theme.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(marketplace_asset_url('Views/assets/css/tokens.css')); ?>">
    <?php if ($isBackOffice): ?>
        <link rel="stylesheet" href="<?php echo e(marketplace_asset_url('Views/assets/css/backoffice.css')); ?>">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php else: ?>
        <link rel="stylesheet" href="<?php echo e(marketplace_asset_url('Views/assets/css/style.css')); ?>">
        <link rel="stylesheet" href="<?php echo e(marketplace_asset_url('Views/assets/css/chatbot.css')); ?>">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="<?php echo e(marketplace_asset_url('Views/assets/css/medlink-shop.css')); ?>">
    <?php endif; ?>
    <noscript>
        <style>
            /* Front Office: the top header navigation always stays expanded. */
            @media (max-width: 1160px) {
                .fo-nav { position: static; display: flex; flex-direction: column; max-height: none; }
                .fo-nav-toggle { display: none; }
            }

            /* Back Office: the left sidebar becomes a full-width block. */
            @media (max-width: 1180px) {
                .bo-sidebar { position: static; width: 100%; height: auto; transform: none; visibility: visible; }
                .bo-menu-toggle, .bo-overlay { display: none; }
            }
        </style>
    </noscript>
<?php if (defined('BASE_URL')): ?><script src="<?php echo e(BASE_URL . '/views/assets/i18n.js?v=' . (int) @filemtime(__DIR__ . '/../../../views/assets/i18n.js')); ?>" defer></script><?php endif; ?>
<?php require_once __DIR__ . '/../../../views/shared/theme.php'; medlink_theme($isBackOffice); ?>
</head>
<body class="<?php echo $isBackOffice ? 'vx-body' : 'fo-body theme-' . e($theme); ?>">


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

<?php
// Delegate the shell (navigation + opening <main>) to the office partial.
if ($isBackOffice) {
    require __DIR__ . '/navigation_back.php';
} else {
    require __DIR__ . '/navigation_front.php';
}
