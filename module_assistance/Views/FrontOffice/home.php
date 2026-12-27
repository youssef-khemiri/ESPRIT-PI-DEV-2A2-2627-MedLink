
<?php
require __DIR__ . '/../Shared/header.php';

$userId = (int)($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    http_response_code(403);
    exit('Accès non autorisé.');
}

$patients = (new Patient())->allByUser($userId);
$demandeList = (new DemandeAssistance())->allByUser($userId);

$assistanceUrl = BASE_URL . '/views/FrontOffice/assistance.php';

$slides = [
    ['src' => BASE_URL . '/module_assistance/Views/assets/img/hero-assistance.jpg', 'label' => __('slide_1')],
    ['src' => BASE_URL . '/module_assistance/Views/assets/img/card-suivi.jpg', 'label' => __('slide_2')],
    ['src' => BASE_URL . '/module_assistance/Views/assets/img/card-patients-list.jpg', 'label' => __('slide_3')],
    ['src' => BASE_URL . '/module_assistance/Views/assets/img/card-demande.jpg', 'label' => __('slide_4')],
    ['src' => BASE_URL . '/module_assistance/Views/assets/img/card-patient.jpg', 'label' => __('slide_5')],
];
?>

<section class="fo-hero">
  <div>
    <span class="fo-eyebrow"><?= htmlspecialchars(__('hero_eyebrow')) ?></span>

    <h1 class="fo-hero-title"><?= htmlspecialchars(__('hero_title')) ?></h1>

    <p class="fo-hero-sub">
      <?= htmlspecialchars(__('banner_title_1')) ?>
      <?= htmlspecialchars(__('banner_title_accent')) ?>.
    </p>

    <p class="fo-hero-desc"><?= htmlspecialchars(__('banner_desc')) ?></p>

    <div class="fo-hero-actions">
      <a class="fo-btn fo-btn-primary"
         href="<?= $assistanceUrl ?>?entity=demande&action=create">
        <?= htmlspecialchars(__('card_demande_btn')) ?>
      </a>

      <a class="fo-btn fo-btn-line"
         href="<?= $assistanceUrl ?>?entity=patient&action=create">
        <?= htmlspecialchars(__('card_patient_btn')) ?>
      </a>
    </div>
  </div>

  <div class="fo-plate-wrap"
       id="fo-hero-carousel"
       data-slides="<?= htmlspecialchars(json_encode($slides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">

    <div class="fo-plate">
      <img id="fo-plate-img"
           src="<?= htmlspecialchars($slides[0]['src']) ?>"
           alt="<?= htmlspecialchars($slides[0]['label']) ?>">
    </div>

    <div class="fo-plate-controls">
      <span class="fo-plate-caption">
        <i class="fas fa-camera" aria-hidden="true"></i>
        <span id="fo-plate-caption-text">
          <?= htmlspecialchars($slides[0]['label']) ?>
        </span>
      </span>

      <button type="button"
              id="fo-plate-play"
              class="fo-circle-btn is-accent"
              aria-label="Mettre en pause">
        <i class="fas fa-pause" aria-hidden="true"></i>
      </button>

      <button type="button"
              id="fo-plate-prev"
              class="fo-circle-btn"
              aria-label="Image précédente">
        <i class="fas fa-chevron-left" aria-hidden="true"></i>
      </button>

      <div class="fo-dots" id="fo-plate-dots"
           role="tablist" aria-label="Choisir une image">

        <?php foreach ($slides as $i => $s): ?>
          <button type="button"
                  class="fo-dot <?= $i === 0 ? 'is-active' : '' ?>"
                  aria-label="<?= htmlspecialchars($s['label']) ?>">
          </button>
        <?php endforeach; ?>

      </div>

      <button type="button"
              id="fo-plate-next"
              class="fo-circle-btn"
              aria-label="Image suivante">
        <i class="fas fa-chevron-right" aria-hidden="true"></i>
      </button>
    </div>
  </div>
</section>

