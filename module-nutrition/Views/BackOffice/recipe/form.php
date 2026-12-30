<?php
use Models\Advice;
use Models\Recipe;

// Valeurs du formulaire : saisie refusée ($old), sinon la recette modifiée ($item), sinon des valeurs par défaut.
$v = function (string $k, $default = '') use ($old, $item) {
    if (is_array($old) && array_key_exists($k, $old)) return is_scalar($old[$k]) ? (string)$old[$k] : $default;
    return isset($item[$k]) ? (string)$item[$k] : (string)$default;
};
$stateId = (int)$v('id_etat_sante', $preselect ?: '');
if (is_array($old)) {
    $ingRows = [];
    foreach ((array)($old['ing_nom'] ?? []) as $k => $n) {
        $ingRows[] = ['nom' => (string)$n, 'quantite' => (string)(($old['ing_qte'] ?? [])[$k] ?? ''), 'icone' => (string)(($old['ing_icone'] ?? [])[$k] ?? '')];
    }
    $steps = (string)($old['etapes'] ?? '');
} else {
    $ingRows = $item['ingredients'] ?? [];
    $steps = implode("\n", $item['etapes_liste'] ?? []);
}
while (count($ingRows) < 3) $ingRows[] = ['nom' => '', 'quantite' => '', 'icone' => ''];
$preview = Advice::imageUrl($v('image_path') ?: null);
$iconUrl = fn(string $i) => Recipe::iconUrl($i) ?? '';

$ingRow = function (array $r) use ($icons, $iconUrl) {
    $r = ['nom' => (string)($r['nom'] ?? ''), 'quantite' => (string)($r['quantite'] ?? ''), 'icone' => (string)($r['icone'] ?? '')]; ?>
          <div class="adm-ing-row" data-ing-row>
            <span class="adm-ing-ico" data-ing-preview><?php if ($r['icone'] !== '' && $iconUrl($r['icone'])): ?><img src="<?= e($iconUrl($r['icone'])) ?>" alt=""><?php else: ?><i class="fas fa-carrot"></i><?php endif; ?></span>
            <input class="adm-input" name="ing_nom[]" maxlength="100" placeholder="Ingrédient (ex. Tomate)" value="<?= e($r['nom']) ?>" aria-label="Nom de l'ingrédient">
            <input class="adm-input" name="ing_qte[]" maxlength="60" placeholder="Quantité (ex. 150 g)" value="<?= e((string)$r['quantite']) ?>" aria-label="Quantité">
            <select class="adm-input" name="ing_icone[]" data-ing-icon aria-label="Mini-photo de l'ingrédient">
              <option value="">— Sans photo —</option>
              <?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>" <?= $r['icone'] === $ic ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $ic)) ?></option><?php endforeach; ?>
            </select>
            <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" data-ing-remove aria-label="Retirer cet ingrédient"><i class="fas fa-xmark"></i></button>
          </div>
<?php };
?>
<div class="adm-pagehead">
  <div>
    <h1><?= $item ? 'Modifier une recette' : 'Ajouter une recette' ?></h1>
    <p>La recette sera proposée dans le Front Office aux personnes qui ont choisi cet état de santé.</p>
  </div>
  <div class="adm-actions">
    <a class="adm-btn adm-btn-secondary" href="<?= BASE_URL ?>/admin/recipes"><i class="fas fa-arrow-left"></i> Retour aux recettes</a>
  </div>
</div>

