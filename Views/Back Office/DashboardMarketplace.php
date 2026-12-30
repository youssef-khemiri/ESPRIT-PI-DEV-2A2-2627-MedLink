<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office analytics dashboard.
 *
 * Expected from the controller: $periode, $periodLabels, $rangeLabel, $kpis,
 * $trends, $stockSummary, $ratingSummary, $facturesCount, $charts,
 * $dernieresCommandes, $derniersAvis, $alertesStock, $codesPromo.
 */

$periode = isset($periode) && is_string($periode) ? $periode : '30j';
$periodLabels = isset($periodLabels) && is_array($periodLabels) ? $periodLabels : [];
$rangeLabel = isset($rangeLabel) && is_string($rangeLabel) ? $rangeLabel : '';
$kpis = isset($kpis) && is_array($kpis) ? $kpis : [];
$trends = isset($trends) && is_array($trends) ? $trends : [];
$stockSummary = isset($stockSummary) && is_array($stockSummary) ? $stockSummary : [];
$ratingSummary = isset($ratingSummary) && is_array($ratingSummary) ? $ratingSummary : [];
$facturesCount = isset($facturesCount) ? (int) $facturesCount : 0;
$charts = isset($charts) && is_array($charts) ? $charts : [];
$dernieresCommandes = isset($dernieresCommandes) && is_array($dernieresCommandes) ? $dernieresCommandes : [];
$derniersAvis = isset($derniersAvis) && is_array($derniersAvis) ? $derniersAvis : [];
$alertesStock = isset($alertesStock) && is_array($alertesStock) ? $alertesStock : [];
$codesPromo = isset($codesPromo) && is_array($codesPromo) ? $codesPromo : [];

$nomClient = static function (array $commande): string {
    $nom = trim((string) ($commande['client_nom'] ?? ''));

    return $nom !== '' ? $nom : 'Client #' . (int) ($commande['id_user'] ?? 0);
};

$statutBadge = static function (string $statut): string {
    return match ($statut) {
        'Confirmée', 'Livrée' => 'bo-status ok',
        'Annulée' => 'bo-status error',
        default => 'bo-status pending',
    };
};

$renderTrend = static function (string $key) use ($trends): string {
    $trend = $trends[$key] ?? ['label' => '—', 'direction' => 'neutral'];
    $direction = (string) ($trend['direction'] ?? 'neutral');
    $label = (string) ($trend['label'] ?? '—');
    $class = match ($direction) {
        'up' => 'bo-trend bo-trend--up',
        'down' => 'bo-trend bo-trend--down',
        default => 'bo-trend bo-trend--neutral',
    };

    return '<span class="' . $class . '" title="Comparaison avec la période précédente">' . e($label) . '</span>';
};

