<?php
/**
 * Layout commun MEDLINK : Header 2 niveaux conforme à la charte graphique
 * (bandeau supérieur #173B3F avec logo transparent + barre de navigation blanche #FFFFFF).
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

$unreadNotifs = 0;
$recentNotifs = [];
if ($zone === 'front' && class_exists('Notification')) {
    try {
        $uid   = AuthContext::userId();
        $tok   = AuthContext::actorToken();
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
    <!-- Header 2 niveaux officiel MEDLINK -->
    <header class="ml-header" role="banner">
        <!-- Niveau 1 : Bandeau supérieur Forest (#173B3F) -->
        <div class="ml-header-top">
            <div class="ml-header-top-inner">
                <a class="ml-logo-link" href="<?= e($zone === 'back' ? url('back', 'don') : url('front', 'accueil')) ?>" aria-label="MEDLink">
                    <img src="<?= e(ASSET_URL) ?>img/medlink-logo-light.png" alt="MEDLink" class="ml-logo-img">
                </a>

                <div class="ml-header-utils">
                    <div class="ml-info-item">
                        <span class="ml-info-ico"><i class="far fa-clock" aria-hidden="true"></i></span>
                        <div class="ml-info-txt">
                            <strong>Assistance 24/7</strong>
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

                    <nav class="ml-lang-pills" aria-label="Langue">
                        <?php foreach ($langOptions as $code => $info): ?>
                            <a href="<?= e(I18n::switchUrl($code)) ?>"
                               class="ml-lang-pill <?= $lang === $code ? 'is-active' : '' ?>"
                               title="<?= e($info['title']) ?>"><?= e($info['code']) ?></a>
                        <?php endforeach; ?>
                    </nav>

                    <?php if ($zone === 'front'): ?>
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
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Niveau 2 : Barre de navigation blanche (#FFFFFF) -->
        <div class="ml-header-nav">
            <div class="ml-header-nav-inner">
                <?php if ($zone !== 'back'): ?>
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

                <a href="<?= e(url('back', 'don')) ?>" class="ml-zone-btn">
                    <i class="fas fa-user-shield" aria-hidden="true"></i>
                    <span>Back Office</span>
                </a>
                <?php else: ?>
                <nav class="ml-nav-bar" aria-label="Administration">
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

                <a href="<?= e(url('front', 'accueil')) ?>" class="ml-zone-btn">
                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    <span>Front Office</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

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
