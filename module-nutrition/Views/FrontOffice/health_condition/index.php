<?php
use Models\Advice;

// Photos du plat d'entête : elles défilent automatiquement (voir assets/js/front.js).
$unsplash = fn(string $id) => 'https://images.unsplash.com/photo-' . $id . '?auto=format&fit=crop&w=900&q=75';
$slides = [
    ['img' => $unsplash('1490645935967-10de6ba17061'), 'label' => 'Une alimentation équilibrée'],
    ['img' => $unsplash('1467453678174-768ec283a940'), 'label' => 'Un petit-déjeuner riche en fibres'],
    ['img' => $unsplash('1610348725531-843dff563e2c'), 'label' => 'Fruits et légumes de saison'],
    ['img' => $unsplash('1466637574441-749b8f19452f'), 'label' => 'Cuisiner avec des produits frais'],
    ['img' => $unsplash('1584970922591-5b91e5f927a9'), 'label' => 'Céréales complètes et fruits rouges'],
];

$selectedIds = array_map(fn($s) => (int)$s['id_etat_sante'], $selectedConditions);

// Images de secours quand un conseil n'a pas de photo.
$diabetesImages = [
    'Views/assets/img/diabetes/graisses-bonne-qualite.webp',
    'Views/assets/img/diabetes/regularite-repas.webp',
    'Views/assets/img/diabetes/hydratation.webp',
];
$fallbackImages = [
    'https://images.unsplash.com/photo-1490645935967-10de6ba17061?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=800&q=80',
];
$adviceImage = function (array $item, string $state, int $index) use ($diabetesImages, $fallbackImages): string {
    return Advice::imageUrl($item['image_path'] ?? null)
        ?? ((mb_strtolower($state) === 'diabète')
            ? BASE_URL . '/' . $diabetesImages[$index % count($diabetesImages)]
            : $fallbackImages[$index % count($fallbackImages)]);
};

// Ingrédients décoratifs qui flottent autour des sections (illustrations SVG de Views/assets/img/food).
// $pos : position CSS, $w : largeur en px, $depth : intensité de l'effet de profondeur (parallaxe), $rot : rotation en degrés.
$ing = function (string $name, string $pos, int $w, float $depth, int $rot = 0, float $delay = 0) {
    echo '<span class="fo-ing" aria-hidden="true" data-depth="' . $depth . '" style="' . $pos . ';--w:' . $w . 'px;--r:' . $rot . 'deg">'
        . '<img src="' . BASE_URL . '/Views/assets/img/food/' . $name . '.svg" alt="" loading="lazy" style="animation-delay:-' . $delay . 's"></span>';
};
?>
<!-- ===== Entête : le plat qui change automatiquement ===== -->
<section id="accueil" class="fo-hero" aria-label="Accueil">
  <?php
    $ing('spoon', 'top:-6px;left:-14px', 190, .05, -18, 0);
    $ing('peppercorns', 'top:150px;left:30px', 80, .1, 20, 1);
    $ing('tomato', 'top:10px;right:6%', 96, .14, 12, 2);
    $ing('onion', 'top:96px;right:-18px', 90, .1, -10, 4);
    $ing('basil', 'bottom:70px;left:3%', 100, .12, 18, 3);
    $ing('garlic', 'bottom:40px;right:2%', 80, .16, -14, 5);
  ?>
  <div class="fo-hero-grid">
    <div class="fo-hero-text fo-reveal">
      <span class="fo-eyebrow">Santé par l'alimentation</span>
      <h1>Mangez bien,<br>vivez mieux.</h1>
      <p class="fo-hero-sub">Une alimentation qui s'adapte à vous.</p>
      <p class="fo-hero-lead">Des repères nutritionnels clairs, adaptés à votre état de santé, pour accompagner vos habitudes alimentaires au quotidien.</p>
      <div class="fo-hero-actions">
        <a class="fo-btn fo-btn-primary" href="#etat-sante">Explorer maintenant</a>
        <?php if ($selectedConditions): ?><a class="fo-btn fo-btn-line" href="#conseils">Voir mes conseils</a><?php endif; ?>
      </div>
    </div>

    <div class="fo-hero-visual fo-reveal" style="--i:1" aria-roledescription="carousel" aria-label="Photos de plats">
      <div class="fo-plate fo-plate-hero">
        <div class="fo-slides">
          <?php foreach ($slides as $i => $slide): ?>
            <figure class="fo-slide <?= $i === 0 ? 'is-active' : '' ?>" data-label="<?= e($slide['label']) ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> sur <?= count($slides) ?>">
              <img src="<?= e($slide['img']) ?>" alt="<?= e($slide['label']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
      <img class="fo-hero-fork" src="<?= BASE_URL ?>/Views/assets/img/food/fork.svg" alt="" aria-hidden="true">

      <div class="fo-hero-bar">
        <span class="fo-hero-caption"><i class="fas fa-camera"></i> <span data-caption><?= e($slides[0]['label']) ?></span></span>
        <div class="fo-hero-controls">
          <button type="button" class="fo-ctl" data-slide-play aria-label="Mettre le diaporama en pause"><i class="fas fa-pause"></i></button>
          <button type="button" class="fo-ctl" data-slide-prev aria-label="Photo précédente"><i class="fas fa-chevron-left"></i></button>
          <div class="fo-dots">
            <?php foreach ($slides as $i => $slide): ?>
              <button type="button" class="fo-dot <?= $i === 0 ? 'is-active' : '' ?>" aria-label="Afficher la photo <?= $i + 1 ?>"></button>
            <?php endforeach; ?>
          </div>
          <button type="button" class="fo-ctl" data-slide-next aria-label="Photo suivante"><i class="fas fa-chevron-right"></i></button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===== Choix de l'état de santé ===== -->
