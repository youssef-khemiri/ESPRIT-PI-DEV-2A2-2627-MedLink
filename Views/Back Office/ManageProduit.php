<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back Office create / edit product form (uses backoffice.css classes).
 *
 * Expected from the controller: $mode, $produit, $errors, $success,
 * $actionUrl, $categories, $existingMedias.
 */

$mode = isset($mode) ? $mode : 'create';
$produit = isset($produit) && is_array($produit) ? $produit : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$success = $success ?? null;
$actionUrl = isset($actionUrl) && is_string($actionUrl) && $actionUrl !== '' ? $actionUrl : marketplace_url('index.php?page=admin-produit&action=create');
$existingMedias = isset($existingMedias) && is_array($existingMedias) ? $existingMedias : [];
$requestedDeletes = isset($requestedDeletes) && is_array($requestedDeletes) ? array_map('intval', $requestedDeletes) : [];
$categories = isset($categories) && is_array($categories) ? $categories : [
    ['value' => 'Wheelchairs', 'label' => 'Fauteuils'],
    ['value' => 'Oxygen machines', 'label' => 'Appareils oxygène'],
    ['value' => 'Medical beds', 'label' => 'Lits médicaux'],
    ['value' => 'Walkers', 'label' => 'Déambulateurs'],
    ['value' => 'Other', 'label' => 'Autre'],
];

$modeLabel = $mode === 'edit' ? 'Modifier' : 'Ajouter';
$selectedCategory = (string) ($produit['categorie'] ?? '');
$extraCategory = isset($originalCategory) ? trim((string) $originalCategory) : $selectedCategory;
$fixedCategoryValues = array_column($categories, 'value');
if ($extraCategory !== '' && !in_array($extraCategory, $fixedCategoryValues, true)) {
    $categories[] = ['value' => $extraCategory, 'label' => $extraCategory . ' (catégorie actuelle)'];
}
?>
<section class="admin-page manage-produit" aria-labelledby="titre-formulaire">
    <div class="container">
        <a class="bo-btn bo-btn-light bo-btn-sm" href="<?php echo e(marketplace_url('index.php?page=admin-produit')); ?>">← Retour aux produits</a>

        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Produits</span>
                <h1 class="bo-title" id="titre-formulaire">
                    <?php echo e($modeLabel); ?> un produit
                </h1>
                <p class="muted">Complétez les informations, médias et tarifs publiés dans la boutique.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="bo-notice bo-notice--success" role="status"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="bo-notice bo-notice--error" role="alert">
                <p><strong>Le produit n'a pas été enregistré :</strong></p>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?php echo e($actionUrl); ?>" method="post" enctype="multipart/form-data" class="bo-form product-form">

            <div class="bo-panel">
                <h2 class="card-title">1. Informations</h2>

                <div class="form-group">
                    <label for="nom_prod">Nom du produit</label>
                    <input class="input" type="text" id="nom_prod" name="nom_prod" maxlength="255"
                           placeholder="Ex : Fauteuil roulant pliable en aluminium"
                           value="<?php echo e($produit['nom_prod'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Catégorie</label>
                    <div class="grid grid--2col" role="radiogroup" aria-label="Catégorie du produit">
                        <?php foreach ($categories as $idx => $cat): ?>
                            <?php
                            $val = (string) $cat['value'];
                            $checked = $selectedCategory === $val;
                            ?>
                            <label class="bo-choice">
                                <input type="radio"
                                       name="categorie"
                                       value="<?php echo e($val); ?>"
                                       <?php echo $checked ? 'checked' : ''; ?>
                                       <?php echo $idx === 0 ? 'required' : ''; ?>>
                                <span>
                                    <strong><?php echo e($cat['label']); ?></strong><br>
                                    <span class="muted small"><?php echo e($val); ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="input" id="description" name="description" rows="5"
                              placeholder="Décrivez les dimensions, caractéristiques techniques et état du matériel…"
                              required><?php echo e($produit['description'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="bo-panel">
                <h2 class="card-title">2. Médias</h2>
                <p class="muted small">1 à 5 fichiers (JPG, PNG, WebP, GIF ≤ 5 Mo · MP4, WebM ≤ 20 Mo)</p>

                <?php if ($mode === 'edit' && $existingMedias !== []): ?>
                    <div class="form-group">
                        <label>Médias actuels</label>
                        <div class="grid grid--2col" id="existing-medias">
                            <?php foreach ($existingMedias as $idx => $media): ?>
                                <?php
                                $idMedia = (int) $media['id_media'];
                                $mUrl = media_url($media['chemin'] ?? null);
                                $isVideo = ($media['type'] ?? 'image') === 'video';
                                $isMarked = in_array($idMedia, $requestedDeletes, true);
                                ?>
                                <div class="image-preview media-card<?php echo $isMarked ? ' is-marked-delete' : ''; ?>" data-existing-id="<?php echo $idMedia; ?>">
                                    <?php if ($isVideo): ?>
                                        <video src="<?php echo e($mUrl); ?>" width="120" height="90" muted playsinline preload="metadata"></video>
                                    <?php else: ?>
                                        <img src="<?php echo e($mUrl); ?>" alt="Média <?php echo $idx + 1; ?>">
                                    <?php endif; ?>
                                    <div>
                                        <p><strong>Média #<?php echo $idx + 1; ?></strong><?php echo $idx === 0 ? ' (Couverture)' : ''; ?></p>
                                        <p class="muted small"><?php echo $isVideo ? 'Vidéo' : 'Image'; ?></p>
                                        <button type="button"
                                                class="bo-btn bo-btn-danger bo-btn-sm media-existing-delete"
                                                aria-pressed="<?php echo $isMarked ? 'true' : 'false'; ?>"
                                                aria-label="<?php echo $isMarked ? 'Annuler la suppression du média ' . $idMedia : 'Supprimer le média ' . $idMedia; ?>"
                                                title="<?php echo $isMarked ? 'Conserver ce média' : 'Supprimer ce média'; ?>"><?php echo $isMarked ? 'Annuler' : '×'; ?></button>
                                    </div>
                                    <input type="hidden" name="delete_media[]" value="<?php echo $idMedia; ?>"<?php echo $isMarked ? '' : ' disabled'; ?>>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="medias">Ajouter des photos ou vidéos</label>
                    <input class="input"
                           type="file"
                           id="medias"
                           name="medias[]"
                           multiple
                           accept="image/*,video/mp4,video/webm">
                    <p class="muted small" id="medias-counter">0 / 5 média(s) sélectionné(s) (minimum 1)</p>
                    <p class="error-text" id="medias-error" role="alert" hidden></p>
                </div>

                <div class="grid grid--2col" id="medias-preview" hidden></div>
            </div>

            <div class="bo-panel">
                <h2 class="card-title">3. Prix et stock</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label for="prix">Prix unitaire HT (<?php echo e(MARKETPLACE_DEVISE); ?>)</label>
                        <input class="input" type="number" step="0.001" id="prix" name="prix"
                               placeholder="0,000"
                               value="<?php echo e($produit['prix'] ?? ''); ?>" min="0.001" max="9999999.999" required>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stock disponible</label>
                        <input class="input" type="number" id="stock" name="stock"
                               value="<?php echo e($produit['stock'] ?? 0); ?>" min="0" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="bo-btn bo-btn-coral"><?php echo e($modeLabel); ?> le produit</button>
                    <a class="bo-btn bo-btn-light" href="<?php echo e(marketplace_url('index.php?page=admin-produit')); ?>">Annuler</a>
                </div>
            </div>
        </form>
    </div>
</section>
