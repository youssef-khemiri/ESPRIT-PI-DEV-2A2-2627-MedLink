<?php
$pageTitle = 'Boîte à questions confidentielle · APPLE';
require __DIR__ . '/../../Shared/header.php';

$questions = NotificationService::getPatientQuestions(session_id());
$flashSuccess = $_SESSION['apple_patient_flash_success'] ?? '';
unset($_SESSION['apple_patient_flash_success']);
?>

<div class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · APPLE</p>
  <h1>Boîte à questions confidentielle</h1>
</div>

<?php if ($flashSuccess !== ''): ?>
  <div class="module-notice" style="border-left-color:#28c76f;margin-bottom:20px;">
    <strong>Confirmation :</strong> <?= e($flashSuccess) ?>
  </div>
<?php endif; ?>

<div class="module-notice" style="margin-bottom: 20px;">
  <strong>Confidentialité garantie :</strong> votre question est transmise uniquement à un professionnel, sans jamais être affichée publiquement. Sa réponse apparaîtra ici, dans votre espace personnel.
</div>

<section class="module-panel" style="margin-bottom: 22px;">
  <h2 style="margin: 0 0 12px; font-size: 18px; color: var(--ml-forest);">Poser une question à un professionnel</h2>
  <form method="post" action="index.php?space=front&page=front.question.send">
    <?= Security::csrfField() ?>
    <div style="margin-bottom: 14px;">
      <label for="question_text" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">Votre question</label>
      <textarea id="question_text" name="question_text" rows="4" required maxlength="1500" placeholder="Écrivez votre question en toute confiance..." style="width:100%;box-sizing:border-box;padding:12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;resize:vertical;"></textarea>
    </div>
    <button type="submit" class="module-btn">Envoyer confidentiellement</button>
  </form>
</section>

<section class="module-panel">
  <h2 style="margin: 0 0 14px; font-size: 18px; color: var(--ml-forest);">Mes questions &amp; réponses (<?= count($questions) ?>)</h2>
  <?php if (!$questions): ?>
    <p style="margin: 0; color: var(--ml-text-muted); font-size: 14px;">Vous n'avez pas encore envoyé de question.</p>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 14px;">
      <?php foreach ($questions as $q): ?>
        <article style="background:var(--ml-bg);border:1px solid var(--ml-border);border-radius:12px;padding:14px 16px;">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;">
            <span style="font-size:12px;color:var(--ml-text-muted);font-weight:600;">Envoyée le <?= e($q['created_at'] ?? '') ?></span>
            <?php if (!empty($q['answer'])): ?>
              <span class="module-status" style="background:#e5f7f1;color:#16805e;">Réponse reçue</span>
            <?php else: ?>
              <span class="module-status" style="background:#fff4df;color:#9a6a14;">En attente de réponse</span>
            <?php endif; ?>
          </div>
          <p style="margin:0 0 10px;color:var(--ml-forest);font-size:14px;line-height:1.5;white-space:pre-line;"><?= e($q['question'] ?? '') ?></p>
          <?php if (!empty($q['answer'])): ?>
            <div style="background:var(--ml-white);border-left:3px solid #28c76f;border-radius:8px;padding:10px 12px;">
              <strong style="display:block;font-size:12px;color:#16805e;margin-bottom:4px;">Réponse du professionnel (<?= e($q['answered_at'] ?? '') ?>) :</strong>
              <p style="margin:0;color:var(--ml-forest);font-size:13.5px;line-height:1.5;white-space:pre-line;"><?= e($q['answer']) ?></p>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
