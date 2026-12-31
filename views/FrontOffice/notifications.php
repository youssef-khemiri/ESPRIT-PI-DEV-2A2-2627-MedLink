<?php
require_once dirname(__DIR__) . '/shared/require_login.php';
medlink_require_login();
require_once dirname(__DIR__) . '/shared/chrome.php';
require_once dirname(__DIR__) . '/shared/notifications.php';

$uid = (int) $_SESSION['user_id'];
$items = mlc_notifications($uid, mlc_base());
$seen = mlc_notif_seen_at($uid);
mlc_notif_mark_seen($uid);   // la liste affichée est considérée comme lue
$lang = $_SESSION['lang'] ?? 'fr';
?>
<!DOCTYPE html>
<html lang="<?= mlc_e($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Notifications</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= mlc_e(mlc_asset('views/assets/frontoffice.css')) ?>">
<style>
.nt { max-width: 860px; margin: 0 auto; padding: 36px 20px 80px; }
.nt h1 { margin: 0 0 22px; font-size: 40px; }
.nt-item { display: flex; gap: 16px; padding: 18px 20px; margin-bottom: 12px; border: 1px solid rgba(201,212,184,.16); border-radius: 14px; background: #161b15; color: #f0e5c8; text-decoration: none; }
.nt-item:hover { border-color: #7fa8a3; }
.nt-item.is-new { border-left: 4px solid #7fa8a3; }
.nt-ico { flex: 0 0 46px; height: 46px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: #283029; color: #9fd0ca; font-size: 19px; }
.nt-body { min-width: 0; flex: 1; }
.nt-body strong { display: block; }
.nt-body p { margin: 4px 0; color: #c9d4b8; overflow-wrap: anywhere; }
.nt-meta { font-size: 13px; color: #8d9682; }
.nt-empty { color: #c9d4b8; }
</style>
<?php require_once dirname(__DIR__) . '/shared/theme.php'; medlink_theme(); ?>
</head>
<body class="fo-body">
<?php mlc_header(['back_office' => true]); ?>
<main class="nt">
  <h1>Notifications</h1>
  <?php if (!$items): ?>
    <p class="nt-empty">Aucune notification pour le moment.</p>
  <?php endif; ?>
  <?php foreach ($items as $n): ?>
    <a class="nt-item<?= $n['date'] > $seen ? ' is-new' : '' ?>" data-noslide="1" target="_top" href="<?= mlc_e($n['url']) ?>">
      <span class="nt-ico"><i class="fas <?= mlc_e($n['icon']) ?>" aria-hidden="true"></i></span>
      <span class="nt-body">
        <strong><?= mlc_e($n['title']) ?></strong>
        <?php if ($n['text'] !== ''): ?><p><?= mlc_e($n['text']) ?></p><?php endif; ?>
        <span class="nt-meta"><span><?= mlc_e($n['module']) ?></span> · <span><?= mlc_e(date('d/m/Y H:i', strtotime($n['date']))) ?></span></span>
      </span>
    </a>
  <?php endforeach; ?>
</main>
<?php mlc_footer(); ?>
<script src="<?= mlc_e(mlc_asset('views/assets/app.js')) ?>"></script>
</body>
</html>
