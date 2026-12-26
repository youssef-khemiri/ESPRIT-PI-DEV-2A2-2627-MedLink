<?php
$pageTitle = 'Mon avatar émotionnel · APPLE';
require __DIR__ . '/../../Shared/header.php';

$avatar = $_SESSION['apple_avatar'] ?? ['name' => 'Mon avatar', 'color' => '#173B3F', 'emotion' => 'calme', 'history' => []];
$emotions = [
    'heureux' => ['label' => 'Heureux', 'emoji' => '😊'],
    'calme'   => ['label' => 'Calme',   'emoji' => '😌'],
    'fatigue' => ['label' => 'Fatigué', 'emoji' => '😴'],
    'stresse' => ['label' => 'Stressé', 'emoji' => '😰'],
    'triste'  => ['label' => 'Triste',  'emoji' => '😔'],
];
$colors = [
    '#173B3F' => 'Forêt MEDLINK',
    '#28C76F' => 'Vert apaisant',
    '#3B82F6' => 'Bleu clair',
    '#C58B65' => 'Terracotta MEDLINK',
    '#FF9F43' => 'Ambre',
];
$currentEmo = $avatar['emotion'] ?? 'calme';
$currentEmoji = $emotions[$currentEmo]['emoji'] ?? '😌';
$currentLabel = $emotions[$currentEmo]['label'] ?? 'Calme';
$history = is_array($avatar['history'] ?? null) ? $avatar['history'] : [];
?>

<div class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · APPLE</p>
  <h1>Mon avatar émotionnel</h1>
</div>

<section class="module-panel" style="margin-bottom: 22px;">
  <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:18px;">
    <div style="width:74px;height:74px;border-radius:20px;background:<?= e($avatar['color'] ?? '#173B3F') ?>;display:flex;align-items:center;justify-content:center;font-size:38px;box-shadow:0 8px 20px var(--ml-border);">
      <?= $currentEmoji ?>
    </div>
    <div>
      <h2 style="margin:0 0 4px;font-size:20px;color:var(--ml-forest);"><?= e($avatar['name'] ?? 'Mon avatar') ?></h2>
      <p style="margin:0;color:var(--ml-text-muted);font-size:14px;">Expression actuelle : <strong><?= e($currentLabel) ?></strong></p>
    </div>
  </div>

  <form method="post" action="index.php?space=front&page=front.avatar.save">
    <?= Security::csrfField() ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:14px;">
      <div>
        <label for="avatar_name" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">Nom de votre avatar</label>
        <input id="avatar_name" name="avatar_name" type="text" maxlength="40" value="<?= e($avatar['name'] ?? 'Mon avatar') ?>" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;">
      </div>
      <div>
        <label for="avatar_color" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">Couleur de fond</label>
        <select id="avatar_color" name="avatar_color" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;">
          <?php foreach ($colors as $hex => $cLabel): ?>
            <option value="<?= e($hex) ?>" <?= ($avatar['color'] ?? '#173B3F') === $hex ? 'selected' : '' ?>><?= e($cLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="avatar_emotion" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">Émotion actuelle</label>
        <select id="avatar_emotion" name="avatar_emotion" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;">
          <?php foreach ($emotions as $k => $meta): ?>
            <option value="<?= e($k) ?>" <?= $currentEmo === $k ? 'selected' : '' ?>><?= $meta['emoji'] ?> <?= e($meta['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="module-btn">Mettre à jour mon avatar</button>
  </form>
</section>

<section class="module-panel">
  <h2 style="margin: 0 0 12px; font-size: 18px; color: var(--ml-forest);">Évolution de mon avatar dans le temps</h2>
  <?php if (!$history): ?>
    <p style="margin:0;color:var(--ml-text-muted);font-size:14px;">Aucun changement enregistré pour le moment. Mettez à jour votre avatar pour démarrer votre suivi.</p>
  <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:8px;">
      <?php foreach ($history as $h):
        $ek = $h['emotion'] ?? 'calme';
        $em = $emotions[$ek] ?? $emotions['calme'];
      ?>
        <div style="display:flex;align-items:center;justify-content:space-between;background:var(--ml-bg);border:1px solid var(--ml-border);border-radius:10px;padding:10px 14px;">
          <span style="font-size:14px;font-weight:700;color:var(--ml-forest);"><?= $em['emoji'] ?> <?= e($em['label']) ?></span>
          <span style="font-size:12px;color:var(--ml-text-muted);"><?= e($h['date'] ?? '') ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
