<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Product catalogue.
 *
 * Expected from the controller: $produits, $categories, $filters, $total,
 * $pages, $currentCategorie.
 */

$produits = isset($produits) && is_array($produits) ? $produits : [];
$categories = isset($categories) && is_array($categories) ? $categories : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$total = isset($total) ? (int) $total : count($produits);
$pages = isset($pages) ? max(1, (int) $pages) : 1;
$currentCategorie = isset($currentCategorie) ? $currentCategorie : '';

$currentPageNumber = max(1, (int) ($filters['page'] ?? 1));
$activeFilters = 0;
foreach (['q', 'categorie', 'prix_min', 'prix_max'] as $key) {
    if (($filters[$key] ?? '') !== '') {
        $activeFilters++;
    }
}
if (!empty($filters['dispo'])) {
    $activeFilters++;
}

/**
 * Build a catalogue URL that keeps the active filters.
 *
 * @param array<string, mixed> $overrides
 */
$catalogueUrl = static function (array $overrides = []) use ($filters): string {
    $params = [
        'page' => 'produit',
        'q' => (string) ($filters['q'] ?? ''),
        'categorie' => (string) ($filters['categorie'] ?? ''),
        'prix_min' => (string) ($filters['prix_min'] ?? ''),
        'prix_max' => (string) ($filters['prix_max'] ?? ''),
        'dispo' => !empty($filters['dispo']) ? '1' : '',
        'tri' => (string) ($filters['tri'] ?? 'recent'),
    ];

    foreach ($overrides as $key => $value) {
        $params[$key] = $value;
    }

    $params = array_filter(
        $params,
        static fn (mixed $value): bool => $value !== '' && $value !== null
    );

    return marketplace_url('index.php?' . http_build_query($params)) . '#resultats';
};
?>
<section class="module-section" aria-labelledby="titre-catalogue">
    <div class="container">
        <div class="fo-page-header">
            <div>
                <h1 id="titre-catalogue" class="module-title">Catalogue matériel médical</h1>
                <p class="fo-page-subtitle">
                    <?php echo $total; ?> produit<?php echo $total > 1 ? 's' : ''; ?> disponible<?php echo $total > 1 ? 's' : ''; ?>
                    <?php if ($activeFilters > 0): ?>
                        · <?php echo $activeFilters; ?> filtre<?php echo $activeFilters > 1 ? 's' : ''; ?> actif<?php echo $activeFilters > 1 ? 's' : ''; ?>
                    <?php else: ?>
                        · Commandez en ligne vos dispositifs médicaux et équipements de suivi.
                    <?php endif; ?>
                </p>
            </div>
            <div class="page-head-actions">
                <?php if ($activeFilters > 0): ?>
                    <a class="btn btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Réinitialiser</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="fo-hero-banner" role="region" aria-label="Présentation Marketplace">
            <div class="fo-hero-icon" aria-hidden="true">
                <svg><use href="#i-store"></use></svg>
            </div>
            <p class="fo-hero-text">
                Livraison offerte dès <strong><?php echo e(formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE)); ?></strong> HT — équipements certifiés et facturation immédiate en dinar tunisien.
            </p>
        </div>

        <!-- Recherche et filtres : après un filtrage, la page s'ouvre ici pour montrer les produits trouvés -->
        <div class="step-card step-card--compact" id="resultats" style="scroll-margin-top:80px;">
            <form class="filter-bar" action="<?php echo e(marketplace_url('index.php')); ?>#resultats" method="get" role="search" aria-label="Filtrer le catalogue">
                <input type="hidden" name="page" value="produit">

                <div class="filter-field filter-field--grow">
                    <label for="f-q">Rechercher</label>
                    <input class="input" type="search" id="f-q" name="q"
                           value="<?php echo e($filters['q'] ?? ''); ?>"
                           placeholder="Nom ou description…">
                </div>

                <div class="filter-field">
                    <label for="f-categorie">Catégorie</label>
                    <select class="input" id="f-categorie" name="categorie">
                        <option value="">Toutes</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo e($cat); ?>"<?php echo ($filters['categorie'] ?? '') === $cat ? ' selected' : ''; ?>>
                                <?php echo e(marketplace_produit_category_label($cat)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field filter-field--prix">
                    <label for="f-prix-min">Prix min. (TND)</label>
                    <input class="input" type="number" step="0.001" min="0" id="f-prix-min" name="prix_min"
                           value="<?php echo e($filters['prix_min'] ?? ''); ?>" placeholder="0,000">
                </div>

                <div class="filter-field filter-field--prix">
                    <label for="f-prix-max">Prix max. (TND)</label>
                    <input class="input" type="number" step="0.001" min="0" id="f-prix-max" name="prix_max"
                           value="<?php echo e($filters['prix_max'] ?? ''); ?>" placeholder="1000,000">
                </div>

                <div class="filter-field">
                    <label for="f-tri">Trier par</label>
                    <select class="input" id="f-tri" name="tri">
                        <option value="recent"<?php echo ($filters['tri'] ?? '') === 'recent' ? ' selected' : ''; ?>>Plus récents</option>
                        <option value="prix_asc"<?php echo ($filters['tri'] ?? '') === 'prix_asc' ? ' selected' : ''; ?>>Prix croissant</option>
                        <option value="prix_desc"<?php echo ($filters['tri'] ?? '') === 'prix_desc' ? ' selected' : ''; ?>>Prix décroissant</option>
                        <option value="note"<?php echo ($filters['tri'] ?? '') === 'note' ? ' selected' : ''; ?>>Mieux notés</option>
                    </select>
                </div>

                <div class="filter-field filter-field--check">
                    <label class="checkbox">
                        <input type="checkbox" name="dispo" value="1"<?php echo !empty($filters['dispo']) ? ' checked' : ''; ?>>
                        <span>En stock uniquement</span>
                    </label>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Filtrer</button>
                </div>
            </form>
        </div>

        <?php if ($categories !== []): ?>
            <div class="amount-chips" aria-label="Filtrer par catégorie">
                <a class="amount-chip <?php echo $currentCategorie === '' ? 'active' : ''; ?>"
                   href="<?php echo e($catalogueUrl(['categorie' => '', 'p' => 1])); ?>">Toutes</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="amount-chip <?php echo $currentCategorie === $cat ? 'active' : ''; ?>"
                       href="<?php echo e($catalogueUrl(['categorie' => $cat, 'p' => 1])); ?>">
                        <?php echo e(marketplace_produit_category_label($cat)); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($produits)): ?>
            <?php if ($activeFilters > 0): ?>
                <div class="empty">
                    <p class="empty-title">Aucun produit ne correspond</p>
                    <p>Modifiez vos critères ou explorez tout le catalogue.</p>
                    <a class="btn btn-primary" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Voir tout le catalogue</a>
                </div>
            <?php else: ?>
                <div class="empty">
                    <p class="empty-title">Le catalogue est vide pour le moment.</p>
                    <p>Les équipements médicaux publiés apparaîtront ici.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="grid-4">
                <?php foreach ($produits as $produit): ?>
                    <?php echo marketplace_render_product_card($produit); ?>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Pagination du catalogue">
                    <?php if ($currentPageNumber > 1): ?>
                        <a class="pagination-link" rel="prev" href="<?php echo e($catalogueUrl(['p' => $currentPageNumber - 1])); ?>">← Précédent</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="pagination-link<?php echo $i === $currentPageNumber ? ' active' : ''; ?>"
                           href="<?php echo e($catalogueUrl(['p' => $i])); ?>"
                           <?php echo $i === $currentPageNumber ? 'aria-current="page"' : ''; ?>><?php echo $i; ?></a>
                    <?php endfor; ?>

                    <?php if ($currentPageNumber < $pages): ?>
                        <a class="pagination-link" rel="next" href="<?php echo e($catalogueUrl(['p' => $currentPageNumber + 1])); ?>">Suivant →</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
