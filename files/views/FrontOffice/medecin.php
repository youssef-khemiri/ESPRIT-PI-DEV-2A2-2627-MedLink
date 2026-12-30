<?php
/** Profil d'un médecin de « Notre équipe » : views/FrontOffice/medecin.php?id=… */
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$controller->requireLogin();

$profils = require __DIR__ . '/_medecin_profils.php';
$id = (int) ($_GET['id'] ?? 0);
$m = null;
if (isset($profils[$id])) {
    $q = Config::getConnexion()->prepare('SELECT * FROM medecins WHERE id = ?');
    $q->execute([$id]);
    $m = $q->fetch(PDO::FETCH_ASSOC);
}
if (!$m) {
    header('Location: index.php#equipe');
    exit;
}
$p = $profils[$id];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Affiche le français et garde la ligne « fr|ar|en » pour i18n.js.
$lines = [];
$t = function (string $line) use (&$lines, $h) {
    $lines[$line] = $line;
    return $h(explode('|', $line)[0]);
};

$name    = 'Dr ' . $m['prenom'] . ' ' . $m['nom'];
// Photo détourée (praticiens/detoure/*.png) ; à défaut, la photo d'origine.
$cutout  = dirname((string) $m['photo']) . '/detoure/' . pathinfo((string) $m['photo'], PATHINFO_FILENAME) . '.png';
$photo   = '../../module_rendezvous/' . (is_file(__DIR__ . '/../../module_rendezvous/' . $cutout) ? $cutout : $m['photo']);
// Signature manuscrite du médecin, tracée à l'encre (views/assets/signatures/{id}.svg).
$signature = (string) @file_get_contents(__DIR__ . '/../assets/signatures/' . $id . '.svg');
$booking = '../../module_rendezvous/index.php?space=front&controller=consultation&action=form&medecin_id=' . $id;

// Horaires réels de la table medecins ; « Réserver » ouvre le formulaire à la prochaine date de ce jour.
$open = array_map('trim', explode(',', (string) $m['jours_dispo']));
$days = ['Lun' => ['Lundi|الاثنين|Monday', 'monday'], 'Mar' => ['Mardi|الثلاثاء|Tuesday', 'tuesday'],
    'Mer' => ['Mercredi|الأربعاء|Wednesday', 'wednesday'], 'Jeu' => ['Jeudi|الخميس|Thursday', 'thursday'],
    'Ven' => ['Vendredi|الجمعة|Friday', 'friday'], 'Sam' => ['Samedi|السبت|Saturday', 'saturday'], 'Dim' => ['Dimanche|الأحد|Sunday', 'sunday']];
$hours = substr($m['heure_debut'], 0, 5) . ' – ' . substr($m['heure_fin'], 0, 5);

