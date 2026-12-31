<?php
namespace Controllers\FrontOffice;

use Controllers\Controller;
use Models\GoalAdvisor;
use Models\HealthCondition;
use Models\Journal;
use Models\NutritionPlan;
use Models\Bilan;
use Models\Recipe;

// Page « Mon objectif poids » : questionnaire (perdre / prendre du poids), calcul des besoins et analyse par l'IA.
// Les bilans sont enregistrés en base : liés au compte (id_utilisateur) d'un utilisateur connecté, au cookie d'un visiteur anonyme ;
// les états de santé sont ceux choisis dans « Mon état de santé » (gardés en session).
class GoalController extends Controller {
    private const ACTIVITES = [
        1 => 'Sédentaire (peu ou pas d\'exercice)',
        2 => 'Légèrement actif (1 à 3 séances par semaine)',
        3 => 'Modérément actif (3 à 5 séances par semaine)',
        4 => 'Très actif (6 à 7 séances par semaine)',
        5 => 'Extrêmement actif (sport intense ou travail physique)',
    ];
    private const REGIMES = ['omnivore' => 'Omnivore', 'vegetarien' => 'Végétarien', 'vegetalien' => 'Végétalien'];
    private const MAX_ANALYSES = 6;     // par fenêtre de 10 minutes et par visiteur (limite les appels à l'IA)

    public function __construct(
        private HealthCondition $conditions,
        private Recipe $recipes,
        private Journal $journal,
        private Bilan $bilans,
        private GoalAdvisor $advisor
    ) {}

    private function session(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (empty($_SESSION['goal_csrf'])) $_SESSION['goal_csrf'] = bin2hex(random_bytes(16));
    }

