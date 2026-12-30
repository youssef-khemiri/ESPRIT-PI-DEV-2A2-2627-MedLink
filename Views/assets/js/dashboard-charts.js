/**
 * MedLink Back Office analytics charts (Chart.js 4.x UMD).
 *
 * Reads serialized dashboard data from #dashboardChartsData and colors from
 * CSS custom properties defined in tokens.css — no hard-coded hex values.
 */
(function () {
    'use strict';

    var dataEl = document.getElementById('dashboardChartsData');
    if (!dataEl || typeof window.Chart !== 'function') {
        return;
    }

    var payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
        return;
    }

    var styles = window.getComputedStyle(document.documentElement);
    function token(name, fallback) {
        var val = styles.getPropertyValue(name);
        return val ? val.trim() : fallback;
    }

    var palette = {
        ink: token('--color-ink', 'rgb(20, 27, 45)'),
        inkSoft: token('--chart-ink-fill', 'rgba(20, 27, 45, 0.12)'),
        coral: token('--color-coral', 'rgb(255, 90, 78)'),
        coralSoft: token('--chart-coral-fill', 'rgba(255, 90, 78, 0.16)'),
        coralHighlight: token('--color-coral-highlight', 'rgb(255, 141, 131)'),
        muted: token('--color-muted', 'rgb(91, 101, 122)'),
        border: token('--color-border', 'rgb(230, 225, 215)'),
        white: token('--color-white', 'rgb(255, 255, 255)'),
        success: token('--color-success-text', 'rgb(22, 128, 94)'),
        pending: token('--color-pending-text', 'rgb(154, 106, 20)'),
        info: token('--color-info-text', 'rgb(52, 92, 145)'),
        error: token('--color-error-text', 'rgb(150, 59, 59)'),
        series3: token('--chart-series-3', 'rgb(39, 54, 83)'),
        series4: token('--chart-series-4', 'rgb(52, 92, 145)'),
        series5: token('--chart-series-5', 'rgb(22, 128, 94)'),
        fontBody: token('--font-body', 'sans-serif')
    };

    window.Chart.defaults.font.family = palette.fontBody;
    window.Chart.defaults.color = palette.muted;

    function formatTnd(value) {
        var num = Number(value) || 0;
        return num.toLocaleString('fr-FR', {
            minimumFractionDigits: 3,
            maximumFractionDigits: 3
        }) + ' TND';
    }

    // 1. Chiffre d'affaires & commandes dans le temps
    var revCanvas = document.getElementById('chartRevenueOrders');
    if (revCanvas && payload.revenueOrders && payload.revenueOrders.hasData) {
        new window.Chart(revCanvas, {
            type: 'line',
            data: {
                labels: payload.revenueOrders.labels,
                datasets: [
                    {
                        label: 'Chiffre d\'affaires (TND)',
                        data: payload.revenueOrders.revenues,
                        borderColor: palette.coral,
                        backgroundColor: palette.coralSoft,
                        fill: true,
                        tension: 0.25,
                        pointRadius: 3,
                        yAxisID: 'yRevenue'
                    },
                    {
                        label: 'Commandes',
                        data: payload.revenueOrders.orders,
                        borderColor: palette.ink,
                        backgroundColor: palette.inkSoft,
                        fill: false,
                        tension: 0.2,
                        pointRadius: 3,
                        yAxisID: 'yOrders'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                if (ctx.datasetIndex === 0) {
                                    return ctx.dataset.label + ' : ' + formatTnd(ctx.parsed.y);
                                }
                                return ctx.dataset.label + ' : ' + ctx.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    yRevenue: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: palette.border },
                        ticks: {
                            callback: function (value) {
                                return Number(value).toLocaleString('fr-FR') + ' TND';
                            }
                        }
                    },
                    yOrders: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    // 2. Commandes par statut
    var statusCanvas = document.getElementById('chartStatusBreakdown');
    if (statusCanvas && payload.statusBreakdown && payload.statusBreakdown.hasData) {
        new window.Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: payload.statusBreakdown.labels,
                datasets: [{
                    data: payload.statusBreakdown.counts,
                    backgroundColor: [
                        palette.pending,
                        palette.info,
                        palette.coralHighlight,
                        palette.success,
                        palette.error
                    ],
                    borderColor: palette.white,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // 3. Ventes par catégorie
    var catCanvas = document.getElementById('chartCategorySales');
    if (catCanvas && payload.categorySales && payload.categorySales.hasData) {
        new window.Chart(catCanvas, {
            type: 'bar',
            data: {
                labels: payload.categorySales.labels,
                datasets: [{
                    label: 'Chiffre d\'affaires (TND)',
                    data: payload.categorySales.revenues,
                    backgroundColor: [
                        palette.coral,
                        palette.ink,
                        palette.series3,
                        palette.series4,
                        palette.series5
                    ],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                var qty = payload.categorySales.quantities[ctx.dataIndex] || 0;
                                return formatTnd(ctx.parsed.y) + ' (' + qty + ' u.)';
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        grid: { color: palette.border }
                    }
                }
            }
        });
    }

    // 4. Top 5 produits vendus (barres horizontales)
    var topCanvas = document.getElementById('chartTopProducts');
    if (topCanvas && payload.topProducts && payload.topProducts.hasData) {
        new window.Chart(topCanvas, {
            type: 'bar',
            data: {
                labels: payload.topProducts.labels,
                datasets: [{
                    label: 'Unités vendues',
                    data: payload.topProducts.quantities,
                    backgroundColor: palette.ink,
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                var ca = payload.topProducts.revenues[ctx.dataIndex] || 0;
                                return ctx.parsed.x + ' unité(s) · ' + formatTnd(ca);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: palette.border }
                    },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    // 5. Distribution des notes avis
    var ratingCanvas = document.getElementById('chartRatingDistribution');
    if (ratingCanvas && payload.ratingDistribution && payload.ratingDistribution.hasData) {
        new window.Chart(ratingCanvas, {
            type: 'bar',
            data: {
                labels: payload.ratingDistribution.labels,
                datasets: [{
                    label: 'Avis',
                    data: payload.ratingDistribution.counts,
                    backgroundColor: palette.coral,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: palette.border }
                    }
                }
            }
        });
    }

    // 6. État du stock
    var stockCanvas = document.getElementById('chartStockHealth');
    if (stockCanvas && payload.stockHealth && payload.stockHealth.hasData) {
        new window.Chart(stockCanvas, {
            type: 'doughnut',
            data: {
                labels: payload.stockHealth.labels,
                datasets: [{
                    data: payload.stockHealth.counts,
                    backgroundColor: [
                        palette.success,
                        palette.pending,
                        palette.error
                    ],
                    borderColor: palette.white,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
})();
