<?php
$hero = [
    'title' => 'Gestion des dons & Dashboard',
    'desc'  => "Suivez les indicateurs clés, validez les dons (Accepté, Refusé, En attente, Distribué) et déclenchez les notifications automatiques.",
];

$stats         = $stats ?? [];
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

$tauxText = ($stats['taux_acceptation'] ?? null) !== null
    ? number_format((float)$stats['taux_acceptation'], 1, ',', ' ') . ' %'
    : 'N/A';
?>

<!-- Dashboard KPI + Graphiques -->
<section class="dash-section">
    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-icon kpi-ink"><i class="fas fa-boxes-stacked"></i></span>
            <div>
                <span class="kpi-label">Total des dons</span>
                <strong class="kpi-value"><?= (int)($stats['total'] ?? 0) ?></strong>
                <small><?= (int)($stats['total_qte'] ?? 0) ?> unité(s) au total</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-coral"><i class="fas fa-bolt"></i></span>
            <div>
                <span class="kpi-label">Dons urgents</span>
                <strong class="kpi-value"><?= (int)($stats['urgents'] ?? 0) ?></strong>
                <small>Prioritaires en tête de liste</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-green"><i class="fas fa-check-double"></i></span>
            <div>
                <span class="kpi-label">Taux d'acceptation</span>
                <strong class="kpi-value"><?= e($tauxText) ?></strong>
                <small>Sur <?= (int)($stats['traites'] ?? 0) ?> don(s) validé(s)/refusé(s)</small>
            </div>
        </div>
        <div class="kpi-card">
            <span class="kpi-icon kpi-amber"><i class="fas fa-stopwatch"></i></span>
            <div>
                <span class="kpi-label">Délai moyen validation</span>
                <strong class="kpi-value"><?= e($delaiText) ?></strong>
                <small>Entre publication et décision</small>
            </div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="panel-box chart-box">
            <h3>Dons par mois (6 derniers mois)</h3>
            <div class="chart-wrap"><canvas id="chart-mois"></canvas></div>
        </div>
        <div class="panel-box chart-box">
            <h3>Répartition par statut</h3>
            <div class="chart-wrap"><canvas id="chart-statuts"></canvas></div>
        </div>
        <div class="panel-box chart-box">
            <h3>État des produits</h3>
            <div class="chart-wrap"><canvas id="chart-etats"></canvas></div>
        </div>
    </div>
</section>

