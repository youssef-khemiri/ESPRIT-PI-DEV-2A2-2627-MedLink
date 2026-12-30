<?php
namespace Models;

use PDO;
use Throwable;

/**
 * Bilans « Mon objectif poids » d'une personne (table bilan_objectif ; les états de santé sont retrouvés par jointure avec etat_sante).
 * Base unique : bilan_objectif.id_utilisateur est une clé étrangère vers users(id). Les coordonnées (nom, e-mail,
 * téléphone) ne sont jamais copiées dans le module : elles sont lues dans users (current_user() ou jointure).
 * Un utilisateur connecté ne voit que les bilans de SON compte (id_utilisateur). Un visiteur non connecté est reconnu
 * par le jeton du cookie (visiteur) et ne voit que les bilans anonymes ; ils reçoivent id_utilisateur à sa connexion (claim()).
 */
class Bilan {
    public function __construct(private PDO $db, private Journal $journal) {}

    private function visitor(): string { return $this->journal->visitorId(); }

    private function userId(): ?int { return $this->journal->userId(); }

    // Condition SQL « ce bilan est à moi » : mon compte si je suis connecté, sinon mon cookie (bilans anonymes seulement).
    // Le cookie est commun à tous les comptes d'un navigateur : il ne doit jamais donner accès aux bilans d'un compte.
    private function mine(string $t = ''): array { return $this->journal->ownerWhere($t); }

    /**
     * Rattache au compte connecté les bilans, réponses et repas enregistrés anonymement juste avant la connexion,
     * dans la même session (jamais ceux d'un autre visiteur du même navigateur lors d'une visite précédente).
     */
    public function claim(): void {
        $uid = $this->userId();
        if (!$uid || ($_SESSION['nutrition_anon_writer'] ?? '') !== $this->visitor()) return;
        foreach (['bilan_objectif', 'objectif_brouillon', 'journal_repas'] as $table) {
            $this->db->prepare("UPDATE $table SET id_utilisateur = ? WHERE visiteur = ? AND id_utilisateur IS NULL")->execute([$uid, $this->visitor()]);
        }
        // Une seule série de réponses par compte : on garde la plus récente.
        $s = $this->db->prepare('SELECT id_brouillon FROM objectif_brouillon WHERE id_utilisateur = ? ORDER BY date_maj DESC, id_brouillon DESC');
        $s->execute([$uid]);
        $old = array_slice($s->fetchAll(PDO::FETCH_COLUMN), 1);
        if ($old) $this->db->prepare('DELETE FROM objectif_brouillon WHERE id_brouillon IN (' . implode(',', array_map('intval', $old)) . ')')->execute();
        unset($_SESSION['nutrition_anon_writer']);
    }

    /** États de santé du dernier bilan de la personne (pour les lui reproposer quand elle revient). */
    public function lastStateIds(): array {
        [$where, $params] = $this->mine();
        $s = $this->db->prepare("SELECT etats_ids FROM bilan_objectif WHERE $where ORDER BY date_bilan DESC, id_bilan DESC LIMIT 1");
        $s->execute($params);
        $ids = array_map('intval', explode(',', (string)$s->fetchColumn()));
        return array_values(array_filter($ids, fn($id) => $id > 0));
    }