    /** États de santé choisis par le visiteur (session) : [ids, noms, lignes complètes]. */
    private function selectedStates(): array {
        $byId = [];
        foreach ($this->conditions->all() as $c) $byId[(int)$c['id_etat_sante']] = $c;
        $chosen = is_array($_SESSION['front_selected_health_ids'] ?? null) ? $_SESSION['front_selected_health_ids'] : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $chosen), fn($id) => isset($byId[$id]))));
        $ids = $this->conditions->exclusive($ids);
        return [$ids, array_map(fn($id) => $byId[$id]['type_maladie'], $ids), array_map(fn($id) => $byId[$id], $ids), $byId];
    }

    // GET /demandes : les demandes de consultation envoyées aux nutritionnistes.
    public function requests(): void {
        $this->session();
        if (!function_exists('current_user') || !current_user()) {
            header('Location: ' . USERS_APP_URL . '/views/FrontOffice/login.php');
            exit;
        }
        $booked = (string)($_SESSION['nutrition_booked'] ?? '');
        unset($_SESSION['nutrition_booked']);
        $this->view('FrontOffice/goal/requests', [
            'pageTitle' => 'Mes demandes', 'frontPage' => 'demandes', 'extraCss' => ['goal.css'],
            'demandes' => $this->bilans->nutritionistRequests(), 'booked' => $booked,
        ]);
    }

    // GET /objectif  (?bilan=ID pour rouvrir un ancien bilan, ?modifier=1 pour modifier les réponses sauvegardées)
    public function show(): void {
        $this->session();
        [$ids, $names, $selectedConditions] = $this->selectedStates();

        // Réponses sauvegardées (brouillon). Une personne qui avait déjà un bilan avant cette fonction retrouve ses réponses.
        $draft = $this->bilans->draft();
        if (!$draft && empty($_SESSION['goal_blank']) && ($last = $this->bilans->get())) {
            $this->bilans->saveDraft($this->formFromBilan($last), (int)$last['id_bilan']);
            $draft = $this->bilans->draft();
        }

        // Bilan affiché : l'ancien bilan demandé, sinon celui produit par les réponses sauvegardées.
        $wanted = isset($_GET['bilan']) ? (int)$_GET['bilan'] : ($draft['id_bilan'] ?? null);
        $row = $wanted ? $this->bilans->get($wanted) : null;
        $identity = $this->bilans->identity();
        $result = $row ? [
            'id' => (int)$row['id_bilan'], 'plan' => $row['plan'], 'analysis' => $row['analysis'],
            'etats' => $row['etats'],
            'resume' => ['sexe' => $row['sexe'], 'age' => (int)$row['age'], 'taille' => (float)$row['taille_cm'], 'poids' => (float)$row['poids_kg'], 'objectif' => $row['objectif']],
            'at' => strtotime($row['date_bilan']),
        ] : null;

        // Réponses refusées à la sauvegarde : on rouvre le formulaire avec ce qui a été saisi.
        $posted = is_array($_SESSION['goal_form'] ?? null) ? $_SESSION['goal_form'] : null;
        unset($_SESSION['goal_form']);
        $errors = is_array($_SESSION['goal_errors'] ?? null) ? $_SESSION['goal_errors'] : [];
        unset($_SESSION['goal_errors']);

        $edit = $posted !== null || !$draft || isset($_GET['modifier']);
        $form = $posted ?? ($draft['form'] ?? []);

        $this->view('FrontOffice/goal/index', [
            'nutriRdv' => $this->bilans->nutritionistAppointment(),
            'frontPage' => 'goal',
            'extraCss' => ['goal.css'],
            'extraJs' => ['goal.js'],
            'selectedConditions' => $selectedConditions,
            'mealsByState' => $this->recipes->byStates($ids),
            'journal' => $this->journal->entries(),
            'identity' => $identity,
            'form' => $form,
            'saved' => $draft !== null,
            'edit' => $edit,
            'errors' => $errors,
            'result' => $result,
            'history' => $this->bilans->all(),
            'activites' => self::ACTIVITES,
            'regimes' => self::REGIMES,
            'csrf' => $_SESSION['goal_csrf'],
            'aiOn' => \GEMINI_API_KEY !== '',
        ]);
    }

    /** Réponses du formulaire reconstituées depuis un bilan enregistré. */
    private function formFromBilan(array $b): array {
        return [
            'sexe' => $b['sexe'], 'age' => (int)$b['age'], 'taille' => (float)$b['taille_cm'], 'poids' => (float)$b['poids_kg'],
            'cible' => $b['poids_cible_kg'] !== null ? (float)$b['poids_cible_kg'] : null, 'objectif' => $b['objectif'], 'rythme' => $b['rythme'],
            'activite' => (int)$b['activite'], 'grossesse' => (bool)$b['grossesse'], 'etats' => [], 'repas' => (int)$b['repas_par_jour'],
            'regime' => $b['regime'], 'allergies' => $b['allergies'], 'notes' => $b['notes'], 'ia' => (bool)$b['ia_demandee'],
        ];
    }

    private function checkCsrf(string $back = '/objectif#questionnaire'): void {
        if (!hash_equals((string)$_SESSION['goal_csrf'], (string)($_POST['csrf'] ?? ''))) {
            $_SESSION['goal_errors'] = ['Votre session a expiré. Réessayez.'];
            $this->redirect($back);
        }
    }

    // POST /objectif/sauvegarder : vérifie les réponses et les enregistre, sans lancer l'analyse.
    public function save(): void {
        $this->session();
        $this->checkCsrf();
        [$form, $errors] = $this->validate($_POST);
        if ($errors) {
            $_SESSION['goal_form'] = $form;
            $_SESSION['goal_errors'] = $errors;
            $this->redirect('/objectif#questionnaire');
        }
        unset($_SESSION['goal_blank']);
        $this->bilans->saveDraft($form);   // nouvelles réponses : l'ancien bilan ne les reflète plus
        $this->redirect('/objectif#questionnaire');
    }

    // POST /objectif/analyser : calcule les besoins et demande l'analyse à l'IA à partir des réponses sauvegardées, puis enregistre le bilan.
    public function analyse(): void {
        $this->session();
        $this->checkCsrf();

        $draft = $this->bilans->draft();
        if (!$draft) {
            $_SESSION['goal_errors'] = ['Sauvegardez d\'abord vos réponses, puis lancez l\'analyse.'];
            $this->redirect('/objectif#questionnaire');
        }
        [$form, $errors] = $this->validate($draft['form']);
        if ($errors) {
            $_SESSION['goal_form'] = $form;
            $_SESSION['goal_errors'] = $errors;
            $this->redirect('/objectif#questionnaire');
        }
        if (!$this->withinRateLimit()) {
            $_SESSION['goal_errors'] = ['Trop d\'analyses en peu de temps. Patientez quelques minutes avant de réessayer.'];
            $this->redirect('/objectif#questionnaire');
        }
        @set_time_limit(75);

        // États de santé : toujours ceux choisis dans « Mon état de santé », jamais ressaisis ici.
        [$ids, $names] = $this->selectedStates();
        $form['etats'] = $ids;

        $plan = NutritionPlan::compute(array_merge($form, ['etats' => $names]));

        $siteMeals = [];
        foreach ($this->recipes->byStates($ids) as $list) {
            foreach ($list as $r) $siteMeals[] = $r['titre'];
        }
        // Rien d'identifiant (nom, e-mail, téléphone) n'est transmis à l'IA : seulement les données utiles au calcul.
        $profile = array_diff_key(array_merge($form, [
            'etats' => $names,
            'activite_label' => self::ACTIVITES[$form['activite']],
            'regime_label' => self::REGIMES[$form['regime']],
        ]), ['nom' => 1, 'prenom' => 1, 'email' => 1, 'telephone' => 1]);
        $analysis = $this->advisor->analyse($profile, $plan, $siteMeals, $form['ia']);

        $id = $this->bilans->save($form, $plan, $analysis, $ids, $names);
        $this->bilans->markDraftAnalysed($id);
        $this->redirect('/objectif#resultat');
    }

    // POST /objectif/refaire : repart d'un questionnaire vide (les anciens bilans restent dans l'historique).
    public function redo(): void {
        $this->session();
        $this->checkCsrf();
        $this->bilans->clearDraft();
        $_SESSION['goal_blank'] = true;
        $this->redirect('/objectif#questionnaire');
    }

    // POST /objectif/effacer : supprime un bilan de la personne (id_bilan).
    public function reset(): void {
        $this->session();
        if (hash_equals((string)$_SESSION['goal_csrf'], (string)($_POST['csrf'] ?? ''))) {
            $this->bilans->delete((int)($_POST['id_bilan'] ?? 0));
        }
        $this->redirect('/objectif#questionnaire');
    }

    /** @return array{0: array, 1: string[], 2: array} réponses nettoyées, erreurs, coordonnées */
    private function validate(array $p): array {
        $err = [];
        $num = fn($v) => is_scalar($v) && $v !== '' && is_numeric(str_replace(',', '.', trim((string)$v))) ? (float)str_replace(',', '.', trim((string)$v)) : null;
        $text = fn($v, int $max = 200) => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', is_scalar($v) ? (string)$v : '')), 0, $max);

        $sexe = ($p['sexe'] ?? '') === 'M' ? 'M' : (($p['sexe'] ?? '') === 'F' ? 'F' : '');
        if ($sexe === '') $err[] = 'Indiquez si vous êtes une femme ou un homme.';

        $age = $num($p['age'] ?? null);
        if ($age === null || $age < 3 || $age > 110 || $age != floor($age)) {
            $err[] = ($age !== null && $age < 3) ? 'Pour un enfant de moins de 3 ans, demandez conseil au pédiatre.' : 'Indiquez un âge valide (3 à 110 ans).';
        }
        $taille = $num($p['taille'] ?? null);
        if ($taille === null || $taille < 80 || $taille > 230) $err[] = 'La taille doit être comprise entre 80 et 230 cm.';
        $poids = $num($p['poids'] ?? null);
        if ($poids === null || $poids < 10 || $poids > 300) $err[] = 'Le poids doit être compris entre 10 et 300 kg.';

        $objectif = in_array($p['objectif'] ?? '', ['perdre', 'maintenir', 'prendre'], true) ? $p['objectif'] : '';
        if ($objectif === '') $err[] = 'Choisissez votre objectif.';

        $cible = $num($p['cible'] ?? null);
        if (($p['cible'] ?? '') !== '' && ($cible === null || $cible < 10 || $cible > 300)) {
            $err[] = 'Le poids visé doit être compris entre 10 et 300 kg (ou laissé vide).';
            $cible = null;
        }
        $activite = (int)($p['activite'] ?? 0);
        if (!isset(self::ACTIVITES[$activite])) $err[] = 'Choisissez votre niveau d\'activité.';
        $repas = (int)($p['repas'] ?? 3);
        if (!in_array($repas, [3, 4, 5], true)) $repas = 3;
        $regime = isset(self::REGIMES[$p['regime'] ?? '']) ? $p['regime'] : 'omnivore';
        $rythme = ($p['rythme'] ?? '') === 'soutenu' ? 'soutenu' : 'doux';

        // Aucune coordonnée à saisir : elles viennent du compte (table users, voir Bilan::identity()).

        $form = [
            'sexe' => $sexe, 'age' => (int)$age, 'taille' => $taille ?? 0, 'poids' => $poids ?? 0,
            'cible' => $cible, 'objectif' => $objectif, 'rythme' => $rythme, 'activite' => $activite,
            'grossesse' => !empty($p['grossesse']) && $sexe === 'F' && $age >= 15 && $age <= 50,
            'etats' => [], 'repas' => $repas, 'regime' => $regime,
            'allergies' => $text($p['allergies'] ?? ''), 'notes' => $text($p['notes'] ?? ''),
            'ia' => !empty($p['ia']),
        ];
        return [$form, $err];
    }

    private function withinRateLimit(): bool {
        $now = time();
        $hits = array_values(array_filter($_SESSION['goal_hits'] ?? [], fn($t) => $t > $now - 600));
        if (count($hits) >= self::MAX_ANALYSES) { $_SESSION['goal_hits'] = $hits; return false; }
        $hits[] = $now;
        $_SESSION['goal_hits'] = $hits;
        return true;
    }
}