<section id="etat-sante" class="fo-section">
  <?php $ing('lemon', 'top:30px;left:4%', 84, .12, 14, 1); $ing('chili', 'bottom:10px;right:5%', 110, .14, -20, 3); ?>
  <div class="fo-container">
    <div class="fo-sechead fo-center fo-reveal">
      <span class="fo-eyebrow">Étape 1</span>
      <h2 class="fo-title">Quel est votre état de santé ?</h2>
      <p class="fo-lead">Touchez un ou plusieurs états pour afficher les conseils correspondants. Touchez-le à nouveau pour le retirer.</p>
    </div>
    <div class="fo-picker fo-reveal" style="--i:1">
      <?php if (!$conditions): ?>
        <div class="fo-empty">Aucun état de santé n'est disponible pour le moment.</div>
      <?php else: ?>
      <div class="fo-pills">
        <?php foreach ($conditions as $condition):
          $isSelected = in_array((int)$condition['id_etat_sante'], $selectedIds, true);
          ?>
          <form class="fo-pill-form" method="post" action="<?= BASE_URL ?>/health/<?= $isSelected ? 'delete' : 'store' ?>">
            <input type="hidden" name="id_etat_sante" value="<?= (int)$condition['id_etat_sante'] ?>">
            <button type="submit" class="fo-pill <?= $isSelected ? 'is-selected' : '' ?>" aria-pressed="<?= $isSelected ? 'true' : 'false' ?>" title="<?= $isSelected ? 'Retirer de ma sélection' : 'Ajouter à ma sélection' ?>">
              <i class="fas <?= $isSelected ? 'fa-check' : 'fa-plus' ?>"></i>
              <?= e($condition['type_maladie']) ?>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
      <p class="fo-picker-hint"><i class="fas fa-circle-info"></i> Votre sélection est personnelle : elle n'est enregistrée que pour votre visite.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Dans votre assiette : des repas par état (ingrédients, étapes, ajout au journal) ===== -->
