<?php
namespace Models;

use PDO;

// Journal alimentaire : repas choisis par un visiteur. Le visiteur est reconnu par un jeton aléatoire (cookie),
// ce qui permet de retrouver son journal à chaque visite sans compte.
class Journal {
    private const COOKIE = 'nutrition_visiteur';

    public function __construct(private PDO $db) {}

    // Jeton du visiteur (créé et envoyé en cookie la première fois). À appeler avant toute sortie HTML.
    public function visitorId(): string {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token)) return $token;
        $token = bin2hex(random_bytes(16));
        if (!headers_sent()) {
            setcookie(self::COOKIE, $token, [
                'expires' => time() + 60 * 60 * 24 * 365,
                'path' => BASE_URL . '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE[self::COOKIE] = $token;
        return $token;
    }

    // Entrées du journal [id_recette, date_ajout], la plus récente en premier.
    public function entries(string $visitor): array {
        $s = $this->db->prepare('SELECT id_recette, date_ajout FROM journal_repas WHERE visiteur = ? ORDER BY date_ajout DESC, id_journal DESC');
        $s->execute([$visitor]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function add(string $visitor, int $recipeId): bool {
        $s = $this->db->prepare('INSERT IGNORE INTO journal_repas (visiteur, id_recette) VALUES (?, ?)');
        return $s->execute([$visitor, $recipeId]);
    }

    public function remove(string $visitor, int $recipeId): bool {
        $s = $this->db->prepare('DELETE FROM journal_repas WHERE visiteur = ? AND id_recette = ?');
        return $s->execute([$visitor, $recipeId]);
    }
}
