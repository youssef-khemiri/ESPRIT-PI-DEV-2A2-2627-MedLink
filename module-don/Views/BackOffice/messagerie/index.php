<?php
$hero = [
    'title' => 'Messagerie & Assistance administrateur',
    'desc'  => "Traitez les questions, signalements, problèmes techniques et supervisez les échanges si nécessaire.",
];
$conversations = $conversations ?? [];
$filterType    = $filterType ?? '';
?>

<div class="don-subnav">
    <a href="<?= e(url('back', 'messagerie')) ?>" class="don-subnav-tab <?= $filterType === '' ? 'is-active' : '' ?>">Toutes</a>
    <a href="<?= e(url('back', 'messagerie', 'index', ['type' => 'support_admin'])) ?>" class="don-subnav-tab <?= $filterType === 'support_admin' ? 'is-active' : '' ?>">Support Admin</a>
    <a href="<?= e(url('back', 'messagerie', 'index', ['type' => 'don_echange'])) ?>" class="don-subnav-tab <?= $filterType === 'don_echange' ? 'is-active' : '' ?>">Échanges Dons</a>
    <a href="<?= e(url('back', 'messagerie', 'index', ['type' => 'demande_echange'])) ?>" class="don-subnav-tab <?= $filterType === 'demande_echange' ? 'is-active' : '' ?>">Échanges Demandes</a>
</div>

<section class="panel-box">
    <?php if (!$conversations): ?>
        <div class="empty-state"><i class="fas fa-inbox"></i>Aucune conversation pour ce filtre.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Type</th><th>Sujet</th><th>Initiateur</th><th>Dernier message</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($conversations as $c): ?>
                <tr class="<?= !empty($c['non_lus_admin']) ? 'row-unread' : '' ?>">
                    <td><?= (int)$c['id_conv'] ?></td>
                    <td><span class="etat-pill etat-bon_etat"><?= e($c['type'] === 'support_admin' ? 'Support' : ($c['type'] === 'don_echange' ? 'Don' : 'Demande')) ?></span></td>
                    <td>
                        <strong><?= e($c['sujet']) ?></strong>
                        <?php if (!empty($c['non_lus_admin'])): ?><span class="nav-pill-count"><?= (int)$c['non_lus_admin'] ?></span><?php endif; ?>
                    </td>
                    <td><?= e($c['initiateur_nom']) ?></td>
                    <td><?= e(mb_strimwidth((string)($c['dernier_message'] ?? ''), 0, 70, '…')) ?></td>
                    <td><span class="status-pill st-conv-<?= e($c['statut']) ?>"><?= e(Messagerie::STATUTS[$c['statut']] ?? $c['statut']) ?></span></td>
                    <td><a class="btn btn-teal btn-sm" href="<?= e(url('back', 'messagerie', 'show', ['id' => $c['id_conv']])) ?>">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