<?php
// Emplacements des ingrédients « découpés » autour de l'assiette d'un repas (en % de la carte).
$cutSlots = [
    'left:-3%;top:60%;--w:84px;--r:-14deg',
    'right:-4%;top:16%;--w:78px;--r:16deg',
    'right:1%;top:64%;--w:88px;--r:-8deg',
    'left:1%;top:5%;--w:72px;--r:10deg',
    'left:40%;top:87%;--w:70px;--r:-18deg',
    'right:36%;top:-3%;--w:66px;--r:22deg',
];
$mealImage = fn(array $m): string => Advice::imageUrl($m['image_path'] ?? null) ?? $slides[0]['img'];
$formatMin = fn(int $min): string => $min >= 60 ? intdiv($min, 60) . ' h' . ($min % 60 ? ' ' . str_pad((string)($min % 60), 2, '0', STR_PAD_LEFT) : '') : $min . ' min';

// Carte d'un repas : assiette + ingrédients zoomables + étapes + bouton « journal ».
$renderMeal = function (array $meal, int $index) use ($cutSlots, $mealImage, $formatMin, $journalIds): void {
    $id = (int)$meal['id_recette'];
    $inJournal = in_array($id, $journalIds, true);
    $cuts = [];
    foreach ($meal['ingredients'] as $ingredient) {
        $url = Models\Recipe::iconUrl($ingredient['icone']);
        if ($url && !isset($cuts[$ingredient['icone']])) $cuts[$ingredient['icone']] = ['url' => $url, 'nom' => $ingredient['nom']];
    }
    $cuts = array_slice($cuts, 0, count($cutSlots), true);
    ?>
    <article class="fo-meal fo-reveal" style="--i:<?= $index ?>" data-meal="<?= $id ?>">
      <div class="fo-meal-stage">
        <div class="fo-plate fo-plate-meal"><img src="<?= e($mealImage($meal)) ?>" alt="<?= e($meal['titre']) ?>" loading="lazy"></div>
        <?php $slot = 0; foreach ($cuts as $key => $cut): ?>
          <span class="fo-cut" data-ing="<?= e($key) ?>" title="<?= e($cut['nom']) ?>" style="<?= $cutSlots[$slot++] ?>"><img src="<?= e($cut['url']) ?>" alt="" aria-hidden="true" loading="lazy"></span>
        <?php endforeach; ?>
      </div>

      <div class="fo-meal-body">
        <div class="fo-meal-top">
          <h4><?= e($meal['titre']) ?></h4>
          <span class="fo-meal-time" title="Temps de préparation"><i class="far fa-clock"></i> <?= e($formatMin((int)$meal['duree_minutes'])) ?></span>
        </div>
        <p class="fo-meal-desc"><?= e($meal['description']) ?></p>

        <?php if (!empty($meal['bienfaits'])): ?>
          <p class="fo-meal-benefit"><i class="fas fa-leaf" aria-hidden="true"></i> <span><strong>Bienfaits :</strong> <?= e($meal['bienfaits']) ?></span></p>
        <?php endif; ?>

        <?php $hasQty = (bool)array_filter($meal['ingredients'], fn($g) => !empty($g['quantite'])); ?>
        <h5 class="fo-meal-sub">Ingrédients<?php if ($hasQty): ?> <small>pour <?= (int)$meal['portions'] ?> personne<?= (int)$meal['portions'] > 1 ? 's' : '' ?></small><?php endif; ?></h5>
        <ul class="fo-ings">
          <?php foreach ($meal['ingredients'] as $ingredient): $url = Models\Recipe::iconUrl($ingredient['icone']); ?>
            <li<?= $url ? ' data-ing="' . e($ingredient['icone']) . '"' : '' ?>>
              <?php if ($url): ?><img src="<?= e($url) ?>" alt="" aria-hidden="true" loading="lazy"><?php else: ?><span class="fo-ing-dot" aria-hidden="true"></span><?php endif; ?>
              <span><?php if (!empty($ingredient['quantite'])): ?><strong><?= e($ingredient['quantite']) ?></strong> <?php endif; ?><?= e($ingredient['nom']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <div class="fo-meal-actions">
          <button type="button" class="fo-steps-btn" data-steps="steps-<?= $id ?>" aria-expanded="false" aria-controls="steps-<?= $id ?>">
            <i class="fas fa-list-ol"></i> <span>Voir les étapes</span>
          </button>
          <form method="post" action="<?= BASE_URL ?>/journal/<?= $inJournal ? 'delete' : 'add' ?>" data-keep-scroll>
            <input type="hidden" name="id_recette" value="<?= $id ?>">
            <button type="submit" class="fo-add <?= $inJournal ? 'is-added' : '' ?>" title="<?= $inJournal ? 'Retirer ce repas de mon journal' : 'Ajouter ce repas à mon journal' ?>">
              <span><?= $inJournal ? 'Dans mon journal' : 'Ajouter à mon journal' ?></span>
              <i class="fas <?= $inJournal ? 'fa-check' : 'fa-plus' ?>"></i>
            </button>
          </form>
        </div>

        <ol class="fo-meal-steps" id="steps-<?= $id ?>">
          <?php foreach ($meal['etapes_liste'] as $step): ?><li><?= e($step) ?></li><?php endforeach; ?>
        </ol>
      </div>
    </article>
    <?php
};
?>
<section id="conseils" class="fo-section" aria-live="polite">
  <?php $ing('broccoli', 'top:20px;right:3%', 92, .13, 10, 2); $ing('staranise', 'top:260px;left:2%', 70, .1, 25, 1); $ing('garlic', 'bottom:30px;left:6%', 72, .12, -12, 4); ?>
  <div class="fo-container">
    <div class="fo-sechead fo-center fo-reveal">
      <span class="fo-eyebrow">Étape 2</span>
      <h2 class="fo-title">Dans votre assiette</h2>
      <p class="fo-lead"><?= $selectedConditions ? 'Des repas adaptés à chacun de vos états, avec leurs ingrédients et leurs étapes. Ajoutez ceux qui vous plaisent à votre journal.' : 'Choisissez un état de santé ci-dessus : vos repas et vos conseils apparaîtront ici.' ?></p>
    </div>

    <?php if (!$selectedConditions): ?>
      <div class="fo-steps">
        <div class="fo-step fo-reveal" style="--i:0"><div class="fo-step-icon"><i class="fas fa-hand-pointer"></i></div><h3>1. Choisissez</h3><p>Sélectionnez un ou plusieurs états de santé dans la liste ci-dessus.</p></div>
        <div class="fo-step fo-reveal" style="--i:1"><div class="fo-step-icon"><i class="fas fa-utensils"></i></div><h3>2. Cuisinez</h3><p>Découvrez des repas, leurs ingrédients et leurs étapes, puis ajoutez-les à votre journal.</p></div>
        <div class="fo-step fo-reveal" style="--i:2"><div class="fo-step-icon"><i class="fas fa-user-doctor"></i></div><h3>3. Échangez</h3><p>Parlez-en à votre médecin ou diététicien pour adapter les conseils à votre situation.</p></div>
      </div>
    <?php else: ?>
      <div class="fo-tabs" role="tablist" aria-label="États de santé choisis" hidden>
        <?php foreach ($selectedConditions as $n => $selected): $sid = (int)$selected['id_etat_sante']; ?>
          <button type="button" class="fo-tab <?= $n === 0 ? 'is-active' : '' ?>" role="tab" id="tab-<?= $sid ?>" aria-controls="conseils-<?= $sid ?>" aria-selected="<?= $n === 0 ? 'true' : 'false' ?>" data-tab="conseils-<?= $sid ?>">
            <?= e($selected['type_maladie']) ?> <small><?= count($mealsByState[$sid] ?? []) ?></small>
          </button>
        <?php endforeach; ?>
      </div>

      <?php foreach ($selectedConditions as $n => $selected):
        $sid = (int)$selected['id_etat_sante'];
        $stateMeals = $mealsByState[$sid] ?? [];
        ?>
        <div class="fo-group <?= $n === 0 ? 'is-active' : '' ?>" id="conseils-<?= $sid ?>" role="tabpanel" aria-labelledby="tab-<?= $sid ?>">
          <div class="fo-grouphead">
            <h3><?= e($selected['type_maladie']) ?></h3>
            <span class="fo-badge"><i class="fas fa-utensils"></i> <?= count($stateMeals) ?> repas</span>
          </div>

          <?php if (!$stateMeals): ?>
            <div class="fo-empty">Aucun repas n'est encore enregistré pour <?= e($selected['type_maladie']) ?>.</div>
          <?php else: ?>
            <div class="fo-meals">
              <?php foreach ($stateMeals as $index => $meal) $renderMeal($meal, $index); ?>
            </div>
          <?php endif; ?>

          <?php if ($selected['conseils']): ?>
            <div class="fo-advice">
              <h3 class="fo-advice-title"><i class="fas fa-lightbulb"></i> Nos conseils pour <?= e($selected['type_maladie']) ?></h3>
              <div class="fo-advice-list">
                <?php foreach ($selected['conseils'] as $index => $item): ?>
                  <article class="fo-advice-item fo-reveal" style="--i:<?= $index % 3 ?>">
                    <div class="fo-plate fo-plate-advice"><img src="<?= e($adviceImage($item, $selected['type_maladie'], $index)) ?>" alt="" loading="lazy"></div>
                    <div>
                      <h4><?= e($item['nom_conseil']) ?></h4>
                      <p><?= nl2br(e($item['conseil'])) ?></p>
                      <?php if (!empty($item['precaution'])): ?>
                        <p class="fo-dish-note"><i class="fas fa-circle-exclamation"></i> <span><strong>Précaution :</strong> <?= nl2br(e($item['precaution'])) ?></span></p>
                      <?php endif; ?>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    <p class="fo-meals-note fo-center"><i class="fas fa-circle-info"></i> Ces repas sont des idées générales : adaptez les quantités et les ingrédients avec votre médecin ou votre diététicien.</p>
  </div>
</section>

<!-- ===== Start your diet journey : le journal du visiteur ===== -->
<?php
$shopping = [];
foreach ($journal as $meal) {
    foreach ($meal['ingredients'] as $ingredient) {
        $key = mb_strtolower($ingredient['nom']);
        if (!isset($shopping[$key])) $shopping[$key] = $ingredient;
    }
}
?>
<section id="journal" class="fo-section fo-journal-sec">
  <?php $ing('tomato', 'top:30px;left:3%', 88, .14, -10, 1); $ing('lemon', 'top:80px;right:4%', 80, .12, 18, 3); $ing('basil', 'bottom:20px;right:8%', 90, .1, 150, 2); ?>
  <div class="fo-container">
    <div class="fo-sechead fo-center fo-reveal">
      <span class="fo-eyebrow">Étape 3</span>
      <h2 class="fo-title">Start your diet journey</h2>
      <p class="fo-lead">Voici votre journal alimentaire : les repas que vous avez choisis dans « Dans votre assiette ». Il est conservé pour vos prochaines visites.</p>
    </div>

    <div class="fo-journal fo-reveal" style="--i:1">
      <?php if (!$journal): ?>
        <div class="fo-empty">
          <i class="fas fa-book-open" aria-hidden="true"></i>
          <p>Votre journal est vide pour le moment.</p>
          <p><?= $selectedConditions ? 'Utilisez le bouton « Ajouter à mon journal » sur un repas ci-dessus.' : 'Choisissez d\'abord un état de santé, puis ajoutez des repas à votre journal.' ?></p>
          <a class="fo-btn fo-btn-primary" href="<?= $selectedConditions ? '#conseils' : '#etat-sante' ?>"><?= $selectedConditions ? 'Voir les repas' : 'Choisir mon état' ?></a>
        </div>
      <?php else: ?>
        <div class="fo-journal-head">
          <strong><?= count($journal) ?> repas dans votre journal</strong>
        </div>
        <ul class="fo-journal-list">
          <?php foreach ($journal as $meal): ?>
            <li class="fo-jitem">
              <div class="fo-plate fo-plate-jitem"><img src="<?= e($mealImage($meal)) ?>" alt="" loading="lazy"></div>
              <div class="fo-jinfo">
                <strong><?= e($meal['titre']) ?></strong>
                <span><span class="fo-badge"><?= e($meal['type_maladie']) ?></span> <i class="far fa-clock"></i> <?= e($formatMin((int)$meal['duree_minutes'])) ?> · ajouté le <?= e(date('d/m/Y', strtotime((string)$meal['date_ajout']))) ?></span>
              </div>
              <form method="post" action="<?= BASE_URL ?>/journal/delete" data-keep-scroll>
                <input type="hidden" name="id_recette" value="<?= (int)$meal['id_recette'] ?>">
                <button type="submit" class="fo-remove" aria-label="Retirer « <?= e($meal['titre']) ?> » du journal" title="Retirer du journal"><i class="fas fa-xmark"></i></button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>

        <div class="fo-shopping">
          <h3><i class="fas fa-basket-shopping"></i> Ingrédients à prévoir</h3>
          <ul class="fo-chips">
            <?php foreach ($shopping as $ingredient): $url = Models\Recipe::iconUrl($ingredient['icone']); ?>
              <li><?php if ($url): ?><img src="<?= e($url) ?>" alt="" aria-hidden="true" loading="lazy"><?php endif; ?><?= e($ingredient['nom']) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Où acheter ces ingrédients : supermarchés et marchés proches (OpenStreetMap) -->
        <div class="fo-markets" id="fo-markets">
          <div class="fo-markets-head">
            <h3><i class="fas fa-store"></i> Où acheter ces ingrédients ?</h3>
            <p>Les supermarchés et marchés proches de vous (Carrefour, Aziza, Monoprix, Magasin Général…).</p>
          </div>

          <form class="fo-markets-search" id="fo-markets-form" autocomplete="off">
            <label for="fo-markets-q" class="fo-sr">Adresse ou ville</label>
            <div class="fo-markets-field">
              <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
              <input type="search" id="fo-markets-q" placeholder="Saisissez une adresse ou une ville (ex. Ariana, La Marsa…)" maxlength="120">
            </div>
            <button type="submit" class="fo-btn fo-btn-primary"><i class="fas fa-magnifying-glass"></i> Rechercher</button>
            <button type="button" class="fo-btn fo-markets-locate" id="fo-markets-locate"><i class="fas fa-location-crosshairs"></i> Me localiser</button>
          </form>

          <div class="fo-markets-filters" id="fo-markets-filters" role="group" aria-label="Filtrer par enseigne">
            <button type="button" class="is-active" data-brand="">Tous</button>
            <button type="button" data-brand="carrefour">Carrefour</button>
            <button type="button" data-brand="aziza">Aziza</button>
            <button type="button" data-brand="monoprix">Monoprix</button>
            <button type="button" data-brand="magasin general">Magasin Général</button>
            <button type="button" data-brand="geant">Géant</button>
            <button type="button" data-brand="@market">Marchés</button>
          </div>

          <div class="fo-markets-body">
            <aside class="fo-markets-panel">
              <p class="fo-markets-status" id="fo-markets-status" aria-live="polite">Chargement de la carte…</p>
              <ul class="fo-markets-list" id="fo-markets-list"></ul>
            </aside>
            <div class="fo-markets-mapwrap">
              <div class="fo-markets-map" id="fo-markets-map" role="region" aria-label="Carte des magasins proches"></div>
              <button type="button" class="fo-markets-area" id="fo-markets-area" hidden><i class="fas fa-magnifying-glass"></i> Rechercher dans cette zone</button>
            </div>
          </div>
          <p class="fo-markets-note"><i class="fas fa-circle-info"></i> Données OpenStreetMap : horaires et téléphones donnés à titre indicatif. Votre position sert uniquement à la recherche et n'est pas enregistrée par MEDLINK.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Astuces : un conseil à la fois, on change en touchant une photo ===== -->
<?php if ($tips): ?>
<section id="astuces" class="fo-section fo-tips-sec">
  <?php $ing('basil', 'bottom:0;left:1%', 110, .1, 200, 2); $ing('staranise', 'top:40px;right:12%', 66, .12, 15, 3); $ing('tomato', 'bottom:30px;right:3%', 84, .14, -8, 1); ?>
  <div class="fo-container">
    <div class="fo-tips">
      <div class="fo-tips-visual fo-reveal">
        <div class="fo-plate fo-plate-tip">
          <?php foreach ($tips as $n => $tip): ?>
            <img class="fo-tip-img <?= $n === 0 ? 'is-active' : '' ?>" src="<?= e($adviceImage($tip, $tip['type_maladie'], $n)) ?>" alt="" loading="lazy">
          <?php endforeach; ?>
        </div>
        <img class="fo-tip-fork" src="<?= BASE_URL ?>/Views/assets/img/food/fork.svg" alt="" aria-hidden="true">
      </div>
      <div class="fo-tips-text fo-reveal" style="--i:1">
        <span class="fo-eyebrow">Astuces du moment</span>
        <h2 class="fo-title">Le saviez-vous ?</h2>
        <div class="fo-tip-stage" aria-live="polite">
          <?php foreach ($tips as $n => $tip): ?>
            <blockquote class="fo-tip <?= $n === 0 ? 'is-active' : '' ?>">
              <span class="fo-tip-tag"><?= e($tip['type_maladie']) ?></span>
              <strong><?= e($tip['nom_conseil']) ?></strong>
              <p><?= e($tip['conseil']) ?></p>
            </blockquote>
          <?php endforeach; ?>
        </div>
        <div class="fo-tip-picker" role="tablist" aria-label="Choisir une astuce">
          <?php foreach ($tips as $n => $tip): ?>
            <button type="button" class="fo-tip-pick <?= $n === 0 ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $n === 0 ? 'true' : 'false' ?>" aria-label="Astuce : <?= e($tip['nom_conseil']) ?>">
              <img src="<?= e($adviceImage($tip, $tip['type_maladie'], $n)) ?>" alt="" loading="lazy">
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===== Une question ? L'assistant répond ===== -->
<section id="assistant" class="fo-section fo-ask-sec">
  <?php
    $ing('tomato', 'top:40px;left:14%', 70, .14, -12, 1);
    $ing('lemon', 'top:20px;right:14%', 76, .12, 10, 2);
    $ing('chili', 'bottom:40px;left:8%', 100, .16, 18, 3);
    $ing('broccoli', 'bottom:30px;right:7%', 80, .12, -6, 4);
    $ing('peppercorns', 'top:120px;left:2%', 70, .1, 0, 1);
    $ing('onion', 'top:150px;right:4%', 70, .12, 8, 2);
  ?>
  <div class="fo-container">
    <div class="fo-sechead fo-center fo-reveal">
      <h2 class="fo-title">Une question sur votre assiette ?</h2>
      <p class="fo-lead">Demandez à notre assistant IA : il tient compte de ce que vous lui dites pour répondre précisément.</p>
    </div>
    <form class="fo-ask fo-reveal" style="--i:1" data-ask hidden>
      <label for="fo-ask-input" class="fo-sr">Votre question</label>
      <input id="fo-ask-input" type="text" maxlength="500" placeholder="Ex. Que manger le soir quand on est diabétique ?" autocomplete="off">
      <button type="submit" class="fo-btn fo-btn-primary">Demander</button>
    </form>
    <noscript><p class="fo-center fo-lead">Activez JavaScript pour utiliser l'assistant.</p></noscript>
  </div>
</section>

<!-- ===== Information importante ===== -->
<section id="information" class="fo-section fo-info-sec">
  <div class="fo-container">
    <div class="fo-info fo-reveal">
      <i class="fas fa-user-doctor"></i>
      <div>
        <h2>Information importante</h2>
        <p>Les informations proposées sont générales. Elles ne remplacent pas un diagnostic, une consultation ou un avis médical personnalisé. En cas de doute ou avant de modifier votre alimentation, demandez conseil à un professionnel de santé.</p>
      </div>
    </div>
  </div>
</section>