$stats = [
    ['fa-user-doctor', $p['stats'][0] . '+', "Années d'expérience|سنوات خبرة|Years of experience"],
    ['fa-users', $p['stats'][1] . '+', "Patients suivis|مرضى تمت متابعتهم|Patients followed"],
    ['fa-award', $p['stats'][2], "Diplômes et formations|شهادات وتكوينات|Diplomas and training"],
    ['fa-language', $p['stats'][3], "Langues parlées|اللغات المستعملة|Languages spoken"],
];
$tabs = [
    'experience' => "Expérience|الخبرة|Work experience",
    'checkups'   => "Consultations|الفحوصات|Medical checkups",
    'awards'     => "Diplômes|الشهادات|Qualifications",
];
ob_start();
?>
<div class="fo-page dp dp-page">
<?php require_once dirname(__DIR__) . '/shared/chrome.php'; mlc_header(['back_office' => true]); ?>

  <section class="dp-banner">
    <div class="fo-container">
      <p class="dp-kicker"><?= $t($p['spec']) ?></p>
      <h1><?= $h($name) ?></h1>
      <div class="dp-rule"></div>
      <p><?= $t($p['intro']) ?></p>
    </div>
  </section>

  <div class="fo-container dp-main">
    <div>
      <blockquote class="dp-quote">
        <p><?= $t($p['quote']) ?></p>
        <cite class="notranslate" translate="no"><?= $signature ?><span class="dp-sign-name"><?= $h($m['prenom'] . ' ' . $m['nom']) ?></span></cite>
      </blockquote>

      <p class="dp-kicker"><?= $t("Ce que propose le cabinet|ما تقدمه العيادة|What the practice offers") ?></p>
      <h2><?= $t("Services|الخدمات|Services") ?></h2>
      <div class="dp-rule"></div>
      <p class="dp-lead"><?= $t($p['lead']) ?></p>
      <?php foreach ($p['text'] as $text): ?><p class="dp-text"><?= $t($text) ?></p><?php endforeach; ?>
      <div class="dp-services">
        <?php foreach ($p['services'] as [$icon, $title, $text]): ?>
        <div class="dp-service">
          <i class="fas <?= $h($icon) ?>" aria-hidden="true"></i>
          <div><h3><?= $t($title) ?></h3><p><?= $t($text) ?></p></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <aside class="dp-side">
      <img src="<?= $h($photo) ?>" alt="<?= $h($name) ?>">
      <div class="dp-side-box">
        <h2><?= $t("Horaires|أوقات العمل|Working hours") ?></h2>
        <div class="dp-rule"></div>
        <p><?= $t("Consultez les jours ouverts puis réservez votre créneau.|اطلعوا على أيام العمل ثم احجزوا موعدكم.|Check the open days, then book your slot.") ?></p>
        <ul class="dp-hours">
          <?php foreach ($days as $key => [$label, $english]): $isOpen = in_array($key, $open, true); ?>
          <li>
            <strong><?= $t($label) ?></strong>
            <?php if ($isOpen): ?>
              <span dir="ltr"><?= $h($hours) ?></span>
              <a href="<?= $h($booking . '&date=' . date('Y-m-d', strtotime('next ' . $english))) ?>"><?= $t("Réserver|احجز|Book") ?></a>
            <?php else: ?>
              <span><?= $t("Fermé|مغلق|Closed") ?></span>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>

        <h2><?= $t("Contacter le cabinet|الاتصال بالعيادة|Contact the practice") ?></h2>
        <div class="dp-rule"></div>
        <div class="dp-contact"><i class="fas fa-mobile-screen"></i><div><strong><?= $t("Téléphone|الهاتف|Phone") ?></strong><span dir="ltr"><?= $h($m['telephone']) ?></span></div></div>
        <div class="dp-contact"><i class="fas fa-envelope"></i><div><strong><?= $t("E-mail|البريد الإلكتروني|Email") ?></strong><span><?= $h($m['email']) ?></span></div></div>
        <div class="dp-contact"><i class="fas fa-location-dot"></i><div><strong><?= $t("Adresse|العنوان|Address") ?></strong><span><?= $h($m['adresse_cabinet']) ?></span></div></div>
        <div class="dp-contact"><i class="fas fa-money-bill"></i><div><strong><?= $t("Tarif de consultation|سعر الاستشارة|Consultation fee") ?></strong><span dir="ltr"><?= number_format((float) $m['tarif'], 2) ?> DT</span></div></div>
        <a class="dp-contact dp-book" href="<?= $h($booking) ?>"><i class="fas fa-calendar-check"></i><div><strong><?= $t("Prendre rendez-vous|حجز موعد|Book an appointment") ?></strong><span><?= $t("Ouvrir le formulaire de réservation.|فتح استمارة الحجز.|Open the booking form.") ?></span></div></a>
      </div>
    </aside>
  </div>

  <section class="dp-bio">
    <div class="fo-container dp-bio-grid">
      <div>
        <p><?= $t("Parcours et diplômes|المسار والشهادات|Career and qualifications") ?></p>
        <div class="dp-rule"></div>
        <h2><?= $t("Biographie|السيرة الذاتية|Biography") ?></h2>
      </div>
      <div>
        <div class="dp-tabs" role="tablist">
          <?php foreach ($tabs as $key => $label): ?>
          <button type="button" role="tab" data-tab="<?= $key ?>" aria-selected="<?= $key === 'experience' ? 'true' : 'false' ?>"><?= $t($label) ?></button>
          <?php endforeach; ?>
        </div>
        <?php foreach ($tabs as $key => $label): ?>
        <ul class="dp-panel" data-panel="<?= $key ?>"<?= $key === 'experience' ? '' : ' hidden' ?>>
          <?php foreach ($p[$key] as $item): ?><li><?= $t($item) ?></li><?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="dp-numbers">
    <div class="fo-container">
      <p class="dp-kicker"><?= $t("Une pratique au service de votre santé|ممارسة في خدمة صحتكم|A practice devoted to your health") ?></p>
      <h2><?= $h($name) ?> <span><?= $t("en chiffres|بالأرقام|in numbers") ?></span></h2>
      <div class="dp-rule"></div>
      <div class="dp-stats">
        <?php foreach ($stats as [$icon, $value, $label]): ?>
        <div><i class="fas <?= $icon ?>" aria-hidden="true"></i><strong><?= $h($value) ?></strong><h3><?= $t($label) ?></h3></div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="dp-reviews">
    <div class="fo-container">
      <p class="dp-kicker"><?= $t("Ils ont pris soin de leur santé|اعتنوا بصحتهم|They took care of their health") ?></p>
      <h2><?= $t("Histoires réussies|قصص نجاح|Success stories") ?><br><span><?= $t("et témoignages de patients|وشهادات المرضى|and patient testimonials") ?></span></h2>
      <div class="dp-rule"></div>
      <div class="dp-track" id="dpTrack">
        <?php foreach ($p['reviews'] as [$title, $text, $author]): ?>
        <article>
          <h3><?= $t($title) ?></h3>
          <div class="dp-rule"></div>
          <p><?= $t($text) ?></p>
          <div class="dp-stars" aria-label="5/5"><?= str_repeat('<i class="fas fa-star"></i>', 5) ?></div>
          <strong><?= $h($author) ?></strong>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="dp-arrows" dir="ltr">
        <button type="button" data-move="-1" aria-label="Précédent"><i class="fas fa-chevron-left"></i></button>
        <button type="button" data-move="1" aria-label="Suivant"><i class="fas fa-chevron-right"></i></button>
      </div>
      <p class="dp-demo"><?= $t("Profil de démonstration : praticien, parcours, chiffres et témoignages sont fictifs.|ملف تجريبي: الطبيب والمسار والأرقام والشهادات غير حقيقية.|Demo profile: the practitioner, career, figures and testimonials are fictitious.") ?></p>
    </div>
  </section>

  <?php mlc_footer(); ?>
