<?php
$hero = [
    'title' => "Tableau de bord d'impact social & Gestion des dons",
    'desc'  => "Pilotez l'impact solidaire en temps réel, filtrez par période, catégorie et ville, validez les dons et suivez les notifications.",
];

$stats         = $stats ?? [];
$filters       = $filters ?? ['periode' => 'all', 'id_cat' => 0, 'ville' => ''];
$categories    = $categories ?? [];
$notifications = $notifications ?? [];

$delaiMin = $stats['delai_moyen_minutes'] ?? null;
if ($delaiMin === null) {
    $delaiText = 'N/A';
} elseif ($delaiMin < 60) {
    $delaiText = $delaiMin . ' min';
} elseif ($delaiMin < 1440) {
    $h = intdiv($delaiMin, 60);
    $m = $delaiMin % 60;
    $delaiText = $h . ' h' . ($m > 0 ? ' ' . $m . ' min' : '');
} else {
    $j = intdiv($delaiMin, 1440);
    $h = intdiv($delaiMin % 1440, 60);
    $delaiText = $j . ' j' . ($h > 0 ? ' ' . $h . ' h' : '');
}

$tauxText     = ($stats['taux_acceptation'] ?? null) !== null ? number_format((float)$stats['taux_acceptation'], 1, ',', ' ') . ' %' : 'N/A';
$tauxReussite = number_format((float)($stats['taux_reussite'] ?? 0), 1, ',', ' ') . ' %';
?>

<!-- Filtres du tableau de bord d'impact social -->
<form class="filter-bar dash-filter-bar" method="get" action="<?= e(BASE_URL . '/admin/') ?>">
    <input type="hidden" name="page" value="don">
    <input type="hidden" name="action" value="index">
    <div class="filter-grid filter-grid-3">
        <div class="filter-field">
            <label for="df-periode">Période</label>
            <select id="df-periode" name="periode">
                <option value="all" <?= ($filters['periode'] ?? 'all') === 'all' ? 'selected' : '' ?>>Toutes les périodes</option>
                <option value="7d" <?= ($filters['periode'] ?? '') === '7d' ? 'selected' : '' ?>>7 derniers jours</option>
                <option value="30d" <?= ($filters['periode'] ?? '') === '30d' ? 'selected' : '' ?>>30 derniers jours</option>
                <option value="6m" <?= ($filters['periode'] ?? '') === '6m' ? 'selected' : '' ?>>6 derniers mois</option>
                <option value="12m" <?= ($filters['periode'] ?? '') === '12m' ? 'selected' : '' ?>>12 derniers mois</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="df-cat">Catégorie</label>
            <select id="df-cat" name="id_cat">
                <option value="0">Toutes les catégories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id_cat'] ?>" <?= (int)($filters['id_cat'] ?? 0) === (int)$c['id_cat'] ? 'selected' : '' ?>><?= e($c['nom_cat']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="df-ville">Ville</label>
            <select id="df-ville" name="ville">
                <option value="">Toutes les villes</option>
                <?php foreach ($stats['villes_list'] ?? [] as $v): ?>
                    <option value="<?= e($v) ?>" <?= ($filters['ville'] ?? '') === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="filter-bottom">
        <span class="muted-txt"><i class="fas fa-database"></i> Données temps réel issues de MySQL</span>
        <div class="filter-actions">
            <button type="submit" class="btn btn-teal btn-sm"><i class="fas fa-filter"></i> Appliquer les filtres</button>
            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('back', 'don')) ?>">Réinitialiser</a>
        </div>
    </div>
</form>

