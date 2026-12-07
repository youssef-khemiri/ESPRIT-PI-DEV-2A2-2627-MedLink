<div class="adm-pagehead">
  <div>
    <h1><?= $item ? 'Modifier un état de santé' : 'Ajouter un état de santé' ?></h1>
    <p>Cet état sera disponible dans la liste de sélection du Front Office.</p>
  </div>
</div>

<section class="adm-card adm-form-card">
  <div class="adm-card-body">
    <form class="adm-form" method="post" action="<?= BASE_URL ?>/admin/health/<?= $item ? 'update' : 'store' ?>">
      <?php if ($item): ?><input type="hidden" name="id_etat_sante" value="<?= (int)$item['id_etat_sante'] ?>"><?php endif; ?>
      <div class="adm-field">
        <label for="type_maladie">Nom de l'état de santé</label>
        <input class="adm-input" id="type_maladie" name="type_maladie" type="text" maxlength="100" required autofocus value="<?= e($item['type_maladie'] ?? '') ?>">
        <p class="hint">100 caractères maximum. Le nom doit être unique.</p>
      </div>
      <div class="adm-form-actions">
        <button class="adm-btn adm-btn-primary" type="submit"><i class="fas fa-check"></i> Enregistrer</button>
        <a class="adm-btn adm-btn-secondary" href="<?= BASE_URL ?>/admin/health">Annuler</a>
      </div>
    </form>
  </div>
</section>
