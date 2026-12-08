<?php
namespace Controllers\FrontOffice;

use Controllers\Controller;
use Models\ChatBot;

class ChatController extends Controller {
    private const MAX_LENGTH = 500;
    private const MAX_PER_MINUTE = 20;

    public function __construct(private ChatBot $bot) {}

    // POST /chat  (JSON) : {"init": true} pour l'accueil, {"message": "..."} pour une question.
    public function message(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();

        // Un navigateur ne peut envoyer du JSON vers un autre site sans autorisation : cela bloque les requêtes forgées.
        if (!str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $this->json(['error' => 'Requête invalide.'], 415);
        }
        $data = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($data)) $this->json(['error' => 'Requête invalide.'], 400);

        if (!$this->withinRateLimit()) {
            $this->json(['error' => 'Vous écrivez très vite. Patientez quelques secondes avant de réessayer.'], 429);
        }

        if (!empty($data['init'])) {
            unset($_SESSION['chat_history']); // nouvelle conversation : l'IA repart de zéro
            $out = $this->bot->greeting();
        } else {
            $message = trim((string)($data['message'] ?? ''));
            if ($message === '') $this->json(['error' => 'Écrivez votre question.'], 422);
            if (mb_strlen($message) > self::MAX_LENGTH) {
                $this->json(['error' => 'Message trop long (' . self::MAX_LENGTH . ' caractères maximum).'], 422);
            }
            $history = is_array($_SESSION['chat_history'] ?? null) ? $_SESSION['chat_history'] : [];
            $out = $this->bot->reply(
                $message,
                is_array($_SESSION['front_selected_health_ids'] ?? null) ? $_SESSION['front_selected_health_ids'] : [], // mêmes états que « Mon état de santé »
                isset($_SESSION['chat_last_state_id']) ? (int)$_SESSION['chat_last_state_id'] : null,
                $history
            );
            // Mémoire de la conversation (12 derniers messages) : l'IA s'en sert pour adapter ses réponses et ne pas se répéter.
            $reply = '';
            foreach ($out['blocks'] as $b) {
                if (($b['type'] ?? '') === 'text') $reply .= $b['text'] . "\n";
                elseif (($b['type'] ?? '') === 'advice') $reply .= '[fiche du site affichée : ' . $b['title'] . "]\n";
            }
            $history[] = ['role' => 'user', 'text' => $message];
            $history[] = ['role' => 'model', 'text' => mb_substr(trim($reply), 0, 900)];
            $_SESSION['chat_history'] = array_slice($history, -12);
        }

        $_SESSION['chat_last_state_id'] = $out['last_state_id'] ?? ($_SESSION['chat_last_state_id'] ?? null);
        unset($out['last_state_id']);
        $this->json($out);
    }

    private function withinRateLimit(): bool {
        $now = time();
        $hits = array_values(array_filter($_SESSION['chat_hits'] ?? [], fn($t) => $t > $now - 60));
        if (count($hits) >= self::MAX_PER_MINUTE) {
            $_SESSION['chat_hits'] = $hits;
            return false;
        }
        $hits[] = $now;
        $_SESSION['chat_hits'] = $hits;
        return true;
    }
}
