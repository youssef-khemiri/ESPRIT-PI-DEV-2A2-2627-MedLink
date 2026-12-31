<?php
/**
 * En-tête, sous-navigation et pied de page UNIQUES de tous les Front Office MEDLINK.
 * Autonome (session + PDO) : inclus aussi bien par la gestion des utilisateurs que par les modules.
 * Les styles sont dans views/assets/site-chrome.css.
 */

function mlc_e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Adresse web de la racine du projet, ex. /medlink-test/MedLink */
function mlc_base()
{
    $root = str_replace('\\', '/', dirname(__DIR__, 2));
    $doc = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    return $doc !== '' && stripos($root, $doc) === 0 ? substr($root, strlen($doc)) : '';
}

function mlc_asset($path)
{
    return mlc_base() . '/' . $path . '?v=' . (int) @filemtime(dirname(__DIR__, 2) . '/' . $path);
}

function mlc_user()
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=gestion_utilisateurs;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $q = $pdo->prepare('SELECT first_name, last_name, type, photo FROM users WHERE id = ?');
            $q->execute([$id]);
            $user = $q->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            error_log('MEDLINK en-tête : ' . $e->getMessage());
        }
    }
    return $user;
}

function mlc_modules()
{
    $v = mlc_base() . '/views/FrontOffice/';
    return [
        'Nutrition'            => $v . 'nutrition.php',
        'Marketplace'          => $v . 'marketplace.php',
        'Dons'                 => $v . 'dons.php',
        'Santé mentale'        => $v . 'sante-mentale.php',
        "Demande d'assistance" => $v . 'assistance.php',
        'Rendez-vous'          => $v . 'rendez-vous.php',
    ];
}

/**
 * Options : active (accueil|pages|profil), bell_href, bell_count, bell_id, badge_id,
 * bell_html (remplace le bouton de notification), back_office (bool).
 */
