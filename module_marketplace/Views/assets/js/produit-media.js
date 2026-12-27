/**
 * MedLink Marketplace — Product multi-media uploader & detail gallery
 *
 * Pure vanilla JS. Handles:
 *   1. Client-side validation for `medias[]` (1..5 files total, MIME/ext, 5MB img / 20MB video)
 *   2. Preview grid with per-file remove (x) button synced via DataTransfer
 *   3. Existing media delete/undo toggles on Update screen
 *   4. Interactive thumbnail gallery on DetailsProduit
 */
(function () {
    'use strict';

    var MAX_FILES = 5;
    var MIN_FILES = 1;
    var IMAGE_MAX = 5 * 1024 * 1024;
    var VIDEO_MAX = 20 * 1024 * 1024;
    var ALLOWED_IMG_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    var ALLOWED_VID_EXT = ['mp4', 'webm'];
    var ALLOWED_IMG_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    var ALLOWED_VID_MIME = ['video/mp4', 'video/webm'];

    function initMediaUploader() {
        var form = document.querySelector('.product-form[enctype="multipart/form-data"]');
        var input = document.getElementById('medias');
        var previewGrid = document.getElementById('medias-preview');
        var errorBox = document.getElementById('medias-error');
        var counterBox = document.getElementById('medias-counter');
        var existingGrid = document.getElementById('existing-medias');

        if (!form || !input || !previewGrid || !errorBox) {
            return;
        }

        var selectedFiles = [];
        var canSyncInput = typeof window.DataTransfer === 'function';

        function getExistingKeptCount() {
            if (!existingGrid) {
                return 0;
            }
            var cards = existingGrid.querySelectorAll('.media-card[data-existing-id]');
            var kept = 0;
            for (var i = 0; i < cards.length; i++) {
                if (!cards[i].classList.contains('is-marked-delete')) {
                    kept++;
                }
            }
            return kept;
        }

        function syncInputFiles() {
            if (!canSyncInput) {
                return;
            }
            var dt = new window.DataTransfer();
            for (var i = 0; i < selectedFiles.length; i++) {
                dt.items.add(selectedFiles[i]);
            }
            input.files = dt.files;
        }

        function classifyFile(file) {
            var name = (file.name || '').toLowerCase();
            var ext = name.indexOf('.') !== -1 ? name.split('.').pop() : '';
            var type = (file.type || '').toLowerCase();

            var isAllowedImage = type !== ''
                ? ALLOWED_IMG_MIME.indexOf(type) !== -1
                : ALLOWED_IMG_EXT.indexOf(ext) !== -1;

            if (isAllowedImage) {
                if (file.size > IMAGE_MAX) {
                    return { valid: false, kind: 'image', reason: 'L\'image « ' + file.name + ' » dépasse 5 Mo.' };
                }
                return { valid: true, kind: 'image', reason: '' };
            }

            var isAllowedVideo = type !== ''
                ? ALLOWED_VID_MIME.indexOf(type) !== -1
                : ALLOWED_VID_EXT.indexOf(ext) !== -1;

            if (isAllowedVideo) {
                if (file.size > VIDEO_MAX) {
                    return { valid: false, kind: 'video', reason: 'La vidéo « ' + file.name + ' » dépasse 20 Mo.' };
                }
                return { valid: true, kind: 'video', reason: '' };
            }

            return {
                valid: false,
                kind: 'unknown',
                reason: 'Format non autorisé pour « ' + file.name + ' » (JPG, JPEG, PNG, WebP, GIF, MP4, WebM).'
            };
        }

        function formatBytes(bytes) {
            if (bytes < 1024) {
                return bytes + ' o';
            }
            if (bytes < 1024 * 1024) {
                return Math.round(bytes / 1024) + ' Ko';
            }
            return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' Mo';
        }

        function showErrors(messages) {
            if (messages.length === 0) {
                errorBox.hidden = true;
                errorBox.textContent = '';
                return;
            }
            errorBox.hidden = false;
            errorBox.textContent = messages.join(' ');
        }

        function updateCounter() {
            if (!counterBox) {
                return;
            }
            var total = getExistingKeptCount() + selectedFiles.length;
            counterBox.textContent = total + ' / ' + MAX_FILES + ' média(s) sélectionné(s) (minimum ' + MIN_FILES + ')';
            counterBox.classList.toggle('is-invalid', total < MIN_FILES || total > MAX_FILES);
        }

        function validateAll(extraMessages) {
            var messages = extraMessages ? extraMessages.slice() : [];
            var total = getExistingKeptCount() + selectedFiles.length;

            if (total < MIN_FILES) {
                messages.push('Au moins 1 média (image ou vidéo) est requis.');
            } else if (total > MAX_FILES) {
                messages.push('Maximum ' + MAX_FILES + ' médias autorisés par produit (actuellement ' + total + ').');
            }

            for (var i = 0; i < selectedFiles.length; i++) {
                var check = classifyFile(selectedFiles[i]);
                if (!check.valid) {
                    messages.push(check.reason);
                }
            }

            updateCounter();
            showErrors(messages);
            return messages.length === 0;
        }

        function renderPreview() {
            previewGrid.textContent = '';
            previewGrid.hidden = selectedFiles.length === 0;

            selectedFiles.forEach(function (file, index) {
                var check = classifyFile(file);
                var card = document.createElement('div');
                card.className = 'media-card media-card--new' + (check.valid ? '' : ' is-error');

                var thumbWrap = document.createElement('div');
                thumbWrap.className = 'media-card-thumb';

                var objectUrl = URL.createObjectURL(file);
                if (check.kind === 'video') {
                    var vid = document.createElement('video');
                    vid.src = objectUrl;
                    vid.muted = true;
                    vid.playsInline = true;
                    vid.preload = 'metadata';
                    vid.addEventListener('loadeddata', function () {
                        URL.revokeObjectURL(objectUrl);
                    }, { once: true });
                    thumbWrap.appendChild(vid);

                    var badge = document.createElement('span');
                    badge.className = 'media-type-pill';
                    badge.textContent = 'Vidéo';
                    thumbWrap.appendChild(badge);
                } else {
                    var img = document.createElement('img');
                    img.src = objectUrl;
                    img.alt = file.name;
                    img.addEventListener('load', function () {
                        URL.revokeObjectURL(objectUrl);
                    }, { once: true });
                    thumbWrap.appendChild(img);
                }

                if (getExistingKeptCount() === 0 && index === 0) {
                    var cover = document.createElement('span');
                    cover.className = 'media-cover-pill';
                    cover.textContent = 'Couverture';
                    thumbWrap.appendChild(cover);
                }

                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'media-remove-btn';
                removeBtn.setAttribute('aria-label', 'Retirer ' + file.name);
                removeBtn.textContent = '×';
                removeBtn.addEventListener('click', function () {
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                    renderPreview();
                    validateAll();
                });
                thumbWrap.appendChild(removeBtn);

                var meta = document.createElement('div');
                meta.className = 'media-card-meta';
                var nameSpan = document.createElement('span');
                nameSpan.className = 'media-card-name';
                nameSpan.textContent = file.name;
                var sizeSpan = document.createElement('span');
                sizeSpan.className = 'media-card-size';
                sizeSpan.textContent = formatBytes(file.size);
                meta.appendChild(nameSpan);
                meta.appendChild(sizeSpan);

                card.appendChild(thumbWrap);
                card.appendChild(meta);
                previewGrid.appendChild(card);
            });
        }

        input.addEventListener('change', function () {
            var incoming = Array.prototype.slice.call(input.files || []);
            var extraErrors = [];

            for (var i = 0; i < incoming.length; i++) {
                var file = incoming[i];
                var check = classifyFile(file);
                if (!check.valid) {
                    extraErrors.push(check.reason);
                    continue;
                }
                if (getExistingKeptCount() + selectedFiles.length >= MAX_FILES) {
                    extraErrors.push('Maximum ' + MAX_FILES + ' médias autorisés par produit.');
                    break;
                }
                selectedFiles.push(file);
            }

            syncInputFiles();
            renderPreview();
            validateAll(extraErrors);
        });

        if (existingGrid) {
            existingGrid.addEventListener('click', function (event) {
                var btn = event.target.closest('.media-existing-delete');
                if (!btn) {
                    return;
                }
                var card = btn.closest('.media-card[data-existing-id]');
                if (!card) {
                    return;
                }
                var id = card.getAttribute('data-existing-id');
                var hiddenInput = card.querySelector('input[name="delete_media[]"]');
                var marked = card.classList.toggle('is-marked-delete');

                if (hiddenInput) {
                    hiddenInput.disabled = !marked;
                }
                btn.setAttribute('aria-pressed', marked ? 'true' : 'false');
                btn.textContent = marked ? 'Annuler' : '×';
                btn.title = marked ? 'Conserver ce média' : 'Supprimer ce média';
                btn.setAttribute('aria-label', marked ? 'Annuler la suppression du média ' + id : 'Supprimer le média ' + id);

                renderPreview();
                validateAll();
            });
        }

        form.addEventListener('submit', function (event) {
            if (!validateAll()) {
                event.preventDefault();
                input.focus({ preventScroll: false });
            }
        });

        updateCounter();
    }

    function initDetailGallery() {
        var gallery = document.querySelector('[data-product-gallery]');
        if (!gallery) {
            return;
        }

        var viewer = gallery.querySelector('[data-gallery-viewer]');
        var thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
        if (!viewer || thumbs.length === 0) {
            return;
        }

        gallery.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-gallery-thumb]');
            if (!btn) {
                return;
            }

            var src = btn.getAttribute('data-src') || '';
            var type = btn.getAttribute('data-type') || 'image';
            var alt = btn.getAttribute('data-alt') || 'Média produit';

            for (var i = 0; i < thumbs.length; i++) {
                thumbs[i].classList.remove('is-active');
                thumbs[i].setAttribute('aria-current', 'false');
            }
            btn.classList.add('is-active');
            btn.setAttribute('aria-current', 'true');

            viewer.textContent = '';
            if (type === 'video') {
                var video = document.createElement('video');
                video.src = src;
                video.controls = true;
                video.playsInline = true;
                video.preload = 'metadata';
                video.className = 'gallery-main-video';
                viewer.appendChild(video);
            } else {
                var img = document.createElement('img');
                img.src = src;
                img.alt = alt;
                img.width = 640;
                img.height = 480;
                viewer.appendChild(img);
            }
        });
    }

    initMediaUploader();
    initDetailGallery();
})();
