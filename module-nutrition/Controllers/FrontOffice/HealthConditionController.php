<?php
namespace Controllers\FrontOffice;

use Controllers\Controller;
use Models\Advice;
use Models\HealthCondition;
use Models\Journal;
use Models\Recipe;

class HealthConditionController extends Controller {
    public function __construct(
        private Advice $advice,
        private HealthCondition $conditions,
        private Recipe $recipes,
        private Journal $journal
    ) {}

    private function ensureSession(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['front_selected_health_ids']) || !is_array($_SESSION['front_selected_health_ids'])) {
            $_SESSION['front_selected_health_ids'] = [];
        }
    }

    public function index(): void {
        $this->ensureSession();
        $available = $this->conditions->all();
        $availableById = [];
        foreach ($available as $condition) {
            $availableById[(int)$condition['id_etat_sante']] = $condition;
        }

        // États choisis par le visiteur (gardés en session : les mêmes sont utilisés par « Mon objectif poids » et l'assistant).
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $_SESSION['front_selected_health_ids']),
            fn($id) => $id > 0 && isset($availableById[$id])
        )));
        $ids = $this->conditions->exclusive($ids);
        $_SESSION['front_selected_health_ids'] = $ids;

        $allAdvice = $this->advice->all();
        $selectedConditions = [];
        foreach ($ids as $id) {
            $condition = $availableById[$id];
            $condition['conseils'] = array_values(array_filter(
                $allAdvice,
                fn($item) => mb_strtolower(trim($item['type_maladie'])) === mb_strtolower(trim($condition['type_maladie']))
            ));
            $selectedConditions[] = $condition;
        }

        // « Astuces » : 3 conseils tirés au sort, de préférence d'états différents (parmi les états choisis s'il y en a).
        $pool = $selectedConditions ? array_merge(...array_column($selectedConditions, 'conseils')) : $allAdvice;
        shuffle($pool);
        $tips = [];
        $seenStates = [];
        foreach ($pool as $item) {
            $key = mb_strtolower(trim($item['type_maladie']));
            if (isset($seenStates[$key])) continue;
            $seenStates[$key] = true;
            $tips[] = $item;
            if (count($tips) === 3) break;
        }
        foreach ($pool as $item) { // complète s'il y a moins de 3 états différents
            if (count($tips) >= 3) break;
            if (!in_array($item, $tips, true)) $tips[] = $item;
        }

        // Repas de chaque état choisi (avec ingrédients et étapes).
        $mealsByState = $this->recipes->byStates($ids);

        // Journal de la personne : repas qu'elle a choisis (son compte si elle est connectée, sinon le cookie).
        $entries = $this->journal->entries();
        $meals = $this->recipes->forJournal(array_column($entries, 'id_recette'));
        $journal = [];
        foreach ($entries as $entry) {
            $meal = $meals[(int)$entry['id_recette']] ?? null;
            if ($meal) $journal[] = $meal + ['date_ajout' => $entry['date_ajout']];
        }

        $this->view('FrontOffice/health_condition/index', [
            'mealsByState' => $mealsByState,
            'journal' => $journal,
            'journalIds' => array_map(fn($m) => (int)$m['id_recette'], $journal),
            'conditions' => $available,
            'selectedConditions' => $selectedConditions,
            'counts' => $this->advice->countByCondition(),
            'tips' => $tips,
            // Carte des magasins proches, sous « Ingrédients à prévoir ».
            'extraCss' => ['markets.css'],
            'extraJs' => ['markets.js'],
        ]);
    }

    // Ajoute un état de santé à la sélection du visiteur (le catalogue commun n'est jamais modifié).
    public function create(): void {
        $this->ensureSession();
        $id = (int)($_POST['id_etat_sante'] ?? 0);
        if ($id > 0 && $this->conditions->find($id) && !in_array($id, $_SESSION['front_selected_health_ids'], true)) {
            $_SESSION['front_selected_health_ids'][] = $id;
            $_SESSION['front_selected_health_ids'] = $this->conditions->exclusive($_SESSION['front_selected_health_ids']);
        }
        $this->redirect('/');
    }

    // Remplace un état de santé de la sélection par un autre.
    public function update(): void {
        $this->ensureSession();
        $oldId = (int)($_POST['ancien_id_etat_sante'] ?? 0);
        $newId = (int)($_POST['nouvel_id_etat_sante'] ?? 0);
        $selected = $_SESSION['front_selected_health_ids'];
        if ($newId > 0 && $this->conditions->find($newId) && in_array($oldId, $selected, true)) {
            if ($newId !== $oldId && !in_array($newId, $selected, true)) {
                $selected = array_map(fn($id) => $id === $oldId ? $newId : $id, $selected);
            }
            $_SESSION['front_selected_health_ids'] = $this->conditions->exclusive(array_values(array_unique($selected)));
        }
        $this->redirect('/');
    }

    // Retire un état de la sélection du visiteur (pas du catalogue MySQL).
    public function delete(): void {
        $this->ensureSession();
        $id = (int)($_POST['id_etat_sante'] ?? 0);
        $_SESSION['front_selected_health_ids'] = array_values(array_filter(
            $_SESSION['front_selected_health_ids'],
            fn($selectedId) => $selectedId !== $id
        ));
        $this->redirect('/');
    }

    // Kept so the historical /health/edit route still resolves (it just goes back home).
    public function edit(): void { $this->redirect('/'); }
}
