<?php
/**
 * Layout commun : sidebar Medlink + en-tête de page + sélecteur de langue + cloche de notifications.
 * Seul le module « Dons » est actif ; les autres modules sont affichés « À venir ».
 */
$zone    = $zone ?? 'front';
$hero    = $hero ?? [];
$pageNow = $_GET['page'] ?? 'don';
$lang    = I18n::lang();

$pageLabel = $pageNow === 'categorie'
    ? t('nav_categories')
    : ($pageNow === 'accueil' ? t('nav_accueil') : t('nav_dons'));
$kickerTxt = $zone === 'back'
    ? $pageLabel
    : ($hero['sub'] ?? t('kicker_solidarity'));

// Compte connecté (projet Utilisateurs) : nom, liens profil / déconnexion, accès administration
$me = current_user();
$meName = $me ? trim($me['first_name'] . ' ' . $me['last_name']) : '';
$meInitial = $me ? mb_strtoupper(mb_substr((string)$me['first_name'], 0, 1)) : '';
$mePhoto = ($me && !empty($me['photo'])) ? SITE_URL . '/views/assets/uploads/' . rawurlencode($me['photo']) : null;

// Barre latérale commune MEDLINK (même gabarit et même CSS que l'accueil et le profil du projet Utilisateurs)
$sharedSidebar = USERS_APP && is_file(dirname(ROOT_PATH) . '/views/FrontOffice/_medlink_sidebar.php')
    ? dirname(ROOT_PATH) . '/views/FrontOffice/_medlink_sidebar.php'
    : null;
if ($pageNow === 'categorie') {
    $donsSub = 'categorie';
} elseif ($pageNow === 'don' && !empty($_GET['mine'])) {
    $donsSub = 'mine';
} elseif ($pageNow === 'don') {
    $donsSub = 'don';
} else {
    $donsSub = null;
}
$sb = [
    'root'     => SITE_URL,
    'user'     => $me,
    'csrf'     => csrf_token(),
    'active'   => 'dons',
    'dons_sub' => $donsSub,
    'overview' => defined('DON_OVERVIEW') && DON_OVERVIEW,
];

// Back office : même barre du haut + barre latérale que le back office Utilisateurs (entrée « Dons »)
$sharedBo = (USERS_APP && is_file(dirname(ROOT_PATH) . '/views/BackOffice/_bo_layout_top.php'))
    ? dirname(ROOT_PATH) . '/views/BackOffice/_bo_layout_top.php'
    : null;
$useSharedBo = $zone === 'back' && $sharedBo && $me;
if ($useSharedBo && !defined('DON_SHARED_BO')) {
    define('DON_SHARED_BO', true);
}

// Notifications : uniquement celles du compte connecté (les dons qu'il a publiés)
$unreadNotifs = 0;
$recentNotifs = [];
if ($zone === 'front' && $me && class_exists('Notification')) {
    try {
        $unreadNotifs = Notification::unreadCount($me['id']);
        $recentNotifs = Notification::recent(10, $me['id']);
    } catch (PDOException $e) {
        $unreadNotifs = 0;
        $recentNotifs = [];
    }
}

// Modules du site : seul « Dons » est fonctionnel pour le moment
// (l'accueil MEDLINK devient un vrai lien quand le projet Utilisateurs est installé)
$modulesAVenir = [
    [t('nav_nutrition'),   'fa-apple-whole'],
    [t('nav_mental'),      'fa-brain'],
    [t('nav_assistance'),  'fa-circle-plus'],
    [t('nav_marketplace'), 'fa-store'],
];
$modulesAVenirApres = [
    [t('nav_appointments'), 'fa-calendar-check'],
];

$renderAVenir = function (array $m) { ?>
        <li><span class="nav-link is-disabled" aria-disabled="true"><i class="fas <?= e($m[1]) ?>"></i><span class="nav-text"><?= e($m[0]) ?></span><em><?= e(t('coming_soon')) ?></em></span></li>
<?php };

