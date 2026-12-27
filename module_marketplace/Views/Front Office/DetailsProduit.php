<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Product detail page with media gallery and customer reviews.
 *
 * Expected from the controller: $produit, $medias, $avis, $myAvis,
 * $currentUserId, $canSubmitCommande, $avisSuccess, $avisError.
 */

$produit = isset($produit) && is_array($produit) ? $produit : [];
$medias = isset($medias) && is_array($medias) ? $medias : [];
$avis = isset($avis) && is_array($avis) ? $avis : [];
$myAvis = $myAvis ?? null;
$currentUserId = $currentUserId ?? null;
$canSubmitCommande = isset($canSubmitCommande) ? $canSubmitCommande : false;
$avisSuccess = $avisSuccess ?? null;
$avisError = $avisError ?? null;

$idProduit = (int) ($produit['id_prod'] ?? 0);
$stock = (int) ($produit['stock'] ?? 0);
$note = (float) ($produit['note_moyenne'] ?? 0);
$nbAvis = (int) ($produit['nb_avis'] ?? 0);
$prixHt = (float) ($produit['prix'] ?? 0);
[$stockClass, $stockLabel] = badge_stock($stock);

if ($medias === []) {
    $fallbackImg = $produit['image'] ?? null;
    $medias = [[
        'id_media' => 0,
        'chemin'   => $fallbackImg,
        'type'     => ProduitMedia::isVideoPath(is_string($fallbackImg) ? $fallbackImg : null) ? 'video' : 'image',
    ]];
}