</div>
<?php
$body = ob_get_clean();
$lang = $_SESSION['lang'] ?? 'fr';
?>
<!DOCTYPE html>
<html lang="<?= $h($lang) ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — <?= $h($name) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/medecin.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/medecin.css') ?>">
<script>window.__medlinkExtra = <?= json_encode("\n" . implode("\n", $lines), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="<?= BASE_URL ?>/views/assets/i18n.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/i18n.js') ?>" defer></script>
<?php require_once __DIR__ . '/../shared/theme.php'; medlink_theme(); ?>
</head>
<body>
<?= $body ?>
<?php include __DIR__ . '/_chatbot.php'; ?>
<script src="<?= BASE_URL ?>/views/assets/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
<script>
(function () {
  document.querySelectorAll('.dp-tabs button').forEach(function (tab) {
    tab.addEventListener('click', function () {
      document.querySelectorAll('.dp-tabs button').forEach(function (b) { b.setAttribute('aria-selected', b === tab ? 'true' : 'false'); });
      document.querySelectorAll('.dp-panel').forEach(function (p) { p.hidden = p.dataset.panel !== tab.dataset.tab; });
    });
  });
  const track = document.getElementById('dpTrack');
  document.querySelectorAll('.dp-arrows button').forEach(function (arrow) {
    arrow.addEventListener('click', function () {
      const step = track.firstElementChild.offsetWidth + 40;
      const way = document.documentElement.dir === 'rtl' ? -1 : 1;
      track.scrollBy({ left: way * step * arrow.dataset.move, behavior: 'smooth' });
    });
  });
})();
</script>
</body>
</html>