function mlc_header(array $o = [])
{
    $active = $o['active'] ?? 'pages';
    $base = mlc_base();
    $views = $base . '/views/FrontOffice/';
    $user = mlc_user();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    $lang = $_SESSION['lang'] ?? 'fr';
    $count = (int) ($o['bell_count'] ?? 0);
    // Connecté : la cloche mène partout à la page Notifications, qui regroupe tous les modules.
    if ((int) ($_SESSION['user_id'] ?? 0) > 0) {
        require_once __DIR__ . '/notifications.php';
        unset($o['bell_html'], $o['bell_id'], $o['badge_id']);
        $o['bell_href'] = $views . 'notifications.php';
        try {
            $count = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'notifications.php' ? 0 : mlc_notif_unread((int) $_SESSION['user_id'], $base);
        } catch (Throwable $e) {
            error_log('MEDLINK notifications : ' . $e->getMessage());
            $count = 0;
        }
    }
    ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= mlc_e(mlc_asset('views/assets/site-chrome.css')) ?>">
<div id="mlc-header">
  <div class="mlc-container">
    <div class="mlc-topbar">
      <a href="<?= mlc_e($views . 'index.php') ?>" class="mlc-logo" aria-label="MEDLINK">
        <img src="<?= mlc_e(mlc_asset('views/assets/medlink-logo.png')) ?>" alt="MEDLINK">
      </a>
      <div class="mlc-topright">
        <?php foreach ([['far fa-clock', '24/7 Assistance', 'SAMU 190 - Urgences'], ['far fa-envelope', 'contact@medlink.tn', 'Plateforme médicale'], ['fas fa-map-marker-alt', 'Tunis, Tunisie', 'Soins & Bien-être']] as [$icon, $title, $text]): ?>
        <div class="mlc-contact">
          <span class="mlc-contact-icon"><i class="<?= $icon ?>" aria-hidden="true"></i></span>
          <div><strong><?= mlc_e($title) ?></strong><span><?= mlc_e($text) ?></span></div>
        </div>
        <?php endforeach; ?>
        <div class="mlc-controls">
          <div class="mlc-lang notranslate" translate="no" role="group" aria-label="Choix de la langue">
            <?php foreach (['fr', 'ar', 'en'] as $code): ?>
            <button type="button" class="mlc-lang-btn<?= $lang === $code ? ' mlc-on' : '' ?>" data-lang="<?= $code ?>"><?= strtoupper($code) ?></button>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($o['bell_html'])): ?>
            <?= $o['bell_html'] ?>
          <?php else: ?>
          <a class="mlc-bell" <?= !empty($o['bell_href']) ? 'href="' . mlc_e($o['bell_href']) . '"' : '' ?> <?= !empty($o['bell_id']) ? 'id="' . mlc_e($o['bell_id']) . '"' : '' ?> aria-label="Notifications" title="Notifications">
            <i class="fas fa-bell" aria-hidden="true"></i>
            <span class="mlc-badge" <?= !empty($o['badge_id']) ? 'id="' . mlc_e($o['badge_id']) . '"' . ($count > 0 ? '' : ' hidden') : '' ?>><?= $count ?></span>
          </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="mlc-navbar" role="navigation" aria-label="Navigation principale">
      <button type="button" class="mlc-toggle" aria-label="Menu" aria-expanded="false"><i class="fas fa-bars"></i></button>
      <div class="mlc-collapse">
        <div class="mlc-links">
          <a href="<?= mlc_e($views . 'index.php') ?>" class="mlc-link<?= $active === 'accueil' ? ' mlc-on' : '' ?>">Accueil</a>
          <div class="mlc-drop">
            <button type="button" class="mlc-link<?= $active === 'pages' ? ' mlc-on' : '' ?>" aria-expanded="false" aria-haspopup="true"><span>Pages</span> <i class="fas fa-chevron-down"></i></button>
            <div class="mlc-menu" role="menu">
              <?php foreach (mlc_modules() as $title => $href): ?>
              <a href="<?= mlc_e($href) ?>" role="menuitem"><i class="fas fa-chevron-right"></i><span><?= mlc_e($title) ?></span></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (!empty($o['back_office']) && ($user['type'] ?? '') === 'admin'): ?>
          <a href="<?= mlc_e($base . '/views/BackOffice/index.php') ?>" class="mlc-link">Back Office</a>
          <?php endif; ?>
        </div>
        <div class="mlc-user">
          <?php if ($user): ?>
          <a href="<?= mlc_e($views . 'profile.php') ?>" class="mlc-pill">
            <?php if (!empty($user['photo'])): ?>
            <img class="mlc-avatar" src="<?= mlc_e($base . '/views/assets/uploads/' . rawurlencode($user['photo'])) ?>" alt="">
            <?php else: ?>
            <span class="mlc-avatar"><?= mlc_e(mb_strtoupper(mb_substr($user['first_name'], 0, 1))) ?></span>
            <?php endif; ?>
            <span><?= mlc_e($user['first_name'] . ' ' . $user['last_name']) ?></span>
          </a>
          <form method="post" action="<?= mlc_e($base . '/controllers/UserController.php?action=logout') ?>">
            <input type="hidden" name="csrf" value="<?= mlc_e($_SESSION['csrf']) ?>">
            <button type="submit" class="mlc-btn"><i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span></button>
          </form>
          <?php else: ?>
          <a class="mlc-btn" href="<?= mlc_e($views . 'login.php') ?>"><i class="fas fa-sign-in-alt"></i> <span>Se connecter</span></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var root = document.getElementById('mlc-header');
  var toggle = root.querySelector('.mlc-toggle'), collapse = root.querySelector('.mlc-collapse');
  var drop = root.querySelector('.mlc-drop'), dropBtn = drop.querySelector('button');
  toggle.addEventListener('click', function () { toggle.setAttribute('aria-expanded', collapse.classList.toggle('mlc-open')); });
  dropBtn.addEventListener('click', function (e) { e.stopPropagation(); dropBtn.setAttribute('aria-expanded', drop.classList.toggle('mlc-open')); });
  document.addEventListener('click', function (e) { if (!drop.contains(e.target)) { drop.classList.remove('mlc-open'); dropBtn.setAttribute('aria-expanded', 'false'); } });

  // La langue choisie ici vaut pour toutes les pages.
  var current = <?= json_encode($lang) ?>;
  try { ['medlink.lang', 'ml_lang', 'medlink_lang'].forEach(function (k) { localStorage.setItem(k, current); }); } catch (e) {}
  root.querySelectorAll('.mlc-lang-btn').forEach(function (b) {
    b.addEventListener('click', function () {
      var lang = b.getAttribute('data-lang');
      try { ['medlink.lang', 'ml_lang', 'medlink_lang'].forEach(function (k) { localStorage.setItem(k, lang); }); } catch (e) {}
      document.cookie = 'googtrans=; path=/; max-age=0';
      fetch(<?= json_encode($views . 'index.php?lang=') ?> + lang, { credentials: 'same-origin' }).then(function () {
        var url = new URL(window.location.href);
        url.searchParams.delete('lang');
        window.location.replace(url.href);
      });
    });
  });
})();
</script>
<script src="<?= mlc_e(mlc_asset('views/assets/i18n.js')) ?>" defer></script>
<?php
}

