<?php
$modules = [
    'front.module.nutrition' => [
        'title' => 'Nutrition',
        'desc' => 'Le module Nutrition de MEDLINK est indépendant de APPLE – Santé mentale et sera bientôt disponible.',
    ],
    'front.module.assistance' => [
        'title' => "Demande d'assistance",
        'desc' => "Le service Demande d'assistance est un module indépendant en cours de préparation.",
    ],
    'front.module.rdv' => [
        'title' => 'Rendez-vous',
        'desc' => 'La prise de rendez-vous médicaux est un module indépendant qui arrivera prochainement.',
    ],
    'front.module.marketplace' => [
        'title' => 'Marketplace',
        'desc' => 'La Marketplace santé MEDLINK est un module indépendant en cours de développement.',
    ],
];
$info = $modules[$moduleKey ?? ''] ?? ['title' => 'Service MEDLINK', 'desc' => 'Ce module indépendant est en cours de préparation.'];
$pageTitle = $info['title'] . ' – À venir';
require __DIR__ . '/../Shared/header.php';
?>
<section class="module-title">
  <p class="eyebrow">PLATEFORME MEDLINK · MODULE INDÉPENDANT</p>
  <h1><?= e($info['title']) ?> <span class="badge-soon">À venir</span></h1>
  <p><?= e($info['desc']) ?></p>
</section>
<div class="module-panel coming-soon-card">
  <p>En attendant l'ouverture de ce service, vous pouvez accéder pleinement au module <strong>APPLE – Santé mentale</strong>.</p>
  <div class="actions-inline">
    <a class="module-btn" href="index.php?space=front&page=front.home">Accueil APPLE</a>
    <a class="module-btn module-btn-light" href="index.php?space=front&page=front.test.create">Passer un test</a>
  </div>
</div>
<?php require __DIR__ . '/../Shared/footer.php'; ?>