<section class="fo-section">
  <div class="fo-sechead fo-center">
    <span class="fo-eyebrow"><?= htmlspecialchars(__('step_1')) ?></span>

    <h2 class="fo-title"><?= htmlspecialchars(__('services_title')) ?></h2>

    <p class="fo-lead"><?= htmlspecialchars(__('hero_sub')) ?></p>
  </div>

  <div class="fo-cards-4">

    <article class="fo-meal">
      <div class="fo-meal-thumb">
        <img src="<?= BASE_URL ?>/module_assistance/Views/assets/img/card-patient.jpg"
             alt="<?= htmlspecialchars(__('card_patient_title')) ?>">
      </div>

      <h3><?= htmlspecialchars(__('card_patient_title')) ?></h3>

      <p><?= htmlspecialchars(__('card_patient_desc')) ?></p>

      <a class="fo-btn fo-btn-line"
         href="<?= $assistanceUrl ?>?entity=patient&action=create">
        <?= htmlspecialchars(__('card_patient_btn')) ?>
      </a>
    </article>

    <article class="fo-meal">
      <div class="fo-meal-thumb">
        <img src="<?= BASE_URL ?>/module_assistance/Views/assets/img/card-demande.jpg"
             alt="<?= htmlspecialchars(__('card_demande_title')) ?>">
      </div>

      <h3><?= htmlspecialchars(__('card_demande_title')) ?></h3>

      <p><?= htmlspecialchars(__('card_demande_desc')) ?></p>

      <a class="fo-btn fo-btn-primary"
         href="<?= $assistanceUrl ?>?entity=demande&action=create">
        <?= htmlspecialchars(__('card_demande_btn')) ?>
      </a>
    </article>

    <article class="fo-meal">
      <div class="fo-meal-thumb">
        <img src="<?= BASE_URL ?>/module_assistance/Views/assets/img/card-suivi.jpg"
             alt="<?= htmlspecialchars(__('card_list_demandes_title')) ?>">
      </div>

      <h3><?= htmlspecialchars(__('card_list_demandes_title')) ?></h3>

      <p>
        <?= htmlspecialchars(__('card_list_demandes_desc')) ?>
        (<?= count($demandeList) ?>)
      </p>

      <a class="fo-btn fo-btn-line"
         href="<?= $assistanceUrl ?>?entity=demande">
        <?= htmlspecialchars(__('card_list_demandes_title')) ?>
      </a>
    </article>

    <article class="fo-meal">
      <div class="fo-meal-thumb">
        <img src="<?= BASE_URL ?>/module_assistance/Views/assets/img/card-patients-list.jpg"
             alt="<?= htmlspecialchars(__('card_list_patients_title')) ?>">
      </div>

      <h3><?= htmlspecialchars(__('card_list_patients_title')) ?></h3>

      <p>
        <?= htmlspecialchars(__('card_list_patients_desc')) ?>
        (<?= count($patients) ?>)
      </p>

      <a class="fo-btn fo-btn-line"
         href="<?= $assistanceUrl ?>?entity=patient">
        <?= htmlspecialchars(__('card_list_patients_title')) ?>
      </a>
    </article>

  </div>
</section>

<section class="fo-section" style="padding-top:34px;">

  <div class="fo-sechead fo-center">
    <span class="fo-eyebrow"><?= htmlspecialchars(__('home_info_eyebrow')) ?></span>

    <h2 class="fo-title"><?= htmlspecialchars(__('home_info_title')) ?></h2>

    <p class="fo-lead"><?= htmlspecialchars(__('home_info_lead')) ?></p>
  </div>

  <div class="fo-cards-4" style="grid-template-columns:repeat(auto-fit,minmax(250px,1fr));">

    <article class="fo-meal">
      <div style="width:42px;height:42px;border-radius:12px;background:rgba(197, 139, 101, 0.14);color:#C58B65;display:flex;align-items:center;justify-content:center;font-size:18px;">
        <i class="fas fa-user-check" aria-hidden="true"></i>
      </div>

      <h3><?= htmlspecialchars(__('home_feat_1_t')) ?></h3>

      <p><?= htmlspecialchars(__('home_feat_1_d')) ?></p>
    </article>

    <article class="fo-meal">
      <div style="width:42px;height:42px;border-radius:12px;background:rgba(197, 139, 101, 0.14);color:#C58B65;display:flex;align-items:center;justify-content:center;font-size:18px;">
        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
      </div>

      <h3><?= htmlspecialchars(__('home_feat_2_t')) ?></h3>

      <p><?= htmlspecialchars(__('home_feat_2_d')) ?></p>
    </article>

    <article class="fo-meal">
      <div style="width:42px;height:42px;border-radius:12px;background:rgba(197, 139, 101, 0.14);color:#C58B65;display:flex;align-items:center;justify-content:center;font-size:18px;">
        <i class="fas fa-bell" aria-hidden="true"></i>
      </div>

      <h3><?= htmlspecialchars(__('home_feat_3_t')) ?></h3>

      <p><?= htmlspecialchars(__('home_feat_3_d')) ?></p>
    </article>

  </div>

  <div style="margin-top:20px;padding:16px 20px;border-radius:16px;background:rgba(197, 139, 101, 0.14);border:1px solid rgba(255,90,78,0.28);display:flex;align-items:center;gap:14px;flex-wrap:wrap;">

    <div style="width:40px;height:40px;border-radius:50%;background:#C58B65;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
      <i class="fas fa-phone-alt" aria-hidden="true"></i>
    </div>

    <div>
      <strong style="color:#173B3F;display:block;margin-bottom:2px;">
        <?= htmlspecialchars(__('home_emerg_title')) ?>
      </strong>

      <span style="color:#526163;font-size:13.5px;">
        <?= htmlspecialchars(__('home_emerg_desc')) ?>
      </span>
    </div>

  </div>
</section>

<?php require __DIR__ . '/../Shared/footer.php'; ?>