$firstMedia = $medias[0];
$firstUrl = media_url($firstMedia['chemin'] ?? null);
$firstIsVideo = ($firstMedia['type'] ?? 'image') === 'video';
?>
<article class="page-details" aria-labelledby="titre-produit">
    <div class="container">
        <a class="back-link" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">← Retour au catalogue</a>

        <div class="fo-page-header">
            <div>
                <p class="module-eyebrow">MARKETPLACE</p>
                <h1 class="page-title module-title" id="titre-produit">
                    <?php echo e($produit['nom_prod'] ?? 'Sans titre'); ?>
                </h1>
                <p class="fo-page-subtitle">
                    Catégorie : <?php echo e(marketplace_produit_category_label($produit['categorie'] ?? null)); ?> · Référence #<?php echo $idProduit; ?>
                </p>
            </div>
        </div>

        <div class="fo-hero-banner" role="region" aria-label="Information fiche produit">
            <div class="fo-hero-icon" aria-hidden="true">
                <svg><use href="#i-box"></use></svg>
            </div>
            <p class="fo-hero-text">
                Consultez la galerie média, les caractéristiques techniques et les avis vérifiés avant d'ajouter au panier.
            </p>
        </div>

        <?php if ($avisSuccess): ?>
            <div class="alert alert-success" role="status"><?php echo e($avisSuccess); ?></div>
        <?php endif; ?>
        <?php if ($avisError): ?>
            <div class="alert alert-error" role="alert"><?php echo e($avisError); ?></div>
        <?php endif; ?>

        <div class="step-card">
            <div class="product-layout">
                <!-- Gallery viewer + thumbnails -->
                <div class="product-gallery" data-product-gallery>
                    <div class="card-image-full" data-gallery-viewer>
                        <?php if ($firstIsVideo): ?>
                            <video src="<?php echo e($firstUrl); ?>" controls playsinline preload="metadata" class="gallery-main-video"></video>
                        <?php else: ?>
                            <img src="<?php echo e($firstUrl); ?>"
                                 alt="<?php echo e($produit['nom_prod'] ?? 'Produit'); ?>"
                                 width="640" height="480">
                        <?php endif; ?>
                    </div>

                    <?php if (count($medias) > 1): ?>
                        <div class="gallery-thumbs" role="list" aria-label="Galerie du produit">
                            <?php foreach ($medias as $idx => $media): ?>
                                <?php
                                $mUrl = media_url($media['chemin'] ?? null);
                                $mType = ($media['type'] ?? 'image') === 'video' ? 'video' : 'image';
                                $isActive = $idx === 0;
                                ?>
                                <button type="button"
                                        class="gallery-thumb<?php echo $isActive ? ' is-active' : ''; ?>"
                                        data-gallery-thumb
                                        data-src="<?php echo e($mUrl); ?>"
                                        data-type="<?php echo e($mType); ?>"
                                        data-alt="<?php echo e(($produit['nom_prod'] ?? 'Produit') . ' — média ' . ($idx + 1)); ?>"
                                        aria-label="Afficher le média <?php echo $idx + 1; ?>"
                                        aria-current="<?php echo $isActive ? 'true' : 'false'; ?>">
                                    <?php if ($mType === 'video'): ?>
                                        <video src="<?php echo e($mUrl); ?>" muted playsinline preload="metadata"></video>
                                        <span class="gallery-thumb-badge">▶</span>
                                    <?php else: ?>
                                        <img src="<?php echo e($mUrl); ?>" alt="" loading="lazy">
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-info">
                    <span class="med-card-meta"><?php echo e(marketplace_produit_category_label($produit['categorie'] ?? null)); ?></span>

                    <p class="card-rating">
                        <span class="stars" aria-hidden="true"><?php echo etoiles($note); ?></span>
                        <span class="muted small"><?php echo e(number_format($note, 1, ',', ' ')); ?>/5 —
                            <?php echo $nbAvis; ?> avis</span>
                    </p>

                    <p class="detail-price">
                        <?php echo e(formatPrix($prixHt)); ?> <span class="muted small">HT</span>
                        <span class="detail-price-ttc"><?php echo e(formatPrix($prixHt * (1 + MARKETPLACE_TVA))); ?> TTC</span>
                    </p>

                    <p>
                        <span class="<?php echo $stockClass; ?>"><?php echo e($stockLabel); ?></span>
                    </p>

                    <?php if (!empty($produit['description'])): ?>
                        <h2 class="product-label">Description</h2>
                        <p class="product-description"><?php echo nl2br(e($produit['description'])); ?></p>
                    <?php endif; ?>

                    <div class="product-actions">
                        <?php if ($canSubmitCommande): ?>
                            <form action="<?php echo e(marketplace_url('index.php?page=panier&action=add')); ?>" method="post" class="add-to-cart">
                                <input type="hidden" name="id_prod" value="<?php echo $idProduit; ?>">
                                <div class="form-group form-group--inline">
                                    <label for="quantite">Quantité</label>
                                    <input class="input input--qty" type="number" id="quantite" name="quantite"
                                           value="1" min="1" max="<?php echo max(1, $stock); ?>">
                                </div>
                                <button type="submit" class="btn btn-primary">Ajouter au panier</button>
                            </form>
                        <?php else: ?>
                            <p class="alert alert-error" role="status">Ce produit est momentanément épuisé.</p>
                        <?php endif; ?>

                        <a class="btn btn-outline" href="<?php echo e(marketplace_url('index.php?page=panier')); ?>">Voir mon panier</a>
                    </div>

                    <dl class="product-facts">
                        <div><dt>Référence</dt><dd>#<?php echo $idProduit; ?></dd></div>
                        <div><dt>Catégorie</dt><dd><?php echo e(marketplace_produit_category_label($produit['categorie'] ?? null)); ?></dd></div>
                        <div><dt>TVA</dt><dd><?php echo e((string) (MARKETPLACE_TVA * 100)); ?> %</dd></div>
                        <div><dt>Livraison</dt><dd>Offerte dès <?php echo e(formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE)); ?> HT</dd></div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Avis clients -->
        <section class="step-card reviews" aria-labelledby="titre-avis">
            <div class="reviews-head">
                <h2 id="titre-avis" class="section-title">Avis clients</h2>
                <p class="muted">
                    <span class="stars" aria-hidden="true"><?php echo etoiles($note); ?></span>
                    <?php echo e(number_format($note, 1, ',', ' ')); ?>/5 sur <?php echo $nbAvis; ?> avis
                </p>
            </div>

            <?php if ($avis === []): ?>
                <p class="muted">Aucun avis pour le moment. Soyez le premier à partager votre expérience.</p>
            <?php else: ?>
                <ul class="review-list">
                    <?php foreach ($avis as $item): ?>
                        <li class="review">
                            <div class="review-head">
                                <strong><?php echo e($item['auteur'] ?? 'Client'); ?></strong>
                                <span class="stars" aria-label="Note <?php echo (int) $item['note']; ?> sur 5">
                                    <span aria-hidden="true"><?php echo etoiles((float) $item['note']); ?></span>
                                </span>
                                <time datetime="<?php echo e($item['date_creation'] ?? ''); ?>">
                                    <?php echo e(date_heure_fr($item['date_creation'] ?? null)); ?>
                                </time>
                            </div>
                            <p><?php echo nl2br(e($item['commentaire'] ?? '')); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="review-form-wrap">
                <?php if ($currentUserId === null): ?>
                    <p class="muted">
                        <a href="<?php echo e(MARKETPLACE_LOGIN_URL); ?>">Connectez-vous</a>
                        pour publier un avis sur ce produit.
                    </p>
                <?php elseif ($myAvis !== null): ?>
                    <h3>Mon avis</h3>
                    <form action="<?php echo e(marketplace_url('index.php?page=avis&action=update&id=' . (int) $myAvis['id_avis'])); ?>" method="post" class="review-form">
                        <input type="hidden" name="id_avis" value="<?php echo (int) $myAvis['id_avis']; ?>">

                        <div class="form-group">
                            <label for="note-edit">Note</label>
                            <select class="input" id="note-edit" name="note" required>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>"<?php echo (int) $myAvis['note'] === $i ? ' selected' : ''; ?>>
                                        <?php echo $i; ?> étoile<?php echo $i > 1 ? 's' : ''; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="commentaire-edit">Commentaire</label>
                            <textarea class="input" id="commentaire-edit" name="commentaire" rows="4"
                                      maxlength="1000" required><?php echo e($myAvis['commentaire'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Mettre à jour</button>
                        </div>
                    </form>

                    <form action="<?php echo e(marketplace_url('index.php?page=avis&action=delete&id=' . (int) $myAvis['id_avis'])); ?>"
                          method="post"
                          data-confirm="Supprimer votre avis ?">
                        <input type="hidden" name="id_avis" value="<?php echo (int) $myAvis['id_avis']; ?>">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer mon avis</button>
                    </form>
                <?php else: ?>
                    <h3>Publier un avis</h3>
                    <form action="<?php echo e(marketplace_url('index.php?page=avis&action=create')); ?>" method="post" class="review-form">
                        <input type="hidden" name="id_prod" value="<?php echo $idProduit; ?>">

                        <div class="form-group">
                            <label for="note">Note</label>
                            <select class="input" id="note" name="note" required>
                                <option value="">-- Choisir --</option>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> étoile<?php echo $i > 1 ? 's' : ''; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="commentaire">Commentaire</label>
                            <textarea class="input" id="commentaire" name="commentaire" rows="4"
                                      maxlength="1000" required
                                      placeholder="Votre expérience avec ce produit…"></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Publier mon avis</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </div>
</article>