<!-- KPI Cards Impact Social -->
<section class="dash-section">
    <div class="kpi-grid kpi-grid-4">
        <div class="kpi-card">
            <span class="kpi-icon kpi-ink"><i class="fas fa-boxes-stacked"></i></span>
            <div>
                <span class="kpi-label">Dons publiés</span>
                <strong class="kpi-value"><?= (int)($stats['total'] ?? 0) ?></strong>
                <small><?= (int)($stats['total_qte'] ?? 0) ?> unités proposées</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-green"><i class="fas fa-box-open"></i></span>
            <div>
                <span class="kpi-label">Dons distribués</span>
                <strong class="kpi-value"><?= (int)($stats['dons_distribues'] ?? 0) ?></strong>
                <small><?= (int)($stats['quantite_totale_distribuee'] ?? 0) ?> unités remises</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-coral"><i class="fas fa-hands-holding-child"></i></span>
            <div>
                <span class="kpi-label">Bénéficiaires aidés</span>
                <strong class="kpi-value"><?= (int)($stats['beneficiaires_aides'] ?? 0) ?></strong>
                <small>Remises &amp; demandes satisfaites</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-ink"><i class="fas fa-users"></i></span>
            <div>
                <span class="kpi-label">Donateurs actifs</span>
                <strong class="kpi-value"><?= (int)($stats['donateurs_actifs'] ?? 0) ?></strong>
                <small>Contributeurs distincts</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-green"><i class="fas fa-chart-pie"></i></span>
            <div>
                <span class="kpi-label">Taux de réussite</span>
                <strong class="kpi-value"><?= e($tauxReussite) ?></strong>
                <small>Distributions / dons validés</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-amber"><i class="fas fa-clock"></i></span>
            <div>
                <span class="kpi-label">Réservations expirées</span>
                <strong class="kpi-value"><?= (int)($stats['reservations_expirees'] ?? 0) ?></strong>
                <small>Libérées automatiquement (24h)</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-coral"><i class="fas fa-bolt"></i></span>
            <div>
                <span class="kpi-label">Dons urgents</span>
                <strong class="kpi-value"><?= (int)($stats['urgents'] ?? 0) ?></strong>
                <small>Acceptation : <?= e($tauxText) ?></small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-amber"><i class="fas fa-stopwatch"></i></span>
            <div>
                <span class="kpi-label">Délai moyen validation</span>
                <strong class="kpi-value"><?= e($delaiText) ?></strong>
                <small>Publication → décision</small>
            </div>
        </div>
    </div>

    <!-- Graphiques interactifs Chart.js -->
    <div class="charts-grid charts-grid-2">
        <div class="panel-box chart-box">
            <h3>Évolution mensuelle des dons &amp; demandes satisfaites</h3>
            <div class="chart-wrap"><canvas id="chart-mois"></canvas></div>
        </div>
        <div class="panel-box chart-box">
            <h3>Répartition par statut</h3>
            <div class="chart-wrap"><canvas id="chart-statuts"></canvas></div>
        </div>
        <div class="panel-box chart-box">
            <h3>Catégories les plus demandées</h3>
            <div class="chart-wrap"><canvas id="chart-cats"></canvas></div>
        </div>
        <div class="panel-box chart-box">
            <h3>Villes les plus actives</h3>
            <div class="chart-wrap"><canvas id="chart-villes"></canvas></div>
        </div>
    </div>
</section>

<?php if ($editDon): ?>
<form class="med-form light-form panel-box" method="post" action="<?= e(url('back', 'don', 'update', ['id' => $editDon['id_dons']])) ?>">
    <?= csrf_field() ?>
    <h3>Statut du don #<?= (int)$editDon['id_dons'] ?> — <?= e($editDon['titre']) ?></h3>
    <input type="hidden" name="id_dons" value="<?= (int)$editDon['id_dons'] ?>">

    <?php if (!empty($editDon['email_donateur'])): ?>
        <p class="admin-mail-hint"><i class="fas fa-envelope"></i> Un email sera automatiquement envoyé à <strong><?= e($editDon['email_donateur']) ?></strong> lors de l'enregistrement.</p>
    <?php else: ?>
        <p class="admin-mail-hint"><i class="fas fa-bell"></i> Le donateur n'a pas renseigné d'email : une notification interne sera enregistrée.</p>
    <?php endif; ?>

    <div class="form-row">
        <div>
            <label for="statut">Nouveau statut</label>
            <select id="statut" name="statut">
                <?php foreach (Don::STATUTS as $val => $lib): ?>
                    <option value="<?= e($val) ?>" <?= $editDon['statut'] === $val ? 'selected' : '' ?>><?= e($lib) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="commentaire_admin">Commentaire / Message au donateur (optionnel)</label>
            <input type="text" id="commentaire_admin" name="commentaire_admin" placeholder="Ex: Merci ! Votre don est validé et visible.">
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-teal" type="submit">Enregistrer et notifier</button>
        <a class="btn btn-outline-teal" href="<?= e(url('back', 'don')) ?>">Annuler</a>
    </div>
