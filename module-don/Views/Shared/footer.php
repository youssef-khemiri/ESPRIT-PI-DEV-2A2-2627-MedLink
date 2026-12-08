    </main>
</div>
<?php if (defined('DON_SHARED_BO')): ?>
<footer class="bo-footer">
  <span>MEDLINK — Administration</span>
  <span>Gestion des dons</span>
</footer>
<?php endif; ?>

<!-- Lightbox galerie photos multiples -->
<div class="gallery-modal" id="gallery-modal" hidden role="dialog" aria-modal="true" aria-label="Galerie photos du don">
    <div class="gallery-backdrop" id="gallery-backdrop"></div>
    <div class="gallery-dialog">
        <button type="button" class="gallery-close" id="gallery-close" aria-label="Fermer"><i class="fas fa-times"></i></button>
        <div class="gallery-stage">
            <button type="button" class="gallery-nav gallery-prev" id="gallery-prev" aria-label="Photo précédente"><i class="fas fa-chevron-left"></i></button>
            <img id="gallery-main-img" src="" alt="">
            <button type="button" class="gallery-nav gallery-next" id="gallery-next" aria-label="Photo suivante"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="gallery-caption">
            <strong id="gallery-title"></strong>
            <span id="gallery-counter"></span>
        </div>
        <div class="gallery-thumbs" id="gallery-thumbs"></div>
    </div>
</div>

<?php require __DIR__ . '/chatbot.php'; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    // Menu replié sur mobile + flèche sous-menu Dons
    (function () {
        var btn = document.querySelector('.sidebar-toggle');
        var side = document.getElementById('sidebar');
        if (btn && side) {
            btn.addEventListener('click', function () { side.classList.toggle('open'); });
        }
        document.querySelectorAll('.has-sub > .nav-link .chev').forEach(function (chev) {
            chev.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var li = chev.closest('.has-sub');
                if (li) li.classList.toggle('open');
            });
        });
    })();

    // Dropdown notifications (FrontOffice)
    (function () {
        var wrap = document.getElementById('notif-wrap');
        var btn = document.getElementById('notif-toggle');
        var drop = document.getElementById('notif-dropdown');
        if (!wrap || !btn || !drop) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = drop.hidden;
            drop.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target) && !drop.hidden) {
                drop.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    })();

    // Galerie lightbox photos multiples
    (function () {
        var modal   = document.getElementById('gallery-modal');
        var imgEl   = document.getElementById('gallery-main-img');
        var titleEl = document.getElementById('gallery-title');
        var countEl = document.getElementById('gallery-counter');
        var thumbs  = document.getElementById('gallery-thumbs');
        var prevBtn = document.getElementById('gallery-prev');
        var nextBtn = document.getElementById('gallery-next');
        var closeBtn = document.getElementById('gallery-close');
        var backdrop = document.getElementById('gallery-backdrop');
        if (!modal) return;

        var currentImages = [];
        var currentIndex  = 0;

        function showAt(idx) {
            if (!currentImages.length) return;
            currentIndex = (idx + currentImages.length) % currentImages.length;
            imgEl.src = currentImages[currentIndex];
            countEl.textContent = (currentIndex + 1) + ' / ' + currentImages.length;
            prevBtn.style.display = currentImages.length > 1 ? 'flex' : 'none';
            nextBtn.style.display = currentImages.length > 1 ? 'flex' : 'none';

            Array.prototype.forEach.call(thumbs.children, function (el, i) {
                el.classList.toggle('is-active', i === currentIndex);
            });
        }

        function openGallery(images, title, startIdx) {
            if (!images || !images.length) return;
            currentImages = images;
            titleEl.textContent = title || 'Photos du don';
            thumbs.innerHTML = '';

            if (images.length > 1) {
                images.forEach(function (src, i) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'gallery-thumb-btn';
                    var t = document.createElement('img');
                    t.src = src;
                    t.alt = '';
                    b.appendChild(t);
                    b.addEventListener('click', function () { showAt(i); });
                    thumbs.appendChild(b);
                });
            }

            modal.hidden = false;
            showAt(startIdx || 0);
        }

        function closeGallery() {
            modal.hidden = true;
            imgEl.src = '';
        }

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-gallery]');
            if (!trigger) return;
            e.preventDefault();
            try {
                var imgs = JSON.parse(trigger.getAttribute('data-gallery') || '[]');
                var title = trigger.getAttribute('data-gallery-title') || '';
                var start = parseInt(trigger.getAttribute('data-gallery-index') || '0', 10) || 0;
                openGallery(imgs, title, start);
            } catch (err) {}
        });

        prevBtn.addEventListener('click', function () { showAt(currentIndex - 1); });
        nextBtn.addEventListener('click', function () { showAt(currentIndex + 1); });
        closeBtn.addEventListener('click', closeGallery);
        backdrop.addEventListener('click', closeGallery);
        document.addEventListener('keydown', function (e) {
            if (modal.hidden) return;
            if (e.key === 'Escape') closeGallery();
            else if (e.key === 'ArrowLeft') showAt(currentIndex - 1);
            else if (e.key === 'ArrowRight') showAt(currentIndex + 1);
        });
    })();
</script>
</body>
</html>
