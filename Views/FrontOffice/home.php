<?php $pageTitle = 'APPLE – Votre espace santé mentale'; require __DIR__ . '/../Shared/header.php'; ?>
<section class="fo-hero">
  <div class="fo-hero-copy">
    <span class="fo-hero-eyebrow"><?= e(__('home.eyebrow')) ?></span>
    <h1><?= e(__('home.hero_title_1')) ?> <span style="color:var(--ml-terracotta);"><?= e(__('home.hero_title_highlight')) ?>.</span></h1>
    <p class="fo-hero-lead"><?= e(__('home.hero_lead')) ?></p>
    <p class="fo-hero-desc"><?= e(__('home.hero_desc')) ?></p>
    <div class="fo-hero-actions">
      <a class="fo-btn-coral" href="index.php?space=front&page=front.test.create"><?= e(__('home.cta_test')) ?></a>
      <a class="fo-btn-outline" href="index.php?space=front&page=front.bilans"><?= e(__('home.cta_bilans')) ?></a>
    </div>
  </div>
  <div class="fo-hero-visual">
    <div class="fo-hero-circle">
      <svg viewBox="0 0 260 260" width="240" height="240" aria-hidden="true">
        <defs>
          <linearGradient id="calmGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#173B3F"/>
            <stop offset="100%" stop-color="#173B3F"/>
          </linearGradient>
        </defs>
        <circle cx="130" cy="130" r="118" fill="var(--ml-bg)"/>
        <path d="M52,182 Q92,138 132,164 T210,152 L210,210 L52,210 Z" fill="#28C76F" opacity="0.18"/>
        <circle cx="130" cy="112" r="46" fill="url(#calmGrad)"/>
        <path d="M130,90 C142,78 158,86 154,102 C150,116 130,128 130,128 C130,128 110,116 106,102 C102,86 118,78 130,90 Z" fill="var(--ml-terracotta)"/>
        <circle cx="130" cy="112" r="62" fill="none" stroke="var(--ml-forest)" stroke-width="2" stroke-dasharray="6 6" opacity="0.25"/>
      </svg>
    </div>
    <div class="fo-hero-caption">
      <i class="fas fa-shield-alt"></i> <?= e(__('home.hero_caption')) ?>
    </div>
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
      <h2 style="margin:0;font-size:19px;color:var(--ml-forest);"><?= e(__('weekly.title')) ?></h2>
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
