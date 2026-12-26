<?php
$hero = [
    'sub'   => t('nav_demandes'),
    'title' => 'Modifier ma demande',
    'desc'  => 'Mettez à jour votre besoin médical.',
];
$selectedCatId = (int)($demande['id_cat'] ?? 0);
$autreCatId = 0;
foreach ($categories as $c) {
    if (Categorie::isAutre($c)) {
        $autreCatId = (int)$c['id_cat'];
        break;
    }
}
$isAutre = ($selectedCatId === $autreCatId && $autreCatId > 0);
?>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form class="medlink-stepped-form" method="post" enctype="multipart/form-data" action="<?= e(url('front', 'demande', 'update', ['id' => $demande['id_demande']])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id_demande" value="<?= (int)$demande['id_demande'] ?>">

    <section class="medlink-form-card">
        <header class="medlink-card-head"><span class="step-circle">1</span><div><h2>Informations sur le besoin</h2></div></header>
        <div class="medlink-card-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="titre">Titre *</label>
                    <input type="text" id="titre" name="titre" maxlength="150" value="<?= e($demande['titre']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="id_cat">Catégorie *</label>
                    <select id="id_cat" name="id_cat" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id_cat'] ?>" data-is-autre="<?= Categorie::isAutre($c) ? '1' : '0' ?>" <?= $selectedCatId === (int)$c['id_cat'] ? 'selected' : '' ?>><?= e($c['nom_cat']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group" id="autre-cat-wrap" <?= $isAutre ? '' : 'hidden' ?>>
                <label for="categorie_personnalisee">Préciser la catégorie *</label>
                <input type="text" id="categorie_personnalisee" name="categorie_personnalisee" value="<?= e($demande['categorie_personnalisee'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="4" required><?= e($demande['description']) ?></textarea>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="quantite_necessaire">Quantité nécessaire *</label>
                    <input type="number" id="quantite_necessaire" name="quantite_necessaire" min="1" value="<?= (int)$demande['quantite_necessaire'] ?>" required>
                </div>
                <div class="form-group">
                    <label for="priorite">Priorité *</label>
                    <select id="priorite" name="priorite">
                        <?php foreach (DemandeDon::PRIORITES as $k => $lbl): ?>
                            <option value="<?= e($k) ?>" <?= $demande['priorite'] === $k ? 'selected' : '' ?>><?= e(tPriorite($k)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </section>

    <section class="medlink-form-card">
        <header class="medlink-card-head"><span class="step-circle">2</span><div><h2>Contact &amp; Localisation</h2></div></header>
        <div class="medlink-card-body">
            <div class="form-grid-2">
                <div class="form-group"><label for="nom_contact">Nom</label><input type="text" id="nom_contact" name="nom_contact" value="<?= e($demande['nom_contact'] ?? '') ?>"></div>
                <div class="form-group"><label for="prenom_contact">Prénom</label><input type="text" id="prenom_contact" name="prenom_contact" value="<?= e($demande['prenom_contact'] ?? '') ?>"></div>
            </div>
            <div class="form-grid-2">
                <div class="form-group"><label for="telephone">Téléphone *</label><input type="tel" id="telephone" name="telephone" value="<?= e($demande['telephone']) ?>" required></div>
                <div class="form-group"><label for="email_beneficiaire">Email</label><input type="email" id="email_beneficiaire" name="email_beneficiaire" value="<?= e($demande['email_beneficiaire'] ?? '') ?>"></div>
            </div>
            <label class="med-check-box">
                <input type="checkbox" name="afficher_telephone" value="1" <?= !empty($demande['afficher_telephone']) ? 'checked' : '' ?>>
                <span><?= e(t('field_phone_consent')) ?></span>
            </label>
            <div class="form-grid-2 med-section-gap">
                <div class="form-group"><label for="ville">Ville *</label><input type="text" id="ville" name="ville" value="<?= e($demande['ville']) ?>" required></div>
                <div class="form-group"><label for="adresse">Adresse</label><input type="text" id="adresse" name="adresse" value="<?= e($demande['adresse'] ?? '') ?>"></div>
            </div>
            <div class="form-group"><label for="localisation">Localisation *</label><input type="text" id="localisation" name="localisation" value="<?= e($demande['localisation']) ?>" required></div>
            <div class="form-group">
                <label for="photo">Photo facultative</label>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                <?php if (!empty($demande['photo'])): ?>
                    <label class="med-check-box med-section-gap"><input type="checkbox" name="delete_photo" value="1"> Supprimer la photo actuelle</label>
                <?php endif; ?>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-teal"><?= e(t('btn_save')) ?></button>
                <a class="btn btn-outline-teal" href="<?= e(url('front', 'demande', 'show', ['id' => $demande['id_demande']])) ?>"><?= e(t('btn_cancel')) ?></a>
            </div>
        </div>
    </section>
</form>

<script>
document.getElementById('id_cat')?.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    var w = document.getElementById('autre-cat-wrap');
    if (w) w.hidden = !(opt && opt.getAttribute('data-is-autre') === '1');
});
</script>