<form class="adm-recipe-form" method="post" action="<?= BASE_URL ?>/admin/recipes/<?= $item ? 'update' : 'store' ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <?php if ($item): ?><input type="hidden" name="id_recette" value="<?= (int)$item['id_recette'] ?>"><?php endif; ?>

  <div class="adm-recipe-grid">
    <div class="adm-stack">
      <section class="adm-card">
        <div class="adm-card-head"><h2><i class="fas fa-utensils"></i> La recette</h2></div>
        <div class="adm-card-body adm-form">
          <div class="adm-field">
            <label for="id_etat_sante">État de santé</label>
            <select class="adm-input" id="id_etat_sante" name="id_etat_sante" required>
              <option value="">— Sélectionner —</option>
              <?php foreach ($conditions as $c): ?>
                <option value="<?= (int)$c['id_etat_sante'] ?>" <?= $stateId === (int)$c['id_etat_sante'] ? 'selected' : '' ?>><?= e($c['type_maladie']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="adm-field">
            <label for="titre">Titre</label>
            <input class="adm-input" id="titre" name="titre" required maxlength="150" value="<?= e($v('titre')) ?>" placeholder="Ex. Salade de lentilles et légumes croquants">
          </div>
          <div class="adm-field">
            <label for="description">Description</label>
            <textarea class="adm-input" id="description" name="description" required maxlength="500" rows="3" placeholder="Une ou deux phrases qui présentent le repas."><?= e($v('description')) ?></textarea>
          </div>
          <div class="adm-field">
            <label for="bienfaits">Bienfaits <span class="opt">(facultatif)</span></label>
            <textarea class="adm-input" id="bienfaits" name="bienfaits" maxlength="500" rows="2" placeholder="Pourquoi ce repas convient à cet état de santé."><?= e($v('bienfaits')) ?></textarea>
          </div>
          <div class="adm-field-row">
            <div class="adm-field">
              <label for="duree_minutes">Durée (minutes)</label>
              <input class="adm-input" id="duree_minutes" name="duree_minutes" type="number" min="1" max="600" required value="<?= e($v('duree_minutes', 15)) ?>">
            </div>
            <div class="adm-field">
              <label for="portions">Portions</label>
              <input class="adm-input" id="portions" name="portions" type="number" min="1" max="20" required value="<?= e($v('portions', 1)) ?>">
            </div>
          </div>
        </div>
      </section>

      <section class="adm-card">
        <div class="adm-card-head"><h2><i class="fas fa-carrot"></i> Ingrédients</h2><small>Le nom est obligatoire ; la quantité et la mini-photo sont facultatives.</small></div>
        <div class="adm-card-body">
          <div class="adm-ing-list" data-ing-list>
<?php foreach ($ingRows as $r) $ingRow($r); ?>
          </div>
          <button type="button" class="adm-btn adm-btn-secondary adm-btn-sm" data-ing-add><i class="fas fa-plus"></i> Ajouter un ingrédient</button>
          <template data-ing-template>
<?php $ingRow(['nom' => '', 'quantite' => '', 'icone' => '']); ?>
          </template>
        </div>
      </section>

      <section class="adm-card">
        <div class="adm-card-head"><h2><i class="fas fa-list-ol"></i> Étapes de préparation</h2><small>Une étape par ligne.</small></div>
        <div class="adm-card-body">
          <div class="adm-field">
            <label for="etapes" class="adm-sr">Étapes</label>
            <textarea class="adm-input" id="etapes" name="etapes" required rows="7" placeholder="Rincer et égoutter les lentilles.&#10;Couper les légumes en petits dés.&#10;Mélanger et assaisonner."><?= e($steps) ?></textarea>
          </div>
        </div>
      </section>
    </div>

    <aside class="adm-stack adm-recipe-side">
      <section class="adm-card">
        <div class="adm-card-head"><h2><i class="fas fa-image"></i> Photo</h2></div>
        <div class="adm-card-body adm-form">
          <div class="adm-preview adm-recipe-preview" id="photoPreview" <?= $preview ? '' : 'hidden' ?>><img src="<?= e($preview ?? '') ?>" alt="Aperçu de la photo"></div>
          <div class="adm-field">
            <label for="image_file">Envoyer une photo <span class="opt">(JPG, PNG ou WEBP, 3 Mo max)</span></label>
            <input class="adm-input" id="image_file" name="image_file" type="file" accept="image/jpeg,image/png,image/webp">
          </div>
          <div class="adm-field">
            <label for="image_path">ou adresse de l'image</label>
            <input class="adm-input" id="image_path" name="image_path" type="text" maxlength="500" placeholder="https://… ou Views/assets/img/…" value="<?= e($v('image_path')) ?>">
            <p class="hint">Sans photo, une image de secours est affichée dans le Front Office.</p>
          </div>
        </div>
      </section>
      <div class="adm-card adm-card-body adm-recipe-save">
        <button class="adm-btn adm-btn-primary" type="submit"><i class="fas fa-check"></i> <?= $item ? 'Enregistrer les modifications' : 'Ajouter la recette' ?></button>
        <a class="adm-btn adm-btn-secondary" href="<?= BASE_URL ?>/admin/recipes">Annuler</a>
      </div>
    </aside>
  </div>
</form>

<script>
(function () {
  var base = <?= json_encode(BASE_URL) ?>;
  var icons = <?= json_encode(array_combine($icons, array_map($iconUrl, $icons)) ?: new stdClass(), JSON_UNESCAPED_SLASHES) ?>;
  var list = document.querySelector('[data-ing-list]');
  var tpl = document.querySelector('[data-ing-template]');

  // Ingrédients : ajouter / retirer une ligne, aperçu de la mini-photo choisie.
  document.querySelector('[data-ing-add]').addEventListener('click', function () {
    list.appendChild(tpl.content.cloneNode(true));
    var rows = list.querySelectorAll('[data-ing-row]');
    rows[rows.length - 1].querySelector('input').focus();
  });
  list.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ing-remove]');
    if (!btn) return;
    var row = btn.closest('[data-ing-row]');
    if (list.querySelectorAll('[data-ing-row]').length > 1) row.remove();
    else row.querySelectorAll('input, select').forEach(function (f) { f.value = ''; f.dispatchEvent(new Event('change', { bubbles: true })); });
  });
  list.addEventListener('change', function (e) {
    if (!e.target.matches('[data-ing-icon]')) return;
    var box = e.target.closest('[data-ing-row]').querySelector('[data-ing-preview]');
    box.textContent = '';
    if (icons[e.target.value]) { var img = new Image(); img.src = icons[e.target.value]; img.alt = ''; box.appendChild(img); }
    else { var i = document.createElement('i'); i.className = 'fas fa-carrot'; box.appendChild(i); }
  });

  // Photo : aperçu de l'adresse saisie ou du fichier choisi.
  var input = document.getElementById('image_path'), file = document.getElementById('image_file');
  var box = document.getElementById('photoPreview'), img = box.querySelector('img');
  function show(src) { if (!src) { box.hidden = true; return; } img.src = src; box.hidden = false; }
  input.addEventListener('change', function () {
    var v = input.value.trim();
    show(v ? (/^(https?:\/\/|\/)/i.test(v) ? v : base + '/' + v.replace(/^\/+/, '')) : '');
  });
  file.addEventListener('change', function () {
    var f = file.files && file.files[0];
    if (f && f.size > 3 * 1024 * 1024) { alert('La photo est trop volumineuse (3 Mo maximum).'); file.value = ''; return; }
    if (f) show(URL.createObjectURL(f));
  });
  img.addEventListener('error', function () { box.hidden = true; });
})();
</script>
