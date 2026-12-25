<?php if ($isBack ?? false): ?>
        </main><!-- /.vx-main -->
    </div><!-- /.vx-layout-nosidebar -->
<?php else: ?>
        <footer class="app-footer">
            MEDLINK · Plateforme Médicale Tunisie — Module Rendez-vous, Carte des Cabinets, Calendrier, Secrétaire Clara &amp; IA Gemini
        </footer>
    </div><!-- /#contenu -->

    <!-- Bouton flottant Chatbot IA Gemini + Réclamation intégrée -->
    <button type="button" class="ai-floating-trigger" id="aiFloatingTrigger" title="Parler à MediBot (Gemini IA) ou déposer une réclamation">
        <i class="fa-solid fa-robot"></i>
        <span>Assistant IA Gemini</span>
    </button>

    <div class="ai-chat-popup" id="aiChatPopup" aria-hidden="true">
        <div class="ai-chat-header">
            <div>
                <strong><i class="fa-solid fa-sparkles"></i> MediBot · Assistant IA MEDLINK</strong>
                <small>Répond à toutes vos questions &amp; gère vos réclamations</small>
            </div>
            <button type="button" id="aiChatClose" class="ai-close-btn" title="Fermer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="ai-chat-tabs">
            <button type="button" class="ai-tab-btn active" data-tab="chat">
                <i class="fa-solid fa-comments"></i> Discussion IA
            </button>
            <button type="button" class="ai-tab-btn" data-tab="reclamation">
                <i class="fa-solid fa-triangle-exclamation"></i> Réclamation
            </button>
        </div>

        <!-- Onglet 1 : Chat IA Gemini -->
        <div id="aiTabChat">
            <div class="ai-chat-messages" id="aiChatMessages">
                <div class="ai-msg ai-bot">Bonjour ! Je suis MediBot, votre assistant IA intelligent MEDLINK. Posez-moi n'importe quelle question (symptômes, nutrition, psychologie, prise de rendez-vous ou conseils généraux), je vous réponds avec plaisir !</div>
            </div>
            <form class="ai-chat-input-form" id="aiChatForm">
                <input type="text" id="aiChatInput" placeholder="Posez votre question..." autocomplete="off">
                <button type="submit" class="module-btn module-btn-coral module-btn-sm">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>

        <!-- Onglet 2 : Problème ou Réclamation intégré dans le chatbot -->
        <div id="aiTabReclamation" class="ai-reclam-panel" style="display:none;">
            <p style="font-size:12px;color:#5B657A;margin-bottom:8px;">
                Signalez un problème ou une réclamation directement ici. L'administration MEDLINK la recevra aussitôt.
            </p>
            <form id="aiReclamationForm">
                <input type="text" id="recNom" placeholder="Votre nom complet *" required minlength="3">
                <input type="email" id="recEmail" placeholder="Votre adresse e-mail *" required>
                <input type="text" id="recZone" placeholder="Votre ville / zone (ex: Tunis)">
                <input type="text" id="recSujet" placeholder="Sujet de la réclamation *" required minlength="3">
                <textarea id="recDesc" rows="3" placeholder="Décrivez votre problème (min. 10 caractères) *" required minlength="10"></textarea>
                <div id="recFeedback" style="font-size:12px;margin-bottom:8px;display:none;"></div>
                <button type="submit" class="module-btn module-btn-coral module-btn-sm" style="width:100%;">
                    <i class="fa-solid fa-paper-plane"></i> Envoyer la réclamation
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<script src="Views/assets/js/i18n.js?v=1"></script>
<script src="Views/assets/js/app.js?v=5"></script>
</body>
</html>
