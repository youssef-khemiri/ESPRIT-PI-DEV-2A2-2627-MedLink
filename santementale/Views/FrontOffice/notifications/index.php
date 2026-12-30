<?php
$pageTitle = __('notif.page_title') . '';
require __DIR__ . '/../../Shared/header.php';

$dailyPositive = $GLOBALS['appleDailyPositive'] ?? null;
$dismissedToday = ($_SESSION['apple_positive_dismissed_date'] ?? '') === date('Y-m-d');
$wellnessBreak = $GLOBALS['appleWellnessBreak'] ?? null;
$wellnessDismissed = ($_SESSION['apple_wellness_dismissed_date'] ?? '') === date('Y-m-d');
$suggestion = $GLOBALS['applePersonalizedSuggestion'] ?? null;
$suggestionDismissed = ($_SESSION['apple_suggestion_dismissed_date'] ?? '') === date('Y-m-d');
$hasAny = (is_array($dailyPositive) && !$dismissedToday)
    || (is_array($wellnessBreak) && !$wellnessDismissed)
    || (is_array($suggestion) && !$suggestionDismissed);
?>

<div class="module-title">
  <p class="eyebrow"><?= e(__('notif.eyebrow')) ?></p>
  <h1><?= e(__('notif.page_title')) ?></h1>
</div>

<?php if (!empty($GLOBALS['psyRelance'])): $relance = $GLOBALS['psyRelance']; $hasAny = true; ?>
  <section class="module-panel" style="margin-bottom:16px;">
    <p class="module-alert">Votre rendez-vous avec <?= e(trim($relance['prenom'] . ' ' . $relance['nom'])) ?> n'a pas été confirmé. Choisissez un autre professionnel.</p>
    <a class="module-btn module-btn-coral" data-noslide="1" target="_top" href="../module_rendezvous/index.php?space=front&controller=consultation&action=form&from=sante&bilan=<?= (int)$relance['idbilan'] ?>">Choisir un autre professionnel</a>
  </section>
<?php endif; ?>

<?php if (!$hasAny): ?>
  <section class="module-panel">
    <p style="margin:0;color:var(--ml-text-muted);font-size:15px;"><?= e(__('notif.empty')) ?></p>
  </section>
<?php else: ?>
  <div class="apple-notif-grid">
    <?php if (is_array($dailyPositive) && !$dismissedToday): ?>
      <div class="apple-positive-banner" role="status">
        <div class="apple-positive-icon" aria-hidden="true">☀</div>
        <div class="apple-positive-body">
          <span class="apple-positive-label"><?= e(__('notif.positive_title')) ?></span>
          <p class="apple-positive-text">« <?= e($dailyPositive['message'] ?? 'Prendre soin de soi commence par un petit pas.') ?> »</p>
        </div>
        <form method="post" action="index.php?space=front&page=front.positive.dismiss" class="apple-positive-dismiss">
          <?= Security::csrfField() ?>
          <button type="submit" title="<?= e(__('notif.hide')) ?>" aria-label="<?= e(__('notif.hide')) ?>">×</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if (is_array($wellnessBreak) && !$wellnessDismissed): ?>
      <div class="apple-wellness-banner" role="status">
        <div class="apple-wellness-icon" aria-hidden="true">🌿</div>
        <div class="apple-positive-body">
          <span class="apple-wellness-label"><?= e(__('notif.wellness_title')) ?></span>
          <p class="apple-positive-text"><?= e($wellnessBreak['message'] ?? '') ?></p>
          <form method="post" action="index.php?space=front&page=front.wellness.complete" style="margin-top:8px;">
            <?= Security::csrfField() ?>
            <button type="submit" class="apple-wellness-complete-btn"><?= e(__('notif.wellness_done')) ?></button>
          </form>
        </div>
        <form method="post" action="index.php?space=front&page=front.wellness.dismiss" class="apple-positive-dismiss">
          <?= Security::csrfField() ?>
          <button type="submit" title="<?= e(__('notif.hide')) ?>" aria-label="<?= e(__('notif.hide')) ?>">×</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if (is_array($suggestion) && !$suggestionDismissed): ?>
      <div class="apple-suggestion-banner" role="status">
        <div class="apple-suggestion-icon" aria-hidden="true">✦</div>
        <div class="apple-positive-body">
          <span class="apple-suggestion-label"><?= e(__('notif.suggestion_title')) ?></span>
          <p class="apple-positive-text"><?= e($suggestion['message'] ?? '') ?></p>
          <a href="<?= e($suggestion['cta_url'] ?? 'index.php?space=front&page=front.home') ?>" class="apple-suggestion-cta" style="margin-top:8px;">
            <?= e($suggestion['cta_label'] ?? __('notif.discover')) ?>
          </a>
        </div>
        <form method="post" action="index.php?space=front&page=front.suggestion.dismiss" class="apple-positive-dismiss">
          <?= Security::csrfField() ?>
          <button type="submit" title="<?= e(__('notif.hide')) ?>" aria-label="<?= e(__('notif.hide')) ?>">×</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
