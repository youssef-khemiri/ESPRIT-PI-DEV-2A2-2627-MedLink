<?php
/**
 * Layout commun MEDLINK — Module Dons
 * - Front Office : Header unifié MEDLINK (bandeau #173B3F + barre de navigation User Module
 *   sans bouton Back Office) + sous-navbar blanche des pages Dons.
 * - Back Office  : Navbar blanche flottante (sans sidebar) avec onglets, FR/AR/EN,
 *   bouton « Front Office » et bouton « Back Office principal ».
 */
$zone    = $zone ?? 'front';
$hero    = $hero ?? [];
$pageNow = $_GET['page'] ?? ($zone === 'front' ? 'accueil' : 'don');
$lang    = I18n::lang();

$pageLabels = [
    'accueil'     => t('nav_accueil'),
    'don'         => t('nav_dons'),
    'categorie'   => t('nav_categories'),
    'demande'     => t('nav_demandes'),
    'reservation' => t('nav_reservations'),
    'rdv'         => t('nav_appointments'),
    'messagerie'  => t('nav_messages'),
    'moderation'  => t('nav_moderation'),
];
$pageLabel = $pageLabels[$pageNow] ?? t('nav_dons');
$kickerTxt = $zone === 'back' ? $pageLabel : ($hero['sub'] ?? t('kicker_solidarity'));

// Détection de l'intégration avec le module User parent (MEDLINK)
$parentRoot    = dirname(ROOT_PATH);
$hasUserModule = is_file($parentRoot . '/controllers/UserController.php')
              && is_file($parentRoot . '/views/FrontOffice/index.php');

// Récupération légère du profil utilisateur connecté (pour la barre User MEDLINK)
$mlUser = null;
$mlCsrf = '';
if ($hasUserModule && $zone === 'front') {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    $mlCsrf = (string)$_SESSION['csrf'];

    $sessionUid = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));
    if ($sessionUid > 0) {
        if (!empty($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['first_name'])) {
            $mlUser = $_SESSION['user'];
        } else {
            try {
                $uPdo = new PDO(
                    'mysql:host=127.0.0.1;dbname=gestion_utilisateurs;charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
                $uStmt = $uPdo->prepare('SELECT id, first_name, last_name, email, type, photo FROM users WHERE id = ? LIMIT 1');
                $uStmt->execute([$sessionUid]);
                $foundUser = $uStmt->fetch();
                if ($foundUser) {
                    $mlUser = $foundUser;
                }
            } catch (Throwable $e) {
                $mlUser = null;
            }
        }
    }
}

$mlUserName    = '';
$mlUserInitial = 'U';
$mlUserPhoto   = null;
if ($mlUser) {
    $fn = (string)($mlUser['first_name'] ?? $mlUser['prenom'] ?? '');
    $ln = (string)($mlUser['last_name'] ?? $mlUser['nom'] ?? '');
    $mlUserName = trim($fn . ' ' . $ln) ?: ($mlUser['email'] ?? 'Utilisateur');
    $mlUserInitial = mb_strtoupper(mb_substr($fn !== '' ? $fn : $mlUserName, 0, 1));
    if (!empty($mlUser['photo'])) {
        $mlUserPhoto = SITE_URL . '/views/assets/uploads/' . rawurlencode((string)$mlUser['photo']);
    }
}

$userModules = [
    ['title' => $lang === 'ar' ? 'التغذية' : ($lang === 'en' ? 'Nutrition' : 'Nutrition'), 'href' => SITE_URL . '/views/FrontOffice/nutrition.php', 'soon' => true],
    ['title' => $lang === 'ar' ? 'المتجر' : ($lang === 'en' ? 'Marketplace' : 'Marketplace'), 'href' => SITE_URL . '/views/FrontOffice/marketplace.php', 'soon' => true],
    ['title' => t('nav_dons'), 'href' => url('front', 'accueil'), 'soon' => false],
    ['title' => $lang === 'ar' ? 'الصحة النفسية' : ($lang === 'en' ? 'Mental Health' : 'Santé mentale'), 'href' => SITE_URL . '/views/FrontOffice/sante-mentale.php', 'soon' => true],
    ['title' => $lang === 'ar' ? 'طلب مساعدة' : ($lang === 'en' ? 'Assistance Request' : "Demande d'assistance"), 'href' => SITE_URL . '/views/FrontOffice/assistance.php', 'soon' => false],
    ['title' => $lang === 'ar' ? 'المواعيد' : ($lang === 'en' ? 'Appointments' : 'Rendez-vous'), 'href' => SITE_URL . '/views/FrontOffice/rendez-vous.php', 'soon' => true],
];

