<?php
$hero = [
    'sub'   => t('nav_messages'),
    'title' => $conv['sujet'],
    'desc'  => 'Statut : ' . (Messagerie::STATUTS[$conv['statut']] ?? $conv['statut']) . ' · Démarrée le ' . date('d/m/Y H:i', strtotime($conv['date_creation'])),
];
$messages = $messages ?? [];
$myToken  = AuthContext::actorToken();
$myUid    = AuthContext::userId();
?>

<div class="list-head">
    <div class="card-actions">
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'messagerie')) ?>"><i class="fas fa-arrow-left"></i> Toutes mes conversations</a>
        <?php if (!empty($conv['id_dons'])): ?>
            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'show', ['id' => (int)$conv['id_dons']])) ?>">Voir le don</a>
        <?php endif; ?>
        <?php if (!empty($conv['id_demande'])): ?>
            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande', 'show', ['id' => (int)$conv['id_demande']])) ?>">Voir la demande</a>
        <?php endif; ?>
    </div>
    <span class="status-pill st-conv-<?= e($conv['statut']) ?>"><?= e(Messagerie::STATUTS[$conv['statut']] ?? $conv['statut']) ?></span>
</div>

<section class="panel-box chat-thread-box">
    <div class="thread-messages">
        <?php foreach ($messages as $m):
            $isMine = ($m['expediteur_role'] !== 'admin')
                && (($m['expediteur_token'] !== null && hash_equals((string)$m['expediteur_token'], $myToken))
                    || ($myUid !== null && !empty($m['expediteur_id_user']) && (int)$m['expediteur_id_user'] === $myUid));
            $isAdmin = ($m['expediteur_role'] === 'admin');
        ?>
        <div class="thread-msg <?= $isMine ? 'is-mine' : ($isAdmin ? 'is-admin' : 'is-other') ?>">
            <div class="thread-msg-head">
                <strong>
                    <?php if ($isAdmin): ?><i class="fas fa-shield-halved"></i> <?php endif; ?>
                    <?= e($m['expediteur_nom']) ?>
                </strong>
                <time><?= e(date('d/m/Y H:i', strtotime($m['date_envoi']))) ?></time>
            </div>
            <p><?= nl2br(e($m['contenu'])) ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($conv['statut'] !== 'ferme'): ?>
    <form class="med-form light-form thread-reply-form" method="post" action="<?= e(url('front', 'messagerie', 'reply')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id_conv" value="<?= (int)$conv['id_conv'] ?>">
        <div class="form-group">
            <label for="reply_body">Votre réponse</label>
            <textarea id="reply_body" name="contenu" rows="3" placeholder="Écrivez votre message..." required></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-teal"><i class="fas fa-paper-plane"></i> Envoyer</button>
        </div>
    </form>
    <?php else: ?>
        <p class="muted-txt">Cette conversation est clôturée.</p>
    <?php endif; ?>
</section>
