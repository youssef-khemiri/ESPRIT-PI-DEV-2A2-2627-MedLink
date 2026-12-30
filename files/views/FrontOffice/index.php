<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$user = $controller->currentUser();    // accueil public : les services, eux, demandent la connexion
$csrf = $controller->csrfToken();
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$photo   = UserController::photoUrl($user['photo'] ?? null);
$initial = mb_strtoupper(mb_substr((string) ($user['first_name'] ?? ''), 0, 1));
$isAdmin = ($user['type'] ?? '') === 'admin';

$modules = [
    [
        'title' => 'Nutrition',
        'icon'  => 'fas fa-apple-alt',
        'desc'  => 'Plans alimentaires personnalisés, suivi nutritionnel et conseils diététiques adaptés à vos objectifs.',
        'href'  => 'nutrition.php',
        'soon'  => false,
    ],
    [
        'title' => 'Marketplace',
        'icon'  => 'fas fa-shopping-bag',
        'desc'  => 'Produits de santé, compléments alimentaires et équipements médicaux sélectionnés par nos experts.',
        'href'  => 'marketplace.php',
        'soon'  => false,
    ],
    [
        'title' => 'Dons',
        'icon'  => 'fas fa-hand-holding-heart',
        'desc'  => 'Soutenez les campagnes médicales solidaires et contribuez aux actions de santé communautaire.',
        'href'  => 'dons.php',
        'soon'  => false,
    ],
    [
        'title' => 'Santé mentale',
        'icon'  => 'fas fa-brain',
        'desc'  => 'Accompagnement psychologique, ressources bien-être et suivi de votre équilibre mental.',
        'href'  => 'sante-mentale.php',
        'soon'  => false,
    ],
    [
        'title' => "Demande d'assistance",
        'icon'  => 'fas fa-life-ring',
        'desc'  => 'Besoin d\'aide rapide ? Envoyez une demande d\'assistance médicale ou technique à notre équipe.',
        'href'  => 'assistance.php',
        'soon'  => false,
    ],
    [
        'title' => 'Rendez-vous',
        'icon'  => 'fas fa-calendar-check',
        'desc'  => 'Prenez rendez-vous en ligne avec nos professionnels de santé et consultez votre planning.',
        'href'  => 'rendez-vous.php',
        'soon'  => false,
    ],
];

// Notre équipe : quatre médecins choisis du module Rendez-vous, triés par spécialité.
$team = Config::getConnexion()->query(
    'SELECT id, prenom, nom, specialite, localisation, photo FROM medecins WHERE disponible = 1 AND id IN (8, 10, 12, 17) ORDER BY specialite, nom'
)->fetchAll(PDO::FETCH_ASSOC);
$teamIcons = [
    'Cardiologue' => 'fa-heart-pulse', 'Dentiste' => 'fa-tooth', 'Orthodontiste' => 'fa-tooth', 'Parodontiste' => 'fa-tooth',
    'Dermatologue' => 'fa-hand-dots', 'Endocrinologue' => 'fa-vial', 'Gynécologue' => 'fa-venus', 'Médecin de famille' => 'fa-house-medical',
    'Neurologue' => 'fa-brain', 'Obstétricien' => 'fa-baby-carriage', 'Ophtalmologue' => 'fa-eye', 'ORL' => 'fa-ear-listen',
    'Orthopédiste' => 'fa-bone', 'Pédiatre' => 'fa-child', 'Pédopsychiatre' => 'fa-child-reaching', 'Psychiatre' => 'fa-comments',
    'Pneumologue' => 'fa-lungs', 'Radiologue' => 'fa-x-ray',
];
$teamTexts = [
    'Obstétricien' => "Suivi de grossesse et préparation à l'accouchement, avec une écoute attentive.",
    'Ophtalmologue' => "Examen de la vue, correction et dépistage des maladies des yeux.",
    'ORL' => "Prise en charge des oreilles, du nez et de la gorge, chez l'adulte et l'enfant.",
    'Orthodontiste' => "Alignement des dents et correction du sourire, à tout âge.",
];
?>
<!DOCTYPE html>
<?php $mlLang = $_SESSION['lang'] ?? 'fr'; ?><html lang="<?= htmlspecialchars($mlLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= $mlLang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Espace Patient</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&family=Geist:wght@400;500&family=Geist+Mono&family=Instrument+Serif&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/accueil.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/accueil.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/accueil-bureau.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/accueil-bureau.css') ?>">
<script type="importmap">{"imports":{"three":"https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js"}}</script>
<script type="module" src="<?= BASE_URL ?>/views/assets/accueil-bureau.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/accueil-bureau.js') ?>"></script>
<script src="<?= BASE_URL ?>/views/assets/i18n.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/i18n.js') ?>" defer></script>
<?php require_once __DIR__ . '/../shared/theme.php'; medlink_theme(); ?>
</head>
<body>
<?php include __DIR__ . '/../shared/intro.php'; ?>
<div class="fo-page">
  <!-- Hero + Integrated Transparent Navbar -->
