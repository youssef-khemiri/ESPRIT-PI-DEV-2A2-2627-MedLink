
<?php
$chatEndpoint = BASE_URL . '/views/FrontOffice/assistance.php?entity=chat&action=ask';
$assetsUrl = BASE_URL . '/module_assistance/Views/assets';
?>

<div id="medicare-chatbot"
     class="mc-chatbot"
     data-endpoint="<?= htmlspecialchars($chatEndpoint, ENT_QUOTES, 'UTF-8') ?>">

  <button
    type="button"
    id="medicare-chat-toggle"
    class="mc-chat-toggle"
    aria-label="Ouvrir l'assistant IA MediCare"
    aria-expanded="false"
    aria-controls="medicare-chat-panel"
    title="Assistant IA MediCare"
  >
    <span class="mc-chat-toggle-badge" aria-hidden="true">IA</span>

    <svg class="mc-chat-icon-open" width="26" height="26"
         viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
      <circle cx="9" cy="10" r="1" fill="currentColor"></circle>
      <circle cx="12" cy="10" r="1" fill="currentColor"></circle>
      <circle cx="15" cy="10" r="1" fill="currentColor"></circle>
    </svg>

    <svg class="mc-chat-icon-close" width="24" height="24"
         viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
      <line x1="18" y1="6" x2="6" y2="18"></line>
      <line x1="6" y1="6" x2="18" y2="18"></line>
    </svg>
  </button>

  <div class="mc-chat-hint" id="medicare-chat-hint">
    <?= htmlspecialchars(__('chat_hint')) ?>
  </div>

  <section
    id="medicare-chat-panel"
    class="mc-chat-panel"
    role="dialog"
    aria-label="Assistant IA MediCare"
    hidden
  >

    <header class="mc-chat-header">

      <div class="mc-chat-brand">

        <div class="mc-chat-avatar" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24"
               fill="none" stroke="currentColor" stroke-width="2"
               stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="8" width="18" height="12" rx="4"></rect>
            <path d="M12 2v6"></path>
            <circle cx="12" cy="2" r="1.5" fill="currentColor"></circle>
            <circle cx="9" cy="14" r="1.2" fill="currentColor"></circle>
            <circle cx="15" cy="14" r="1.2" fill="currentColor"></circle>
          </svg>
        </div>

        <div>
          <div class="mc-chat-title"><?= htmlspecialchars(__('chat_title')) ?></div>
          <div class="mc-chat-status">
            <span class="mc-status-dot"></span>
            <?= htmlspecialchars(__('chat_status')) ?>
          </div>
        </div>

      </div>

      <div class="mc-chat-header-actions">

        <button type="button"
                id="medicare-chat-clear"
                class="mc-chat-hdr-btn"
                title="Nouvelle conversation"
                aria-label="Nouvelle conversation">↻</button>

        <button type="button"
                id="medicare-chat-close"
                class="mc-chat-hdr-btn"
                title="Fermer"
                aria-label="Fermer le chat">✕</button>

      </div>

    </header>

    <div id="medicare-chat-messages"
         class="mc-chat-messages"
         aria-live="polite"></div>

    <div id="medicare-chat-suggestions"
         class="mc-chat-suggestions"></div>

    <form id="medicare-chat-form"
          class="mc-chat-form"
          autocomplete="off">

      <input
        type="text"
        id="medicare-chat-input"
        class="mc-chat-input"
        placeholder="<?= htmlspecialchars(__('chat_placeholder')) ?>"
        maxlength="1000"
        required
      >

      <button type="submit"
              id="medicare-chat-send"
              class="mc-chat-send"
              aria-label="Envoyer">

        <svg width="18" height="18" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.2"
             stroke-linecap="round" stroke-linejoin="round"
             aria-hidden="true">
          <line x1="22" y1="2" x2="11" y2="13"></line>
          <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
        </svg>

      </button>

    </form>

  </section>

</div>

<script src="<?= $assetsUrl ?>/js/chatbot.js?v=<?= @filemtime(__DIR__ . '/../assets/js/chatbot.js') ?: 1 ?>" defer></script>
