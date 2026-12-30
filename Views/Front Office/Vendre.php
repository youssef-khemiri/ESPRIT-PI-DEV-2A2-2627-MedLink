<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/** Attendu du contrôleur : $errors, $old, $envoyee, $categories, $annonces. */
?>
<section class="module-section" aria-labelledby="titre-vendre">
    <div class="container">
        <div class="fo-page-header">
            <div>
                <h1 id="titre-vendre" class="module-title">Vendre un produit</h1>
                <p class="fo-page-subtitle">Proposez votre matériel médical. Il sera publié au catalogue après la confirmation.</p>
            </div>
        </div>

        <?php if ($envoyee): ?>
            <div class="step-card step-card--compact" role="status" style="border:1px solid #acc6b3;background:#ebf1ec;color:#3e5844;">
                Votre publication a été envoyée. Elle apparaîtra au catalogue dès qu'un administrateur l'aura confirmée.
            </div>
        <?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="step-card step-card--compact" role="alert" style="border:1px solid #c8d2b6;background:#FDECEC;color:#B3261E;">
                <?php foreach ($errors as $error): ?><div><?php echo e($error); ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="step-card">
            <form action="<?php echo e(marketplace_url('index.php?page=vendre')); ?>" method="post" enctype="multipart/form-data"
                  style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;">
                <input type="hidden" name="csrf_token" value="<?php echo e(marketplace_csrf_token()); ?>">
                <label>Nom du produit
                    <input class="input" type="text" name="nom_prod" maxlength="255" required value="<?php echo e($old['nom_prod']); ?>">
                </label>
                <label>Catégorie
                    <select class="input" name="categorie" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo e($cat['value']); ?>"<?php echo $old['categorie'] === $cat['value'] ? ' selected' : ''; ?>><?php echo e($cat['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Prix (TND)
                    <input class="input" type="number" name="prix" step="0.001" min="0.001" required value="<?php echo e($old['prix']); ?>">
                </label>
                <label>Quantité
                    <input class="input" type="number" name="stock" min="1" step="1" required value="<?php echo e($old['stock']); ?>">
                </label>
                <label>Votre téléphone
                    <input class="input" type="tel" name="telephone" maxlength="20" required value="<?php echo e($old['telephone']); ?>">
                </label>
                <label>Photo du produit (5 Mo max.)
                    <input class="input" type="file" name="photo[]" accept="image/jpeg,image/png,image/webp,image/gif" required>
                </label>
                <label style="grid-column:1/-1;">Description (état, taille, marque…)
                    <textarea class="input" name="description" rows="4" required><?php echo e($old['description']); ?></textarea>
                </label>
                <div style="grid-column:1/-1;">
                    <button type="submit" class="btn btn-primary">Envoyer pour confirmation</button>
                </div>
            </form>
        </div>

        <?php if ($annonces !== []): ?>
            <h2 class="module-title" style="font-size:24px;margin-top:28px;">Mes publications</h2>
            <?php foreach ($annonces as $a): [$etat, $couleur] = Annonce::etat($a); ?>
                <div class="step-card step-card--compact" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
                    <img src="<?php echo e(media_url($a['image'])); ?>" alt="" width="96" height="72" style="object-fit:cover;border-radius:10px;">
                    <div style="flex:1;min-width:200px;">
                        <strong><?php echo e($a['nom']); ?></strong><br>
                        <?php echo e(formatPrix((float) $a['prix'])); ?> · <?php echo e($a['categorie']); ?>
                    </div>
                    <strong style="color:<?php echo $couleur; ?>;"><?php echo e($etat); ?></strong>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
