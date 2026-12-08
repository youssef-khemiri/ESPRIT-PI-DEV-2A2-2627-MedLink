<?php use Models\Advice; $preview = Advice::imageUrl($item['image_path'] ?? null); ?>
<div class="adm-pagehead">
  <div>
    <h1><?= $item ? 'Modifier un conseil' : 'Ajouter un conseil' ?></h1>
    <p>Le conseil sera affiché dans le Front Office pour l'état de santé choisi.</p>
  </div>
</div>

<section class="adm-card adm-form-card">
  <div class="adm-card-body">
    <form class="adm-form" method="post" action="<?= BASE_URL ?>/admin/advice/<?= $item ? 'update' : 'store' ?>">
      <?php if ($item): ?><input type="hidden" name="id_conseil" value="<?= (int)$item['id_conseil'] ?>"><?php endif; ?>

      <div class="adm-field">
        <label for="id_etat_sante">État de santé</label>
        <select class="adm-input" id="id_etat_sante" name="id_etat_sante" required>
          <option value="">— Sélectionner —</option>
          <?php foreach ($conditions as $condition): ?>
            <option value="<?= (int)$condition['id_etat_sante'] ?>" <?= $item && mb_strtolower($item['type_maladie']) === mb_strtolower($condition['type_maladie']) ? 'selected' : '' ?>><?= e($condition['type_maladie']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="adm-field">
        <label for="nom_conseil">Titre du conseil</label>
        <input class="adm-input" id="nom_conseil" name="nom_conseil" required maxlength="150" value="<?= e($item['nom_conseil'] ?? '') ?>">
      </div>

      <div class="adm-field">
        <label for="conseil">Conseil</label>
        <textarea class="adm-input" id="conseil" name="conseil" required rows="5"><?= e($item['conseil'] ?? '') ?></textarea>
      </div>

      <div class="adm-field">
        <label for="precaution">Précaution <span class="opt">(facultatif)</span></label>
        <textarea class="adm-input" id="precaution" name="precaution" rows="3"><?= e($item['precaution'] ?? '') ?></textarea>
      </div>

      <div class="adm-field">
        <label for="image_path">Photo <span class="opt">(facultatif)</span></label>
        <input class="adm-input" id="image_path" name="image_path" type="text" maxlength="500" placeholder="https://… ou Views/assets/img/…" value="<?= e($item['image_path'] ?? '') ?>">
        <p class="hint">Adresse d'une image. Sans photo, une image de secours est affichée.</p>
        <div class="adm-preview" id="photoPreview" <?= $preview ? '' : 'hidden' ?>><img src="<?= e($preview ?? '') ?>" alt="Aperçu de la photo"></div>
      </div>

      <div class="adm-form-actions">
        <button class="adm-btn adm-btn-primary" type="submit"><i class="fas fa-check"></i> Enregistrer</button>
        <a class="adm-btn adm-btn-secondary" href="<?= BASE_URL ?>/admin/advice">Annuler</a>
      </div>
    </form>
  </div>
</section>

<script>
(function () {
  // Aperçu de la photo : met à jour l'image quand l'adresse change.
  var input = document.getElementById('image_path');
  var box = document.getElementById('photoPreview');
  var img = box.querySelector('img');
  var base = <?= json_encode(BASE_URL) ?>;
  function refresh() {
    var v = input.value.trim();
    if (!v) { box.hidden = true; return; }
    img.src = /^(https?:\/\/|\/)/i.test(v) ? v : base + '/' + v.replace(/^\/+/, '');
    box.hidden = false;
  }
  input.addEventListener('change', refresh);
  img.addEventListener('error', function () { box.hidden = true; });
})();
</script>
