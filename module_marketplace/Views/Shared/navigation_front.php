<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front Office navigation partial — MEDLINK sticky header + subnav.
 *
 * Expects from header.php: $isAccueil, $isCatalogue, $isCart, $isCommandes,
 * $isFactures, $isLoggedIn, $cartCount, $orderCount, $activePromos.
 */
?>
<div class="fo-shell fo-main">

    <!-- ==================================================================
         Front Office sticky header — #141B2D ink bar, #FF5A4E coral accents
         ================================================================== -->
    <header class="fo-header">
        <div class="fo-header-top">
            <div class="fo-header-top-inner">
                <a class="fo-brand-pill" href="<?php echo e(marketplace_url('index.php?page=accueil')); ?>" aria-label="MedLink Marketplace — accueil">
                    <img src="<?php echo e(marketplace_asset_url('Views/assets/img/logo.png')); ?>" alt="MedLink" class="fo-header-logo" width="42" height="36">
                    <span class="fo-brand-text">
                        <span class="fo-brand-name">MEDLINK</span>
                        <span class="fo-brand-sub">Marketplace</span>
                    </span>
                </a>

                <div class="fo-quick-info" aria-label="Informations boutique">
                    <span>Matériel médical certifié</span>
                    <span aria-hidden="true">·</span>
                    <span>Livraison offerte dès <?php echo e(formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE)); ?> HT</span>
                </div>

                <div class="fo-header-controls">
                    <div class="lang-switch" role="group" aria-label="Langue d'affichage">
                        <button type="button" class="lang-pill is-active" data-lang="fr" aria-pressed="true">FR</button>
                        <button type="button" class="lang-pill" data-lang="ar" aria-pressed="false">AR</button>
                        <button type="button" class="lang-pill" data-lang="en" aria-pressed="false">EN</button>
                    </div>

                    <button type="button" class="senior-toggle-btn" id="seniorModeBtn" aria-pressed="false" aria-label="Mode senior">
                        <svg aria-hidden="true" focusable="false"><use href="#i-eye"></use></svg>
                        <span>Mode senior</span>
                    </button>

                    <div class="notif-wrap">
                        <button type="button" class="fo-notif-bell" id="notifBtn"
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
                                    <li><a href="<?php echo e(marketplace_url('index.php?page=panier')); ?>"><?php echo e((string) $cartCount); ?> article(s) dans votre panier.</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="fo-header-navrow">
            <div class="fo-header-navrow-inner">
                <div class="fo-dropdown" id="foModulesDropdown">
                    <button type="button" class="fo-dropdown-toggle" id="foDropdownBtn" aria-expanded="false" aria-haspopup="true">
                        <svg aria-hidden="true" focusable="false"><use href="#i-grid"></use></svg>
                        <span>Modules MEDLINK</span>
                        <svg class="fo-dropdown-caret" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                    </button>
                    <div class="fo-dropdown-menu" id="foDropdownMenu" hidden>
                        <a href="<?php echo e(MARKETPLACE_USER_BASE_URL . '/index.php?route=home'); ?>" class="fo-dropdown-item">
                            <svg aria-hidden="true" focusable="false"><use href="#i-home"></use></svg>
                            <span>Espace Patient MEDLINK</span>
                        </a>
                        <a href="<?php echo e(marketplace_url('index.php?page=accueil')); ?>" class="fo-dropdown-item is-current">
                            <svg aria-hidden="true" focusable="false"><use href="#i-store"></use></svg>
                            <span>Marketplace Médicale</span>
                        </a>
                        <span class="fo-dropdown-item is-soon" aria-disabled="true">
                            <svg aria-hidden="true" focusable="false"><use href="#i-leaf"></use></svg>
                            <span>Nutrition (À venir)</span>
                        </span>
                        <span class="fo-dropdown-item is-soon" aria-disabled="true">
                            <svg aria-hidden="true" focusable="false"><use href="#i-heart"></use></svg>
                            <span>Santé mentale (À venir)</span>
                        </span>
                        <span class="fo-dropdown-item is-soon" aria-disabled="true">
                            <svg aria-hidden="true" focusable="false"><use href="#i-life"></use></svg>
                            <span>Assistance (À venir)</span>
                        </span>
                        <span class="fo-dropdown-item is-soon" aria-disabled="true">
                            <svg aria-hidden="true" focusable="false"><use href="#i-calendar"></use></svg>
                            <span>Rendez-vous (À venir)</span>
                        </span>
                    </div>
                </div>

                <nav class="fo-nav" id="foNav" aria-label="Navigation principale">
                    <a href="<?php echo e(marketplace_url('index.php?page=accueil')); ?>" class="fo-main-link"<?php echo $isAccueil ? ' aria-current="page"' : ''; ?>>Accueil</a>
                    <a href="<?php echo e(marketplace_url('index.php?page=produit')); ?>" class="fo-main-link"<?php echo $isCatalogue ? ' aria-current="page"' : ''; ?>>Catalogue</a>
                    <a href="<?php echo e(marketplace_url('index.php?page=commande')); ?>" class="fo-main-link"<?php echo $isCommandes ? ' aria-current="page"' : ''; ?>>
                        Mes commandes<?php echo $orderCount > 0 ? ' (' . e((string) $orderCount) . ')' : ''; ?>
                    </a>
                    <a href="<?php echo e(marketplace_url('index.php?page=facture')); ?>" class="fo-main-link"<?php echo $isFactures ? ' aria-current="page"' : ''; ?>>Mes factures</a>
                </nav>

                <div class="fo-navrow-actions">
                    <a href="<?php echo e(marketplace_url('index.php?page=panier')); ?>" class="fo-header-cta">
                        <svg aria-hidden="true" focusable="false"><use href="#i-cart"></use></svg>
                        <span>Mon panier<?php echo $cartCount > 0 ? ' (' . e((string) $cartCount) . ')' : ''; ?></span>
                    </a>

                    <?php if ($isLoggedIn): ?>
                        <form class="fo-account-form" action="<?php echo e(MARKETPLACE_LOGOUT_URL); ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo e(marketplace_csrf_token()); ?>">
                            <button type="submit" class="fo-header-account-btn" aria-label="Déconnexion">
                                <svg aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
                                <span>Déconnexion</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <a class="fo-header-account-btn" href="<?php echo e(MARKETPLACE_LOGIN_URL); ?>" aria-label="Se connecter">
                            <svg aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
                            <span>Se connecter</span>
                        </a>
                    <?php endif; ?>

                    <button type="button" class="fo-nav-toggle" id="foNavToggle"
                            aria-controls="foNav" aria-expanded="false" aria-label="Ouvrir la navigation">
                        <span class="fo-nav-bar"></span>
                        <span class="fo-nav-bar"></span>
                        <span class="fo-nav-bar"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Horizontal white sub-navigation with pill tabs (999px) -->
        <div class="fo-subnav" aria-label="Navigation rapide Marketplace">
            <div class="fo-subnav-inner">
                <a href="<?php echo e(marketplace_url('index.php?page=accueil')); ?>" class="fo-subnav-pill<?php echo $isAccueil ? ' is-active' : ''; ?>">
                    <svg aria-hidden="true" focusable="false"><use href="#i-home"></use></svg>
                    <span>Accueil</span>
                </a>
                <a href="<?php echo e(marketplace_url('index.php?page=produit')); ?>" class="fo-subnav-pill<?php echo $isCatalogue ? ' is-active' : ''; ?>">
                    <svg aria-hidden="true" focusable="false"><use href="#i-grid"></use></svg>
                    <span>Catalogue</span>
                </a>
                <a href="<?php echo e(marketplace_url('index.php?page=panier')); ?>" class="fo-subnav-pill<?php echo $isCart ? ' is-active' : ''; ?>">
                    <svg aria-hidden="true" focusable="false"><use href="#i-cart"></use></svg>
                    <span>Panier<?php echo $cartCount > 0 ? ' (' . e((string) $cartCount) . ')' : ''; ?></span>
                </a>
                <a href="<?php echo e(marketplace_url('index.php?page=commande')); ?>" class="fo-subnav-pill<?php echo $isCommandes ? ' is-active' : ''; ?>">
                    <svg aria-hidden="true" focusable="false"><use href="#i-inbox"></use></svg>
                    <span>Commandes<?php echo $orderCount > 0 ? ' (' . e((string) $orderCount) . ')' : ''; ?></span>
                </a>
                <a href="<?php echo e(marketplace_url('index.php?page=facture')); ?>" class="fo-subnav-pill<?php echo $isFactures ? ' is-active' : ''; ?>">
                    <svg aria-hidden="true" focusable="false"><use href="#i-receipt"></use></svg>
                    <span>Factures</span>
                </a>
            </div>
        </div>
    </header>

    <main id="contenu" class="module-main fo-main-content">
