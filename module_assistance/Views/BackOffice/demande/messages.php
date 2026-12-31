<?php require __DIR__ . '/../../Shared/header.php'; ?>

<div class="vx-card">
  <div class="vx-card-head">
    <div>
      <h3><?= htmlspecialchars(__('bo_chat_title')) ?> #<?= (int)$demande['iddemande'] ?></h3>
      <span class="vx-muted">
        <?= htmlspecialchars(__('lbl_patient')) ?> : <b><?= htmlspecialchars(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')) ?></b> ·
        <?= htmlspecialchars(__v($demande['type_assistance'])) ?> ·
        <?= htmlspecialchars(__('bo_urgency')) ?> <b><?= htmlspecialchars(__v($demande['priorite'])) ?></b> ·
        <?= htmlspecialchars(__('bo_status')) ?> <b><?= htmlspecialchars(__v($demande['statut'])) ?></b>
        <?php if (!empty($demande['piece_jointe'])): ?>
          · <a href="<?= BASE_URL ?>/uploads/demandes/<?= rawurlencode($demande['piece_jointe']) ?>" target="_blank" style="color:#52857e;font-weight:700;"><?= htmlspecialchars(__('bo_attachment')) ?></a>
        <?php endif; ?>
      </span>
    </div>
    <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande"><?= htmlspecialchars(__('bo_back_demandes')) ?></a>
  </div>

  <?php $boMsgDyn = DemandeAssistance::formatDetails($demande); ?>
  <?php if (!empty($boMsgDyn)): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:12px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.11);">
      <div style="font-weight:700;color:#233327;margin-bottom:8px;font-size:13.5px;">Détails spécifiques — <?= htmlspecialchars(__v($demande['type_assistance'])) ?></div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px 14px;font-size:12.5px;">
        <?php foreach ($boMsgDyn as $dd): ?>
          <div>
            <span style="color:#526163;display:block;font-size:11px;"><?= htmlspecialchars($dd['label']) ?></span>
            <?php if ($dd['type'] === 'file'): ?>
              <a href="<?= BASE_URL ?>/uploads/demandes/<?= rawurlencode($dd['value']) ?>" target="_blank" style="color:#52857e;font-weight:700;"><?= htmlspecialchars(__('bo_document')) ?></a>
            <?php else: ?>
              <strong style="color:#233327;"><?= nl2br(htmlspecialchars($dd['value'])) ?></strong>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="dm-chat-thread">
    <?php if (empty($messages)): ?>
      <p class="dm-chat-empty"><?= htmlspecialchars(__('bo_chat_empty')) ?></p>
    <?php else: ?>
      <?php foreach ($messages as $m): $isAdminMsg = ($m['sender_role'] === 'admin'); ?>
        <div class="dm-bubble-row <?= $isAdminMsg ? 'is-me' : 'is-other' ?>">
          <div class="dm-bubble">
            <div class="dm-bubble-meta">
              <b><?= $isAdminMsg ? htmlspecialchars(__('admin_role')) . ' MEDLINK' : htmlspecialchars(__('lbl_patient')) . ' (' . htmlspecialchars(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')) . ')' ?></b>
              <span><?= htmlspecialchars($m['created_at']) ?></span>
            </div>
            <div class="dm-bubble-text"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <form class="dm-chat-form" method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=replyMessage&id=<?= (int)$demande['iddemande'] ?>">
    <input type="text" name="message" required maxlength="1000" placeholder="<?= htmlspecialchars(__('bo_reply_ph')) ?>">
    <button type="submit" class="vx-btn-primary"><?= htmlspecialchars(__('bo_send_reply')) ?></button>
  </form>
</div>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
