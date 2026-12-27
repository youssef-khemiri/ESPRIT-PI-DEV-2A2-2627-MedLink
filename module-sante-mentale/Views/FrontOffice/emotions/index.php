<?php
$pageTitle = 'Calendrier des émotions · APPLE';
require __DIR__ . '/../../Shared/header.php';

$emotions = [
    'heureux' => ['label' => 'Heureux', 'emoji' => '😊', 'color' => '#28C76F', 'bg' => 'rgba(40, 199, 111, 0.16)'],
    'calme'   => ['label' => 'Calme',   'emoji' => '😌', 'color' => '#3B82F6', 'bg' => 'rgba(59, 130, 246, 0.16)'],
    'fatigue' => ['label' => 'Fatigué', 'emoji' => '😴', 'color' => '#FF9F43', 'bg' => 'rgba(255, 159, 67, 0.18)'],
    'stresse' => ['label' => 'Stressé', 'emoji' => '😰', 'color' => '#FF5A4E', 'bg' => 'rgba(255, 90, 78, 0.16)'],
    'triste'  => ['label' => 'Triste',  'emoji' => '😔', 'color' => '#6B7280', 'bg' => 'rgba(107, 114, 128, 0.16)'],
];

$saved = $_SESSION['apple_emotions'] ?? [];
$today = date('Y-m-d');
$year = (int)date('Y');
$month = (int)date('m');
$daysInMonth = (int)date('t');
$firstWeekday = (int)date('N', strtotime(sprintf('%04d-%02d-01', $year, $month))); // 1 (Lun) .. 7 (Dim)

$counts = array_fill_keys(array_keys($emotions), 0);
$monthPrefix = sprintf('%04d-%02d-', $year, $month);
foreach ($saved as $d => $emo) {
    if (is_string($d) && str_starts_with($d, $monthPrefix) && isset($counts[$emo])) {
        $counts[$emo]++;
    }
}
?>

<div class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · APPLE</p>
  <h1>Calendrier des émotions</h1>
</div>

<section class="module-panel" style="margin-bottom: 22px;">
  <h2 style="margin: 0 0 8px; font-size: 18px; color: var(--ml-forest);">Comment vous sentez-vous aujourd'hui ?</h2>
  <p style="margin: 0 0 16px; color: var(--ml-text-muted); font-size: 14px;">Choisissez une émotion pour l'enregistrer dans votre calendrier personnel.</p>

  <form method="post" action="index.php?space=front&page=front.emotion.save" class="emotion-picker-form">
    <?= Security::csrfField() ?>
    <div style="margin-bottom: 14px;">
      <label for="emotion_date" style="font-size: 13px; font-weight: 700; color: var(--ml-forest); margin-right: 8px;">Date :</label>
      <input id="emotion_date" name="emotion_date" type="date" value="<?= e($today) ?>" max="<?= e($today) ?>" style="padding: 7px 10px; border: 1px solid var(--ml-border); border-radius: 8px; font: inherit; font-size: 13px;">
    </div>
    <div class="emotion-picker-grid">
      <?php foreach ($emotions as $key => $meta): ?>
        <button type="submit" name="emotion" value="<?= e($key) ?>" class="emotion-choice-btn" style="--emo-color: <?= e($meta['color']) ?>; --emo-bg: <?= e($meta['bg']) ?>;">
          <span class="emotion-choice-emoji"><?= $meta['emoji'] ?></span>
          <span><?= e($meta['label']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </form>
</section>

<section class="module-panel" style="margin-bottom: 22px;">
  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
    <h2 style="margin: 0; font-size: 18px; color: var(--ml-forest);">Calendrier du mois (<?= e(date('m/Y')) ?>)</h2>
    <div class="emotion-legend">
      <?php foreach ($emotions as $meta): ?>
        <span><i style="background: <?= e($meta['color']) ?>;"></i><?= $meta['emoji'] ?> <?= e($meta['label']) ?></span>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="emotion-cal-grid">
    <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $wd): ?>
      <div class="emotion-cal-head"><?= $wd ?></div>
    <?php endforeach; ?>

    <?php for ($i = 1; $i < $firstWeekday; $i++): ?>
      <div class="emotion-cal-cell empty"></div>
    <?php endfor; ?>

    <?php for ($day = 1; $day <= $daysInMonth; $day++):
      $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
      $emoKey = $saved[$dateStr] ?? null;
      $meta = $emoKey && isset($emotions[$emoKey]) ? $emotions[$emoKey] : null;
      $isToday = $dateStr === $today;
    ?>
      <div class="emotion-cal-cell<?= $isToday ? ' today' : '' ?>" <?= $meta ? 'style="background:' . e($meta['bg']) . ';border-color:' . e($meta['color']) . ';"' : '' ?>>
        <span class="emotion-cal-day"><?= $day ?></span>
        <?php if ($meta): ?>
          <span class="emotion-cal-emoji" title="<?= e($meta['label']) ?>"><?= $meta['emoji'] ?></span>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
</section>

<section class="module-panel">
  <h2 style="margin: 0 0 12px; font-size: 18px; color: var(--ml-forest);">Évolution ce mois-ci</h2>
  <div class="emotion-stats-grid">
    <?php foreach ($emotions as $key => $meta): ?>
      <div class="emotion-stat-box" style="border-top: 3px solid <?= e($meta['color']) ?>;">
        <span class="emotion-stat-emoji"><?= $meta['emoji'] ?></span>
        <strong><?= (int)$counts[$key] ?></strong>
        <span><?= e($meta['label']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
