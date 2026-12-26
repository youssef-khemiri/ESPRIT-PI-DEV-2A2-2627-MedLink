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

    /* ---------- Back Office : gestion des recettes ---------- */

    /** Toutes les recettes avec leur état de santé et leur nombre d'ingrédients (liste du Back Office). */
    public function adminAll(): array {
        return $this->db->query(
            'SELECT r.id_recette, r.id_etat_sante, r.titre, r.description, r.duree_minutes, r.portions, r.image_path, e.type_maladie,
                    (SELECT COUNT(*) FROM recette_ingredient i WHERE i.id_recette = r.id_recette) AS nb_ingredients
               FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante
           ORDER BY e.type_maladie, r.titre'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM recette')->fetchColumn();
    }

    /** Une recette avec ses ingrédients et ses étapes, ou null. */
    public function find(int $id): ?array {
        $s = $this->db->prepare('SELECT r.*, e.type_maladie FROM recette r JOIN etat_sante e ON e.id_etat_sante = r.id_etat_sante WHERE r.id_recette = ?');
        $s->execute([$id]);
        $rows = $this->hydrate($s->fetchAll(PDO::FETCH_ASSOC));
        return $rows[0] ?? null;
    }

    /** Vrai si un autre repas du même état de santé porte déjà ce titre (clé unique id_etat_sante + titre). */
    public function titleTaken(int $stateId, string $title, int $exceptId = 0): bool {
        $s = $this->db->prepare('SELECT 1 FROM recette WHERE id_etat_sante = ? AND titre = ? AND id_recette <> ?');
        $s->execute([$stateId, $title, $exceptId]);
        return (bool)$s->fetchColumn();
    }

    /**
     * Ajoute une recette et ses ingrédients (une seule transaction).
     * $d : id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes
     * $ingredients : liste de [nom, quantite, icone]
     */
    public function create(array $d, array $ingredients): int {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO recette (id_etat_sante, titre, description, bienfaits, duree_minutes, portions, image_path, etapes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$d['id_etat_sante'], $d['titre'], $d['description'], $d['bienfaits'], $d['duree_minutes'], $d['portions'], $d['image_path'], $d['etapes']]);
            $id = (int)$this->db->lastInsertId();
            $this->saveIngredients($id, $ingredients);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Modifie une recette et remplace ses ingrédients. */
    public function update(int $id, array $d, array $ingredients): void {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE recette SET id_etat_sante = ?, titre = ?, description = ?, bienfaits = ?, duree_minutes = ?, portions = ?, image_path = ?, etapes = ?
                  WHERE id_recette = ?'
            )->execute([$d['id_etat_sante'], $d['titre'], $d['description'], $d['bienfaits'], $d['duree_minutes'], $d['portions'], $d['image_path'], $d['etapes'], $id]);
            $this->db->prepare('DELETE FROM recette_ingredient WHERE id_recette = ?')->execute([$id]);
            $this->saveIngredients($id, $ingredients);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Supprime une recette (ses ingrédients et ses entrées de journal partent avec elle : ON DELETE CASCADE). */
    public function delete(int $id): bool {
        return $this->db->prepare('DELETE FROM recette WHERE id_recette = ?')->execute([$id]);
    }

    private function saveIngredients(int $id, array $ingredients): void {
        $s = $this->db->prepare('INSERT INTO recette_ingredient (id_recette, nom, quantite, icone, ordre) VALUES (?, ?, ?, ?, ?)');
        foreach (array_values($ingredients) as $i => [$nom, $qte, $icone]) {
            $s->execute([$id, $nom, $qte !== '' ? $qte : null, $icone !== '' ? $icone : null, $i + 1]);
        }
    }

    /** Mini-photos d'ingrédients disponibles (Views/assets/img/ingredients/*.webp) : liste de noms triée. */
    public static function icons(): array {
        $out = [];
        foreach (glob(__DIR__ . '/../Views/assets/img/ingredients/*.webp') ?: [] as $f) {
            $name = basename($f, '.webp');
            if (preg_match('/^[a-z0-9_-]{1,30}$/', $name)) $out[] = $name;
        }
        sort($out);
        return $out;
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