<?php require_once dirname(__DIR__) . '/shared/chrome.php'; mlc_header(['active' => 'accueil', 'back_office' => true]); ?>
<?php $md = ['rendez-vous.php', BASE_URL . '/module-nutrition/', BASE_URL . '/module_assistance/', BASE_URL . '/santementale/']; ?>
  <div class="md">
    <section class="md-hero" aria-label="Accueil">
      <div class="md-pin">
        <div class="md-photo"><img src="<?= BASE_URL ?>/views/assets/accueil/bureau-sans-ecran.jpg" alt="Bureau médical et ordinateur holographique affichant une radiographie" fetchpriority="high"></div>
        <div class="md-shade"></div>
        <button type="button" class="md-enter" aria-label="Cliquez pour entrer"></button>
        <h1 class="md-h1"><span data-scramble>Votre santé,</span><span data-scramble>connectée</span></h1>
        <p class="md-corner">Une plateforme médicale pour vos rendez-vous,<br>votre nutrition et votre bien-être.</p>
        <button type="button" class="md-skip">Passer l'intro →</button>
      </div>
    </section>

    <section class="md-stage-wrap">
      <div class="md-stage">
        <div class="md-bg"></div><div class="md-lines"></div>
        <div class="md-about"><p><em>MEDLINK</em> → réunit médecins, nutrition et assistance dans un seul espace de santé.</p></div>
        <div class="md-scene"><canvas aria-label="Ordinateur médical en 3D"></canvas></div>
      </div>
      <div class="md-scroll">
        <div class="md-space"></div>
        <div class="md-how">
        <div class="md-step">
          <article class="md-panel">
            <p class="md-label" data-scramble>/ Nos services</p>
            <div class="md-rule"><span class="md-slashes"><i class="on"></i><i></i><i></i><i></i></span></div>
            <button type="button" class="md-scrolldown" data-next="1">Faites défiler ↓</button>
            <div class="md-body"><span class="md-num">01</span><div>
              <h2 class="md-word" data-scramble>RDV</h2>
              <p class="md-copy">Choisissez votre praticien et réservez<br>votre créneau en ligne.</p>
              <a class="md-go" href="<?= $h($md[0]) ?>">Prendre rendez-vous →</a>
            </div></div>
          </article>
        </div>
        <div class="md-step">
          <article class="md-panel">
            <p class="md-label" data-scramble>/ Nos services</p>
            <div class="md-rule"><span class="md-slashes"><i class="on"></i><i class="on"></i><i></i><i></i></span></div>
            <button type="button" class="md-scrolldown" data-next="2">Faites défiler ↓</button>
            <div class="md-body"><span class="md-num">02</span><div>
              <h2 class="md-word" data-scramble>NUTRI</h2>
              <p class="md-copy">Des repères nutritionnels adaptés<br>à votre état de santé.</p>
              <a class="md-go" href="<?= $h($md[1]) ?>">Voir la nutrition →</a>
            </div></div>
          </article>
        </div>
        <div class="md-step">
          <article class="md-panel">
            <p class="md-label" data-scramble>/ Nos services</p>
            <div class="md-rule"><span class="md-slashes"><i class="on"></i><i class="on"></i><i class="on"></i><i></i></span></div>
            <button type="button" class="md-scrolldown" data-next="3">Faites défiler ↓</button>
            <div class="md-body"><span class="md-num">03</span><div>
              <h2 class="md-word" data-scramble>AIDE</h2>
              <p class="md-copy">Une assistance qui suit vos demandes<br>et vous oriente rapidement.</p>
              <a class="md-go" href="<?= $h($md[2]) ?>">Demander de l'aide →</a>
            </div></div>
          </article>
        </div>
        <div class="md-step">
          <article class="md-panel">
            <p class="md-label" data-scramble>/ Nos services</p>
            <div class="md-rule"><span class="md-slashes"><i class="on"></i><i class="on"></i><i class="on"></i><i class="on"></i></span></div>
            <button type="button" class="md-scrolldown" data-next="4">Faites défiler ↓</button>
            <div class="md-body"><span class="md-num">04</span><div>
              <h2 class="md-word" data-scramble>CALME</h2>
              <p class="md-copy">Un espace pour prendre soin<br>de votre santé mentale.</p>
              <a class="md-go" href="<?= $h($md[3]) ?>">Découvrir →</a>
            </div></div>
          </article>
        </div>
        </div>
      </div>
    </section>

    <section class="md-credits">
      <h2 class="md-title" data-scramble>Matériel médical</h2>
      <div class="md-marquee" aria-hidden="true"><div><span>Stéthoscope</span><span aria-hidden="true">/</span><span>Tensiomètre</span><span aria-hidden="true">/</span><span>Thermomètre</span><span aria-hidden="true">/</span><span>Seringues</span><span aria-hidden="true">/</span><span>Fauteuil roulant</span><span aria-hidden="true">/</span><span>Oxymètre</span><span aria-hidden="true">/</span><span>Stéthoscope</span><span aria-hidden="true">/</span><span>Tensiomètre</span><span aria-hidden="true">/</span><span>Thermomètre</span><span aria-hidden="true">/</span><span>Seringues</span><span aria-hidden="true">/</span><span>Fauteuil roulant</span><span aria-hidden="true">/</span><span>Oxymètre</span><span aria-hidden="true">/</span></div></div>
      <div class="md-cards">
        <figure class="md-card"><div style="background-image:url('<?= BASE_URL ?>/marketplace/Views/assets/img/catalogue/stethoscope.jpg')" role="img" aria-label="Stéthoscope"></div><figcaption>Stéthoscope</figcaption></figure>
        <figure class="md-card"><div style="background-image:url('<?= BASE_URL ?>/marketplace/Views/assets/img/catalogue/tensiometre.jpg')" role="img" aria-label="Tensiomètre"></div><figcaption>Tensiomètre</figcaption></figure>
        <figure class="md-card"><div style="background-image:url('<?= BASE_URL ?>/marketplace/Views/assets/img/catalogue/thermometre.jpg')" role="img" aria-label="Thermomètre"></div><figcaption>Thermomètre</figcaption></figure>
        <figure class="md-card"><div style="background-image:url('<?= BASE_URL ?>/marketplace/Views/assets/img/catalogue/seringues.jpg')" role="img" aria-label="Seringues"></div><figcaption>Seringues</figcaption></figure>
        <figure class="md-card"><div style="background-image:url('<?= BASE_URL ?>/marketplace/Views/assets/img/catalogue/fauteuil.jpg')" role="img" aria-label="Fauteuil roulant"></div><figcaption>Fauteuil roulant</figcaption></figure>
        <figure class="md-card"><div style="background-image:url('<?= BASE_URL ?>/marketplace/Views/assets/img/catalogue/oxymetre.jpg')" role="img" aria-label="Oxymètre"></div><figcaption>Oxymètre</figcaption></figure>
      </div>
    </section>
    <p class="md-hint" aria-hidden="true">Cliquez pour entrer</p>
  </div>

  <!-- Floating Welcome Banner -->
  <div class="fo-container fo-banner-wrap">
    <section class="fo-welcome-banner ml-reveal" aria-label="Message de bienvenue">
      <?php if (!$user): ?>
      <div>
        <h2>Bienvenue sur MEDLINK</h2>
        <p>Connectez-vous pour profiter de nos services : nutrition, marketplace, dons, santé mentale, assistance et rendez-vous.</p>
      </div>
      <a href="login.php" class="fo-btn-white">
        <i class="fas fa-sign-in-alt"></i>
        <span>Se connecter</span>
        <i class="fas fa-arrow-right"></i>
      </a>
      <?php else: ?>
      <div>
        <h2>Bonjour, <?= $h($user['first_name']) ?></h2>
        <p>Accédez à l'ensemble de nos modules de santé : nutrition, marketplace, dons, santé mentale, assistance et prise de rendez-vous.</p>
      </div>
      <a href="assistance.php" class="fo-btn-white">
        <i class="fas fa-life-ring"></i>
        <span>Créer une demande</span>
        <i class="fas fa-arrow-right"></i>
      </a>
      <?php endif; ?>
    </section>
  </div>

  <!-- Services / Modules Section -->
  <main>
    <section id="services" class="fo-services-section">
      <div class="fo-container">
        <div class="fo-section-header ml-reveal">
          <span class="fo-eyebrow">NOS MODULES</span>
          <h2>Vos services de santé</h2>
          <p class="fo-section-sub">Une offre de soins complète, regroupée au même endroit pour simplifier votre quotidien.</p>
        </div>

        <div class="home-cards" aria-label="Modules MEDLINK">
          <?php foreach ($modules as $mod): ?>
          <article class="ml-reveal">
            <a href="<?= $h($mod['href']) ?>" class="card-link-wrap">
              <div class="card-top-row">
                <div class="card-icon"><i class="<?= $h($mod['icon']) ?>"></i></div>
                <?php if (!empty($mod['soon'])): ?>
                  <span class="card-status-tag">À venir</span>
                <?php endif; ?>
              </div>
              <h3><?= $h($mod['title']) ?></h3>
              <p><?= $h($mod['desc']) ?></p>
              <span class="card-cta">Accéder au module <i class="fas fa-arrow-right"></i></span>
            </a>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <?php if ($team): ?>
    <!-- Notre équipe -->
    <section id="equipe" class="fo-team" aria-label="Nos professionnels">
      <div class="fo-team-intro">
        <div class="fo-container">
          <div class="fo-team-text ml-reveal">
            <h2>Nos <span>professionnels</span></h2>
            <div class="fo-team-rule"></div>
            <p>Des médecins de plusieurs spécialités vous accompagnent. Choisissez le praticien qui vous convient et réservez votre créneau en ligne.</p>
            <a href="rendez-vous.php" class="fo-btn fo-team-btn"><i class="fas fa-calendar-check"></i> <span>Prendre rendez-vous</span></a>
          </div>
        </div>
      </div>
      <div class="fo-container">
        <div class="fo-team-grid" id="foTeamGrid">
          <?php foreach ($team as $m): ?>
          <a class="fo-team-card" href="medecin.php?id=<?= (int) $m['id'] ?>">
            <div class="fo-team-photo">
              <?php if (!empty($m['photo'])): ?><img src="../../module_rendezvous/<?= $h($m['photo']) ?>" alt="" loading="lazy"><?php endif; ?>
              <span class="fo-team-zoom" aria-hidden="true"><i class="fas fa-magnifying-glass"></i></span>
            </div>
            <span class="fo-team-icon"><i class="fas <?= $h($teamIcons[$m['specialite']] ?? 'fa-stethoscope') ?>"></i></span>
            <div class="fo-team-info">
              <p class="fo-team-spec"><?= $h($m['specialite']) ?></p>
              <h3>Dr <?= $h($m['prenom'] . ' ' . $m['nom']) ?></h3>
              <div class="fo-team-line"></div>
              <p class="fo-team-desc"><?= $h($teamTexts[$m['specialite']] ?? '') ?></p>
              <span class="fo-team-link"><span>En savoir plus</span> <i class="fas fa-chevron-right"></i></span>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- À propos de notre site web -->
    <section id="apropos" class="fo-about-section" aria-label="À propos de MEDLINK">
      <div class="fo-container">
        <div class="fo-about-grid">
          <div class="fo-about-text ml-reveal">
            <span class="fo-eyebrow">À PROPOS DE NOTRE SITE WEB</span>
            <h2>Une plateforme médicale intégrée, pensée pour votre bien-être</h2>
            <p>
              <strong>MEDLINK</strong> est une plateforme de santé numérique qui réunit en un seul espace l'ensemble
              des services essentiels pour accompagner les patients et leurs familles au quotidien.
            </p>
            <p>
              Que vous souhaitiez suivre un programme nutritionnel adapté, commander du matériel médical sur notre
              marketplace, participer à des campagnes de dons solidaires, bénéficier d'un soutien en santé mentale,
              solliciter une assistance d'urgence ou planifier un rendez-vous médical, MEDLINK centralise votre parcours
              de soins avec simplicité et confidentialité.
            </p>

            <div class="fo-stats-row">
              <div class="fo-stat-box">
                <strong>6</strong>
                <span>Modules de santé</span>
              </div>
              <div class="fo-stat-box">
                <strong>24/7</strong>
                <span>Assistance &amp; IA</span>
              </div>
              <div class="fo-stat-box">
                <strong>100%</strong>
                <span>Sécurisé &amp; privé</span>
              </div>
            </div>
          </div>

          <div class="fo-about-pillars ml-reveal">
            <div class="fo-pillar-card">
              <div class="fo-pillar-icon"><i class="fas fa-heartbeat"></i></div>
              <h3>Parcours de soins unifié</h3>
              <p>Retrouvez vos rendez-vous, demandes d'assistance et suivis santé depuis un espace patient unique.</p>
            </div>

            <div class="fo-pillar-card">
              <div class="fo-pillar-icon"><i class="fas fa-universal-access"></i></div>
              <h3>Accessibilité &amp; Mode Senior</h3>
              <p>Une interface claire, multilingue (FR, AR, EN) et dotée d'un mode senior pour un confort optimal.</p>
            </div>

            <div class="fo-pillar-card">
              <div class="fo-pillar-icon"><i class="fas fa-robot"></i></div>
              <h3>Assistant IA intégré</h3>
              <p>Posez vos questions à tout moment à notre assistant virtuel disponible en bas à droite de l'écran.</p>
            </div>

            <div class="fo-pillar-card">
              <div class="fo-pillar-icon"><i class="fas fa-hand-holding-heart"></i></div>
              <h3>Solidarité médicale</h3>
              <p>Soutenez des actions communautaires et accédez rapidement à l'aide médicale en cas d'urgence.</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <?php mlc_footer(); ?>