$chartsJson = json_encode(
    $charts,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
if (!is_string($chartsJson)) {
    $chartsJson = '{}';
}

$avgRating = (float) ($ratingSummary['average'] ?? 0.0);
$totalAvisPeriod = (int) ($ratingSummary['total'] ?? 0);
?>
<section class="dashboard-marketplace" aria-labelledby="titre-dashboard">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Pilotage</span>
                <h1 class="bo-title" id="titre-dashboard">Tableau de bord</h1>
                <p class="muted">
                    Statistiques et indicateurs de la Marketplace MedLink
                    <?php if ($rangeLabel !== ''): ?>
                        · <span><?php echo e($rangeLabel); ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="page-head-actions">
                <a class="bo-btn bo-btn-coral" href="<?php echo e(marketplace_url('index.php?page=admin-produit&action=create')); ?>">Nouveau produit</a>
            </div>
        </div>

        <!-- Sélecteur de période -->
        <nav class="bo-period-bar" aria-label="Période d'analyse">
            <span class="bo-period-caption">Période :</span>
            <div class="bo-period-group">
                <?php foreach ($periodLabels as $slug => $label): ?>
                    <a class="bo-period-link<?php echo $periode === $slug ? ' is-active' : ''; ?>"
                       href="<?php echo e(marketplace_url('index.php?page=dashboard&periode=' . e($slug))); ?>"
                       <?php echo $periode === $slug ? 'aria-current="page"' : ''; ?>>
                        <?php echo e($label); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>

        <!-- 8 indicateurs clés -->
        <div class="bo-stats bo-kpi-grid" aria-label="Indicateurs clés de performance">
            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Chiffre d'affaires</span>
                    <?php echo $renderTrend('ca'); ?>
                </div>
                <p class="value"><?php echo e(formatPrix($kpis['ca'] ?? 0)); ?></p>
                <p class="bo-kpi-sub">Hors commandes annulées</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Commandes</span>
                    <?php echo $renderTrend('commandes'); ?>
                </div>
                <p class="value"><?php echo (int) ($kpis['commandes_valides'] ?? 0); ?></p>
                <p class="bo-kpi-sub">Commandes validées</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Panier moyen</span>
                    <?php echo $renderTrend('panier_moyen'); ?>
                </div>
                <p class="value"><?php echo e(formatPrix($kpis['panier_moyen'] ?? 0)); ?></p>
                <p class="bo-kpi-sub">TTC par commande valide</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Taux d'annulation</span>
                    <?php echo $renderTrend('taux_annulation'); ?>
                </div>
                <p class="value"><?php echo e(number_format((float) ($kpis['taux_annulation'] ?? 0), 1, ',', ' ')); ?> %</p>
                <p class="bo-kpi-sub"><?php echo (int) ($kpis['annulees'] ?? 0); ?> sur <?php echo (int) ($kpis['commandes_totales'] ?? 0); ?> commande(s)</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Clients distincts</span>
                </div>
                <p class="value"><?php echo (int) ($kpis['clients_distincts'] ?? 0); ?></p>
                <p class="bo-kpi-sub">Acheteurs actifs sur la période</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Produits au catalogue</span>
                </div>
                <p class="value"><?php echo (int) ($stockSummary['total'] ?? 0); ?></p>
                <p class="bo-kpi-sub"><?php echo (int) ($stockSummary['out_of_stock'] ?? 0); ?> en rupture · <?php echo (int) ($stockSummary['low_stock'] ?? 0); ?> stock faible</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Note moyenne avis</span>
                </div>
                <p class="value"><?php echo $avgRating > 0 ? e(number_format($avgRating, 1, ',', ' ')) . ' / 5' : '—'; ?></p>
                <p class="bo-kpi-sub"><?php echo $totalAvisPeriod; ?> avis sur la période</p>
            </article>

            <article class="bo-stat">
                <div class="bo-kpi-top">
                    <span class="bo-kpi-label">Factures émises</span>
                </div>
                <p class="value"><?php echo $facturesCount; ?></p>
                <p class="bo-kpi-sub">Sur la période sélectionnée</p>
            </article>
        </div>

        <!-- 6 graphiques analytiques -->
        <section class="bo-charts-section" aria-labelledby="titre-graphiques">
            <h2 id="titre-graphiques" class="sr-only">Graphiques statistiques</h2>
            <div class="bo-charts-grid">
                <article class="bo-panel bo-chart-card">
                    <div class="bo-chart-head">
                        <h3 class="card-title">Chiffre d'affaires et commandes dans le temps</h3>
                        <p class="muted small">Évolution hors commandes annulées</p>
                    </div>
                    <?php if (!empty($charts['revenueOrders']['hasData'])): ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="chartRevenueOrders" role="img" aria-label="Graphique du chiffre d'affaires et des commandes dans le temps"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="chart-empty">Aucune donnée pour cette période</p>
                    <?php endif; ?>
                </article>

                <article class="bo-panel bo-chart-card">
                    <div class="bo-chart-head">
                        <h3 class="card-title">Commandes par statut</h3>
                        <p class="muted small">Répartition des 5 statuts dont annulées</p>
                    </div>
                    <?php if (!empty($charts['statusBreakdown']['hasData'])): ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="chartStatusBreakdown" role="img" aria-label="Répartition des commandes par statut"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="chart-empty">Aucune donnée pour cette période</p>
                    <?php endif; ?>
                </article>

                <article class="bo-panel bo-chart-card">
                    <div class="bo-chart-head">
                        <h3 class="card-title">Ventes par catégorie</h3>
                        <p class="muted small">Chiffre d'affaires des lignes vendues (TND)</p>
                    </div>
                    <?php if (!empty($charts['categorySales']['hasData'])): ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="chartCategorySales" role="img" aria-label="Ventes par catégorie en dinars tunisiens"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="chart-empty">Aucune donnée pour cette période</p>
                    <?php endif; ?>
                </article>

                <article class="bo-panel bo-chart-card">
                    <div class="bo-chart-head">
                        <h3 class="card-title">Top 5 produits vendus</h3>
                        <p class="muted small">Quantités commandées hors annulations</p>
                    </div>
                    <?php if (!empty($charts['topProducts']['hasData'])): ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="chartTopProducts" role="img" aria-label="Classement des cinq produits les plus vendus"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="chart-empty">Aucune donnée pour cette période</p>
                    <?php endif; ?>
                </article>

                <article class="bo-panel bo-chart-card">
                    <div class="bo-chart-head">
                        <h3 class="card-title">Distribution des notes avis</h3>
                        <p class="muted small">Nombre d'avis de 1 à 5 étoiles</p>
                    </div>
                    <?php if (!empty($charts['ratingDistribution']['hasData'])): ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="chartRatingDistribution" role="img" aria-label="Distribution des notes d'avis de 1 à 5 étoiles"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="chart-empty">Aucune donnée pour cette période</p>
                    <?php endif; ?>
                </article>

                <article class="bo-panel bo-chart-card">
                    <div class="bo-chart-head">
                        <h3 class="card-title">État du stock</h3>
                        <p class="muted small">Seuil stock faible : <?php echo (int) MARKETPLACE_STOCK_FAIBLE; ?> unités</p>
                    </div>
                    <?php if (!empty($charts['stockHealth']['hasData'])): ?>
                        <div class="chart-canvas-wrap">
                            <canvas id="chartStockHealth" role="img" aria-label="État global du stock du catalogue"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="chart-empty">Aucune donnée pour cette période</p>
                    <?php endif; ?>
                </article>
            </div>
        </section>

        <!-- 4 tables compactes -->
        <div class="bo-tables-grid">
            <!-- Dernières commandes -->
            <section class="bo-table-section" aria-labelledby="titre-dernieres-commandes">
                <div class="section-head">
                    <h2 class="section-title" id="titre-dernieres-commandes">Dernières commandes</h2>
                    <a class="bo-btn bo-btn-light bo-btn-sm" href="<?php echo e(marketplace_url('index.php?page=admin-commande')); ?>">Tout voir</a>
                </div>

                <?php if ($dernieresCommandes === []): ?>
                    <div class="empty">
                        <p class="empty-title">Aucune commande</p>
                        <p>Aucune commande enregistrée sur cette période.</p>
                    </div>
                <?php else: ?>
                    <div class="bo-table-wrap bo-compact-table-wrap">
                        <table class="bo-table">
                            <thead>
                                <tr>
                                    <th scope="col">N°</th>
                                    <th scope="col">Client</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Statut</th>
                                    <th scope="col"><span class="sr-only">Détails</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dernieresCommandes as $commande): ?>
                                    <tr>
                                        <td><?php echo e($commande['numero'] ?? '—'); ?></td>
                                        <td><?php echo e($nomClient($commande)); ?></td>
                                        <td><?php echo e(formatPrix($commande['montant_totale'] ?? 0)); ?></td>
                                        <td>
                                            <span class="<?php echo $statutBadge((string) ($commande['status'] ?? '')); ?>">
                                                <?php echo e($commande['status'] ?? ''); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a class="bo-btn bo-btn-sm"
                                               href="<?php echo e(marketplace_url('index.php?page=admin-commande&action=show&id=' . (int) $commande['id_cmd'])); ?>">
                                                Ouvrir
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Derniers avis -->
            <section class="bo-table-section" aria-labelledby="titre-derniers-avis">
                <div class="section-head">
                    <h2 class="section-title" id="titre-derniers-avis">Derniers avis</h2>
                    <a class="bo-btn bo-btn-light bo-btn-sm" href="<?php echo e(marketplace_url('index.php?page=admin-avis')); ?>">Modérer</a>
                </div>

                <?php if ($derniersAvis === []): ?>
                    <div class="empty">
                        <p class="empty-title">Aucun avis</p>
                        <p>Aucun avis publié sur cette période.</p>
                    </div>
                <?php else: ?>
                    <div class="bo-table-wrap bo-compact-table-wrap">
                        <table class="bo-table">
                            <thead>
                                <tr>
                                    <th scope="col">Produit</th>
                                    <th scope="col">Auteur</th>
                                    <th scope="col">Note</th>
                                    <th scope="col">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($derniersAvis as $avisItem): ?>
                                    <tr>
                                        <td><?php echo e($avisItem['nom_prod'] ?? 'Produit'); ?></td>
                                        <td><?php echo e($avisItem['auteur_nom'] ?? 'Client'); ?></td>
                                        <td><span class="stars" aria-label="<?php echo (int) ($avisItem['note'] ?? 0); ?> sur 5"><?php echo etoiles((float) ($avisItem['note'] ?? 0)); ?></span></td>
                                        <td><?php echo e(date_fr($avisItem['date_creation'] ?? null)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Alertes stock -->
            <section class="bo-table-section" aria-labelledby="titre-stock">
                <div class="section-head">
                    <h2 class="section-title" id="titre-stock">Alertes stock</h2>
                    <a class="bo-btn bo-btn-light bo-btn-sm" href="<?php echo e(marketplace_url('index.php?page=admin-produit')); ?>">Gérer</a>
                </div>

                <?php if ($alertesStock === []): ?>
                    <div class="empty">
                        <p class="empty-title">Stock sain</p>
                        <p>Aucun produit sous le seuil d'alerte (<?php echo (int) MARKETPLACE_STOCK_FAIBLE; ?> unités).</p>
                    </div>
                <?php else: ?>
                    <div class="bo-table-wrap bo-compact-table-wrap">
                        <table class="bo-table">
                            <thead>
                                <tr>
                                    <th scope="col">Produit</th>
                                    <th scope="col">Stock</th>
                                    <th scope="col">Prix</th>
                                    <th scope="col"><span class="sr-only">Action</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alertesStock as $produit): ?>
                                    <?php
                                    $stock = (int) ($produit['stock'] ?? 0);
                                    $stockTone = $stock <= 0 ? 'error' : ($stock <= MARKETPLACE_STOCK_FAIBLE ? 'pending' : 'ok');
                                    $stockLabel = $stock <= 0 ? 'Épuisé' : ($stock <= MARKETPLACE_STOCK_FAIBLE ? 'Stock faible : ' . $stock : 'En stock');
                                    ?>
                                    <tr>
                                        <td><?php echo e($produit['nom_prod'] ?? 'Produit'); ?></td>
                                        <td><span class="bo-status <?php echo $stockTone; ?>"><?php echo e($stockLabel); ?></span></td>
                                        <td><?php echo e(formatPrix($produit['prix'] ?? 0)); ?></td>
                                        <td>
                                            <a class="bo-btn bo-btn-sm"
                                               href="<?php echo e(marketplace_url('index.php?page=admin-produit&action=update&id=' . (int) $produit['id_prod'])); ?>">
                                                Éditer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Codes promo -->
            <section class="bo-table-section" aria-labelledby="titre-promos-bo">
                <div class="section-head">
                    <h2 class="section-title" id="titre-promos-bo">Codes promo</h2>
                </div>

                <?php if ($codesPromo === []): ?>
                    <div class="empty">
                        <p class="empty-title">Aucun code promo</p>
                        <p>Aucun code promotionnel configuré.</p>
                    </div>
                <?php else: ?>
                    <div class="bo-table-wrap bo-compact-table-wrap">
                        <table class="bo-table">
                            <thead>
                                <tr>
                                    <th scope="col">Code</th>
                                    <th scope="col">Remise</th>
                                    <th scope="col">Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($codesPromo as $promo): ?>
                                    <tr>
                                        <td><strong><?php echo e($promo['code'] ?? ''); ?></strong></td>
                                        <td>-<?php echo (int) ($promo['pourcentage'] ?? 0); ?> %</td>
                                        <td>
                                            <span class="bo-status <?php echo !empty($promo['actif']) ? 'ok' : 'error'; ?>">
                                                <?php echo !empty($promo['actif']) ? 'Actif' : 'Inactif'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <script id="dashboardChartsData" type="application/json"><?php echo $chartsJson; ?></script>
</section>