/** Sous-navigation d’un module. Chaque élément : label, icon, url, active, badge, attrs. */
function mlc_subnav(array $items, $label = 'Navigation du module', $class = '')
{
    ?>
<div id="mlc-subnav" class="<?= mlc_e($class) ?>" role="navigation" aria-label="<?= mlc_e($label) ?>">
  <div class="mlc-container">
    <?php foreach ($items as $it): ?>
    <a href="<?= mlc_e($it['url']) ?>" class="<?= !empty($it['active']) ? 'active is-active' : '' ?>"<?php foreach ($it['attrs'] ?? [] as $k => $v): ?> <?= mlc_e($k) ?>="<?= mlc_e($v) ?>"<?php endforeach; ?>>
      <i class="<?= mlc_e($it['icon']) ?>" aria-hidden="true"></i><span><?= mlc_e($it['label']) ?></span>
      <?php if (!empty($it['badge'])): ?><span class="mlc-count"><?= (int) $it['badge'] ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<script src="<?= mlc_e(mlc_asset('views/assets/page-slider.js')) ?>" defer></script>
<?php
}

function mlc_footer()
{
    $views = mlc_base() . '/views/FrontOffice/';
    ?>
<div id="mlc-footer" role="contentinfo">
  <div class="mlc-container">
    <div class="mlc-grid">
      <div>
        <a href="<?= mlc_e($views . 'index.php') ?>" class="mlc-flogo" aria-label="MEDLINK"><img src="<?= mlc_e(mlc_asset('views/assets/medlink-logo.png')) ?>" alt="MEDLINK"></a>
        <p>Plateforme médicale intégrée dédiée à la simplification de votre accès aux soins, à la prévention, au bien-être et à la solidarité en santé.</p>
      </div>
      <div>
        <h4>Navigation</h4>
        <ul>
          <li><a href="<?= mlc_e($views . 'index.php') ?>"><i class="fas fa-chevron-right"></i> Accueil</a></li>
          <li><a href="<?= mlc_e($views . 'index.php#services') ?>"><i class="fas fa-chevron-right"></i> Vos services de santé</a></li>
          <li><a href="<?= mlc_e($views . 'index.php#apropos') ?>"><i class="fas fa-chevron-right"></i> À propos de MEDLINK</a></li>
        </ul>
      </div>
      <div>
        <h4>Nos Modules</h4>
        <ul>
          <?php foreach (mlc_modules() as $title => $href): ?>
          <li><a href="<?= mlc_e($href) ?>"><i class="fas fa-chevron-right"></i> <?= mlc_e($title) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h4>Contact &amp; Urgences</h4>
        <ul>
          <li><i class="fas fa-phone-alt"></i> SAMU 190 — Urgences 24/7</li>
          <li><i class="fas fa-envelope"></i> contact@medlink.tn</li>
          <li><i class="fas fa-map-marker-alt"></i> Tunis, Tunisie</li>
          <li><i class="fas fa-shield-alt"></i> Données patients protégées</li>
        </ul>
      </div>
    </div>
    <div class="mlc-bottom">
      <span>&copy; <?= date('Y') ?> MEDLINK — Plateforme médicale intégrée. Tous droits réservés.</span>
      <span>Développé avec soin pour votre santé</span>
    </div>
  </div>
</div>
<?php
}
