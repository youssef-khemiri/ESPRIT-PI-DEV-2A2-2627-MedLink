<?php
/** Boutons de partage d'une annonce de don ($partageDon : la ligne du don). */
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$lienDon = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('front', 'don', 'show', ['id' => $partageDon['id_dons']]);
?>
<button type="button" class="btn btn-outline-teal btn-sm don-partager"
        data-lien="<?= e($lienDon) ?>" data-titre="<?= e($partageDon['titre']) ?>"
        aria-haspopup="true" aria-expanded="false">
    <i class="fas fa-share-nodes"></i> Partager
</button>
