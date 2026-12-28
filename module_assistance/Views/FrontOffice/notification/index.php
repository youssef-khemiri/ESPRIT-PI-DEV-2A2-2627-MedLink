<?php require __DIR__.'/../../Shared/header.php'; ?>
<?php
$totalNotifs = count($notifications);
$acceptedCount = 0;
$msgCount = 0;
foreach ($notifications as $nItem) {
    $t = $nItem['type_notif'] ?? 'status_change';
    if ($t === 'accepted') $acceptedCount++;
    elseif ($t === 'admin_message') $msgCount++;
}
?>
<div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('fo_notif_eyebrow')) ?></span>
    <h1><?= htmlspecialchars(__('fo_notif_title')) ?></h1>
    <p><?= htmlspecialchars(__('fo_notif_sub')) ?></p>
  </div>
  <?php if ($unreadCount > 0): ?>
    <form method="post" action="<?= BASE_URL ?>/views/FrontOffice/assistance.php?entity=notification&action=readAll">
      <button class="module-btn module-btn-coral" type="submit"><?= htmlspecialchars(__('btn_mark_all_read')) ?> (<?= $unreadCount ?>)</button>
    </form>
  <?php endif; ?>
</div>

<div class="fo-notif-kpis">
  <div class="fo-notif-kpi">
    <span class="kpi-ico">🔔</span>
    <div>
      <strong><?= $totalNotifs ?></strong>
      <small><?= htmlspecialchars(__('kpi_total')) ?></small>
    </div>
  </div>
  <div class="fo-notif-kpi <?= $unreadCount > 0 ? 'is-highlight' : '' ?>">
    <span class="kpi-ico">●</span>
    <div>
      <strong><?= $unreadCount ?></strong>
      <small><?= htmlspecialchars(__('kpi_unread')) ?></small>
    </div>
  </div>
  <div class="fo-notif-kpi">
    <span class="kpi-ico">💬</span>
    <div>
      <strong><?= $msgCount ?></strong>
      <small><?= htmlspecialchars(__('kpi_admin_msgs')) ?></small>
    </div>
  </div>
  <div class="fo-notif-kpi">
    <span class="kpi-ico">✓</span>
    <div>
      <strong><?= $acceptedCount ?></strong>
      <small><?= htmlspecialchars(__('kpi_accepted')) ?></small>
    </div>
  </div>
</div>

<?php if (!$notifications): ?>
  <div class="module-card fo-empty-card">
    <p><?= htmlspecialchars(__('empty_notifs')) ?></p>
    <a class="module-btn module-btn-coral" href="<?= BASE_URL ?>/views/FrontOffice/assistance.php?entity=demande"><?= htmlspecialchars(__('btn_view_demandes')) ?></a>
  </div>
