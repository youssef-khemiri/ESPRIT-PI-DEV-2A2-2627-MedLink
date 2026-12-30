<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/chatbot.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/chatbot.css') ?>">

<div class="ml-chat-fab-wrap">
  <button type="button" class="ml-chat-fab-label" onclick="document.getElementById('mlChatFab').click()">
    Besoin d'aide ? Posez une question
  </button>
  <button type="button" id="mlChatFab" class="ml-chat-fab" aria-label="Ouvrir l'assistant IA MEDLINK" title="Assistant IA MEDLINK">
    <i class="fas fa-comment-alt"></i>
    <span class="ml-chat-fab-badge">IA</span>
  </button>
</div>

<section id="mlChatBox" class="ml-chat-box" aria-label="Assistant IA MEDLINK">
  <header class="ml-chat-header">
    <div class="ml-chat-header-title">
      <i class="fas fa-robot"></i>
      <div>
        <strong>Assistant IA MEDLINK</strong>
        <span>Posez-moi n'importe quelle question</span>
      </div>
    </div>
    <button type="button" id="mlChatClose" class="ml-chat-close" aria-label="Fermer">&times;</button>
  </header>

  <div id="mlChatMessages" class="ml-chat-messages">
    <div class="ml-chat-msg bot">Bonjour ! Je suis l'assistant IA MEDLINK. Comment puis-je vous aider aujourd'hui ?</div>
  </div>

  <form id="mlChatForm" class="ml-chat-form" data-endpoint="<?= BASE_URL ?>/controllers/ChatController.php">
    <input type="text" id="mlChatInput" placeholder="Écrivez votre question..." autocomplete="off" required>
    <button type="submit" aria-label="Envoyer"><i class="fas fa-paper-plane"></i></button>
  </form>
</section>

<script src="<?= BASE_URL ?>/views/assets/chatbot.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/chatbot.js') ?>"></script>
