<?php
$activeSide = $activeSide ?? 'dashboard';
$activeNav  = $activeNav ?? 'front';
$isBack     = ($space ?? 'front') === 'back';
$hasLogoImg = file_exists(__DIR__ . '/../assets/img/logo.png');
// Projet Utilisateurs assemblé dans le dossier parent (voir config.php) : liens, compte connecté
$hasUserModule = USERS_APP;
$sbUser        = current_user();
$sbIsAdmin     = !USERS_APP || is_admin();
$sbPhoto       = user_photo_url($sbUser);
$homeUrl       = $hasUserModule
    ? users_home_url()
    : 'index.php?space=front&controller=consultation&action=index#intro-hero';
?>
<?php if (!$isBack): ?>
<aside class="left-sidebar" id="mainSidebar">
    <div class="sidebar-brand-box">
        <a href="index.php?space=front&controller=consultation&action=index" class="brand-link">
            <?php if ($hasLogoImg): ?>
                <img src="Views/assets/img/logo.png" alt="Logo MEDLINK" class="sidebar-logo-img">
            <?php else: ?>
                <i class="fa-solid fa-heart sidebar-logo-heart"></i>
                <span class="brand-text">MED<span>LINK</span></span>
            <?php endif; ?>
        </a>
    </div>

    <div class="sidebar-section-label">MENU PRINCIPAL</div>

    <ul class="sidebar-menu">
        <li>
            <a href="<?= htmlspecialchars($homeUrl) ?>">
                <span><i class="fa-solid fa-house"></i> Page d'accueil</span>
                <?php if (!$hasUserModule): ?><small class="coming-tag">À venir</small><?php endif; ?>
            </a>
        </li>
        <?php if ($hasUserModule && $sbUser): ?>
        <li>
            <a href="<?= htmlspecialchars(users_profile_url()) ?>">
                <span><i class="fa-solid fa-user"></i> Mon Profil</span>
            </a>
        </li>
        <?php endif; ?>
        <li>
            <a href="index.php?space=front&controller=consultation&action=index&role_type=Nutritionniste#roles-espace">
                <span><i class="fa-solid fa-apple-whole"></i> Nutrition</span>
                <small class="coming-tag">À venir</small>
            </a>
        </li>
        <li>
            <a href="#" onclick="return false;">
                <span><i class="fa-solid fa-bag-shopping"></i> Marketplace</span>
                <small class="coming-tag">À venir</small>
            </a>
        </li>
        <li>
            <a href="#" onclick="return false;">
                <span><i class="fa-solid fa-hand-holding-heart"></i> Dons</span>
                <small class="coming-tag">À venir</small>
            </a>
        </li>
        <li>
            <a href="index.php?space=front&controller=consultation&action=index&role_type=Psychologue#roles-espace">
                <span><i class="fa-solid fa-brain"></i> Santé mentale</span>
                <small class="coming-tag">À venir</small>
            </a>
        </li>
        <li>
            <a href="#" onclick="return false;">
                <span><i class="fa-solid fa-life-ring"></i> Demande d'assistance</span>
                <small class="coming-tag">À venir</small>
            </a>
        </li>

        <li class="menu-group-active">
            <a href="index.php?space=front&controller=consultation&action=index" class="active-parent">
                <span><i class="fa-solid fa-calendar-check"></i> Rendez-vous</span>
            </a>
            <ul class="sidebar-submenu">
                <li>
                    <a href="index.php?space=front&controller=consultation&action=index#praticiens-espace"
                       class="<?= $activeNav === 'front' ? 'sub-active' : '' ?>">
                        Médecins &amp; Rôles
                    </a>
                </li>
                <li>
                    <a href="index.php?space=front&controller=consultation&action=index#carte-cabinets">
                        Carte des Cabinets
                    </a>
                </li>
                <li>
                    <a href="index.php?space=front&controller=consultation&action=index#calendrier-rdv">
                        Calendrier RDV
                    </a>
                </li>
                <li>
                    <a href="index.php?space=front&controller=consultation&action=form"
                       class="<?= $activeNav === 'booking' ? 'sub-active' : '' ?>">
                        Prendre un rendez-vous
                    </a>
                </li>
                <li>
                    <a href="index.php?space=front&controller=consultation&action=index#mes-rendez-vous">
                        Mes consultations
                    </a>
                </li>
                <li>
                    <a href="javascript:void(0)" class="js-open-ai-chat">
                        Chatbot IA &amp; Réclamation
                    </a>
                </li>
            </ul>
        </li>
    </ul>

    <div class="sidebar-bottom">
        <div class="sidebar-socials">
            <a href="#" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
            <a href="#" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
            <a href="#" title="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
            <a href="#" title="Google"><i class="fa-brands fa-google"></i></a>
        </div>
        <?php if ($sbIsAdmin): ?>
        <div class="sidebar-admin-link-wrap">
            <a href="index.php?space=back&controller=medecin&action=dashboard" class="sidebar-text-link">
                Accès administration
            </a>
        </div>
        <?php endif; ?>
        <?php if ($hasUserModule && $sbUser): ?>
        <div class="sidebar-account">
            <div class="sidebar-account-info">
                <?php if ($sbPhoto): ?>
                    <img class="sidebar-account-avatar" src="<?= htmlspecialchars($sbPhoto) ?>" alt="">
                <?php else: ?>
                    <span class="sidebar-account-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr((string) $sbUser['first_name'], 0, 1))) ?></span>
                <?php endif; ?>
                <div>
                    <span class="sidebar-account-name"><?= htmlspecialchars($sbUser['first_name'] . ' ' . $sbUser['last_name']) ?></span>
                    <span class="sidebar-account-role"><?= $sbUser['type'] === 'admin' ? 'Administrateur' : 'Connecté' ?></span>
                </div>
            </div>
            <form method="POST" action="<?= htmlspecialchars(logout_url()) ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="sidebar-account-logout">
                    <i class="fa-solid fa-right-from-bracket"></i> Déconnexion
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</aside>
<?php else: ?>
<aside class="bo-sidebar">
    <ul class="bo-nav-list">
        <li>
            <a href="index.php?space=back&controller=medecin&action=dashboard"
               class="<?= $activeSide === 'dashboard' ? 'active' : '' ?>">
                <span><i class="fa-solid fa-gauge-high nav-ico"></i> Dashboard</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <li>
            <a href="index.php?space=back&controller=medecin&action=index"
               class="<?= $activeSide === 'medecins' ? 'active' : '' ?>">
                <span><i class="fa-solid fa-user-doctor nav-ico"></i> Médecins</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <li>
            <a href="index.php?space=back&controller=role_medical&action=index"
               class="<?= $activeSide === 'roles' ? 'active' : '' ?>">
                <span><i class="fa-solid fa-user-nurse nav-ico"></i> Rôles Médicaux</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <li>
            <a href="index.php?space=back&controller=consultation&action=index"
               class="<?= $activeSide === 'consultations' ? 'active' : '' ?>">
                <span><i class="fa-solid fa-calendar-days nav-ico"></i> Consultations</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <li>
            <a href="index.php?space=back&controller=medecin&action=dashboard#config-clara">
                <span><i class="fa-solid fa-headset nav-ico"></i> Config Clara &amp; IA</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <li>
            <a href="index.php?space=back&controller=medecin&action=dashboard#reclamations">
                <span><i class="fa-solid fa-comment-medical nav-ico"></i> Réclamations</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <?php if ($hasUserModule): ?>
        <li>
            <a href="<?= htmlspecialchars(users_back_url()) ?>">
                <span><i class="fa-solid fa-users-gear nav-ico"></i> Utilisateurs</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
        <?php endif; ?>
        <li>
            <a href="index.php?space=front&controller=consultation&action=index">
                <span><i class="fa-solid fa-globe nav-ico"></i> Voir le site</span>
                <i class="fa-solid fa-chevron-right chev"></i>
            </a>
        </li>
    </ul>
</aside>
<?php endif; ?>
