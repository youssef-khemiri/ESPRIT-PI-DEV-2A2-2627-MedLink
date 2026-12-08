<?php
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Back Office</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/bo-layout.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/bo-layout.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/backoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/backoffice.css') ?>">
</head>
<body>
<?php
// Barre du haut + barre latérale communes (aussi utilisées par le back office Dons)
$bo = ['root' => BASE_URL, 'admin' => $admin, 'csrf' => $csrf, 'active' => $currentScript === 'user-form.php' ? 'user-form' : 'dashboard'];
include __DIR__ . '/_bo_layout_top.php';
?>

  <main class="bo-main">
