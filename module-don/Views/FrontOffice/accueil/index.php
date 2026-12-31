<?php
/**
 * Page d'accueil du module Dons (FrontOffice).
 * Inspirée de la mise en page éditoriale MEDLink sur marbre blanc veiné.
 */
$dons       = $dons ?? [];
$categories = $categories ?? [];
$stats      = $stats ?? ['total' => 0, 'total_qte' => 0, 'par_statut' => []];

// Trois photos réelles dédiées au module Dons (palette MEDLINK)
$slides = [
    [
        'type'  => 'img',
        'label' => t('accueil_slide_1'),
        'url'   => url('front', 'don'),
        'src'   => ASSET_URL . 'img/accueil-1.jpg',
    ],
    [
        'type'  => 'img',
        'label' => t('accueil_slide_2'),
        'url'   => url('front', 'don', 'index', ['urgent' => 1]),
        'src'   => ASSET_URL . 'img/accueil-2.jpg',
    ],
    [
        'type'  => 'img',
        'label' => t('accueil_slide_3'),
        'url'   => url('front', 'don'),
        'src'   => ASSET_URL . 'img/accueil-3.jpg',
    ],
];

$hero = [
    'sub'     => t('accueil_kicker'),
    'title'   => t('nav_accueil'),
    'desc'    => '',
    'compact' => true,
];
?>

<div class="fo-main accueil-stage">
    <!-- Section Hero : texte à gauche, carrousel circulaire à droite -->
    <section class="accueil-hero">
        <div class="accueil-copy">
            <span class="accueil-kicker"><?= e(t('accueil_kicker')) ?></span>
            <h1 class="accueil-title">
                <?= e(t('accueil_title_1')) ?><br>
                <?= e(t('accueil_title_2')) ?>
            </h1>
            <p class="accueil-subtitle"><?= e(t('accueil_subtitle')) ?></p>
            <p class="accueil-desc"><?= e(t('accueil_desc')) ?></p>

            <div class="accueil-cta">
                <a class="accueil-btn accueil-btn-primary" href="<?= e(url('front', 'don')) ?>">
                    <?= e(t('accueil_btn_explore')) ?>
                </a>
                <a class="accueil-btn accueil-btn-outline" href="<?= e(url('front', 'don', 'create')) ?>">
                    <?= e(t('accueil_btn_publish')) ?>
                </a>
            </div>
        </div>

        <div class="accueil-visual">
            <div class="accueil-circle-wrap">
                <div class="accueil-circle" id="accueil-carousel">
                    <?php foreach ($slides as $idx => $sl): ?>
                        <a href="<?= e($sl['url']) ?>"
                           class="accueil-slide <?= $idx === 0 ? 'is-active' : '' ?>"
                           data-label="<?= e($sl['label']) ?>"
                           aria-hidden="<?= $idx === 0 ? 'false' : 'true' ?>">
                            <img src="<?= e($sl['src']) ?>" alt="<?= e($sl['label']) ?>">
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Accent médical discret au bord du cercle -->
                <span class="accueil-ring-badge" aria-hidden="true">
                    <i class="fas fa-hand-holding-heart"></i>
                </span>
            </div>

            <div class="accueil-carousel-controls">
                <div class="accueil-caption-pill">
                    <i class="fas fa-camera" aria-hidden="true"></i>
                    <span id="accueil-slide-caption"><?= e($slides[0]['label'] ?? t('accueil_slide_1')) ?></span>
                </div>

                <button type="button"
                        class="accueil-ctrl-play"
                        id="accueil-carousel-toggle"
                        aria-label="<?= e(t('carousel_pause')) ?>"
                        title="<?= e(t('carousel_pause')) ?>">
                    <i class="fas fa-pause" aria-hidden="true"></i>
                </button>

                <div class="accueil-ctrl-nav">
                    <button type="button"
                            class="accueil-ctrl-arrow"
                            id="accueil-carousel-prev"
                            aria-label="<?= e(t('carousel_prev')) ?>">
                        <i class="fas fa-chevron-left" aria-hidden="true"></i>
                    </button>

                    <div class="accueil-dots" id="accueil-carousel-dots" role="tablist" aria-label="Slides">
                        <?php foreach ($slides as $idx => $sl): ?>
                            <button type="button"
                                    class="accueil-dot <?= $idx === 0 ? 'is-active' : '' ?>"
                                    data-slide="<?= (int)$idx ?>"
                                    aria-label="<?= e($sl['label']) ?>"></button>
                        <?php endforeach; ?>
                    </div>

                    <button type="button"
                            class="accueil-ctrl-arrow"
                            id="accueil-carousel-next"
                            aria-label="<?= e(t('carousel_next')) ?>">
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Ancre ÉTAPE 1 -->
    <div class="accueil-step-anchor">
        <a href="#accueil-steps" class="accueil-step-link">
            <span><?= e(t('accueil_step_label')) ?></span>
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </a>
    </div>

    <!-- Section découverte rapide -->
    <section class="accueil-steps" id="accueil-steps">
        <div class="accueil-steps-grid">
            <article class="accueil-feature-card">
                <div class="accueil-feature-ico"><i class="fas fa-bolt"></i></div>
                <h3><?= e(t('accueil_s1_title')) ?></h3>
                <p><?= e(t('accueil_s1_desc')) ?></p>
            </article>

            <article class="accueil-feature-card">
                <div class="accueil-feature-ico"><i class="fas fa-map-location-dot"></i></div>
                <h3><?= e(t('accueil_s2_title')) ?></h3>
                <p><?= e(t('accueil_s2_desc')) ?></p>
            </article>

            <article class="accueil-feature-card">
                <div class="accueil-feature-ico"><i class="fas fa-envelope-circle-check"></i></div>
                <h3><?= e(t('accueil_s3_title')) ?></h3>
                <p><?= e(t('accueil_s3_desc')) ?></p>
            </article>
        </div>

        <div class="accueil-bottom-bar">
            <div class="accueil-mini-stats">
                <span><strong><?= (int)$stats['total'] ?></strong> <?= e(t('don_plural')) ?></span>
                <span>·</span>
                <span><strong><?= count($categories) ?></strong> <?= e(t('nav_categories')) ?></span>
                <span>·</span>
                <span><strong><?= (int)$stats['total_qte'] ?></strong> <?= e(t('stat_units')) ?></span>
            </div>
            <div class="accueil-bottom-links">
                <a class="accueil-btn accueil-btn-outline" href="<?= e(url('front', 'categorie')) ?>">
                    <i class="fas fa-layer-group"></i> <?= e(t('accueil_see_cats')) ?>
                </a>
                <a class="accueil-btn accueil-btn-primary" href="<?= e(url('front', 'don')) ?>">
                    <?= e(t('accueil_btn_explore')) ?> <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
