<?php
/**
 * Page d'accueil du module Dons (FrontOffice).
 * Inspirée de la mise en page éditoriale MEDLink sur marbre blanc veiné.
 */
$dons       = $dons ?? [];
$categories = $categories ?? [];
$stats      = $stats ?? ['total' => 0, 'total_qte' => 0, 'par_statut' => []];

// Trois illustrations dédiées au module Dons (valise médicale, cœur solidaire, proximité locale)
$slides = [
    [
        'type'  => 'svg',
        'label' => t('accueil_slide_1'),
        'url'   => url('front', 'don'),
        'src'   => 'data:image/svg+xml;utf8,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 440 440">'
            . '<defs><linearGradient id="g1" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="#f8f6f2"/><stop offset="100%" stop-color="#ebe5da"/></linearGradient></defs>'
            . '<rect width="440" height="440" fill="url(#g1)"/>'
            . '<circle cx="220" cy="220" r="165" fill="#ffffff" opacity="0.72"/>'
            . '<circle cx="220" cy="220" r="128" fill="#141B2D" opacity="0.05"/>'
            . '<rect x="132" y="154" width="176" height="136" rx="22" fill="#141B2D"/>'
            . '<path d="M182 154v-18a16 16 0 0 1 16-16h44a16 16 0 0 1 16 16v18" fill="none" stroke="#141B2D" stroke-width="14"/>'
            . '<rect x="206" y="188" width="28" height="68" rx="6" fill="#FF5A4E"/>'
            . '<rect x="186" y="208" width="68" height="28" rx="6" fill="#FF5A4E"/>'
            . '<circle cx="118" cy="126" r="24" fill="#FF5A4E" opacity="0.18"/>'
            . '<circle cx="324" cy="316" r="30" fill="#0B7A85" opacity="0.16"/>'
            . '<path d="M95 314c22-18 46-18 68 0" fill="none" stroke="#0B7A85" stroke-width="6" stroke-linecap="round" opacity="0.45"/>'
            . '</svg>'
        ),
    ],
    [
        'type'  => 'svg',
        'label' => t('accueil_slide_2'),
        'url'   => url('front', 'don', 'index', ['urgent' => 1]),
        'src'   => 'data:image/svg+xml;utf8,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 440 440">'
            . '<defs><linearGradient id="g2" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="#fff4f2"/><stop offset="100%" stop-color="#f3e6e1"/></linearGradient></defs>'
            . '<rect width="440" height="440" fill="url(#g2)"/>'
            . '<circle cx="220" cy="220" r="154" fill="#ffffff" opacity="0.78"/>'
            . '<path d="M220 318s-94-56-94-124a52 52 0 0 1 94-31 52 52 0 0 1 94 31c0 68-94 124-94 124z" fill="#FF5A4E"/>'
            . '<polyline points="148,216 186,216 202,184 222,250 242,202 256,216 292,216" fill="none" stroke="#ffffff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>'
            . '<circle cx="116" cy="116" r="14" fill="#141B2D" opacity="0.14"/>'
            . '<circle cx="332" cy="128" r="18" fill="#FF5A4E" opacity="0.22"/>'
            . '</svg>'
        ),
    ],
    [
        'type'  => 'svg',
        'label' => t('accueil_slide_3'),
        'url'   => url('front', 'don'),
        'src'   => 'data:image/svg+xml;utf8,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 440 440">'
            . '<defs><linearGradient id="g3" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="#eef5f6"/><stop offset="100%" stop-color="#e5ecea"/></linearGradient></defs>'
            . '<rect width="440" height="440" fill="url(#g3)"/>'
            . '<circle cx="220" cy="220" r="160" fill="#ffffff" opacity="0.72"/>'
            . '<path d="M90 250Q160 190 220 230T350 205" fill="none" stroke="#0B7A85" stroke-width="5" stroke-dasharray="9 9" opacity="0.55"/>'
            . '<path d="M220 112a64 64 0 0 0-64 64c0 48 64 122 64 122s64-74 64-122a64 64 0 0 0-64-64z" fill="#141B2D"/>'
            . '<circle cx="220" cy="176" r="24" fill="#ffffff"/>'
            . '<rect x="215" y="163" width="10" height="26" rx="3" fill="#FF5A4E"/>'
            . '<rect x="207" y="171" width="26" height="10" rx="3" fill="#FF5A4E"/>'
            . '<ellipse cx="220" cy="318" rx="70" ry="12" fill="#141B2D" opacity="0.12"/>'
            . '</svg>'
        ),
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
    <!-- Illustrations médicales / solidaires flottantes en arrière-plan -->
    <div class="accueil-decor accueil-decor-tl" aria-hidden="true">
        <svg viewBox="0 0 90 90" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="14" y="24" width="52" height="42" rx="10" fill="#B55A38" opacity=".88" transform="rotate(-14 40 45)"/>
            <rect x="35" y="34" width="10" height="22" rx="3" fill="#FFF7F2" transform="rotate(-14 40 45)"/>
            <rect x="29" y="40" width="22" height="10" rx="3" fill="#FFF7F2" transform="rotate(-14 40 45)"/>
            <circle cx="72" cy="76" r="2.2" fill="#141B2D" opacity=".45"/>
            <circle cx="80" cy="68" r="1.8" fill="#141B2D" opacity=".35"/>
            <circle cx="64" cy="82" r="2.5" fill="#141B2D" opacity=".5"/>
        </svg>
    </div>

    <div class="accueil-decor accueil-decor-tr" aria-hidden="true">
        <svg viewBox="0 0 110 110" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="52" cy="48" r="24" fill="#D94336" opacity=".88"/>
            <path d="M52 21c4-7 10-9 14-6-3 5-7 8-14 8" stroke="#3F7C3E" stroke-width="3.5" stroke-linecap="round"/>
            <rect x="86" y="54" width="16" height="32" rx="8" transform="rotate(28 94 70)" fill="#7A3656" opacity=".82"/>
            <rect x="86" y="54" width="16" height="16" rx="8" transform="rotate(28 94 70)" fill="#F7F5F0" opacity=".9"/>
        </svg>
    </div>

    <div class="accueil-decor accueil-decor-bl" aria-hidden="true">
        <svg viewBox="0 0 110 140" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M36 16c18 8 28 24 22 44-18-4-30-19-22-44z" fill="#639D46" opacity=".85"/>
            <path d="M38 22c4 13 9 23 16 32" stroke="#DCEBC9" stroke-width="2" stroke-linecap="round"/>
            <circle cx="48" cy="108" r="26" fill="#F4CC54" opacity=".82"/>
            <circle cx="48" cy="108" r="20" fill="none" stroke="#FFFDF5" stroke-width="2.5" stroke-dasharray="6 4"/>
            <rect x="44" y="99" width="8" height="18" rx="2" fill="#FFFDF5"/>
            <rect x="39" y="104" width="18" height="8" rx="2" fill="#FFFDF5"/>
        </svg>
    </div>

    <div class="accueil-decor accueil-decor-br" aria-hidden="true">
        <svg viewBox="0 0 90 90" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M46 70s-24-15-24-32a13 13 0 0 1 24-7 13 13 0 0 1 24 7c0 17-24 32-24 32z" fill="#E8DEDA" stroke="#CBBFB9" stroke-width="2"/>
            <path d="M34 40h8l4-8 6 16 4-8h8" stroke="#D15D38" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>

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
