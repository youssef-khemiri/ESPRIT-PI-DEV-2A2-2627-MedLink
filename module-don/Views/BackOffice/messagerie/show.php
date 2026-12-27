<?php
$hero = [
    'title' => 'Conversation #' . (int)$conv['id_conv'] . ' — ' . $conv['sujet'],
    'desc'  => 'Initiée par ' . $conv['initiateur_nom'] . ' le ' . date('d/m/Y H:i', strtotime($conv['date_creation'])),
];
$messages = $messages ?? [];
?>

<div class="list-head">
    <a class="btn btn-outline-teal btn-sm" href="<?= e(url('back', 'messagerie')) ?>"><i class="fas fa-arrow-left"></i> Retour à la messagerie</a>
    <form class="inline-form" method="post" action="<?= e(url('back', 'messagerie', 'updateStatut', ['id' => $conv['id_conv']])) ?>">
        <?= csrf_field() ?>
        <select name="statut" class="select-compact">
            <?php foreach (Messagerie::STATUTS as $k => $lbl): ?>
                <option value="<?= e($k) ?>" <?= $conv['statut'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-teal btn-sm">Mettre à jour</button>
    </form>
</div>

<section class="panel-box chat-thread-box">
    <div class="thread-messages">
        <?php foreach ($messages as $m):
            $isAdmin = ($m['expediteur_role'] === 'admin');
        ?>
        <div class="thread-msg <?= $isAdmin ? 'is-mine' : 'is-other' ?>">
            <div class="thread-msg-head">
                <strong><?= $isAdmin ? '<i class="fas fa-shield-halved"></i> ' : '' ?><?= e($m['expediteur_nom']) ?></strong>
                <time><?= e(date('d/m/Y H:i', strtotime($m['date_envoi']))) ?></time>
            </div>
            <p><?= nl2br(e($m['contenu'])) ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <form class="med-form light-form thread-reply-form" method="post" action="<?= e(url('back', 'messagerie', 'reply')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id_conv" value="<?= (int)$conv['id_conv'] ?>">
        <div class="form-group">
            <label for="adm_reply">Répondre à l'utilisateur</label>
            <textarea id="adm_reply" name="contenu" rows="3" required placeholder="Écrivez la réponse administrative..."></textarea>
        </div>
        <button type="submit" class="btn btn-teal"><i class="fas fa-paper-plane"></i> Envoyer la réponse</button>
    </form>
</section>