</div>

<?php if ($user) { include __DIR__ . '/_chatbot.php'; } ?>
<script src="<?= BASE_URL ?>/views/assets/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
<script>
(function () {
  const mobileToggle = document.getElementById('foMobileToggle');
  const navCollapse = document.getElementById('foNavCollapse');
  if (mobileToggle && navCollapse) {
    mobileToggle.addEventListener('click', function () {
      const open = navCollapse.classList.toggle('open');
      mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Notre équipe : le voile arrive du côté par lequel la souris entre et repart du côté par lequel elle sort.
  document.querySelectorAll('.fo-team-photo').forEach(function (photo) {
    const zoom = photo.querySelector('.fo-team-zoom');
    function offside(e) {
      const r = photo.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width;
      const y = (e.clientY - r.top) / r.height;
      const sides = [[y, '0, -101%'], [1 - x, '101%, 0'], [1 - y, '0, 101%'], [x, '-101%, 0']];
      sides.sort(function (a, b) { return a[0] - b[0]; });
      return 'translate(' + sides[0][1] + ')';
    }
    photo.addEventListener('mouseenter', function (e) {
      zoom.style.transition = 'none';
      zoom.style.transform = offside(e);
      zoom.getBoundingClientRect();   // applique la position de départ avant d'animer
      zoom.style.transition = '';
      zoom.style.transform = 'translate(0, 0)';
    });
    photo.addEventListener('mouseleave', function (e) {
      zoom.style.transform = offside(e);
    });
  });

  // Dropdown Modules MEDLINK
  const dropdownWrap = document.getElementById('foModulesDropdown');
  const dropdownToggle = document.getElementById('foModulesToggle');
  if (dropdownWrap && dropdownToggle) {
    dropdownToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = dropdownWrap.classList.toggle('open');
      dropdownToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!dropdownWrap.contains(e.target)) {
        dropdownWrap.classList.remove('open');
        dropdownToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Sélecteur de langue visuel
  document.querySelectorAll('.mlc-unused').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.mlc-unused').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
    });
  });
})();
</script>
</body>
</html>