$unreadNotifs = 0;
$recentNotifs = [];
if ($zone === 'front' && class_exists('Notification')) {
    try {
        $uid = AuthContext::userId();
        $tok = AuthContext::actorToken();
        $unreadNotifs = Notification::unreadCount($uid, $tok);
        $recentNotifs = Notification::recent(12, $uid, $tok);
    } catch (PDOException $e) {
        $unreadNotifs = 0;
        $recentNotifs = [];
    }
}

$pendingMod = 0;
$adminUnreadMsgs = 0;
if ($zone === 'back') {
    try {
        $pendingMod = class_exists('ModerationAnalyzer') ? ModerationAnalyzer::pendingCount() : 0;
        $adminUnreadMsgs = class_exists('Messagerie') ? Messagerie::adminUnreadCount() : 0;
    } catch (Throwable $e) {
        $pendingMod = 0;
        $adminUnreadMsgs = 0;
    }
}

$frontNavItems = [
    ['page' => 'accueil',     'url' => url('front', 'accueil'),     'icon' => 'fa-house',                'label' => t('nav_accueil')],
    ['page' => 'don',         'url' => url('front', 'don'),         'icon' => 'fa-hand-holding-heart',   'label' => t('nav_dons')],
    ['page' => 'categorie',   'url' => url('front', 'categorie'),   'icon' => 'fa-layer-group',          'label' => t('nav_categories')],
    ['page' => 'demande',     'url' => url('front', 'demande'),     'icon' => 'fa-hand-holding-medical', 'label' => t('nav_demandes')],
    ['page' => 'reservation', 'url' => url('front', 'reservation'), 'icon' => 'fa-clock',                'label' => t('nav_reservations')],
    ['page' => 'rdv',         'url' => url('front', 'rdv'),         'icon' => 'fa-calendar-check',       'label' => t('nav_appointments')],
    ['page' => 'messagerie',  'url' => url('front', 'messagerie'),  'icon' => 'fa-bell',                 'label' => t('nav_messages')],
];

$langOptions = [
    'fr' => ['code' => 'FR', 'title' => 'Français'],
    'ar' => ['code' => 'AR', 'title' => 'العربية'],
    'en' => ['code' => 'EN', 'title' => 'English'],
];

$lblHome    = $lang === 'ar' ? 'الرئيسية' : ($lang === 'en' ? 'Home' : 'Accueil');
$lblPages   = $lang === 'ar' ? 'الصفحات' : ($lang === 'en' ? 'Pages' : 'Pages');
$lblProfile = $lang === 'ar' ? 'ملفي الشخصي' : ($lang === 'en' ? 'My profile' : 'Mon profil');
$lblLogout  = $lang === 'ar' ? 'تسجيل الخروج' : ($lang === 'en' ? 'Log out' : 'Déconnexion');
$lblLogin   = $lang === 'ar' ? 'تسجيل الدخول' : ($lang === 'en' ? 'Sign in' : 'Connexion');
$lblSoon    = $lang === 'ar' ? 'قريباً' : ($lang === 'en' ? 'Soon' : 'À venir');
$lblMainBo  = $lang === 'ar' ? 'الإدارة الرئيسية' : ($lang === 'en' ? 'Main Back Office' : 'Back Office principal');
$lblFo      = $lang === 'ar' ? 'الواجهة الأمامية' : ($lang === 'en' ? 'Front Office' : 'Front Office');

