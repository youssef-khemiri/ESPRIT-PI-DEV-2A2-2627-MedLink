<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => t('tab_my_dons'),
    'desc'  => 'Gérez vos dons publiés, suivez les réservations reçues, les distributions partielles, vos rendez-vous et l\'historique.',
];
$activeTab = 'mine';
$dons      = $dons ?? [];
$donorRes  = $donorRes ?? [];
$claimRes  = $claimRes ?? [];
$demandes  = $demandes ?? [];
$rdvs      = $rdvs ?? [];
?>

<div class="list-head">
    <div>
        <h2><?= e(t('tab_my_dons')) ?> (<?= count($dons) ?>)</h2>
        <div class="coral-line"></div>
    </div>
    <div class="card-actions">
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don')) ?>"><i class="fas fa-arrow-left"></i> <?= e(t('tab_all_dons')) ?></a>
        <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'don', 'create')) ?>"><i class="fas fa-plus"></i> <?= e(t('btn_add_don')) ?></a>
    </div>
</div>

<?php if (!$dons): ?>
    <div class="empty-state">
        <i class="fas fa-hand-holding-heart"></i>
        <?= e(t('empty_my_dons')) ?>
    </div>
<?php else: ?>
<div class="grid-3">
    <?php foreach ($dons as $d): ?>
        <?php include __DIR__ . '/_card.php'; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Réservations reçues sur mes dons -->
<section class="panel-box med-section-gap">
    <div class="section-head-inline">
        <h3><i class="fas fa-clock"></i> Réservations reçues sur mes dons (<?= count($donorRes) ?>)</h3>
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'reservation')) ?>">Voir toutes mes réservations</a>
    </div>
    <?php if (!$donorRes): ?>
        <p class="muted-txt">Aucune réservation reçue sur vos dons pour le moment.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Don</th><th>Bénéficiaire</th><th>Qté</th><th>Statut</th><th>Expiration 24h</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($donorRes as $r): ?>
                <tr>
                    <td><a href="<?= e(url('front', 'don', 'show', ['id' => (int)$r['id_dons']])) ?>"><strong><?= e($r['don_titre']) ?></strong></a></td>
                    <td><?= e($r['nom_beneficiaire']) ?></td>
                    <td><?= (int)$r['quantite_reservee'] ?></td>
                    <td><span class="status-pill st-<?= e($r['statut'] === 'active' ? 'reserve' : ($r['statut'] === 'confirmee' ? 'distribue' : 'en_attente')) ?>"><?= e(Reservation::STATUTS[$r['statut']] ?? $r['statut']) ?></span></td>
                    <td>
                        <?php if ($r['statut'] === 'active'): ?>
                            <span class="countdown-pill" data-countdown-end="<?= strtotime($r['date_expiration']) ?>"></span>
                        <?php else: ?>
                            <?= e(date('d/m/Y H:i', strtotime($r['date_expiration']))) ?>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($r['statut'] === 'active'): ?>
                        <form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'confirm', ['id' => $r['id_reservation']])) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-teal btn-sm">Confirmer remise</button>
                        </form>
                        <form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'cancel', ['id' => $r['id_reservation']])) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-coral btn-sm">Libérer</button>
                        </form>
                        <?php endif; ?>
                        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'show', ['id' => (int)$r['id_dons']])) ?>">Gérer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<!-- Mes rendez-vous liés -->
<section class="panel-box med-section-gap">
    <div class="section-head-inline">
        <h3><i class="fas fa-calendar-check"></i> Mes rendez-vous (<?= count($rdvs) ?>)</h3>
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'rdv')) ?>">Gérer mes rendez-vous</a>
    </div>
    <?php if (!$rdvs): ?>
        <p class="muted-txt">Aucun rendez-vous planifié pour le moment.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Don</th><th>Date &amp; Créneau</th><th>Lieu</th><th>Bénéficiaire</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($rdvs as $rv): ?>
                <tr>
                    <td><a href="<?= e(url('front', 'don', 'show', ['id' => (int)$rv['id_dons']])) ?>"><strong><?= e($rv['don_titre']) ?></strong></a></td>
                    <td><?= e(date('d/m/Y', strtotime($rv['date_rdv']))) ?> · <?= e($rv['creneau_horaire']) ?></td>
                    <td><?= e($rv['lieu']) ?></td>
                    <td><?= e($rv['beneficiaire_nom']) ?></td>
                    <td><span class="status-pill st-rdv-<?= e($rv['statut']) ?>"><?= e(tRdvStatut($rv['statut'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<!-- Mes demandes de dons -->
<?php if ($demandes): ?>
<section class="panel-box med-section-gap">
    <div class="section-head-inline">
        <h3><i class="fas fa-hand-holding-medical"></i> Mes demandes de dons (<?= count($demandes) ?>)</h3>
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande', 'mesDemandes')) ?>">Tout voir</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Titre</th><th>Catégorie</th><th>Priorité</th><th>Quantité</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($demandes as $dm): ?>
                <tr>
                    <td><strong><?= e($dm['titre']) ?></strong></td>
                    <td><?= e($dm['nom_cat_affiche'] ?? $dm['nom_cat']) ?></td>
                    <td><span class="status-pill st-prio-<?= e($dm['priorite']) ?>"><?= e(tPriorite($dm['priorite'])) ?></span></td>
                    <td><?= (int)$dm['quantite_satisfaite'] ?> / <?= (int)$dm['quantite_necessaire'] ?></td>
                    <td><span class="status-pill st-dem-<?= e($dm['statut']) ?>"><?= e(tDemandeStatut($dm['statut'])) ?></span></td>
                    <td><a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande', 'show', ['id' => (int)$dm['id_demande']])) ?>">Gérer</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