</div>

<script>
(function () {
    var carousel = document.getElementById('accueil-carousel');
    if (!carousel) return;

    var slides  = Array.prototype.slice.call(carousel.querySelectorAll('.accueil-slide'));
    var dots    = Array.prototype.slice.call(document.querySelectorAll('#accueil-carousel-dots .accueil-dot'));
    var caption = document.getElementById('accueil-slide-caption');
    var toggle  = document.getElementById('accueil-carousel-toggle');
    var prevBtn = document.getElementById('accueil-carousel-prev');
    var nextBtn = document.getElementById('accueil-carousel-next');

    if (slides.length <= 1) return;

    var index   = 0;
    var playing = true;
    var timer   = null;
    var pauseTitle = <?= json_encode(t('carousel_pause')) ?>;
    var playTitle  = <?= json_encode(t('carousel_play')) ?>;

    function goTo(i) {
        index = (i + slides.length) % slides.length;
        slides.forEach(function (sl, k) {
            var active = k === index;
            sl.classList.toggle('is-active', active);
            sl.setAttribute('aria-hidden', active ? 'false' : 'true');
        });
        dots.forEach(function (dot, k) {
            dot.classList.toggle('is-active', k === index);
        });
        if (caption) {
            caption.textContent = slides[index].getAttribute('data-label') || '';
        }
    }

    function startTimer() {
        stopTimer();
        if (!playing) return;
        timer = setInterval(function () { goTo(index + 1); }, 4200);
    }

    function stopTimer() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            goTo(index - 1);
            startTimer();
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            goTo(index + 1);
            startTimer();
        });
    }
    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            var target = parseInt(dot.getAttribute('data-slide') || '0', 10) || 0;
            goTo(target);
            startTimer();
        });
    });

    if (toggle) {
        toggle.addEventListener('click', function () {
            playing = !playing;
            var icon = toggle.querySelector('i');
            if (icon) {
                icon.className = playing ? 'fas fa-pause' : 'fas fa-play';
            }
            toggle.setAttribute('aria-label', playing ? pauseTitle : playTitle);
            toggle.setAttribute('title', playing ? pauseTitle : playTitle);
            if (playing) startTimer();
            else stopTimer();
        });
    }

    startTimer();
})();
</script>
