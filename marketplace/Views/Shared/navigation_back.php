<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back Office navigation partial — floating white navbar (no sidebar).
 *
 * Layout: body.vx-body > .vx-layout-nosidebar > .vx-main (max-width: 1400px)
 * on #f3f2eb background with floating .vx-navbar (radius 12px, #e6e4d7 border).
 *
 * Expects from header.php: $pageTitle, $isDashboard, $isAdminProduits,
 * $isAdminCommandes, $isAdminAvis, $isAdminFactures, $isLoggedIn.
 */

$boUserName = marketplace_current_user_name() ?? 'Admin';
$boInitial = mb_strtoupper(mb_substr(trim($boUserName), 0, 1));
if ($boInitial === '') {
    $boInitial = 'A';
}
$boSearchQ = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
?>
<div class="vx-layout-nosidebar">
    <div class="vx-main">
        <header class="vx-navbar" aria-label="Navigation Back Office">
            <a class="vx-brand" href="<?php echo e(marketplace_url('index.php?page=dashboard')); ?>" aria-label="MedLink Back Office — tableau de bord">
                <img src="<?php echo e(marketplace_asset_url('Views/assets/img/logo.png')); ?>" alt="MedLink" class="vx-brand-logo" width="38" height="30">
                <span class="vx-brand-text">
                    <span class="vx-brand-name">MEDLINK</span>
                    <span class="vx-brand-sub">Back Office</span>
                </span>
            </a>

            <nav class="vx-nav-links" aria-label="Menu administration">
                <a href="<?php echo e(marketplace_url('index.php?page=dashboard')); ?>" class="vx-top-link<?php echo $isDashboard ? ' is-active' : ''; ?>">Tableau de bord</a>
                <a href="<?php echo e(marketplace_url('index.php?page=admin-produit')); ?>" class="vx-top-link<?php echo $isAdminProduits ? ' is-active' : ''; ?>">Produits</a>
                <a href="<?php echo e(marketplace_url('index.php?page=admin-publication')); ?>" class="vx-top-link<?php echo $isAdminPublications ? ' is-active' : ''; ?>">Publications</a>
                <a href="<?php echo e(marketplace_url('index.php?page=admin-commande')); ?>" class="vx-top-link<?php echo $isAdminCommandes ? ' is-active' : ''; ?>">Commandes</a>
                <a href="<?php echo e(marketplace_url('index.php?page=admin-avis')); ?>" class="vx-top-link<?php echo $isAdminAvis ? ' is-active' : ''; ?>">Avis</a>
                <a href="<?php echo e(marketplace_url('index.php?page=admin-facture')); ?>" class="vx-top-link<?php echo $isAdminFactures ? ' is-active' : ''; ?>">Factures</a>
            </nav>

            <div class="vx-navbar-right">
                <?php if (is_file(__DIR__ . '/../../../views/_lang_switch.php')) { require __DIR__ . '/../../../views/_lang_switch.php'; } ?>
                <form class="vx-search-form" action="<?php echo e(marketplace_url('index.php')); ?>" method="get" role="search" aria-label="Rechercher un produit">
                    <input type="hidden" name="page" value="admin-produit">
                    <input type="search" name="q" class="vx-search-input" value="<?php echo e($boSearchQ); ?>" placeholder="Rechercher un produit…" aria-label="Rechercher un produit">
                </form>

                <?php if (class_exists('UserController')): ?>
                    <a class="vx-btn-sm vx-btn-outline" href="<?php echo e(UserController::frontUrl()); ?>">Voir le site</a>
                    <a class="vx-btn-sm vx-btn-primary" href="<?php echo e(UserController::backUrl()); ?>">Back Office principal</a>
                <?php endif; ?>

                <span class="vx-avatar" title="<?php echo e($boUserName); ?>" aria-label="<?php echo e($boUserName); ?>"><?php echo e($boInitial); ?></span>

                <?php if ($isLoggedIn): ?>
                    <form class="bo-account-form" action="<?php echo e(MARKETPLACE_LOGOUT_URL); ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo e(marketplace_csrf_token()); ?>">
                        <button type="submit" class="vx-btn-sm vx-btn-outline">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a class="vx-btn-sm vx-btn-primary" href="<?php echo e(MARKETPLACE_LOGIN_URL); ?>">Connexion</a>
                <?php endif; ?>
            </div>
        </header>

        <main id="contenu" class="bo-main vx-content">
