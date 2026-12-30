<?php
$pageTitle = 'Journal personnel privé';
require __DIR__ . '/../../Shared/header.php';

$entries = $_SESSION['apple_private_journal'] ?? [];
if (!is_array($entries)) {
    $entries = [];
}
?>

<div class="module-title">
  <p class="eyebrow">SANTÉ MENTALE</p>
  <h1>Journal personnel privé</h1>
</div>

<div class="module-notice" style="margin-bottom: 20px;">
  <strong>Espace confidentiel :</strong> vos notes restent strictement privées dans votre session et ne sont pas visibles par l'administrateur.
</div>

<section class="module-panel" style="margin-bottom: 22px;">
  <h2 style="margin: 0 0 12px; font-size: 18px; color: var(--ml-forest);">Écrire une nouvelle note</h2>
  <form method="post" action="index.php?space=front&page=front.journal.save">
    <?= Security::csrfField() ?>
    <div style="margin-bottom: 12px;">
      <label for="journal_title" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">Titre (optionnel)</label>
      <input id="journal_title" name="journal_title" type="text" maxlength="100" placeholder="Ex. : Pensées du soir, événement marquant..." style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;">
    </div>
    <div style="margin-bottom: 14px;">
      <label for="journal_content" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">Votre note</label>
      <textarea id="journal_content" name="journal_content" rows="4" required maxlength="2000" placeholder="Écrivez librement ce que vous ressentez, vos pensées ou les événements de votre journée..." style="width:100%;box-sizing:border-box;padding:12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;resize:vertical;"></textarea>
    </div>
    <button type="submit" class="module-btn">Enregistrer dans mon journal</button>
  </form>
</section>

<section class="module-panel">
  <h2 style="margin: 0 0 14px; font-size: 18px; color: var(--ml-forest);">Mes notes privées (<?= count($entries) ?>)</h2>
  <?php if (!$entries): ?>
    <p style="margin: 0; color: var(--ml-text-muted); font-size: 14px;">Aucune note enregistrée pour le moment. Commencez quand vous le souhaitez.</p>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 14px;">
      <?php foreach ($entries as $entry): ?>
        <article style="background:var(--ml-bg);border:1px solid var(--ml-border);border-radius:12px;padding:14px 16px;">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px;">
            <div>
              <strong style="color:var(--ml-forest);font-size:15px;"><?= e($entry['title'] ?? 'Note du jour') ?></strong>
              <span style="display:block;font-size:12px;color:var(--ml-text-muted);"><?= e($entry['date'] ?? '') ?></span>
            </div>
            <form method="post" action="index.php?space=front&page=front.journal.delete">
              <?= Security::csrfField() ?>
              <input type="hidden" name="entry_id" value="<?= e($entry['id'] ?? '') ?>">
              <button type="submit" class="link-danger" style="font-size:12.5px;">Supprimer</button>
            </form>
          </div>
          <p style="margin:0;color:var(--ml-forest);font-size:14px;line-height:1.55;white-space:pre-line;"><?= e($entry['content'] ?? '') ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php
  $memories = $_SESSION['apple_memories_museum'] ?? [];
  if (!is_array($memories)) {
      $memories = [];
  }
  $typeLabels = [
      'moment' => '✨ Moment heureux',
      'citation' => '💬 Citation',
      'photo' => '📷 Photo souvenir',
  ];
?>
<section class="module-panel" style="margin-top: 22px;">
  <h2 style="margin: 0 0 6px; font-size: 18px; color: var(--ml-forest);">Mon musée des bons souvenirs</h2>
  <p style="margin: 0 0 16px; color: var(--ml-text-muted); font-size: 14px;">Conservez vos moments heureux, citations préférées et photos apaisantes dans votre galerie privée.</p>

  <form method="post" action="index.php?space=front&page=front.memory.save" enctype="multipart/form-data" style="margin-bottom: 20px; padding-bottom: 18px; border-bottom: 1px solid #e6e4d7;">
    <?= Security::csrfField() ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
      <div>
        <label for="memory_type" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Type de souvenir</label>
        <select id="memory_type" name="memory_type" style="width:100%;padding:9px 10px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;font-size:13.5px;">
          <option value="moment">✨ Moment heureux</option>
          <option value="citation">💬 Citation</option>
          <option value="photo">📷 Photo souvenir</option>
        </select>
      </div>
      <div>
        <label for="memory_title" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Titre</label>
        <input id="memory_title" name="memory_title" type="text" maxlength="100" placeholder="Ex. : Promenade au soleil..." style="width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;font-size:13.5px;">
      </div>
      <div>
        <label for="memory_date" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Date du souvenir</label>
        <input id="memory_date" name="memory_date" type="date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required style="width:100%;box-sizing:border-box;padding:8px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;font-size:13.5px;">
      </div>
      <div>
        <label for="memory_photo" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Photo (optionnelle, max 500 Ko)</label>
        <input id="memory_photo" name="memory_photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" style="width:100%;font-size:12.5px;">
      </div>
    </div>
    <div style="margin-bottom: 12px;">
      <label for="memory_content" style="display:block;font-size:13px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Souvenir ou citation</label>
      <textarea id="memory_content" name="memory_content" rows="2" maxlength="1000" placeholder="Décrivez ce moment heureux ou écrivez une citation qui vous fait du bien..." style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ml-border);border-radius:10px;font:inherit;resize:vertical;"></textarea>
    </div>
    <button type="submit" class="module-btn module-btn-coral">Ajouter au musée</button>
  </form>

  <?php if (!$memories): ?>
    <p style="margin: 0; color: var(--ml-text-muted); font-size: 14px;">Votre musée est encore vide. Ajoutez votre premier bon souvenir ci-dessus.</p>
  <?php else: ?>
    <div class="museum-grid">
      <?php foreach ($memories as $mem): ?>
        <article class="museum-card">
          <?php if (!empty($mem['image'])): ?>
            <img src="<?= e($mem['image']) ?>" alt="<?= e($mem['title'] ?? 'Souvenir') ?>" class="museum-img">
          <?php endif; ?>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
            <span class="museum-type"><?= e($typeLabels[$mem['type'] ?? 'moment'] ?? '✨ Souvenir') ?></span>
            <form method="post" action="index.php?space=front&page=front.memory.delete">
              <?= Security::csrfField() ?>
              <input type="hidden" name="memory_id" value="<?= e($mem['id'] ?? '') ?>">
              <button type="submit" class="link-danger" style="font-size:12px;">Retirer</button>
            </form>
          </div>
          <h3 style="margin:0 0 6px;font-size:15px;color:var(--ml-forest);"><?= e($mem['title'] ?? 'Bon souvenir') ?></h3>
          <?php if (!empty($mem['content'])): ?>
            <p style="margin:0 0 8px;font-size:13.5px;color:var(--ml-text-muted);line-height:1.5;"><?= e($mem['content']) ?></p>
          <?php endif; ?>
          <span style="font-size:11.5px;color:#8b92a1;"><?= e($mem['date'] ?? '') ?></span>
          <?php if ($next = apple_next_anniversary((string)($mem['date'] ?? ''))): ?>
            <div class="museum-reminder">
              🔔 Rappel chaque année · prochain : <?= e($next->format('d/m/Y')) ?><br>
              <a href="<?= e(apple_reminder_ics($mem)) ?>" download="souvenir.ics">Ajouter à mon agenda</a>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
