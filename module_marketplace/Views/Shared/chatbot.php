<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Floating AI chatbot widget.
 *
 * Included once by Views/Shared/footer.php on front office pages.
 * Persists messages in `chatbot_messages` via ChatbotMessage.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../../Models/ChatbotMessage.php';

$chatbotConfig = marketplace_chatbot_config();
$chatbotMaxLength = max(1, (int) ($chatbotConfig['max_message_length'] ?? 1000));
$chatbotToken = marketplace_chatbot_csrf_token();
$chatbotUserId = marketplace_current_user_id();
$chatbotConvId = ChatbotMessage::conversationId();
$chatbotInitialMessages = [];

if ($chatbotUserId !== null) {
    try {
        $chatbotInitialMessages = ChatbotMessage::listByConversation($chatbotConvId, $chatbotUserId);
    } catch (Throwable) {
        $chatbotInitialMessages = [];
    }
}

$initialJson = json_encode(
    $chatbotInitialMessages,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
if ($initialJson === false) {
    $initialJson = '[]';
}
?>
<div class="chatbot" id="chatbot"
     data-endpoint="<?php echo e(marketplace_url('index.php?page=chatbot&action=message')); ?>"
     data-update-endpoint="<?php echo e(marketplace_url('index.php?page=update-message')); ?>"
     data-delete-endpoint="<?php echo e(marketplace_url('index.php?page=delete-message')); ?>"
     data-csrf="<?php echo e($chatbotToken); ?>"
     data-max-length="<?php echo e((string) $chatbotMaxLength); ?>">

    <button type="button" class="chatbot-launcher" id="chatbotToggle"
            aria-controls="chatbotPanel" aria-expanded="false"
            aria-label="Ouvrir l'assistant IA MedLink">
        <span class="chatbot-toggle-bubble">Besoin d'aide ? Posez votre question</span>
        <span class="chatbot-toggle-circle" aria-hidden="true">
            <svg class="chatbot-toggle-icon" focusable="false"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.2 9.2 0 0 1-3.6-.7L3 21l1.8-4.8A8.4 8.4 0 1 1 21 11.5z"/>
                <path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/>
            </svg>
            <span class="chatbot-ia-badge">IA</span>
        </span>
    </button>

    <section class="chatbot-panel" id="chatbotPanel" role="dialog"
             aria-modal="false" aria-labelledby="chatbotTitle" hidden>
        <header class="chatbot-header">
            <div class="chatbot-header-text">
                <h2 class="chatbot-title" id="chatbotTitle">Assistant MedLink <span class="chatbot-header-ia">IA</span></h2>
                <p class="chatbot-subtitle">Boutique &amp; commandes</p>
            </div>
            <button type="button" class="chatbot-close" id="chatbotClose"
                    aria-label="Fermer l'assistant">
                <span aria-hidden="true">&times;</span>
            </button>
        </header>

        <div class="chatbot-messages" id="chatbotMessages" role="log"
             aria-live="polite" aria-relevant="additions" tabindex="0"></div>

        <div class="chatbot-typing" id="chatbotTyping" aria-live="polite" hidden>
            <span class="chatbot-typing-dots" aria-hidden="true">
                <span></span><span></span><span></span>
            </span>
            <span class="chatbot-typing-label">L'assistant écrit…</span>
        </div>

        <form class="chatbot-form" id="chatbotForm" novalidate>
            <label class="chatbot-sr-only" for="chatbotInput">Votre message</label>
            <textarea class="chatbot-input" id="chatbotInput" name="message"
                      rows="1" maxlength="<?php echo e((string) $chatbotMaxLength); ?>"
                      placeholder="Posez votre question…" autocomplete="off" required></textarea>
            <button type="submit" class="chatbot-send" id="chatbotSend"
                    aria-label="Envoyer le message">
                <span>Envoyer</span>
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 12h15M13 6l6 6-6 6"/>
                </svg>
            </button>
        </form>

        <p class="chatbot-disclaimer">Assistant automatique — ne remplace pas un avis médical.</p>

        <!-- In-page delete confirmation modal -->
        <div class="chatbot-confirm-modal" id="chatbotConfirmModal"
             role="alertdialog" aria-modal="true" aria-labelledby="chatbotConfirmTitle" hidden>
            <div class="chatbot-confirm-dialog">
                <h3 class="chatbot-confirm-title" id="chatbotConfirmTitle">Supprimer ce message ?</h3>
                <p class="chatbot-confirm-text">Ce message ainsi que la réponse associée de l'assistant seront supprimés.</p>
                <div class="chatbot-confirm-actions">
                    <button type="button" class="chatbot-confirm-cancel" id="chatbotConfirmCancel">Annuler</button>
                    <button type="button" class="chatbot-confirm-ok" id="chatbotConfirmOk">Supprimer</button>
                </div>
            </div>
        </div>
    </section>

    <script type="application/json" id="chatbotInitialMessages"><?php echo $initialJson; ?></script>
</div>