<?php if ($editDon): ?>
<form class="med-form light-form panel-box" method="post" action="<?= e(url('back', 'don', 'update', ['id' => $editDon['id_dons']])) ?>">
    <?= csrf_field() ?>
    <?php $notifEmail = !empty($editDon['email_donateur']) ? $editDon['email_donateur'] : ($editDon['donateur_email'] ?? ''); ?>
    <h3>Statut du don #<?= (int)$editDon['id_dons'] ?> - <?= e($editDon['titre']) ?></h3>
    <input type="hidden" name="id_dons" value="<?= (int)$editDon['id_dons'] ?>">

    <?php if ($notifEmail !== ''): ?>
        <p class="admin-mail-hint"><i class="fas fa-envelope"></i> Un email sera automatiquement envoyé à <strong><?= e($notifEmail) ?></strong> lors de l'enregistrement.</p>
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
            <label for="commentaire_admin">Message au donateur (optionnel)</label>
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
<div class="table-wrap">
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th><th>Photos</th><th>Titre</th><th>Catégorie</th><th>État</th>
            <th>Qté</th><th>Localisation</th><th>Donateur</th><th>Publié le</th><th>Statut</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($dons as $d):
        $photos  = $d['photos'] ?? [];
        $cover   = $photos[0]['fichier'] ?? ($d['photo'] ?? null);
        $etatKey = $d['etat_produit'] ?? 'bon_etat';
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
                <strong><?= e($d['titre']) ?></strong>
                <?php if (!empty($d['urgent'])): ?>
                    <span class="badge-urgent-sm"><i class="fas fa-bolt"></i> Urgent</span>
                <?php endif; ?>
            </td>
            <td><?= e($d['nom_cat']) ?></td>
            <td><span class="etat-pill etat-<?= e($etatKey) ?>"><?= e(Don::ETATS[$etatKey] ?? $etatKey) ?></span></td>
            <td><?= (int)$d['quantite'] ?></td>
            <td><?= e($d['localisation']) ?></td>
            <td>
                <?php $donor = trim(($d['donateur_prenom'] ?? '') . ' ' . ($d['donateur_nom'] ?? '')); ?>
                <?= $donor !== '' ? '<strong>' . e($donor) . '</strong><br>' : '<span class="muted-txt">Sans compte</span><br>' ?>
                <?php $mail = !empty($d['email_donateur']) ? $d['email_donateur'] : ($d['donateur_email'] ?? ''); ?>
                <?= $mail !== '' ? '<small>' . e($mail) . '</small>' : '<span class="muted-txt">-</span>' ?>
            </td>
            <td><?= e(date('d/m/Y H:i', strtotime($d['date_publication']))) ?></td>
            <td><span class="status-pill st-<?= e($d['statut']) ?>"><?= e(Don::STATUTS[$d['statut']] ?? $d['statut']) ?></span></td>
            <td class="actions">
                <a class="btn btn-outline-teal btn-sm" href="<?= e(url('back', 'don', 'edit', ['id' => $d['id_dons']])) ?>">Statut</a>
                <form class="inline-form" method="post" action="<?= e(url('back', 'don', 'delete', ['id' => $d['id_dons']])) ?>" onsubmit="return confirm('Supprimer ce don ?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_dons" value="<?= (int)$d['id_dons'] ?>">
                    <button class="btn btn-outline-coral btn-sm" type="submit">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php if ($notifications): ?>
<section class="panel-box notif-log-box">
    <h3>Dernières notifications &amp; emails envoyés</h3>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Date</th><th>Don</th><th>Transition</th><th>Email</th><th>État envoi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($notifications as $n): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($n['date_creation']))) ?></td>
                    <td><strong><?= e($n['titre_don']) ?></strong></td>
                    <td>
                        <span class="status-pill st-<?= e($n['ancien_statut'] ?? 'en_attente') ?>"><?= e(Don::STATUTS[$n['ancien_statut']] ?? ($n['ancien_statut'] ?? '-')) ?></span>
                        &rarr;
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
    var parEtat   = <?= json_encode($stats['par_etat'] ?? [], JSON_UNESCAPED_UNICODE) ?>;

    var elMois = document.getElementById('chart-mois');
    if (elMois) {
        new Chart(elMois, {
            type: 'bar',
            data: {
                labels: parMois.map(function (r) { return r.label; }),
                datasets: [{
                    label: 'Dons publiés',
                    data: parMois.map(function (r) { return r.count; }),
                    backgroundColor: '#FF5A4E',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    var elStatuts = document.getElementById('chart-statuts');
    if (elStatuts) {
        new Chart(elStatuts, {
            type: 'doughnut',
            data: {
                labels: ['En attente', 'Accepté', 'Refusé', 'Distribué'],
                datasets: [{
                    data: [
                        parStatut.en_attente || 0,
                        parStatut.accepte || 0,
                        parStatut.refuse || 0,
                        parStatut.distribue || 0
                    ],
                    backgroundColor: ['#E8A317', '#28a76a', '#FF5A4E', '#141B2D'],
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

    var elEtats = document.getElementById('chart-etats');
    if (elEtats) {
        new Chart(elEtats, {
            type: 'bar',
            data: {
                labels: ['Neuf', 'Bon état', 'Usagé'],
                datasets: [{
                    label: 'Nombre de dons',
                    data: [
                        parEtat.neuf || 0,
                        parEtat.bon_etat || 0,
                        parEtat.usage || 0
                    ],
                    backgroundColor: ['#28a76a', '#141B2D', '#5F6678'],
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
