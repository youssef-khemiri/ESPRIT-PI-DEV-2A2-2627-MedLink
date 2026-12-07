<?php $pageTitle = 'APPLE – Votre espace santé mentale'; require __DIR__ . '/../Shared/header.php'; ?>
<section class="apple-welcome">
  <div class="welcome-copy">
    <span class="eyebrow"><?= e(__('home.eyebrow')) ?></span>
    <h1><?= e(__('home.hero_title_1')) ?> <em><?= e(__('home.hero_title_highlight')) ?></em> <?= e(__('home.hero_title_2')) ?></h1>
    <p><?= e(__('home.hero_desc')) ?></p>
    <div class="welcome-actions">
      <a class="primary-action" href="index.php?space=front&page=front.test.create"><?= e(__('home.cta_test')) ?> <span>→</span></a>
      <a class="secondary-action" href="index.php?space=front&page=front.bilans"><?= e(__('home.cta_bilans')) ?></a>
    </div>
  </div>
  <div class="welcome-art">
    <div class="art-orbit orbit-one"></div>
    <div class="art-orbit orbit-two"></div>
    <div class="art-heart">♡</div>
    <div class="art-note">Votre bien-être<br>compte.</div>
  </div>
</section>

<section class="home-cards">
  <article>
    <span>01 · QUESTIONNAIRE</span>
    <h2>Faire le point</h2>
    <p>Répondez à 6 questions simples pour obtenir automatiquement un score indicatif sur 18, en lecture seule.</p>
    <a href="index.php?space=front&page=front.test.create">Passer un test →</a>
  </article>
  <article>
    <span>02 · BILANS &amp; PDF</span>
    <h2>Suivre son parcours</h2>
    <p>Retrouvez vos tests précédents, demandez une analyse IA ou consultez vos bilans validés avec leur PDF.</p>
    <a href="index.php?space=front&page=front.tests">Voir mes tests →</a>
  </article>
  <article>
    <span>03 · ASSISTANT IA</span>
    <h2>Être accompagné</h2>
    <p>Échangez en français avec APPLE, l'assistant conversationnel flottant, pour obtenir écoute et repères généraux.</p>
    <button type="button" class="text-action" onclick="document.getElementById('chatToggle').click()">Parler à APPLE →</button>
  </article>
</section>

<?php
  $capsule = NotificationService::getDailyCapsule(I18n::locale());
?>
<section class="apple-capsule-card" aria-label="<?= e($capsule['title']) ?>">
  <div class="apple-capsule-icon" aria-hidden="true">☀</div>
  <div>
    <span class="apple-capsule-label"><?= e($capsule['title']) ?></span>
    <p class="apple-capsule-text">« <?= e($capsule['message']) ?> »</p>
  </div>
</section>

<?php
  $weekly = $GLOBALS['appleWeeklySummary'] ?? ['period' => '7 derniers jours', 'testsCount' => 0, 'activitiesCount' => 0, 'bilansViewedCount' => 0];
?>
<section class="apple-weekly-card" aria-label="Résumé hebdomadaire personnel">
  <div class="apple-weekly-head">
    <div>
      <p class="eyebrow" style="margin-bottom:4px;"><?= e(__('weekly.eyebrow')) ?></p>
      <h2 style="margin:0;font-size:19px;color:#141b2d;"><?= e(__('weekly.title')) ?></h2>
    </div>
    <span class="apple-weekly-period"><?= e(__('weekly.period')) ?></span>
  </div>
  <div class="apple-weekly-grid">
    <a class="apple-weekly-stat" href="index.php?space=front&page=front.tests">
      <strong><?= (int)$weekly['testsCount'] ?></strong>
      <span><?= e(__('weekly.tests')) ?></span>
    </a>
    <div class="apple-weekly-stat">
      <strong><?= (int)$weekly['activitiesCount'] ?></strong>
      <span><?= e(__('weekly.activities')) ?></span>
    </div>
    <a class="apple-weekly-stat" href="index.php?space=front&page=front.bilans">
      <strong><?= (int)$weekly['bilansViewedCount'] ?></strong>
      <span><?= e(__('weekly.bilans')) ?></span>
    </a>
  </div>
</section>

<p class="home-disclaimer">
  <strong><?= e(__('home.disclaimer_label')) ?></strong> <?= e(__('home.disclaimer_text')) ?>
</p>
<?php require __DIR__ . '/../Shared/footer.php'; ?>
