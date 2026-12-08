<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$user = $controller->requireLogin();   // non connecté -> redirigé vers login.php
$csrf = $controller->csrfToken();
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$photo   = UserController::photoUrl($user['photo'] ?? null);
$initial = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1));

$modules = [
    [
        'title' => 'Nutrition',
        'icon'  => 'fas fa-apple-alt',
        'desc'  => 'Plans alimentaires personnalisés, suivi nutritionnel et conseils diététiques adaptés à vos objectifs.',
        'href'  => BASE_URL . '/module-nutrition/',   // module disponible
        'ready' => true,
    ],
    [
        'title' => 'Marketplace',
        'icon'  => 'fas fa-shopping-bag',
        'desc'  => 'Produits de santé, compléments alimentaires et équipements médicaux sélectionnés par nos experts.',
        'href'  => 'marketplace.php',
    ],
    [
        'title' => 'Dons',
        'icon'  => 'fas fa-hand-holding-heart',
        'desc'  => 'Soutenez les campagnes médicales solidaires et contribuez aux actions de santé communautaire.',
        'href'  => 'dons.php',
    ],
    [
        'title' => 'Santé mentale',
        'icon'  => 'fas fa-brain',
        'desc'  => 'Accompagnement psychologique, ressources bien-être et suivi de votre équilibre mental.',
        'href'  => 'sante-mentale.php',
    ],
    [
        'title' => "Demande d'assistance",
        'icon'  => 'fas fa-life-ring',
        'desc'  => 'Besoin d\'aide rapide ? Envoyez une demande d\'assistance médicale ou technique à notre équipe.',
        'href'  => 'assistance.php',
    ],
    [
        'title' => 'Rendez-vous',
        'icon'  => 'fas fa-calendar-check',
        'desc'  => 'Prenez rendez-vous en ligne avec nos professionnels de santé et consultez votre planning.',
        'href'  => 'rendez-vous.php',
    ],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Espace Patient</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/sidebar.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/sidebar.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
</head>
<body>
<div class="app-shell">
  <?php
  $nutUrl = BASE_URL . '/module-nutrition/';
  $sb = [
      'home' => UserController::frontUrl(), 'logo' => BASE_URL . '/views/assets/medlink-logo.png',
      'nutrition' => $nutUrl, 'open' => false, 'active' => 'home',
      'sub' => [
          ['icon' => 'fa-heartbeat', 'label' => 'Mon état de santé', 'url' => $nutUrl . '#etat-sante'],
          ['icon' => 'fa-utensils', 'label' => 'Dans mon assiette', 'url' => $nutUrl . '#conseils'],
          ['icon' => 'fa-book-open', 'label' => 'Mon journal', 'url' => $nutUrl . '#journal'],
          ['icon' => 'fa-bullseye', 'label' => 'Mon objectif poids', 'url' => $nutUrl . 'objectif'],
          ['icon' => 'fa-lightbulb', 'label' => 'Astuces', 'url' => $nutUrl . '#astuces'],
          ['icon' => 'fa-wand-magic-sparkles', 'label' => 'Assistant IA', 'url' => $nutUrl . '#assistant'],
          ['icon' => 'fa-circle-info', 'label' => 'Information importante', 'url' => $nutUrl . '#information'],
      ],
      'profile' => UserController::profileUrl(), 'back' => $user['type'] === 'admin' ? UserController::backUrl() : null,
      'logout' => UserController::actionUrl('logout'), 'csrf' => $csrf,
      'name' => $user['first_name'] . ' ' . $user['last_name'], 'initial' => $initial, 'photo' => $photo,
  ];
  include __DIR__ . '/_sidebar.php';
  ?>

  <div class="app-content-wrap">
    <main class="module-main">
      <div class="module-title">
        <span class="eyebrow">Plateforme médicale</span>
        <h1>Bienvenue sur MEDLINK</h1>
        <p>Une offre de soins complète, regroupée au même endroit pour simplifier votre quotidien.</p>
      </div>

      <section class="apple-welcome">
        <div>
          <h2>Bonjour, <span><?= $h($user['first_name']) ?></span></h2>
          <p>Accédez à l'ensemble de nos modules de santé : nutrition, marketplace, dons, santé mentale, assistance et prise de rendez-vous.</p>
        </div>
        <div class="apple-welcome-actions">
          <a class="module-btn module-btn-coral" href="rendez-vous.php"><i class="fas fa-calendar-check"></i> Prendre rendez-vous</a>
          <a class="module-btn module-btn-light" href="<?= UserController::profileUrl() ?>"><i class="fas fa-user"></i> Mon profil</a>
        </div>
      </section>

      <section class="home-cards" aria-label="Modules MEDLINK">
        <?php foreach ($modules as $mod): ?>
        <article>
          <a href="<?= $h($mod['href']) ?>" class="card-link-wrap">
            <div class="card-icon"><i class="<?= $h($mod['icon']) ?>"></i></div>
            <h3><?= $h($mod['title']) ?></h3>
            <p><?= $h($mod['desc']) ?></p>
            <span class="card-cta">Accéder au module <i class="fas fa-arrow-right"></i></span>
          </a>
        </article>
        <?php endforeach; ?>
      </section>
    </main>

    <footer class="app-footer">
      MEDLINK — Plateforme médicale intégrée. Tous droits réservés.
    </footer>
  </div>
</div>
<?php include __DIR__ . '/_chatbot.php'; ?>
<script src="<?= BASE_URL ?>/views/assets/sidebar.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/sidebar.js') ?>"></script>
</body>
</html>
