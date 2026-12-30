<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => t('nav_reservations'),
    'desc'  => 'Suivez vos réservations temporaires (24h), confirmez la récupération et consultez les réservations reçues sur vos dons.',
];
$claimRes = $claimRes ?? [];
$donorRes = $donorRes ?? [];
?>

<section class="panel-box">
    <h3><i class="fas fa-bookmark"></i> Mes réservations en tant que bénéficiaire (<?= count($claimRes) ?>)</h3>
    <?php if (!$claimRes): ?>
        <div class="empty-state">
            <i class="fas fa-clock"></i>
            Vous n'avez aucune réservation pour le moment. <a href="<?= e(url('front', 'don')) ?>">Parcourir les dons disponibles</a>.
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Don</th><th>Localisation</th><th>Qté</th><th>Statut</th><th>Compte à rebours</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($claimRes as $r): ?>
                <tr>
                    <td><a href="<?= e(url('front', 'don', 'show', ['id' => (int)$r['id_dons']])) ?>"><strong><?= e($r['don_titre']) ?></strong></a></td>
                    <td><?= e($r['don_localisation']) ?></td>
                    <td><strong><?= (int)$r['quantite_reservee'] ?></strong></td>
                    <td><span class="status-pill st-<?= e($r['statut'] === 'active' ? 'reserve' : ($r['statut'] === 'confirmee' ? 'distribue' : 'en_attente')) ?>"><?= e($r['statut'] === 'active' && $r['validation_admin'] === 'en_attente' ? 'En attente de confirmation' : (Reservation::STATUTS[$r['statut']] ?? $r['statut'])) ?></span></td>
                    <td>
                        <?php if ($r['statut'] === 'active'): ?>
                            <span class="countdown-pill" data-countdown-end="<?= strtotime($r['date_expiration']) ?>"></span>
                        <?php else: ?>
                            <?= e(date('d/m/Y H:i', strtotime($r['date_expiration']))) ?>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($r['statut'] === 'active'): ?>
                            <?php if ($r['validation_admin'] === 'confirmee'): ?>
<form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'confirm', ['id' => $r['id_reservation']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="redirect_to" value="reservations">
                                <button type="submit" class="btn btn-teal btn-sm"><?= e(t('btn_confirm_pickup')) ?></button>
                            </form>
<?php endif; ?>
                            <form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'cancel', ['id' => $r['id_reservation']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="redirect_to" value="reservations">
                                <button type="submit" class="btn btn-outline-coral btn-sm"><?= e(t('btn_cancel_res')) ?></button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'show', ['id' => (int)$r['id_dons']])) ?>">Voir le don</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="panel-box med-section-gap">
    <h3><i class="fas fa-hand-holding-heart"></i> Réservations reçues sur mes dons (<?= count($donorRes) ?>)</h3>
    <?php if (!$donorRes): ?>
        <p class="muted-txt">Aucune réservation reçue sur vos dons pour le moment.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Don</th><th>Bénéficiaire</th><th>Qté</th><th>Statut</th><th>Expiration</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($donorRes as $r): ?>
                <tr>
                    <td><a href="<?= e(url('front', 'don', 'show', ['id' => (int)$r['id_dons']])) ?>"><strong><?= e($r['don_titre']) ?></strong></a></td>
                    <td><?= e($r['nom_beneficiaire']) ?></td>
                    <td><?= (int)$r['quantite_reservee'] ?></td>
                    <td><span class="status-pill st-<?= e($r['statut'] === 'active' ? 'reserve' : ($r['statut'] === 'confirmee' ? 'distribue' : 'en_attente')) ?>"><?= e($r['statut'] === 'active' && $r['validation_admin'] === 'en_attente' ? 'En attente de confirmation' : (Reservation::STATUTS[$r['statut']] ?? $r['statut'])) ?></span></td>
                    <td>
                        <?php if ($r['statut'] === 'active'): ?>
                            <span class="countdown-pill" data-countdown-end="<?= strtotime($r['date_expiration']) ?>"></span>
                        <?php else: ?>
                            <?= e(date('d/m/Y H:i', strtotime($r['date_expiration']))) ?>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($r['statut'] === 'active'): ?>
                            <?php if ($r['validation_admin'] === 'confirmee'): ?>
<form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'confirm', ['id' => $r['id_reservation']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="redirect_to" value="reservations">
                                <button type="submit" class="btn btn-teal btn-sm">Confirmer remise</button>
                            </form>
<?php endif; ?>
                            <form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'cancel', ['id' => $r['id_reservation']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="redirect_to" value="reservations">
                                <button type="submit" class="btn btn-outline-coral btn-sm">Libérer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