</form>
<?php endif; ?>

<?php if (!$dons): ?>
    <div class="empty-state"><i class="fas fa-box-open"></i>Aucun don pour le moment.</div>
<?php else: ?>
<section class="panel-box">
    <h3>Liste complète des dons (<?= count($dons) ?>)</h3>
    <div class="table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th><th>Photo</th><th>Titre</th><th>Catégorie</th>
                <th>Quantités (D/R/Dist)</th><th>Risque</th><th>Ville</th><th>Statut</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($dons as $d):
            $photos  = $d['photos'] ?? [];
            $cover   = $photos[0]['fichier'] ?? ($d['photo'] ?? null);
            $qInit   = (int)($d['quantite_initiale'] ?? $d['quantite']);
            $qDisp   = (int)($d['quantite_disponible'] ?? $qInit);
            $qRes    = (int)($d['quantite_reservee'] ?? 0);
            $qDist   = (int)($d['quantite_distribuee'] ?? 0);
            $riskLvl = $d['risk_level'] ?? 'faible';
        ?>
            <tr>
                <td><?= (int)$d['id_dons'] ?></td>
                <td>
                    <?php if ($cover): ?>
                        <div class="admin-thumb-wrap">
                            <img class="thumb" src="<?= e(UPLOAD_URL . $cover) ?>" alt="">
                            <?php if (count($photos) > 1): ?>
                                <span class="thumb-count">+<?= count($photos) - 1 ?></span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>-<?php endif; ?>
                </td>
                <td>
                    <a href="<?= e(url('back', 'don', 'show', ['id' => $d['id_dons']])) ?>"><strong><?= e($d['titre']) ?></strong></a>
                    <?php if (!empty($d['urgent'])): ?>
                        <span class="badge-urgent-sm"><i class="fas fa-bolt"></i> Urgent</span>
                    <?php endif; ?>
                </td>
                <td><?= e($d['nom_cat_affiche'] ?? $d['nom_cat']) ?></td>
                <td>
                    <strong><?= $qDisp ?></strong> disp. / <?= $qRes ?> rés. / <?= $qDist ?> dist.
                    <br><small class="muted-txt">Init : <?= $qInit ?></small>
                </td>
                <td><span class="risk-pill risk-<?= e($riskLvl) ?>"><?= e(ucfirst($riskLvl)) ?> (<?= (int)($d['risk_score'] ?? 0) ?>)</span></td>
                <td><?= e($d['ville'] ?: $d['localisation']) ?></td>
                <td><span class="status-pill st-<?= e($d['statut']) ?>"><?= e(Don::STATUTS[$d['statut']] ?? $d['statut']) ?></span></td>
                <td class="actions">
                    <a class="btn btn-outline-teal btn-sm" href="<?= e(url('back', 'don', 'show', ['id' => $d['id_dons']])) ?>">Suivi</a>
                    <a class="btn btn-teal btn-sm" href="<?= e(url('back', 'don', 'edit', ['id' => $d['id_dons']])) ?>">Statut</a>
                    <form class="inline-form" method="post" action="<?= e(url('back', 'don', 'delete', ['id' => $d['id_dons']])) ?>" onsubmit="return confirm('Supprimer ce don ?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_dons" value="<?= (int)$d['id_dons'] ?>">
                        <button class="btn btn-outline-coral btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php endif; ?>