$themeVer = @filemtime(ROOT_PATH . '/Views/assets/css/theme.css') ?: 1;
$cssVer   = @filemtime(ROOT_PATH . '/Views/assets/css/style.css') ?: 1;
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= I18n::isRtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($zone === 'back' ? t('page_title_back') : t('page_title_front')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>css/theme.css?v=<?= (int)$themeVer ?>">
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>css/style.css?v=<?= (int)$cssVer ?>">
</head>
<body class="zone-<?= e($zone) ?> lang-<?= e($lang) ?>">

<div class="app<?= $zone === 'back' ? ' is-back' : ' is-front' ?>">

<?php if ($zone === 'back'): ?>
    <!-- BACK OFFICE DONS : Navbar blanche flottante (sans sidebar) -->
    <header class="ml-bo-header-wrap" role="banner">
        <div class="ml-bo-navbar">
            <div class="ml-bo-nav-row">
                <a class="ml-bo-logo-link" href="<?= e(url('back', 'don')) ?>" aria-label="MEDLink">
                    <img src="<?= e(ASSET_URL) ?>img/medlink-logo.png" alt="MEDLink" class="ml-bo-logo-img">
                </a>

                <nav class="ml-nav-bar ml-bo-nav-bar" aria-label="Administration">
                    <div class="ml-nav-track">
                        <a href="<?= e(url('back', 'don')) ?>" class="ml-nav-tab <?= $pageNow === 'don' ? 'is-active' : '' ?>">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                            <span>Dashboard &amp; Dons</span>
                        </a>
                        <a href="<?= e(url('back', 'moderation')) ?>" class="ml-nav-tab <?= $pageNow === 'moderation' ? 'is-active' : '' ?>">
                            <i class="fas fa-shield-halved" aria-hidden="true"></i>
                            <span><?= e(t('nav_moderation')) ?></span>
                            <?php if ($pendingMod > 0): ?><span class="ml-nav-count"><?= (int)$pendingMod ?></span><?php endif; ?>
                        </a>
                        <a href="<?= e(url('back', 'demande')) ?>" class="ml-nav-tab <?= $pageNow === 'demande' ? 'is-active' : '' ?>">
                            <i class="fas fa-hand-holding-medical" aria-hidden="true"></i>
                            <span><?= e(t('nav_demandes')) ?></span>
                        </a>
                        <a href="<?= e(url('back', 'rdv')) ?>" class="ml-nav-tab <?= $pageNow === 'rdv' ? 'is-active' : '' ?>">
                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                            <span><?= e(t('nav_appointments')) ?></span>
                        </a>
                        <a href="<?= e(url('back', 'categorie')) ?>" class="ml-nav-tab <?= $pageNow === 'categorie' ? 'is-active' : '' ?>">
                            <i class="fas fa-tags" aria-hidden="true"></i>
                            <span><?= e(t('nav_categories')) ?></span>
                        </a>
                        <a href="<?= e(url('back', 'messagerie')) ?>" class="ml-nav-tab <?= $pageNow === 'messagerie' ? 'is-active' : '' ?>">
                            <i class="fas fa-inbox" aria-hidden="true"></i>
                            <span><?= e(t('nav_messages')) ?></span>
                            <?php if ($adminUnreadMsgs > 0): ?><span class="ml-nav-count"><?= (int)$adminUnreadMsgs ?></span><?php endif; ?>
                        </a>
                    </div>
                </nav>
            </div>

            <div class="ml-bo-tools-row">
                <nav class="ml-bo-lang-pills" aria-label="Langue">
                    <?php foreach ($langOptions as $code => $info): ?>
                        <a href="<?= e(I18n::switchUrl($code)) ?>"
                           class="ml-bo-lang-pill <?= $lang === $code ? 'is-active' : '' ?>"
                           title="<?= e($info['title']) ?>"><?= e($info['code']) ?></a>
                    <?php endforeach; ?>
                </nav>

                <div class="ml-bo-actions">
                    <a href="<?= e(url('front', 'accueil')) ?>" class="ml-bo-action-btn">
                        <i class="fas fa-globe" aria-hidden="true"></i>
                        <span><?= e($lblFo) ?></span>
                    </a>
                    <?php if ($hasUserModule): ?>
                    <a href="<?= e(SITE_URL . '/views/BackOffice/index.php') ?>" class="ml-bo-action-btn">
                        <i class="fas fa-home" aria-hidden="true"></i>
                        <span><?= e($lblMainBo) ?></span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
<?php else: ?>
    <!-- FRONT OFFICE DONS : Header unifié MEDLINK (sans bouton Back Office) + sous-navbar blanche -->
    <header class="ml-header" role="banner">
        <!-- Bandeau supérieur Forest (#173B3F) -->
        <div class="ml-header-top">
            <div class="ml-header-top-inner">
                <a class="ml-logo-link" href="<?= e($hasUserModule ? SITE_URL . '/views/FrontOffice/index.php' : url('front', 'accueil')) ?>" aria-label="MEDLink">
                    <img src="<?= e(ASSET_URL) ?>img/medlink-logo-light.png" alt="MEDLink" class="ml-logo-img">
                </a>

                <div class="ml-header-utils">
                    <div class="ml-info-item">
                        <span class="ml-info-ico"><i class="far fa-clock" aria-hidden="true"></i></span>
                        <div class="ml-info-txt">
                            <strong>24/7 Assistance</strong>
                            <span>SAMU 190 - Urgences</span>
                        </div>
                    </div>

                    <div class="ml-info-item">
                        <span class="ml-info-ico"><i class="far fa-envelope" aria-hidden="true"></i></span>
                        <div class="ml-info-txt">
                            <strong>contact@medlink.tn</strong>
                            <span>Plateforme médicale</span>
                        </div>
                    </div>

                    <div class="ml-info-item ml-info-hide-sm">
                        <span class="ml-info-ico"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                        <div class="ml-info-txt">
                            <strong>Tunis, Tunisie</strong>
                            <span>Soins &amp; Bien-être</span>
                        </div>
                    </div>

                    <nav class="ml-lang-pills" aria-label="Langue">
                        <?php foreach ($langOptions as $code => $info): ?>
                            <a href="<?= e(I18n::switchUrl($code)) ?>"
                               class="ml-lang-pill <?= $lang === $code ? 'is-active' : '' ?>"
                               title="<?= e($info['title']) ?>"><?= e($info['code']) ?></a>
                        <?php endforeach; ?>
                    </nav>

                    <div class="notif-wrap" id="notif-wrap">
                        <button type="button"
                                class="ml-bell-btn"
                                id="notif-toggle"
                                aria-expanded="false"
                                aria-controls="notif-dropdown"
                                title="<?= e(t('notif_title')) ?>">
                            <i class="fas fa-bell" aria-hidden="true"></i>
                            <?php if ($unreadNotifs > 0): ?>
                                <span class="ml-bell-count" id="notif-count"><?= (int)$unreadNotifs ?></span>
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
                                            <span class="status-pill st-<?= e($n['nouveau_statut']) ?>"><?= e(tStatut($n['nouveau_statut']) !== 'statut_' . $n['nouveau_statut'] ? tStatut($n['nouveau_statut']) : $n['nouveau_statut']) ?></span>
                                            <time><?= e(date('d/m H:i', strtotime($n['date_creation']))) ?></time>
                                        </div>
                                        <p><?= e($n['message']) ?></p>
                                        <?php if (!empty($n['lien_url'])): ?>
                                            <a class="notif-link-inline" href="<?= e($n['lien_url']) ?>"><i class="fas fa-arrow-right"></i> <?= e(t('btn_details')) ?></a>
                                        <?php endif; ?>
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
                </div>
            </div>

            <?php if ($hasUserModule): ?>
            <!-- Barre de navigation MEDLINK (Accueil, Pages, Mon profil, Utilisateur, Déconnexion — sans Back Office) -->
            <nav class="ml-user-nav-row" aria-label="Navigation principale MEDLINK">
                <div class="ml-user-nav-inner">
                    <div class="ml-u-links">
                        <a href="<?= e(SITE_URL . '/views/FrontOffice/index.php') ?>" class="ml-u-link"><?= e($lblHome) ?></a>

                        <div class="ml-u-dropdown-wrap" id="mlPagesDropdown">
                            <button type="button" class="ml-u-link is-active" id="mlPagesToggle" aria-expanded="false" aria-haspopup="true">
                                <span><?= e($lblPages) ?></span>
                                <i class="fas fa-chevron-down" style="font-size:11px;"></i>
                            </button>
                            <div class="ml-u-dropdown" role="menu">
                                <?php foreach ($userModules as $mod): ?>
                                <a href="<?= e($mod['href']) ?>" class="ml-u-dropdown-item" role="menuitem">
                                    <span class="ml-u-dropdown-item-left">
                                        <i class="fas fa-chevron-right"></i>
                                        <span><?= e($mod['title']) ?></span>
                                    </span>
                                    <?php if (!empty($mod['soon'])): ?>
                                        <span class="ml-u-badge-soon"><?= e($lblSoon) ?></span>
                                    <?php endif; ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <a href="<?= e(SITE_URL . '/views/FrontOffice/profile.php') ?>" class="ml-u-link"><?= e($lblProfile) ?></a>
                    </div>

                    <div class="ml-u-right">
                        <?php if ($mlUser): ?>
                        <a href="<?= e(SITE_URL . '/views/FrontOffice/profile.php') ?>" class="ml-u-pill">
                            <?php if ($mlUserPhoto): ?>
                                <img class="ml-u-avatar" src="<?= e($mlUserPhoto) ?>" alt="">
                            <?php else: ?>
                                <span class="ml-u-avatar"><?= e($mlUserInitial) ?></span>
                            <?php endif; ?>
                            <span><?= e($mlUserName) ?></span>
                        </a>
                        <form method="post" action="<?= e(SITE_URL . '/controllers/UserController.php?action=logout') ?>" style="margin:0;">
                            <input type="hidden" name="csrf" value="<?= e($mlCsrf) ?>">
                            <button type="submit" class="ml-u-logout">
                                <i class="fas fa-sign-out-alt"></i>
                                <span><?= e($lblLogout) ?></span>
                            </button>
                        </form>
                        <?php else: ?>
                        <a href="<?= e(SITE_URL . '/views/FrontOffice/login.php') ?>" class="ml-u-logout">
                            <i class="fas fa-sign-in-alt"></i>
                            <span><?= e($lblLogin) ?></span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </nav>
            <?php endif; ?>
        </div>

        <!-- Niveau 2 : Sous-navbar blanche du module Dons (#FFFFFF) -->
        <div class="ml-header-nav">
            <div class="ml-header-nav-inner">
                <nav class="ml-nav-bar" aria-label="<?= e(t('menu_main')) ?>">
                    <div class="ml-nav-track">
                        <?php foreach ($frontNavItems as $item):
                            $isActive = ($pageNow === $item['page']);
                        ?>
                            <a href="<?= e($item['url']) ?>"
                               class="ml-nav-tab <?= $isActive ? 'is-active' : '' ?>"
                               data-nav-page="<?= e($item['page']) ?>">
                                <i class="fas <?= e($item['icon']) ?>" aria-hidden="true"></i>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </nav>
            </div>
        </div>
    </header>
<?php endif; ?>

    <main class="main<?= $zone === 'back' ? ' main-back' : ' main-front' ?><?= !empty($hero['compact']) ? ' main-accueil' : '' ?>">
        <?php if (empty($hero['compact'])): ?>
        <header class="page-head">
            <div class="page-head-row">
                <div>
                    <span class="kicker"><?= e($kickerTxt) ?></span>
                    <h1><?= e($hero['title'] ?? t('hero_don_title')) ?></h1>
                    <?php if (!empty($hero['desc'])): ?><p><?= e($hero['desc']) ?></p><?php endif; ?>
                </div>
                <?php if ($zone === 'front'): ?>
                <div class="page-head-quick">
                    <a href="<?= e(url('front', 'messagerie')) ?>#contact-admin" class="btn btn-outline-teal btn-sm">
                        <i class="fas fa-headset"></i> <?= e(t('btn_contact_admin')) ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </header>
        <?php endif; ?>

<?php if ($f = flash()): ?>
        <div class="alert alert-<?= e($f['t']) ?>"><?= e($f['m']) ?></div>
<?php endif; ?>