$langOptions = [
    'fr' => ['code' => 'FR', 'title' => 'Français'],
    'ar' => ['code' => 'AR', 'title' => 'العربية'],
    'en' => ['code' => 'EN', 'title' => 'English'],
];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= I18n::isRtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($zone === 'back' ? t('page_title_back') : t('page_title_front')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&family=Playfair+Display:wght@400;600&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php if ($zone !== 'back' && $sharedSidebar): ?>
    <link rel="stylesheet" href="<?= e(SITE_URL) ?>/views/assets/medlink-sidebar.css?v=<?= (int)@filemtime(dirname(ROOT_PATH) . '/views/assets/medlink-sidebar.css') ?>">
    <?php endif; ?>
    <?php if ($useSharedBo): ?>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(SITE_URL) ?>/views/assets/bo-layout.css?v=<?= (int)@filemtime(dirname(ROOT_PATH) . '/views/assets/bo-layout.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php $cssVer = @filemtime(ROOT_PATH . '/Views/assets/css/style.css') ?: 1; ?>
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>css/style.css?v=<?= (int)$cssVer ?>">
</head>
<body class="zone-<?= e($zone) ?> lang-<?= e($lang) ?>">

<?php if ($useSharedBo): ?>
<?php
    // Barre du haut + barre latérale du back office Utilisateurs, avec « Dons » actif
    $bo = [
        'root'     => SITE_URL,
        'admin'    => $me,
        'csrf'     => csrf_token(),
        'active'   => 'dons',
        'dons_sub' => $pageNow === 'categorie' ? 'categorie' : 'don',
    ];
    include $sharedBo;
?>
<?php else: ?>
<div class="app<?= $zone === 'back' ? ' is-back' : '' ?><?= ($zone !== 'back' && $sharedSidebar) ? ' has-medlink-sidebar' : '' ?>">
    <?php if ($zone !== 'back' && $sharedSidebar): ?>
    <?php include $sharedSidebar; /* barre latérale commune MEDLINK (projet Utilisateurs) */ ?>
    <?php elseif ($zone !== 'back'): /* module seul, sans le projet Utilisateurs : ancienne barre */ ?>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-top">
            <a class="logo-brand" href="<?= e(url('front', 'accueil')) ?>" aria-label="MEDLink">
                <img src="<?= e(ASSET_URL) ?>img/medlink-logo.jpg" alt="MEDLink">
            </a>
            <button class="sidebar-toggle" type="button" aria-label="Menu" aria-controls="sidebar"><i class="fas fa-bars"></i></button>
        </div>

        <div class="sidebar-body">
            <p class="menu-label"><?= e(t('menu_main')) ?></p>
            <ul class="menu">
                <?php if (USERS_APP): ?>
                <li><a class="nav-link" href="<?= e(users_url('front')) ?>"><i class="fas fa-house"></i><span class="nav-text"><?= e(t('medlink_home')) ?></span></a></li>
                <?php else: $renderAVenir([t('nav_home'), 'fa-house']); endif; ?>
                <?php foreach ($modulesAVenir as $m) { $renderAVenir($m); } ?>

                <li class="has-sub open">
                    <a class="nav-link active" href="<?= e(url('front', 'accueil')) ?>">
                        <i class="fas fa-hand-holding-heart"></i><span class="nav-text"><?= e(t('nav_dons')) ?></span><i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu">
                        <li><a href="<?= e(url('front', 'don')) ?>" class="<?= $pageNow === 'don' ? 'current' : '' ?>"><?= e(t('nav_dons')) ?></a></li>
                        <li><a href="<?= e(url('front', 'categorie')) ?>" class="<?= $pageNow === 'categorie' ? 'current' : '' ?>"><?= e(t('nav_categories')) ?></a></li>
                        <?php if ($me): ?>
                        <li><a href="<?= e(url('front', 'don', 'index', ['mine' => 1])) ?>" class="<?= ($pageNow === 'don' && !empty($_GET['mine'])) ? 'current' : '' ?>"><?= e(t('my_dons')) ?></a></li>
                        <?php endif; ?>
                        <?php if ($me && $me['type'] === 'admin'): ?>
                        <li><a href="<?= e(url('back', 'don')) ?>"><?= e(t('account_admin')) ?></a></li>
                        <?php endif; ?>
                    </ul>
                </li>

                <?php foreach ($modulesAVenirApres as $m) { $renderAVenir($m); } ?>
            </ul>

            <!-- Mon compte : session partagée avec le projet Utilisateurs -->
            <div class="side-account">
                <p class="menu-label"><?= e(t('account_title')) ?></p>
                <?php if ($me): ?>
                    <div class="side-account-user">
                        <?php if ($mePhoto): ?>
                            <img class="side-account-avatar" src="<?= e($mePhoto) ?>" alt="">
                        <?php else: ?>
                            <span class="side-account-avatar"><?= e($meInitial) ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($meName) ?></strong>
                            <small><?= e($me['email']) ?></small>
                        </div>
                    </div>
                    <?php if (USERS_APP): ?>
                    <div class="side-account-links">
                        <a href="<?= e(users_url('profile')) ?>"><i class="fas fa-id-badge"></i> <?= e(t('account_profile')) ?></a>
                        <form method="post" action="<?= e(users_url('logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit"><i class="fas fa-sign-out-alt"></i> <?= e(t('account_logout')) ?></button>
                        </form>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="side-account-guest"><?= e(t('account_guest')) ?></p>
                    <?php if (USERS_APP): ?>
                    <div class="side-account-links">
                        <a href="<?= e(users_url('login')) ?>"><i class="fas fa-sign-in-alt"></i> <?= e(t('account_login')) ?></a>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="sidebar-foot">
                <div class="side-socials">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Favoris"><i class="fas fa-heart"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>
        </div>
    </aside>
    <?php else: ?>
    <nav class="admin-topbar" aria-label="Administration">
        <div class="admin-topbar-inner">
            <div class="admin-topbar-brand">
                <a class="logo-brand logo-brand-sm" href="<?= e(url('back', 'don')) ?>" aria-label="MEDLink">
                    <img src="<?= e(ASSET_URL) ?>img/medlink-logo.jpg" alt="MEDLink">
                </a>
                <span class="admin-badge"><?= e(t('back_office')) ?></span>
            </div>

            <div class="admin-nav">
                <a href="<?= e(url('back', 'don')) ?>" class="admin-nav-link <?= $pageNow === 'don' ? 'is-active' : '' ?>">
                    <i class="fas fa-hand-holding-heart" aria-hidden="true"></i>
                    <span><?= e(t('nav_dons')) ?></span>
                </a>
                <a href="<?= e(url('back', 'categorie')) ?>" class="admin-nav-link <?= $pageNow === 'categorie' ? 'is-active' : '' ?>">
                    <i class="fas fa-tags" aria-hidden="true"></i>
                    <span><?= e(t('nav_categories')) ?></span>
                </a>
                <?php if (USERS_APP): ?>
                <a href="<?= e(users_url('back')) ?>" class="admin-nav-link">
                    <i class="fas fa-users" aria-hidden="true"></i>
                    <span><?= e(t('account_users_admin')) ?></span>
                </a>
                <?php endif; ?>
                <a href="<?= e(url('front', 'accueil')) ?>" class="admin-nav-link">
                    <i class="fas fa-globe" aria-hidden="true"></i>
                    <span><?= e(t('account_site')) ?></span>
                </a>
            </div>

            <?php if ($me): ?>
            <div class="admin-account">
                <span class="admin-account-name"><i class="fas fa-user-shield" aria-hidden="true"></i> <?= e($meName) ?></span>
                <?php if (USERS_APP): ?>
                <form method="post" action="<?= e(users_url('logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="admin-nav-link admin-logout"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> <span><?= e(t('account_logout')) ?></span></button>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </nav>
    <?php endif; ?>
<?php endif; /* $useSharedBo */ ?>

    <main class="main<?= $zone === 'back' ? ' main-back' : '' ?><?= $useSharedBo ? ' bo-dons-main' : '' ?><?= !empty($hero['compact']) ? ' main-accueil' : '' ?>">
        <header class="page-head<?= !empty($hero['compact']) ? ' is-compact' : '' ?>">
            <div class="page-head-row">
                <?php if (empty($hero['compact'])): ?>
                <div>
                    <span class="kicker"><?= e($kickerTxt) ?></span>
                    <h1><?= e($hero['title'] ?? t('hero_don_title')) ?></h1>
                    <?php if (!empty($hero['desc'])): ?><p><?= e($hero['desc']) ?></p><?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="header-tools">
                    <!-- Sélecteur de langue FR / AR / EN -->
                    <nav class="lang-switcher" aria-label="Langue">
                        <?php foreach ($langOptions as $code => $info): ?>
                            <a href="<?= e(I18n::switchUrl($code)) ?>"
                               class="lang-pill <?= $lang === $code ? 'is-active' : '' ?>"
                               title="<?= e($info['title']) ?>">
                                <?php if ($code === 'fr'): ?>
                                    <svg class="lang-flag" viewBox="0 0 18 12" aria-hidden="true"><rect width="6" height="12" fill="#0055A4"/><rect x="6" width="6" height="12" fill="#FFFFFF"/><rect x="12" width="6" height="12" fill="#EF4135"/></svg>
                                <?php elseif ($code === 'ar'): ?>
                                    <svg class="lang-flag" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="12" fill="#E70013"/><circle cx="9" cy="6" r="3.4" fill="#FFFFFF"/><circle cx="9.6" cy="6" r="2.5" fill="#E70013"/><circle cx="10.2" cy="6" r="1.1" fill="#FFFFFF"/></svg>
                                <?php else: ?>
                                    <svg class="lang-flag" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="12" fill="#012169"/><path d="M0 0L18 12M18 0L0 12" stroke="#FFFFFF" stroke-width="2"/><path d="M0 0L18 12M18 0L0 12" stroke="#C8102E" stroke-width="1"/><path d="M9 0V12M0 6H18" stroke="#FFFFFF" stroke-width="3.2"/><path d="M9 0V12M0 6H18" stroke="#C8102E" stroke-width="1.8"/></svg>
                                <?php endif; ?>
                                <span><?= e($info['code']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </nav>

                    <?php if ($zone === 'front' && $me): ?>
                    <div class="notif-wrap" id="notif-wrap">
                        <button type="button"
                                class="notif-btn"
                                id="notif-toggle"
                                aria-expanded="false"
                                aria-controls="notif-dropdown"
                                title="<?= e(t('notif_title')) ?>">
                            <i class="fas fa-bell" aria-hidden="true"></i>
                            <span class="notif-label"><?= e(t('notifications')) ?></span>
                            <?php if ($unreadNotifs > 0): ?>
                                <span class="notif-count" id="notif-count"><?= (int)$unreadNotifs ?></span>
                            <?php endif; ?>
                        </button>

                        <div class="notif-dropdown" id="notif-dropdown" hidden>
                            <div class="notif-drop-head">
                                <strong><?= e(t('notif_title')) ?></strong>
                                <?php if ($unreadNotifs > 0): ?>
                                <form method="post" action="<?= e(url('front', 'notification', 'markRead')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="notif-mark-btn"><?= e(t('notif_mark_read')) ?></button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <div class="notif-list">
                                <?php if (!$recentNotifs): ?>
                                    <p class="notif-empty"><?= e(t('notif_empty')) ?></p>
                                <?php else: ?>
                                    <?php foreach ($recentNotifs as $n): ?>
                                    <div class="notif-item <?= empty($n['lu']) ? 'is-unread' : '' ?>">
                                        <div class="notif-item-top">
                                            <span class="status-pill st-<?= e($n['nouveau_statut']) ?>"><?= e(tStatut($n['nouveau_statut'])) ?></span>
                                            <time><?= e(date('d/m H:i', strtotime($n['date_creation']))) ?></time>
                                        </div>
                                        <p><?= e($n['message']) ?></p>
                                        <?php if ($n['email_statut'] === 'envoye' && !empty($n['email_dest'])): ?>
                                            <small class="notif-mail-ok"><i class="fas fa-envelope-circle-check"></i> <?= e(t('notif_mail_sent', ['email' => $n['email_dest']])) ?></small>
                                        <?php elseif (!empty($n['email_dest']) && $n['email_statut'] === 'non_configure'): ?>
                                            <small class="notif-mail-info"><i class="fas fa-envelope"></i> <?= e(t('notif_mail_pending', ['email' => $n['email_dest']])) ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

<?php if ($f = flash()): ?>
        <div class="alert alert-<?= e($f['t']) ?>"><?= e($f['m']) ?></div>
<?php endif; ?>