<?php else: ?>
  <div class="fo-toolbar">
    <div class="fo-filter-pills" id="fo-notif-filters">
      <button type="button" class="fo-filter-pill active" data-filter="all"><?= htmlspecialchars(__('filter_all')) ?> (<?= $totalNotifs ?>)</button>
      <button type="button" class="fo-filter-pill" data-filter="unread"><?= htmlspecialchars(__('filter_unread')) ?> (<?= $unreadCount ?>)</button>
      <button type="button" class="fo-filter-pill" data-filter="accepted"><?= htmlspecialchars(__('filter_accepted')) ?></button>
      <button type="button" class="fo-filter-pill" data-filter="admin_message"><?= htmlspecialchars(__('filter_msgs')) ?></button>
      <button type="button" class="fo-filter-pill" data-filter="status_change"><?= htmlspecialchars(__('filter_status')) ?></button>
    </div>
    <input type="search" id="fo-notif-search" class="fo-search-input" placeholder="<?= htmlspecialchars(__('search_notif_ph')) ?>" aria-label="<?= htmlspecialchars(__('admin_search')) ?>">
  </div>

  <div class="fo-notif-timeline" id="fo-notif-list">
    <?php foreach ($notifications as $n):
      $isUnread = ((int)$n['is_read'] === 0);
      $typeNotif = $n['type_notif'] ?? 'status_change';
      $isAccepted = $typeNotif === 'accepted';
      $isAdminMsg = $typeNotif === 'admin_message';
      $isRefused = ($n['nouveau_statut'] ?? '') === 'Refusée';
      $badgeClass = $isAccepted ? 'success' : ($isAdminMsg ? 'neutral' : ($isRefused ? 'alert' : 'pending'));
      $badgeLabel = $isAccepted ? __('notif_accepted') : ($isAdminMsg ? __('notif_admin_msg') : __('notif_status_change'));
      $nodeIcon = $isAccepted ? '✓' : ($isAdminMsg ? '💬' : ($isRefused ? '✕' : '↻'));
      $nodeTone = $isAccepted ? 'is-success' : ($isAdminMsg ? 'is-msg' : ($isRefused ? 'is-alert' : 'is-pending'));
    ?>
    <article
      class="fo-notif-item <?= $isUnread ? 'is-unread' : '' ?>"
      data-type="<?= htmlspecialchars($typeNotif) ?>"
      data-unread="<?= $isUnread ? '1' : '0' ?>"
    >
      <div class="fo-notif-node <?= $nodeTone ?>" aria-hidden="true"><?= $nodeIcon ?></div>

      <div class="fo-notif-body">
        <div class="fo-notif-top">
          <div class="fo-notif-badges">
            <span class="module-status <?= $badgeClass ?>"><?= htmlspecialchars($badgeLabel) ?></span>
            <?php if ($isUnread): ?>
              <span class="fo-unread-pill"><i aria-hidden="true"></i> <?= htmlspecialchars(__('notif_new')) ?></span>
            <?php endif; ?>
          </div>
          <time class="fo-notif-time"><?= htmlspecialchars($n['created_at']) ?></time>
        </div>

        <h3 class="fo-notif-title"><?= htmlspecialchars($n['titre']) ?></h3>
        <p class="fo-notif-msg"><?= htmlspecialchars($n['message']) ?></p>

        <div class="fo-notif-chips">
          <span class="fo-chip">👤 <?= htmlspecialchars($n['prenom'] . ' ' . $n['nom']) ?></span>
          <?php if (!$isAdminMsg && (!empty($n['ancien_statut']) || !empty($n['nouveau_statut']))): ?>
            <span class="fo-chip">⇄ <?= htmlspecialchars(__v((string)$n['ancien_statut'])) ?> → <?= htmlspecialchars(__v((string)$n['nouveau_statut'])) ?></span>
          <?php endif; ?>
        </div>

        <div class="fo-notif-footer">
          <a class="small" href="<?= BASE_URL ?>/views/FrontOffice/assistance.php?entity=demande&action=show&id=<?= (int)$n['iddemande'] ?><?= $isAdminMsg ? '#chat-demande' : '' ?>">
            <?= htmlspecialchars(__('btn_view_demande')) ?> #<?= (int)$n['iddemande'] ?>
          </a>
          <?php if ($isUnread): ?>
            <form method="post" action="<?= BASE_URL ?>/views/FrontOffice/assistance.php?entity=notification&action=read&id=<?= (int)$n['idnotification'] ?>">
              <button class="small fo-mark-read-btn" type="submit"><?= htmlspecialchars(__('btn_mark_read')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <script>
  (function () {
    const pills = document.querySelectorAll('#fo-notif-filters .fo-filter-pill');
    const search = document.getElementById('fo-notif-search');
    const items = Array.from(document.querySelectorAll('#fo-notif-list .fo-notif-item'));
    let activeFilter = 'all';

    function apply() {
      const q = (search ? search.value : '').trim().toLowerCase();
      items.forEach((item) => {
        const type = item.getAttribute('data-type') || '';
        const unread = item.getAttribute('data-unread') === '1';
        let okFilter = true;
        if (activeFilter === 'unread') okFilter = unread;
        else if (activeFilter !== 'all') okFilter = (type === activeFilter);
        const okQ = !q || item.textContent.toLowerCase().includes(q);
        item.style.display = (okFilter && okQ) ? '' : 'none';
      });
    }

    pills.forEach((btn) => {
      btn.addEventListener('click', () => {
        pills.forEach((p) => p.classList.remove('active'));
        btn.classList.add('active');
        activeFilter = btn.getAttribute('data-filter') || 'all';
        apply();
      });
    });

    if (search) search.addEventListener('input', apply);
  })();
  </script>
<?php endif; ?>
<?php require __DIR__.'/../../Shared/footer.php'; ?>
