<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office landing page.
 *
 * Expected from the controller: $totalProduits, $categories, $nouveautes,
 * $mieuxNotes, $meilleuresVentes, $promos.
 */

$totalProduits = isset($totalProduits) ? (int) $totalProduits : 0;
$categories = isset($categories) && is_array($categories) ? $categories : [];
$nouveautes = isset($nouveautes) && is_array($nouveautes) ? $nouveautes : [];
$mieuxNotes = isset($mieuxNotes) && is_array($mieuxNotes) ? $mieuxNotes : [];
$meilleuresVentes = isset($meilleuresVentes) && is_array($meilleuresVentes) ? $meilleuresVentes : [];
$promos = isset($promos) && is_array($promos) ? $promos : [];
?>
<section class="home-page" aria-labelledby="titre-accueil">
    <div class="container">
        <!-- 1. Hero -->
        <div class="home-hero">
            <div class="home-hero-copy">
                <p class="home-eyebrow">MedLink · Équipements médicaux</p>
                <h1 id="titre-accueil" class="home-hero-title">
                    Matériel médical certifié, livré avec sérénité.
                </h1>
                <p class="home-hero-subtitle">
                    Commandez vos équipements de santé et d'autonomie en dinar tunisien, suivez vos livraisons et téléchargez vos factures en quelques clics. Livraison offerte dès <?php echo e(formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE)); ?> HT.
                </p>

                <div class="home-hero-actions">
                    <a class="btn btn-primary" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Voir le catalogue</a>
                    <button type="button" class="btn home-btn-assistant" data-open-chatbot>
                        Parler à l'assistant
                    </button>
                </div>

                <form class="home-search-form" action="<?php echo e(marketplace_url('index.php')); ?>" method="get" role="search" aria-label="Rechercher un produit sur la boutique">
                    <input type="hidden" name="page" value="produit">
                    <label class="sr-only" for="home-search-q">Rechercher un équipement médical</label>
                    <input class="input home-search-input"
                           type="search"
                           id="home-search-q"
                           name="q"
                           placeholder="Rechercher un fauteuil, lit médical, concentrateur d'oxygène…">
                    <button type="submit" class="btn btn-primary home-search-submit">Rechercher</button>
                </form>
            </div>
        </div>

        <!-- 2. Catégories -->
        <?php if ($categories !== []): ?>
            <section class="home-section" aria-labelledby="titre-categories">
                <div class="section-head">
                    <div>
                        <p class="module-eyebrow">Parcourir par besoin</p>
                        <h2 id="titre-categories" class="section-title">Catégories</h2>
                    </div>
                    <a class="btn btn-small btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Tout voir</a>
                </div>

                <div class="home-categories-grid">
                    <?php foreach ($categories as $catRow): ?>
                        <?php
                        $catSlug = (string) ($catRow['categorie'] ?? '');
                        $catCount = (int) ($catRow['nb_produits'] ?? 0);
                        if ($catSlug === '' || $catCount <= 0) {
                            continue;
                        }
                        ?>
                        <a class="home-category-card"
                           href="<?php echo e(marketplace_url('index.php?page=produit&categorie=' . e(rawurlencode($catSlug)))); ?>">
                            <span class="home-category-icon" aria-hidden="true">
                                <svg><use href="#i-grid"></use></svg>
                            </span>
                            <span class="home-category-body">
                                <span class="home-category-name"><?php echo e(marketplace_produit_category_label($catSlug)); ?></span>
                                <span class="home-category-count">
                                    <?php echo $catCount; ?> produit<?php echo $catCount > 1 ? 's' : ''; ?>
                                </span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- 3-5. Produits (ou état vide propre) -->
        <?php if ($totalProduits === 0): ?>
            <section class="home-section" aria-labelledby="titre-catalogue-preparation">
                <div class="empty">
                    <h2 id="titre-catalogue-preparation" class="empty-title">Catalogue à venir</h2>
                    <p>Le catalogue est en cours de préparation. Revenez bientôt.</p>
                    <button type="button" class="btn btn-primary" data-open-chatbot>Poser une question à l'assistant</button>
                </div>
            </section>
        <?php else: ?>
            <?php if ($nouveautes !== []): ?>
                <section class="home-section" aria-labelledby="titre-nouveautes">
                    <div class="section-head">
                        <div>
                            <p class="module-eyebrow">Derniers ajouts</p>
                            <h2 id="titre-nouveautes" class="section-title">Nouveautés</h2>
                        </div>
                        <a class="btn btn-small btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit&tri=recent')); ?>">Tout voir</a>
                    </div>
                    <div class="grid-4">
                        <?php foreach ($nouveautes as $produit): ?>
                            <?php echo marketplace_render_product_card($produit); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($mieuxNotes !== []): ?>
                <section class="home-section" aria-labelledby="titre-mieux-notes">
                    <div class="section-head">
                        <div>
                            <p class="module-eyebrow">Avis vérifiés</p>
                            <h2 id="titre-mieux-notes" class="section-title">Mieux notés</h2>
                        </div>
                        <a class="btn btn-small btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit&tri=note')); ?>">Voir le classement</a>
                    </div>
                    <div class="grid-4">
                        <?php foreach ($mieuxNotes as $produit): ?>
                            <?php echo marketplace_render_product_card($produit); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($meilleuresVentes !== []): ?>
                <section class="home-section" aria-labelledby="titre-meilleures-ventes">
                    <div class="section-head">
                        <div>
                            <p class="module-eyebrow">Les plus commandés</p>
                            <h2 id="titre-meilleures-ventes" class="section-title">Meilleures ventes</h2>
                        </div>
                        <a class="btn btn-small btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Explorer le catalogue</a>
                    </div>
                    <div class="grid-4">
                        <?php foreach ($meilleuresVentes as $produit): ?>
                            <?php echo marketplace_render_product_card($produit); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>

        <!-- 6. Bandeau avantages -->
        <section class="home-section" aria-labelledby="titre-avantages">
            <h2 id="titre-avantages" class="sr-only">Engagements MedLink Marketplace</h2>
            <div class="home-benefits-grid">
                <article class="home-benefit-card">
                    <div class="home-benefit-icon" aria-hidden="true">
                        <svg><use href="#i-box"></use></svg>
                    </div>
                    <div>
                        <h3 class="home-benefit-title">Livraison offerte dès <?php echo e(formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE)); ?></h3>
                        <p class="home-benefit-text">En dessous du seuil HT, tarif unique transparent de <?php echo e(formatPrix(MARKETPLACE_FRAIS_LIVRAISON)); ?>.</p>
                    </div>
                </article>

                <article class="home-benefit-card">
                    <div class="home-benefit-icon" aria-hidden="true">
                        <svg><use href="#i-receipt"></use></svg>
                    </div>
                    <div>
                        <h3 class="home-benefit-title">Facturation claire en TND</h3>
                        <p class="home-benefit-text">Détail HT, TVA 19 % et facture PDF téléchargeable dès validation de votre commande.</p>
                    </div>
                </article>

                <article class="home-benefit-card">
                    <div class="home-benefit-icon" aria-hidden="true">
                        <svg><use href="#i-life"></use></svg>
                    </div>
                    <div>
                        <h3 class="home-benefit-title">Accompagnement dédié</h3>
                        <p class="home-benefit-text">Un assistant disponible à tout moment pour orienter vos choix et suivre vos commandes.</p>
                    </div>
                </article>
            </div>
        </section>

        <!-- 7. Bandeau promo -->
        <?php if ($promos !== []): ?>
            <section class="home-section" aria-labelledby="titre-promos">
                <div class="home-promo-banner">
                    <div class="home-promo-head">
                        <p class="module-eyebrow">Offres en cours</p>
                        <h2 id="titre-promos" class="section-title">Codes promo actifs</h2>
                        <p class="muted">Saisissez l'un de ces codes dans votre panier avant de valider votre commande.</p>
                    </div>
                    <div class="home-promo-chips">
                        <?php foreach ($promos as $promo): ?>
                            <a class="home-promo-pill" href="<?php echo e(marketplace_url('index.php?page=panier')); ?>">
                                <span class="home-promo-code"><?php echo e($promo['code'] ?? ''); ?></span>
                                <span class="home-promo-discount">-<?php echo (int) ($promo['pourcentage'] ?? 0); ?> %</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- 8. Comment ça marche -->
        <section class="home-section" aria-labelledby="titre-comment-ca-marche">
            <div class="section-head">
                <div>
                    <p class="module-eyebrow">En 3 étapes simples</p>
                    <h2 id="titre-comment-ca-marche" class="section-title">Comment ça marche</h2>
                </div>
            </div>

            <div class="home-steps-grid">
                <article class="step-card home-step-card">
                    <div class="step-card-head">
                        <span class="step-badge" aria-hidden="true">1</span>
                        <div>
                            <h3 class="step-title">Choisissez votre équipement</h3>
                            <p class="step-subtitle">Catalogue médical vérifié</p>
                        </div>
                    </div>
                    <p class="home-step-text">Filtrez par catégorie, prix ou disponibilité en stock et consultez les avis des patients.</p>
                </article>

                <article class="step-card home-step-card">
                    <div class="step-card-head">
                        <span class="step-badge" aria-hidden="true">2</span>
                        <div>
                            <h3 class="step-title">Validez votre panier</h3>
                            <p class="step-subtitle">Calcul HT, TVA et promo</p>
                        </div>
                    </div>
                    <p class="home-step-text">Ajustez vos quantités, appliquez un code promo actif et vérifiez la livraison en TND.</p>
                </article>

                <article class="step-card home-step-card">
                    <div class="step-card-head">
                        <span class="step-badge" aria-hidden="true">3</span>
                        <div>
                            <h3 class="step-title">Suivez et téléchargez</h3>
                            <p class="step-subtitle">Commande &amp; facture PDF</p>
                        </div>
                    </div>
                    <p class="home-step-text">Suivez l'avancement de votre commande et téléchargez votre facture PDF depuis votre espace.</p>
                </article>
            </div>
        </section>
    </div>
</section>