<?php if ($notifications): ?>
<section class="panel-box notif-log-box">
    <h3>Dernières notifications &amp; emails envoyés</h3>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Date</th><th>Don / Objet</th><th>Transition</th><th>Email</th><th>État envoi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($notifications as $n): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($n['date_creation']))) ?></td>
                    <td><strong><?= e($n['titre_don']) ?></strong></td>
                    <td>
                        <?php if (!empty($n['ancien_statut'])): ?>
                            <span class="status-pill st-<?= e($n['ancien_statut']) ?>"><?= e(Don::STATUTS[$n['ancien_statut']] ?? $n['ancien_statut']) ?></span>
                            &rarr;
                        <?php endif; ?>
                        <span class="status-pill st-<?= e($n['nouveau_statut']) ?>"><?= e(Don::STATUTS[$n['nouveau_statut']] ?? $n['nouveau_statut']) ?></span>
                    </td>
                    <td><?= !empty($n['email_dest']) ? e($n['email_dest']) : '-' ?></td>
                    <td>
                        <?php
                        $es = $n['email_statut'];
                        $esLabels = [
                            'envoye'        => 'Email envoyé',
                            'non_configure' => 'Interne (SMTP non configuré)',
                            'erreur'        => 'Erreur email',
                            'aucun_email'   => 'Interne uniquement',
                        ];
                        ?>
                        <span title="<?= e($n['email_detail'] ?? '') ?>"><?= e($esLabels[$es] ?? $es) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    var parMois   = <?= json_encode($stats['par_mois'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var parStatut = <?= json_encode($stats['par_statut'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var cats      = <?= json_encode($stats['categories_demandees'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var villes    = <?= json_encode($stats['villes_actives'] ?? [], JSON_UNESCAPED_UNICODE) ?>;

    var elMois = document.getElementById('chart-mois');
    if (elMois) {
        new Chart(elMois, {
            type: 'bar',
            data: {
                labels: parMois.map(function (r) { return r.label; }),
                datasets: [
                    {
                        label: 'Dons publiés',
                        data: parMois.map(function (r) { return r.count; }),
                        backgroundColor: '#C58B65',
                        borderRadius: 6
                    },
                    {
                        label: 'Demandes satisfaites',
                        data: parMois.map(function (r) { return r.demandes_satisfaites || 0; }),
                        backgroundColor: '#173B3F',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    var elStatuts = document.getElementById('chart-statuts');
    if (elStatuts) {
        new Chart(elStatuts, {
            type: 'doughnut',
            data: {
                labels: ['En attente', 'Accepté', 'Réservé', 'Partiel', 'Distribué', 'Refusé', 'Clôturé'],
                datasets: [{
                    data: [
                        parStatut.en_attente || 0,
                        parStatut.accepte || 0,
                        parStatut.reserve || 0,
                        parStatut.partiellement_distribue || 0,
                        parStatut.distribue || 0,
                        parStatut.refuse || 0,
                        parStatut.cloture || 0
                    ],
                    backgroundColor: ['#E8A317', '#28a76a', '#3b82f6', '#8b5cf6', '#173B3F', '#C58B65', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    var elCats = document.getElementById('chart-cats');
    if (elCats) {
        new Chart(elCats, {
            type: 'bar',
            data: {
                labels: cats.map(function (c) { return c.nom_cat; }),
                datasets: [
                    { label: 'Dons', data: cats.map(function (c) { return c.nb_dons; }), backgroundColor: '#173B3F', borderRadius: 5 },
                    { label: 'Demandes', data: cats.map(function (c) { return c.nb_demandes; }), backgroundColor: '#C58B65', borderRadius: 5 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    var elVilles = document.getElementById('chart-villes');
    if (elVilles) {
        new Chart(elVilles, {
            type: 'bar',
            data: {
                labels: villes.map(function (v) { return v.ville_clean; }),
                datasets: [{
                    label: 'Activité (dons + demandes)',
                    data: villes.map(function (v) { return v.total; }),
                    backgroundColor: '#C58B65',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>
