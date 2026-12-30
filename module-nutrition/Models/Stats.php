<?php
namespace Models;

use PDO;

/**
 * Chiffres du tableau de bord (Back Office) et liste des bilans « Mon objectif poids ».
 * Lecture seule : aucune donnée n'est modifiée ici.
 */
class Stats {
    public function __construct(private PDO $db) {}

    private function one(string $sql, array $p = []): int {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return (int)$s->fetchColumn();
    }

    public function recipes(): int { return $this->one('SELECT COUNT(*) FROM recette'); }
    public function bilans(): int { return $this->one('SELECT COUNT(*) FROM bilan_objectif'); }
    public function journalEntries(): int { return $this->one('SELECT COUNT(*) FROM journal_repas'); }

    /** Nombre de lignes par jour sur les $days derniers jours (le plus ancien d'abord), jours vides inclus. */
    private function perDay(string $table, string $col, int $days): array {
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) $out[date('Y-m-d', strtotime("-$i day"))] = 0;
        $s = $this->db->prepare("SELECT DATE($col) d, COUNT(*) n FROM $table WHERE $col >= ? GROUP BY DATE($col)");
        $s->execute([array_key_first($out) . ' 00:00:00']);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) if (isset($out[$r['d']])) $out[$r['d']] = (int)$r['n'];
        return array_values($out);
    }
    public function bilansPerDay(int $days = 7): array { return $this->perDay('bilan_objectif', 'date_bilan', $days); }
    public function journalPerDay(int $days = 7): array { return $this->perDay('journal_repas', 'date_ajout', $days); }

    /** @return array{perdre:int, maintenir:int, prendre:int} */
    public function byGoal(): array {
        $out = ['perdre' => 0, 'maintenir' => 0, 'prendre' => 0];
        foreach ($this->db->query('SELECT objectif, COUNT(*) n FROM bilan_objectif GROUP BY objectif')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($out[$r['objectif']])) $out[$r['objectif']] = (int)$r['n'];
        }
        return $out;
    }

    /** @return array{ia:int, local:int} */
    public function bySource(): array {
        $out = ['ia' => 0, 'local' => 0];
        foreach ($this->db->query('SELECT source_analyse, COUNT(*) n FROM bilan_objectif GROUP BY source_analyse')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($out[$r['source_analyse']])) $out[$r['source_analyse']] = (int)$r['n'];
        }
        return $out;
    }

    /**
     * Bilans par état de santé : jointure bilan_objectif ↔ etat_sante (FIND_IN_SET sur etats_ids).
     * @return array<int, array{id:int, name:string, count:int}> tous les états, même sans bilan
     */
    public function bilansByCondition(): array {
        $rows = $this->db->query(
            'SELECT e.id_etat_sante id, e.type_maladie name, COUNT(b.id_bilan) n
               FROM etat_sante e
          LEFT JOIN bilan_objectif b ON FIND_IN_SET(e.id_etat_sante, b.etats_ids)
           GROUP BY e.id_etat_sante, e.type_maladie
           ORDER BY n DESC, e.type_maladie'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'count' => (int)$r['n']], $rows);
    }

    /** Derniers bilans avec leurs états (jointure) — pour le tableau de bord. */
    public function latestBilans(int $limit = 6): array {
        return $this->bilansList($limit);
    }

    /** Liste des bilans, du plus récent au plus ancien, avec le nom des états de santé (jointure). */
    public function bilansList(int $limit = 200): array {
        $s = $this->db->prepare(
            "SELECT b.id_bilan, b.date_bilan, b.visiteur, b.id_utilisateur,
                    u.first_name AS prenom, u.last_name AS nom, u.email, u.phone AS telephone, b.sexe, b.age, b.poids_kg, b.poids_cible_kg,
                    b.objectif, b.imc, b.calories_cibles, b.source_analyse,
                    GROUP_CONCAT(e.type_maladie ORDER BY e.type_maladie SEPARATOR '||') AS etats
               FROM bilan_objectif b
          LEFT JOIN etat_sante e ON FIND_IN_SET(e.id_etat_sante, b.etats_ids)
          LEFT JOIN users u ON u.id = b.id_utilisateur
           GROUP BY b.id_bilan
           ORDER BY b.date_bilan DESC, b.id_bilan DESC
              LIMIT " . (int)$limit
        );
        $s->execute();
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) $r['etats'] = ($r['etats'] ?? '') !== '' ? explode('||', $r['etats']) : [];
        return $rows;
    }

    /** Plus grand numéro de bilan enregistré (0 s'il n'y en a pas). */
    public function lastBilanId(): int { return $this->one('SELECT COALESCE(MAX(id_bilan), 0) FROM bilan_objectif'); }

    /**
     * Bilans arrivés après le numéro $seenId (notification de la cloche).
     * @return array{count:int, items:array} nombre total de nouveaux bilans et les 5 plus récents
     */
    public function bilansSince(int $seenId): array {
        $count = $this->one('SELECT COUNT(*) FROM bilan_objectif WHERE id_bilan > ?', [$seenId]);
        $items = [];
        if ($count) {
            $s = $this->db->prepare('SELECT b.id_bilan, b.date_bilan, b.sexe, b.age, b.poids_kg, b.objectif, u.first_name AS prenom, u.last_name AS nom
                   FROM bilan_objectif b LEFT JOIN users u ON u.id = b.id_utilisateur WHERE b.id_bilan > ? ORDER BY b.id_bilan DESC LIMIT 5');
            $s->execute([$seenId]);
            $items = $s->fetchAll(PDO::FETCH_ASSOC);
        }
        return ['count' => $count, 'items' => $items];
    }

    /** Supprime un bilan (administration). */
    public function deleteBilan(int $id): bool {
        return $this->db->prepare('DELETE FROM bilan_objectif WHERE id_bilan = ?')->execute([$id]);
    }
}
