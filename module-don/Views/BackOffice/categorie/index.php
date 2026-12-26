<?php
$hero = [
    'title' => 'Gestion des catégories',
    'desc'  => "Organisez les catégories du module Dons. La catégorie système « Autre » permet aux utilisateurs de saisir un libellé personnalisé.",
];
$isEdit   = !empty($editCat);
$showForm = $showForm ?? false;
?>
<div class="list-head">
    <div>
        <h2>Liste des catégories</h2>
        <div class="coral-line"></div>
    </div>
    <a class="btn btn-teal" href="<?= e(url('back', 'categorie', 'create')) ?>"><i class="fas fa-plus"></i> Ajouter une catégorie</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<?php if ($showForm): ?>
<form class="med-form light-form panel-box" method="post" action="<?= e($isEdit ? url('back', 'categorie', 'update', ['id' => $editCat['id_cat']]) : url('back', 'categorie', 'create')) ?>">
    <?= csrf_field() ?>
    <h3><?= $isEdit ? 'Modifier la catégorie #' . (int)$editCat['id_cat'] : 'Ajouter une catégorie' ?></h3>
    <?php if ($isEdit): ?><input type="hidden" name="id_cat" value="<?= (int)$editCat['id_cat'] ?>"><?php endif; ?>
    <div class="form-row">
        <div>
            <label for="nom_cat">Nom *</label>
            <input type="text" id="nom_cat" name="nom_cat" maxlength="100" required
                   <?= ($isEdit && Categorie::isAutre($editCat)) ? 'readonly' : '' ?>
                   value="<?= e($isEdit ? $editCat['nom_cat'] : ($old['nom_cat'] ?? '')) ?>">
        </div>
        <div>
            <label for="description">Description</label>
            <input type="text" id="description" name="description"
                   value="<?= e($isEdit ? $editCat['description'] : ($old['description'] ?? '')) ?>">
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-teal" type="submit"><?= $isEdit ? 'Enregistrer' : 'Ajouter' ?></button>
        <a class="btn btn-outline-teal" href="<?= e(url('back', 'categorie')) ?>">Annuler</a>
    </div>
</form>
<?php endif; ?>

<?php if (!$categories): ?>
    <div class="empty-state"><i class="fas fa-tags"></i>Aucune catégorie pour le moment.</div>
<?php else: ?>
<section class="panel-box">
<div class="table-wrap">
<table class="admin-table">
    <thead><tr><th>ID</th><th>Nom</th><th>Description</th><th>Dons</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($categories as $c):
        $isAutre = Categorie::isAutre($c);
    ?>
        <tr>
            <td><?= (int)$c['id_cat'] ?></td>
            <td>
                <strong><?= e($c['nom_cat']) ?></strong>
                <?php if ($isAutre): ?><span class="etat-pill etat-bon_etat">Système</span><?php endif; ?>
            </td>
            <td><?= e($c['description']) ?></td>
            <td><?= (int)$c['nb_dons'] ?></td>
            <td class="actions">
                <a class="btn btn-outline-teal btn-sm" href="<?= e(url('back', 'categorie', 'update', ['id' => $c['id_cat']])) ?>">Modifier</a>
                <?php if (!$isAutre): ?>
                <form class="inline-form" method="post" action="<?= e(url('back', 'categorie', 'delete', ['id' => $c['id_cat']])) ?>" onsubmit="return confirm('Supprimer cette catégorie ?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_cat" value="<?= (int)$c['id_cat'] ?>">
                    <button class="btn btn-outline-coral btn-sm" type="submit">Supprimer</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</section>
<?php endif; ?>
