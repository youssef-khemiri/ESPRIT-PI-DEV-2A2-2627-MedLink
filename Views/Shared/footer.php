<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Shared footer for every Marketplace view.
 *
 * The office-specific closing markup and scripts live in their own partial:
 *
 *   - Front Office : Views/Shared/footer_front.php
 *   - Back Office  : Views/Shared/footer_back.php
 *
 * Only the parts common to both interfaces are kept here: the confirm-on-submit
 * guard, the product media script, the chatbot widget and $extraScripts.
 */

$isBackOffice = defined('MARKETPLACE_OFFICE') && MARKETPLACE_OFFICE === 'back';

if ($isBackOffice) {
    require __DIR__ . '/footer_back.php';
} else {
    require __DIR__ . '/footer_front.php';
}
?>
<script>
(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.getAttribute) {
            return;
        }
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            event.preventDefault();
        }
    });
})();
</script>
<script src="<?php echo e(marketplace_asset_url('Views/assets/js/produit-media.js')); ?>" defer></script>
<?php if (!$isBackOffice): ?>
    <?php require __DIR__ . '/chatbot.php'; ?>
    <script src="<?php echo e(marketplace_asset_url('Views/assets/js/chatbot.js')); ?>" defer></script>
<?php endif; ?>
<?php
if (isset($extraScripts) && is_array($extraScripts)) {
    foreach ($extraScripts as $scriptPath) {
        if (is_string($scriptPath) && $scriptPath !== '') {
            echo '<script src="' . e(marketplace_url($scriptPath)) . '" defer></script>' . "\n";
        }
    }
}
?>
</body>
</html>
