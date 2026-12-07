<?php $aiChat = GEMINI_API_KEY !== ''; $chatName = $aiChat ? 'Assistant IA nutrition' : 'Assistant nutrition'; ?>
<!-- ===== <?= e($chatName) ?> ===== -->
<div class="fo-chat" id="fo-chat" data-endpoint="<?= e(BASE_URL) ?>/chat" data-add-endpoint="<?= e(BASE_URL) ?>/health/store" hidden>
  <button type="button" class="fo-chat-launcher" id="fo-chat-launcher" aria-expanded="false" aria-controls="fo-chat-panel">
    <i class="fas <?= $aiChat ? 'fa-wand-magic-sparkles' : 'fa-comment-medical' ?>" aria-hidden="true"></i>
    <span><?= e($chatName) ?></span>
  </button>

  <section class="fo-chat-panel" id="fo-chat-panel" role="dialog" aria-modal="false" aria-labelledby="fo-chat-title" hidden>
    <header class="fo-chat-head">
      <div class="fo-chat-avatar" aria-hidden="true"><i class="fas <?= $aiChat ? 'fa-wand-magic-sparkles' : 'fa-leaf' ?>"></i></div>
      <div class="fo-chat-headtext">
        <h2 id="fo-chat-title">Assistant nutrition<?php if ($aiChat): ?> <span class="fo-chat-ai">IA</span><?php endif; ?></h2>
        <p><?= $aiChat ? 'Propulsé par Google Gemini · basé sur les conseils du site' : 'Répond à partir des conseils du module' ?></p>
      </div>
      <button type="button" class="fo-chat-iconbtn" id="fo-chat-reset" aria-label="Nouvelle conversation" title="Nouvelle conversation"><i class="fas fa-rotate-right" aria-hidden="true"></i></button>
      <button type="button" class="fo-chat-iconbtn" id="fo-chat-close" aria-label="Fermer l'assistant" title="Fermer"><i class="fas fa-xmark" aria-hidden="true"></i></button>
    </header>

    <div class="fo-chat-log" id="fo-chat-log" role="log" aria-live="polite" aria-label="Conversation"></div>
    <div class="fo-chat-chips" id="fo-chat-chips"></div>

    <form class="fo-chat-form" id="fo-chat-form" autocomplete="off">
      <label for="fo-chat-input" class="fo-sr">Votre question</label>
      <input type="text" id="fo-chat-input" maxlength="500" placeholder="Posez une question sur l'alimentation…" enterkeyhint="send">
      <button type="submit" class="fo-chat-send" aria-label="Envoyer"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
    </form>
    <p class="fo-chat-disclaimer"><?= $aiChat ? 'Réponses générées par une IA (Google Gemini), pouvant comporter des erreurs. ' : '' ?>Informations générales, non médicales. En cas d'urgence, appelez le 112.</p>
  </section>
</div>
