<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$user = $controller->requireLogin();   // non connecté -> redirigé vers login.php
$csrf = $controller->csrfToken();
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$photo   = UserController::photoUrl($user['photo'] ?? null);
$initial = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1));
$isAdmin = ($user['type'] ?? '') === 'admin';

$modules = [
    [
        'title' => 'Nutrition',
        'icon'  => 'fas fa-apple-alt',
        'desc'  => 'Plans alimentaires personnalisés, suivi nutritionnel et conseils diététiques adaptés à vos objectifs.',
        'href'  => 'nutrition.php',
        'soon'  => true,
    ],
    [
        'title' => 'Marketplace',
        'icon'  => 'fas fa-shopping-bag',
        'desc'  => 'Produits de santé, compléments alimentaires et équipements médicaux sélectionnés par nos experts.',
        'href'  => 'marketplace.php',
        'soon'  => true,
    ],
    [
        'title' => 'Dons',
        'icon'  => 'fas fa-hand-holding-heart',
        'desc'  => 'Soutenez les campagnes médicales solidaires et contribuez aux actions de santé communautaire.',
        'href'  => BASE_URL . '/module-don/public/',
        'soon'  => false,
    ],
    [
        'title' => 'Santé mentale',
        'icon'  => 'fas fa-brain',
        'desc'  => 'Accompagnement psychologique, ressources bien-être et suivi de votre équilibre mental.',
        'href'  => 'sante-mentale.php',
        'soon'  => true,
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
        'soon'  => true,
    ],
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
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
</head>
<body>
<div class="fo-page">
  <!-- Hero + Integrated Transparent Navbar -->
  <header class="fo-hero">
    <div class="fo-container">
      <!-- Top Utility Bar -->
      <div class="fo-topbar">
        <a href="<?= UserController::frontUrl() ?>" class="fo-logo-box" aria-label="MEDLINK">
          <img src="<?= BASE_URL ?>/views/assets/medlink-logo.png?v=<?= (int) @filemtime(__DIR__ . '/../assets/medlink-logo.png') ?>" alt="MEDLINK">
        </a>

        <div class="fo-topbar-right">
          <div class="fo-contact-item">
            <span class="fo-contact-icon"><i class="far fa-clock"></i></span>
            <div>
              <strong>24/7 Assistance</strong>
              <span>SAMU 190 - Urgences</span>
            </div>
          </div>

          <div class="fo-contact-item">
            <span class="fo-contact-icon"><i class="far fa-envelope"></i></span>
            <div>
              <strong>contact@medlink.tn</strong>
              <span>Plateforme médicale</span>
            </div>
          </div>

          <div class="fo-contact-item">
            <span class="fo-contact-icon"><i class="fas fa-map-marker-alt"></i></span>
            <div>
              <strong>Tunis, Tunisie</strong>
              <span>Soins &amp; Bien-être</span>
            </div>
          </div>

          <div class="fo-topbar-controls">
            <div class="fo-lang-switch" role="group" aria-label="Choix de la langue">
              <button type="button" class="fo-lang-btn <?= $mlLang === 'fr' ? 'active' : '' ?>" data-lang="fr">FR</button>
              <button type="button" class="fo-lang-btn <?= $mlLang === 'ar' ? 'active' : '' ?>" data-lang="ar">AR</button>
              <button type="button" class="fo-lang-btn <?= $mlLang === 'en' ? 'active' : '' ?>" data-lang="en">EN</button>
            </div>

            <button type="button" class="fo-notif-btn" aria-label="Notifications" title="Notifications">
              <i class="fas fa-bell"></i>
              <span class="fo-notif-badge">0</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Main Navigation Bar -->
      <nav class="fo-navbar" aria-label="Navigation principale">
        <button type="button" id="foMobileToggle" class="fo-mobile-toggle" aria-label="Menu" aria-expanded="false">
          <i class="fas fa-bars"></i>
        </button>

        <div class="fo-nav-collapse" id="foNavCollapse">
          <div class="fo-nav-links">
            <a href="<?= UserController::frontUrl() ?>" class="fo-nav-link active">Accueil</a>

            <div class="fo-dropdown-wrap" id="foModulesDropdown">
              <button type="button" class="fo-nav-link" id="foModulesToggle" aria-expanded="false" aria-haspopup="true">
                <span>Pages</span>
                <i class="fas fa-chevron-down" style="font-size:11px;"></i>
              </button>
              <div class="fo-dropdown" role="menu">
                <?php foreach ($modules as $mod): ?>
                <a href="<?= $h($mod['href']) ?>" class="fo-dropdown-item" role="menuitem">
                  <span class="fo-dropdown-item-left">
                    <i class="fas fa-chevron-right"></i>
                    <span><?= $h($mod['title']) ?></span>
                  </span>
                  <?php if (!empty($mod['soon'])): ?>
                    <span class="fo-badge-soon">À venir</span>
                  <?php endif; ?>
                </a>
                <?php endforeach; ?>
              </div>
            </div>

            <a href="<?= UserController::profileUrl() ?>" class="fo-nav-link">Mon profil</a>

            <?php if ($isAdmin): ?>
            <a href="<?= UserController::backUrl() ?>" class="fo-nav-link">Back Office</a>
            <?php endif; ?>
          </div>

          <div class="fo-nav-user">
            <a href="<?= UserController::profileUrl() ?>" class="fo-user-pill">
              <?php if ($photo): ?>
                <img class="fo-user-avatar" src="<?= $h($photo) ?>" alt="">
              <?php else: ?>
                <span class="fo-user-avatar"><?= $h($initial) ?></span>
              <?php endif; ?>
              <span><?= $h($user['first_name'] . ' ' . $user['last_name']) ?></span>
            </a>

            <form method="post" action="<?= UserController::actionUrl('logout') ?>" style="margin:0;">
              <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
              <button type="submit" class="fo-logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
              </button>
            </form>
          </div>
        </div>
      </nav>

      <!-- Hero Center Content -->
      <div class="fo-hero-content ml-reveal">
        <span class="fo-hero-eyebrow">Plateforme médicale intégrée</span>
        <h1>Bienvenue sur <span>MEDLINK</span></h1>
        <div class="fo-hero-divider"></div>
        <p class="fo-hero-subtitle">
          Une offre de soins complète, regroupée au même endroit pour simplifier votre quotidien.
          Accédez à l'ensemble de nos modules de santé : nutrition, marketplace, dons, santé mentale,
          assistance et prise de rendez-vous.
        </p>
        <div class="fo-hero-actions">
          <a href="#services" class="fo-btn fo-btn-dark">
            <i class="fas fa-th-large"></i>
            <span>Vos services de santé</span>
          </a>
          <a href="rendez-vous.php" class="fo-btn fo-btn-coral">
            <i class="fas fa-calendar-check"></i>
            <span>Prendre rendez-vous</span>
          </a>
        </div>
      </div>
    </div>
  </header>

  <!-- Floating Welcome Banner -->
  <div class="fo-container fo-banner-wrap">
    <section class="fo-welcome-banner ml-reveal" aria-label="Message de bienvenue">
      <div>
        <h2>Bonjour, <?= $h($user['first_name']) ?></h2>
        <p>Accédez à l'ensemble de nos modules de santé : nutrition, marketplace, dons, santé mentale, assistance et prise de rendez-vous.</p>
      </div>
      <a href="assistance.php" class="fo-btn-white">
        <i class="fas fa-life-ring"></i>
        <span>Créer une demande</span>
        <i class="fas fa-arrow-right"></i>
      </a>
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
                <?php else: ?>
                  <span class="card-status-tag active">Disponible</span>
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
  <footer class="fo-footer">
    <div class="fo-container">
      <div class="fo-footer-grid">
        <div class="fo-footer-brand">
          <a href="<?= UserController::frontUrl() ?>" class="fo-footer-logo" aria-label="MEDLINK">
            <img src="<?= BASE_URL ?>/views/assets/medlink-logo.png?v=<?= (int) @filemtime(__DIR__ . '/../assets/medlink-logo.png') ?>" alt="MEDLINK">
          </a>
          <p>
            Plateforme médicale intégrée dédiée à la simplification de votre accès aux soins, à la prévention,
            au bien-être et à la solidarité en santé.
          </p>
        </div>

        <div class="fo-footer-col">
          <h4>Navigation</h4>
          <ul class="fo-footer-links">
            <li><a href="<?= UserController::frontUrl() ?>"><i class="fas fa-chevron-right"></i> Accueil</a></li>
            <li><a href="#services"><i class="fas fa-chevron-right"></i> Vos services de santé</a></li>
            <li><a href="#apropos"><i class="fas fa-chevron-right"></i> À propos de MEDLINK</a></li>
            <li><a href="<?= UserController::profileUrl() ?>"><i class="fas fa-chevron-right"></i> Mon profil</a></li>
          </ul>
        </div>

        <div class="fo-footer-col">
          <h4>Nos Modules</h4>
          <ul class="fo-footer-links">
            <?php foreach ($modules as $mod): ?>
            <li><a href="<?= $h($mod['href']) ?>"><i class="fas fa-chevron-right"></i> <?= $h($mod['title']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="fo-footer-col">
          <h4>Contact &amp; Urgences</h4>
          <ul class="fo-footer-links">
            <li><i class="fas fa-phone-alt"></i> SAMU 190 — Urgences 24/7</li>
            <li><i class="fas fa-envelope"></i> contact@medlink.tn</li>
            <li><i class="fas fa-map-marker-alt"></i> Tunis, Tunisie</li>
            <li><i class="fas fa-shield-alt"></i> Données patients protégées</li>
          </ul>
        </div>
      </div>

      <div class="fo-footer-bottom">
        <span>&copy; <?= date('Y') ?> MEDLINK — Plateforme médicale intégrée. Tous droits réservés.</span>
        <span>Développé avec soin pour votre santé</span>
      </div>
    </div>
  </footer>
</div>

<?php include __DIR__ . '/_chatbot.php'; ?>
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
  document.querySelectorAll('.fo-lang-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.fo-lang-btn').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
    });
  });
})();
</script>
<script src="<?= BASE_URL ?>/views/assets/i18n.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/i18n.js') ?>"></script>
</body>
</html>
