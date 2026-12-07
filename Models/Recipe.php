<?php
namespace Models;

use PDO;

// Repas (table recette) et leurs ingrédients (table recette_ingredient), reliés à un état de santé.
class Recipe {
    public function __construct(private PDO $db) {}

    // Repas des états donnés, regroupés par id d'état : [id_etat_sante => [recette + 'ingredients' + 'etapes_liste']].
    public function byStates(array $stateIds): array {
        $stateIds = array_values(array_filter(array_map('intval', $stateIds), fn($i) => $i > 0));
        if (!$stateIds) return [];
        $in = implode(',', array_fill(0, count($stateIds), '?'));
        $s = $this->db->prepare("SELECT * FROM recette WHERE id_etat_sante IN ($in) ORDER BY id_recette");
        $s->execute($stateIds);
        $out = [];
        foreach ($this->hydrate($s->fetchAll(PDO::FETCH_ASSOC)) as $r) {
            $out[(int)$r['id_etat_sante']][] = $r;
        }
        return $out;
    }

    // Repas du journal d'un visiteur (le plus récemment ajouté en premier).
    public function forJournal(array $recipeIds): array {
        $recipeIds = array_values(array_filter(array_map('intval', $recipeIds), fn($i) => $i > 0));
        if (!$recipeIds) return [];
        $in = implode(',', array_fill(0, count($recipeIds), '?'));
        $s = $this->db->prepare(
            "SELECT r.*, e.type_maladie FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.id_recette IN ($in)"
        );
        $s->execute($recipeIds);
        $byId = [];
        foreach ($this->hydrate($s->fetchAll(PDO::FETCH_ASSOC)) as $r) $byId[(int)$r['id_recette']] = $r;
        return $byId;
    }

    public function exists(int $id): bool {
        $s = $this->db->prepare('SELECT 1 FROM recette WHERE id_recette = ?');
        $s->execute([$id]);
        return (bool)$s->fetchColumn();
    }

    // Ajoute les ingrédients et la liste des étapes à chaque ligne de recette.
    private function hydrate(array $rows): array {
        if (!$rows) return [];
        $ids = array_map(fn($r) => (int)$r['id_recette'], $rows);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $s = $this->db->prepare("SELECT id_recette, nom, quantite, icone FROM recette_ingredient WHERE id_recette IN ($in) ORDER BY ordre, id_ingredient");
        $s->execute($ids);
        $ing = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $row) $ing[(int)$row['id_recette']][] = $row;
        foreach ($rows as &$r) {
            $r['ingredients'] = $ing[(int)$r['id_recette']] ?? [];
            $r['etapes_liste'] = array_values(array_filter(
                array_map('trim', preg_split('/\R/u', (string)$r['etapes'])),
                fn($l) => $l !== ''
            ));
        }
        return $rows;
    }

    // Mini photo réelle d'un ingrédient (192×192, Views/assets/img/ingredients/<icone>.webp), sinon null.
    public static function iconUrl(?string $icon): ?string {
        $icon = (string)$icon;
        if (!preg_match('/^[a-z0-9_-]{1,30}$/', $icon)) return null;
        $file = __DIR__ . '/../Views/assets/img/ingredients/' . $icon . '.webp';
        return is_file($file) ? BASE_URL . '/Views/assets/img/ingredients/' . $icon . '.webp' : null;
    }
}
