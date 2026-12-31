<?php /* Mini-jeu « Cuisine en réalité augmentée » : on pince les ingrédients, on les verse dans le bol, on mélange. */ ?>
<section class="cz" id="cuisine" data-mlc-end aria-label="Cuisine en réalité augmentée">
  <header class="cz-head">
    <p class="cz-eye">MINI-JEU · RÉALITÉ AUGMENTÉE</p>
    <h2>Cuisinez avec vos mains</h2>
    <p>Choisissez une recette saine, pincez chaque ingrédient, déposez-le dans le bol mélangez avec votre index, puis dégustez à la cuillère.</p>
  </header>

  <div class="cz-menu"></div>

  <div class="cz-game" hidden>
    <div class="cz-stage">
      <canvas class="cz-canvas" width="960" height="720"></canvas>
      <div class="cz-win" hidden></div>
    </div>
    <aside class="cz-side">
      <div class="cz-cam">
        <video playsinline muted></video>
        <span class="cz-cam-off">Caméra éteinte</span>
      </div>
      <button type="button" class="cz-btn is-main" data-act="cam">Activer la caméra</button>
      <p class="cz-status" role="status">Sans caméra : cliquez et glissez avec la souris.</p>
      <div class="cz-now"><small>À FAIRE MAINTENANT</small><strong></strong><div class="cz-bar"><i></i></div></div>
      <h3></h3>
      <ol class="cz-steps"></ol>
      <ul class="cz-help">
        <li><b>Prendre</b> : joignez le pouce et l'index sur un ingrédient.</li>
        <li><b>Verser</b> : amenez-le au-dessus du bol et ouvrez les doigts.</li>
        <li><b>Mélanger</b> : faites des cercles avec l'index dans le bol, dans le même sens.</li>
        <li><b>Manger</b> : pincez la cuillère, plongez-la dans le bol, ouvrez la bouche et approchez-la.</li>
      </ul>
      <div class="cz-actions">
        <button type="button" class="cz-btn" data-act="restart">Recommencer</button>
        <button type="button" class="cz-btn" data-act="menu">Autre recette</button>
      </div>
      <small class="cz-privacy">La vidéo reste sur votre appareil : rien n'est enregistré ni envoyé.</small>
    </aside>
  </div>
</section>
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/cuisine.css?v=<?= asset_version('css/cuisine.css') ?>">
<script type="module" src="<?= BASE_URL ?>/Views/assets/js/cuisine.js?v=<?= asset_version('js/cuisine.js') ?>"></script>
