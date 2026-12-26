<?php
namespace Models;

use PDO;

// Journal alimentaire : repas choisis par une personne. Connectée, elle est reconnue par son compte (id_utilisateur) ;
// anonyme, par un jeton aléatoire (cookie), ce qui permet de retrouver son journal à chaque visite sans compte.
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

    /** Compte connecté (projet Utilisateurs), null pour un visiteur anonyme. */
    public function userId(): ?int {
        $u = function_exists('current_user') ? current_user() : null;
        return $u ? (int)$u['id'] : null;
    }

    /**
     * Valeur de la colonne « visiteur » pour une nouvelle ligne : le jeton du cookie pour un visiteur anonyme,
     * une clé propre au compte pour un utilisateur connecté (le cookie est partagé par tous les comptes d'un même navigateur).
     */
    public function ownerKey(): string {
        $uid = $this->userId();
        return $uid ? md5('medlink-user:' . $uid) : $this->visitorId();
    }

    /**
     * Condition SQL « cette ligne est à la personne » : son compte si elle est connectée,
     * sinon le jeton du cookie, mais seulement pour les lignes anonymes (jamais celles d'un compte).
     */
    public function ownerWhere(string $t = ''): array {
        $uid = $this->userId();
        return $uid ? ["{$t}id_utilisateur = ?", [$uid]] : ["({$t}visiteur = ? AND {$t}id_utilisateur IS NULL)", [$this->visitorId()]];
    }

    /** Note qu'un visiteur anonyme a enregistré des données pendant cette session (elles seront rattachées à sa connexion). */
    public function markAnonymousWrite(): void {
        if (!$this->userId() && session_status() === PHP_SESSION_ACTIVE) $_SESSION['nutrition_anon_writer'] = $this->visitorId();
    }

    // Entrées du journal de la personne [id_recette, date_ajout], la plus récente en premier.
    public function entries(): array {
        [$where, $params] = $this->ownerWhere();
        $s = $this->db->prepare("SELECT id_recette, MAX(date_ajout) AS date_ajout FROM journal_repas WHERE $where GROUP BY id_recette ORDER BY date_ajout DESC, MAX(id_journal) DESC");
        $s->execute($params);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function add(int $recipeId): bool {
        $uid = $this->userId();
        if ($uid) {
            // Un repas n'apparaît qu'une fois dans le journal d'un compte.
            $s = $this->db->prepare('INSERT IGNORE INTO journal_repas (visiteur, id_utilisateur, id_recette)
                                     SELECT ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM journal_repas WHERE id_utilisateur = ? AND id_recette = ?)');
            return $s->execute([$this->ownerKey(), $uid, $recipeId, $uid, $recipeId]);
        }
        $this->markAnonymousWrite();
        $s = $this->db->prepare('INSERT IGNORE INTO journal_repas (visiteur, id_recette) VALUES (?, ?)');
        return $s->execute([$this->visitorId(), $recipeId]);
    }

    public function remove(int $recipeId): bool {
        [$where, $params] = $this->ownerWhere();
        $params[] = $recipeId;
        return $this->db->prepare("DELETE FROM journal_repas WHERE $where AND id_recette = ?")->execute($params);
    }
}
