<?php
$hero = [
    'title' => 'Mes notifications',
    'desc'  => 'Vos confirmations, vos refus et les nouvelles publications qui vous concernent.',
];
$filtres = ['' => 'Toutes', 'non_lues' => 'Non lues', 'decisions' => 'Confirmé / rejeté', 'publications' => 'Nouvelles publications'];
?>
<div class="list-head">
    <div class="card-actions">
        <?php foreach ($filtres as $cle => $libelle): ?>
            <a class="btn btn-sm <?= $filtre === $cle ? 'btn-teal' : 'btn-outline-teal' ?>"
               href="<?= e(url('front', 'notification', 'index', $cle !== '' ? ['filtre' => $cle] : [])) ?>"><?= e($libelle) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($nonLues > 0): ?>
    <form method="post" action="<?= e(url('front', 'notification', 'markRead')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-teal btn-sm"><i class="fas fa-check-double"></i> Tout marquer comme lu</button>
    </form>
    <?php endif; ?>
</div>

<section class="panel-box med-section-gap">
    <?php if (!$notifications): ?>
        <div class="empty-state"><i class="fas fa-bell-slash"></i>Aucune notification pour le moment.</div>
    <?php else: ?>
        <?php foreach ($notifications as $n):
            [$etiquette, $classe] = match (true) {
                $n['type_notif'] === 'publication' => ['Nouvelle publication', 'reserve'],
                $n['nouveau_statut'] === 'refuse'  => ['Rejeté', 'refuse'],
                $n['type_notif'] === 'statut'      => ['Confirmé', 'accepte'],
                in_array($n['type_notif'], ['rdv', 'rappel_rdv'], true) => ['Rendez-vous', 'en_attente'],
                default                            => ['Information', 'en_attente'],
            };
        ?>
        <div class="notif-item <?= empty($n['lu']) ? 'is-unread' : '' ?>">
            <div class="notif-item-top">
                <span class="status-pill st-<?= e($classe) ?>"><?= e($etiquette) ?></span>
                <time><?= e(date('d/m/Y H:i', strtotime($n['date_creation']))) ?></time>
            </div>
            <p><?= empty($n['lu']) ? '<strong>' . e($n['message']) . '</strong>' : e($n['message']) ?></p>
            <?php if (!empty($n['lien_url'])): ?>
                <a class="notif-link-inline" href="<?= e($n['lien_url']) ?>"><i class="fas fa-arrow-right"></i> <?= e(t('btn_details')) ?></a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
