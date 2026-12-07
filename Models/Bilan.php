<?php
namespace Models;

use PDO;
use Throwable;

/**
 * Bilans « Mon objectif poids » d'une personne (table bilan_objectif ; les états de santé sont retrouvés par jointure avec etat_sante).
 * La personne est reconnue par le jeton du cookie (visiteur). Quand le module Utilisateurs sera branché,
 * current_user() (config.php) fournit son compte : les bilans reçoivent alors id_utilisateur (claim()) et
 * le nom/les coordonnées affichés sur le bilan viennent du compte.
 */
class Bilan {
    public function __construct(private PDO $db, private Journal $journal) {}

    private function visitor(): string { return $this->journal->visitorId(); }

    private function userId(): ?int {
        $u = function_exists('current_user') ? current_user() : null;
        return $u ? (int)$u['id'] : null;
    }

    // Condition SQL « ce bilan est à moi » : même cookie, ou même compte utilisateur.
    private function mine(string $t = ''): array {
        return ["({$t}visiteur = ? OR ({$t}id_utilisateur IS NOT NULL AND {$t}id_utilisateur = ?))", [$this->visitor(), $this->userId() ?? 0]];
    }

    /** Rattache au compte connecté les bilans et le journal créés avant la connexion (sans effet tant que current_user() renvoie null). */
    public function claim(): void {
        $uid = $this->userId();
        if (!$uid) return;
        foreach (['bilan_objectif', 'journal_repas'] as $table) {
            $this->db->prepare("UPDATE $table SET id_utilisateur = ? WHERE visiteur = ? AND id_utilisateur IS NULL")->execute([$uid, $this->visitor()]);
        }
    }

    /**
     * Coordonnées à afficher : celles du compte connecté, sinon celles saisies sur le bilan.
     * @return array{nom:string, prenom:string, email:string, telephone:string, complet:string, compte:bool}
     */
    public function identity(?array $row = null): array {
        $u = function_exists('current_user') ? current_user() : null;
        $src = $u ?: ($row ?? []);
        $nom = trim((string)($src['nom'] ?? '')); $prenom = trim((string)($src['prenom'] ?? ''));
        return [
            'nom' => $nom, 'prenom' => $prenom, 'email' => (string)($src['email'] ?? ''), 'telephone' => (string)($src['telephone'] ?? ''),
            'complet' => trim($prenom . ' ' . $nom), 'compte' => (bool)$u,
        ];
    }

    public function save(array $form, array $plan, array $analysis, array $stateIds, array $stateNames, array $contact): int {
        $json = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $uid = $this->userId();
        if ($uid) $contact = $this->identity();
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare(
                'INSERT INTO bilan_objectif (visiteur, id_utilisateur, nom, prenom, email, telephone, sexe, age, taille_cm, poids_kg, poids_cible_kg, objectif, rythme,
                    activite, grossesse, regime, repas_par_jour, allergies, notes, etats_ids, ia_demandee, source_analyse, imc, mode_plan, calories_cibles, besoins, analyse)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute([
                $this->visitor(), $uid, $contact['nom'] ?: null, $contact['prenom'] ?: null, $contact['email'] ?: null, $contact['telephone'] ?: null,
                $form['sexe'], $form['age'], $form['taille'], $form['poids'], $form['cible'], $form['objectif'], $form['rythme'],
                $form['activite'], $form['grossesse'] ? 1 : 0, $form['regime'], $form['repas'], $form['allergies'], $form['notes'],
                mb_substr(implode(',', array_map('intval', $stateIds)), 0, 255), $form['ia'] ? 1 : 0, $analysis['source'] === 'ia' ? 'ia' : 'local',
                $plan['imc'], $plan['mode'], $plan['kcal'], $json($plan), $json($analysis),
            ]);
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Bilans de la personne, du plus récent au plus ancien (sans les gros champs JSON). */
    public function all(): array {
        [$where, $params] = $this->mine();
        $s = $this->db->prepare("SELECT id_bilan, date_bilan, poids_kg, objectif, calories_cibles, mode_plan, source_analyse FROM bilan_objectif WHERE $where ORDER BY date_bilan DESC, id_bilan DESC LIMIT 30");
        $s->execute($params);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Un bilan de la personne (id null = le plus récent), décodé ; null s'il n'existe pas ou n'est pas à elle. */
    public function get(?int $id = null): ?array {
        [$where, $params] = $this->mine("b.");
        if ($id) { $where .= ' AND b.id_bilan = ?'; $params[] = $id; }
        // Jointure bilan_objectif ↔ etat_sante : les états du bilan sont ceux dont l'id figure dans etats_ids.
        $s = $this->db->prepare(
            "SELECT b.*, GROUP_CONCAT(e.type_maladie ORDER BY e.type_maladie SEPARATOR '||') AS etats_noms
               FROM bilan_objectif b
          LEFT JOIN etat_sante e ON FIND_IN_SET(e.id_etat_sante, b.etats_ids)
              WHERE $where
           GROUP BY b.id_bilan
           ORDER BY b.date_bilan DESC, b.id_bilan DESC LIMIT 1"
        );
        $s->execute($params);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $row['etats'] = ($row['etats_noms'] ?? '') !== '' ? explode('||', $row['etats_noms']) : [];
        $row['plan'] = json_decode((string)$row['besoins'], true);
        $row['analysis'] = json_decode((string)$row['analyse'], true);
        if (!is_array($row['plan']) || !is_array($row['analysis'])) return null;
        return $row;
    }

    public function delete(int $id): void {
        [$where, $params] = $this->mine();
        $params[] = $id;
        $this->db->prepare("DELETE FROM bilan_objectif WHERE $where AND id_bilan = ?")->execute($params);
    }
}
