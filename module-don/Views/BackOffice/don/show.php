<?php
$hero = [
    'title' => 'Suivi administratif — ' . $don['titre'],
    'desc'  => 'Catégorie : ' . ($don['nom_cat_affiche'] ?? $don['nom_cat']) . ' · Localisation : ' . $don['localisation'],
];
$qInit = (int)($don['quantite_initiale'] ?? $don['quantite']);
$qRes  = (int)($don['quantite_reservee'] ?? 0);
$qDist = (int)($don['quantite_distribuee'] ?? 0);
$qDisp = (int)($don['quantite_disponible'] ?? max(0, $qInit - $qRes - $qDist));
?>

<div class="list-head">
    <a class="btn btn-outline-teal btn-sm" href="<?= e(url('back', 'don')) ?>"><i class="fas fa-arrow-left"></i> Retour au dashboard</a>
    <div class="card-actions">
        <span class="status-pill st-<?= e($don['statut']) ?>"><?= e(Don::STATUTS[$don['statut']] ?? $don['statut']) ?></span>
        <span class="risk-pill risk-<?= e($don['risk_level'] ?? 'faible') ?>">Risque : <?= e(ucfirst($don['risk_level'] ?? 'faible')) ?> (<?= (int)($don['risk_score'] ?? 0) ?>/100)</span>
    </div>
</div>

<div class="qty-kpi-strip med-section-gap">
    <div class="qty-kpi"><span>Quantité initiale</span><strong><?= $qInit ?></strong></div>
    <div class="qty-kpi is-res"><span>Réservée</span><strong><?= $qRes ?></strong></div>
    <div class="qty-kpi is-disp"><span>Disponible</span><strong><?= $qDisp ?></strong></div>
    <div class="qty-kpi is-dist"><span>Distribuée</span><strong><?= $qDist ?></strong></div>
</div>

<div class="don-detail-grid">
    <div class="don-detail-main">
        <section class="panel-box">
            <h3>Réservations (<?= count($reservations) ?>)</h3>
            <?php if (!$reservations): ?><p class="muted-txt">Aucune réservation.</p><?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Bénéficiaire</th><th>Qté</th><th>Statut</th><th>Créée le</th><th>Expire le</th></tr></thead>
                    <tbody>
                    <?php foreach ($reservations as $r): ?>
                        <tr>
                            <td><?= e($r['nom_beneficiaire']) ?></td>
                            <td><?= (int)$r['quantite_reservee'] ?></td>
                            <td><span class="status-pill st-<?= e($r['statut'] === 'active' ? 'reserve' : ($r['statut'] === 'confirmee' ? 'distribue' : 'en_attente')) ?>"><?= e(Reservation::STATUTS[$r['statut']] ?? $r['statut']) ?></span></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($r['date_reservation']))) ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($r['date_expiration']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

        <section class="panel-box">
            <h3>Distributions partielles / complètes (<?= count($distributions) ?>)</h3>
            <?php if ($qDisp > 0): ?>
            <form class="med-form light-form inline-box-form" method="post" action="<?= e(url('back', 'don', 'distribute', ['id' => $don['id_dons']])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
                <div class="form-row">
                    <div><label>Bénéficiaire *</label><input type="text" name="beneficiaire_nom" required></div>
                    <div><label>Quantité (max <?= $qDisp ?>) *</label><input type="number" name="quantite_distribuee" min="1" max="<?= $qDisp ?>" value="1" required></div>
                </div>
                <div class="form-group"><label>Remarque</label><input type="text" name="remarque"></div>
                <button type="submit" class="btn btn-teal btn-sm">Enregistrer distribution</button>
            </form>
            <?php endif; ?>

            <?php if (!$distributions): ?><p class="muted-txt">Aucune distribution.</p><?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Date</th><th>Bénéficiaire</th><th>Qté</th><th>Effectué par</th><th>Remarque</th></tr></thead>
                    <tbody>
                    <?php foreach ($distributions as $dist): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime($dist['date_distribution']))) ?></td>
                            <td><strong><?= e($dist['beneficiaire_nom']) ?></strong></td>
                            <td><?= (int)$dist['quantite_distribuee'] ?></td>
                            <td><?= e($dist['effectue_par'] ?: '-') ?></td>
                            <td><?= e($dist['remarque'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="don-detail-side">
        <section class="panel-box">
            <h3><i class="fas fa-timeline"></i> Timeline immuable</h3>
            <?php if (!$historique): ?><p class="muted-txt">Aucun événement.</p><?php else: ?>
            <ol class="don-timeline">
                <?php foreach ($historique as $ev): ?>
                <li class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div class="timeline-content">
                        <div class="timeline-top">
                            <strong><?= e(DonHistorique::ACTIONS[$ev['action']] ?? $ev['action']) ?></strong>
                            <time><?= e(date('d/m/Y H:i', strtotime($ev['date_evenement']))) ?></time>
                        </div>
                        <small class="timeline-actor"><i class="fas fa-user-shield"></i> <?= e($ev['utilisateur_responsable']) ?></small>
                        <?php if (!empty($ev['commentaire'])): ?><p><?= e($ev['commentaire']) ?></p><?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </section>
    </aside>
</div>
