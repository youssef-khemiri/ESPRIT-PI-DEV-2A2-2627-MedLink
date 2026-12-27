<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office dashboard action: period-scoped KPIs, charts and activity tables.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/LigneCommande.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Models/CodePromo.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DashboardMarketplace')) {
    final class DashboardMarketplace
    {
        /** @var array<string, string> */
        private const PERIOD_LABELS = [
            '7j' => '7 jours',
            '30j' => '30 jours',
            '90j' => '90 jours',
            '12m' => '12 mois',
            'tout' => 'Tout',
        ];

        /** @var array<int, string> */
        private const FRENCH_MONTHS = [
            1 => 'janv.',
            2 => 'févr.',
            3 => 'mars',
            4 => 'avr.',
            5 => 'mai',
            6 => 'juin',
            7 => 'juil.',
            8 => 'août',
            9 => 'sept.',
            10 => 'oct.',
            11 => 'nov.',
            12 => 'déc.',
        ];

        public function run(): void
        {
            $rawPeriode = isset($_GET['periode']) && is_string($_GET['periode'])
                ? strtolower(trim($_GET['periode']))
                : '30j';
            $periode = array_key_exists($rawPeriode, self::PERIOD_LABELS) ? $rawPeriode : '30j';

            $window = self::resolveWindow($periode);
            $from = $window['from'];
            $to = $window['to'];

            $kpis = Commande::statsKpis($from, $to);
            $prevKpis = $window['comparable']
                ? Commande::statsKpis($window['prevFrom'], $window['prevTo'])
                : null;

            $trends = [
                'ca' => self::computeTrend(
                    (float) $kpis['ca'],
                    $prevKpis !== null ? (float) $prevKpis['ca'] : 0.0,
                    $window['comparable']
                ),
                'commandes' => self::computeTrend(
                    (float) $kpis['commandes_valides'],
                    $prevKpis !== null ? (float) $prevKpis['commandes_valides'] : 0.0,
                    $window['comparable']
                ),
                'panier_moyen' => self::computeTrend(
                    (float) $kpis['panier_moyen'],
                    $prevKpis !== null ? (float) $prevKpis['panier_moyen'] : 0.0,
                    $window['comparable']
                ),
                'taux_annulation' => self::computeTrend(
                    (float) $kpis['taux_annulation'],
                    $prevKpis !== null ? (float) $prevKpis['taux_annulation'] : 0.0,
                    $window['comparable']
                ),
            ];

            $stockSummary = Produit::stockSummary(MARKETPLACE_STOCK_FAIBLE);
            $ratingDistribution = Avis::distribution($from, $to);
            $facturesCount = Facture::countInPeriod($from, $to);

            $rawSeries = Commande::revenueSeries($window['granularity'], $from, $to);
            $timeSeries = self::buildZeroFilledSeries(
                $rawSeries,
                $window['granularity'],
                $window['fromDate'],
                $window['toDate']
            );

            $statusCounts = Commande::countByStatus($from, $to);
            $statusTotal = array_sum($statusCounts);

            $categorySalesRaw = LigneCommande::salesByCategory($from, $to);
            $categoryLabels = [];
            $categoryRevenues = [];
            $categoryQuantities = [];
            foreach ($categorySalesRaw as $catRow) {
                $categoryLabels[] = marketplace_produit_category_label($catRow['categorie']);
                $categoryRevenues[] = round((float) $catRow['ca_lignes'], 3);
                $categoryQuantities[] = (int) $catRow['quantite_vendue'];
            }

            $topProductsRaw = LigneCommande::topProducts(5, $from, $to);
            $topProductLabels = [];
            $topProductQuantities = [];
            $topProductRevenues = [];
            foreach ($topProductsRaw as $prodRow) {
                $topProductLabels[] = (string) $prodRow['nom_produit'];
                $topProductQuantities[] = (int) $prodRow['quantite_vendue'];
                $topProductRevenues[] = round((float) $prodRow['ca_lignes'], 3);
            }

            $charts = [
                'revenueOrders' => [
                    'hasData' => $rawSeries !== [],
                    'labels' => $timeSeries['labels'],
                    'revenues' => $timeSeries['revenues'],
                    'orders' => $timeSeries['orders'],
                ],
                'statusBreakdown' => [
                    'hasData' => $statusTotal > 0,
                    'labels' => array_keys($statusCounts),
                    'counts' => array_values($statusCounts),
                ],
                'categorySales' => [
                    'hasData' => $categorySalesRaw !== [],
                    'labels' => $categoryLabels,
                    'revenues' => $categoryRevenues,
                    'quantities' => $categoryQuantities,
                ],
                'topProducts' => [
                    'hasData' => $topProductsRaw !== [],
                    'labels' => $topProductLabels,
                    'quantities' => $topProductQuantities,
                    'revenues' => $topProductRevenues,
                ],
                'ratingDistribution' => [
                    'hasData' => (int) $ratingDistribution['total'] > 0,
                    'labels' => ['1 ★', '2 ★', '3 ★', '4 ★', '5 ★'],
                    'counts' => array_values($ratingDistribution['counts']),
                ],
                'stockHealth' => [
                    'hasData' => (int) $stockSummary['total'] > 0,
                    'labels' => ['En stock', 'Stock faible', 'Rupture'],
                    'counts' => [
                        (int) $stockSummary['in_stock'],
                        (int) $stockSummary['low_stock'],
                        (int) $stockSummary['out_of_stock'],
                    ],
                ],
            ];

            $dernieresCommandes = Commande::latest(5, $from, $to);
            $derniersAvis = Avis::latest(5, $from, $to);
            $alertesStock = Produit::lowStock(MARKETPLACE_STOCK_FAIBLE, 5);
            $codesPromo = array_slice(CodePromo::all(), 0, 5);

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/DashboardMarketplace.php',
                'Tableau de bord',
                'dashboard',
                [
                    'periode' => $periode,
                    'periodLabels' => self::PERIOD_LABELS,
                    'rangeLabel' => $window['rangeLabel'],
                    'kpis' => $kpis,
                    'trends' => $trends,
                    'stockSummary' => $stockSummary,
                    'ratingSummary' => $ratingDistribution,
                    'facturesCount' => $facturesCount,
                    'charts' => $charts,
                    'dernieresCommandes' => $dernieresCommandes,
                    'derniersAvis' => $derniersAvis,
                    'alertesStock' => $alertesStock,
                    'codesPromo' => $codesPromo,
                    'extraScripts' => [
                        marketplace_asset_url('Views/assets/lib/chartjs/chart.umd.js'),
                        marketplace_asset_url('Views/assets/js/dashboard-charts.js'),
                    ],
                ]
            );
        }

        /**
         * Resolve current and previous equal-length date windows for a selected period.
         *
         * @return array{
         *     from: ?string,
         *     to: ?string,
         *     prevFrom: ?string,
         *     prevTo: ?string,
         *     fromDate: ?DateTimeImmutable,
         *     toDate: DateTimeImmutable,
         *     granularity: string,
         *     comparable: bool,
         *     rangeLabel: string
         * }
         */
        private static function resolveWindow(string $periode): array
        {
            $today = new DateTimeImmutable('today');

            if ($periode === 'tout') {
                return [
                    'from' => null,
                    'to' => null,
                    'prevFrom' => null,
                    'prevTo' => null,
                    'fromDate' => null,
                    'toDate' => $today,
                    'granularity' => 'month',
                    'comparable' => false,
                    'rangeLabel' => 'Historique complet',
                ];
            }

            $fromDate = match ($periode) {
                '7j' => $today->modify('-6 days'),
                '90j' => $today->modify('-89 days'),
                '12m' => $today->modify('first day of -11 months'),
                default => $today->modify('-29 days'),
            };
            $granularity = $periode === '12m' ? 'month' : 'day';

            $daysCount = (int) $fromDate->diff($today)->days + 1;
            $prevToDate = $fromDate->modify('-1 day');
            $prevFromDate = $prevToDate->modify('-' . ($daysCount - 1) . ' days');

            return [
                'from' => $fromDate->format('Y-m-d'),
                'to' => $today->format('Y-m-d'),
                'prevFrom' => $prevFromDate->format('Y-m-d'),
                'prevTo' => $prevToDate->format('Y-m-d'),
                'fromDate' => $fromDate,
                'toDate' => $today,
                'granularity' => $granularity,
                'comparable' => true,
                'rangeLabel' => 'Du ' . $fromDate->format('d/m/Y') . ' au ' . $today->format('d/m/Y'),
            ];
        }

        /**
         * Format percentage delta vs previous equal-length period.
         *
         * @return array{label: string, direction: string}
         */
        private static function computeTrend(float $current, float $previous, bool $comparable): array
        {
            if (!$comparable || $previous <= 0.0) {
                return ['label' => '—', 'direction' => 'neutral'];
            }

            $pct = (($current - $previous) / $previous) * 100.0;
            if (abs($pct) < 0.05) {
                return ['label' => '0,0 %', 'direction' => 'neutral'];
            }

            $sign = $pct > 0 ? '+' : '-';

            return [
                'label' => $sign . number_format(abs($pct), 1, ',', ' ') . ' %',
                'direction' => $pct > 0 ? 'up' : 'down',
            ];
        }

        /**
         * Zero-fill missing day or month buckets for the revenue/orders chart.
         *
         * @param array<int, array{bucket: string, ca: float, commandes: int}> $rawSeries
         * @return array{labels: array<int, string>, revenues: array<int, float>, orders: array<int, int>}
         */
        private static function buildZeroFilledSeries(
            array $rawSeries,
            string $granularity,
            ?DateTimeImmutable $fromDate,
            DateTimeImmutable $toDate
        ): array {
            if ($rawSeries === [] && $fromDate === null) {
                return ['labels' => [], 'revenues' => [], 'orders' => []];
            }

            $indexed = [];
            foreach ($rawSeries as $row) {
                $indexed[$row['bucket']] = $row;
            }

            $labels = [];
            $revenues = [];
            $orders = [];

            if ($granularity === 'month') {
                if ($fromDate !== null) {
                    $cursor = $fromDate->modify('first day of this month');
                    $end = $toDate->modify('first day of this month');
                } else {
                    $firstBucket = (string) $rawSeries[0]['bucket'];
                    $lastRow = $rawSeries[count($rawSeries) - 1];
                    $lastBucket = (string) $lastRow['bucket'];
                    $cursor = DateTimeImmutable::createFromFormat('Y-m-d', $firstBucket . '-01') ?: $toDate->modify('first day of this month');
                    $endFromData = DateTimeImmutable::createFromFormat('Y-m-d', $lastBucket . '-01') ?: $toDate->modify('first day of this month');
                    $endToday = $toDate->modify('first day of this month');
                    $end = $endFromData > $endToday ? $endFromData : $endToday;
                }

                while ($cursor <= $end) {
                    $key = $cursor->format('Y-m');
                    $monthIdx = (int) $cursor->format('n');
                    $labels[] = (self::FRENCH_MONTHS[$monthIdx] ?? $cursor->format('m')) . ' ' . $cursor->format('y');
                    $revenues[] = isset($indexed[$key]) ? round((float) $indexed[$key]['ca'], 3) : 0.0;
                    $orders[] = isset($indexed[$key]) ? (int) $indexed[$key]['commandes'] : 0;
                    $cursor = $cursor->modify('+1 month');
                }

                return ['labels' => $labels, 'revenues' => $revenues, 'orders' => $orders];
            }

            $cursor = $fromDate ?? $toDate;
            while ($cursor <= $toDate) {
                $key = $cursor->format('Y-m-d');
                $labels[] = $cursor->format('d/m');
                $revenues[] = isset($indexed[$key]) ? round((float) $indexed[$key]['ca'], 3) : 0.0;
                $orders[] = isset($indexed[$key]) ? (int) $indexed[$key]['commandes'] : 0;
                $cursor = $cursor->modify('+1 day');
            }

            return ['labels' => $labels, 'revenues' => $revenues, 'orders' => $orders];
        }
    }
}