    /** Prochain rendez-vous du compte avec un nutritionniste (module Rendez-vous), ou null. */
    public function nutritionistAppointment(): ?array {
        $uid = $this->userId();
        if (!$uid) return null;
        $s = $this->db->prepare("SELECT c.date_rdv, c.heure_rdv, r.prenom, r.nom FROM consultations c
            JOIN roles_medicaux r ON r.id = c.role_medical_id
            WHERE c.user_id = ? AND r.role_type = 'Nutritionniste' AND c.date_rdv >= CURDATE() AND c.statut <> 'annulee'
            ORDER BY c.date_rdv, c.heure_rdv LIMIT 1");
        $s->execute([$uid]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Toutes les demandes du compte auprès d'un nutritionniste, les plus récentes d'abord. */
    public function nutritionistRequests(): array {
        $uid = $this->userId();
        if (!$uid) return [];
        $s = $this->db->prepare("SELECT c.id, c.date_rdv, c.heure_rdv, c.type_consultation, c.motif, c.statut, c.created_at,
                r.prenom, r.nom, r.service, r.localisation, r.tarif, r.photo
            FROM consultations c JOIN roles_medicaux r ON r.id = c.role_medical_id
            WHERE c.user_id = ? AND r.role_type = 'Nutritionniste' ORDER BY c.created_at DESC, c.id DESC");
        $s->execute([$uid]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Coordonnées de la personne : celles de son compte (table users), vides pour un visiteur anonyme.
     * @return array{nom:string, prenom:string, email:string, telephone:string, age:int, complet:string, compte:bool}
     */
    public function identity(): array {
        $u = function_exists('current_user') ? current_user() : null;
        $nom = trim((string)($u['nom'] ?? '')); $prenom = trim((string)($u['prenom'] ?? ''));
        return [
            'nom' => $nom, 'prenom' => $prenom, 'email' => (string)($u['email'] ?? ''), 'telephone' => (string)($u['telephone'] ?? ''),
            'age' => (int)($u['age'] ?? 0), 'complet' => trim($prenom . ' ' . $nom), 'compte' => (bool)$u,
        ];
    }

    public function save(array $form, array $plan, array $analysis, array $stateIds, array $stateNames): int {
        $json = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $uid = $this->userId();
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare(
                'INSERT INTO bilan_objectif (visiteur, id_utilisateur, sexe, age, taille_cm, poids_kg, poids_cible_kg, objectif, rythme,
                    activite, grossesse, regime, repas_par_jour, allergies, notes, etats_ids, ia_demandee, source_analyse, imc, mode_plan, calories_cibles, besoins, analyse)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $this->journal->markAnonymousWrite();
            $s->execute([
                $this->journal->ownerKey(), $uid,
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

    /**
     * Réponses sauvegardées du questionnaire (table objectif_brouillon), avant ou après l'analyse.
     * @return array{form:array, id_bilan:?int}|null id_bilan = bilan produit par ces réponses (null tant qu'elles n'ont pas été analysées)
     */
    public function draft(): ?array {
        [$where, $params] = $this->mine();
        $s = $this->db->prepare("SELECT reponses, id_bilan FROM objectif_brouillon WHERE $where ORDER BY date_maj DESC, id_brouillon DESC LIMIT 1");
        $s->execute($params);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        $form = $row ? json_decode((string)$row['reponses'], true) : null;
        return is_array($form) ? ['form' => $form, 'id_bilan' => $row['id_bilan'] !== null ? (int)$row['id_bilan'] : null] : null;
    }

    /** Enregistre (en remplaçant les précédentes) les réponses de la personne. */
    public function saveDraft(array $form, ?int $idBilan = null): void {
        $json = json_encode($form, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $this->clearDraft();
        $this->journal->markAnonymousWrite();
        $this->db->prepare('INSERT INTO objectif_brouillon (visiteur, id_utilisateur, id_bilan, reponses) VALUES (?, ?, ?, ?)')
            ->execute([$this->journal->ownerKey(), $this->userId(), $idBilan, $json]);
    }

    /** Indique que les réponses sauvegardées ont donné ce bilan. */
    public function markDraftAnalysed(int $idBilan): void {
        [$where, $params] = $this->mine();
        $this->db->prepare("UPDATE objectif_brouillon SET id_bilan = ? WHERE $where")->execute(array_merge([$idBilan], $params));
    }

    public function clearDraft(): void {
        [$where, $params] = $this->mine();
        $this->db->prepare("DELETE FROM objectif_brouillon WHERE $where")->execute($params);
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
