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
// Les bilans sont enregistrés en base (liés au visiteur, et à id_utilisateur dès que la connexion sera intégrée) ;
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
        return [$ids, array_map(fn($id) => $byId[$id]['type_maladie'], $ids), array_map(fn($id) => $byId[$id], $ids), $byId];
    }

    // GET /objectif  (?bilan=ID pour rouvrir un ancien bilan)
    public function show(): void {
        $this->session();
        $this->bilans->claim(); // rattache les bilans anonymes au compte si l'utilisateur est connecté
        [$ids, $names, $selectedConditions] = $this->selectedStates();

        $last = $this->bilans->get();
        $row = $this->bilans->get(isset($_GET['bilan']) ? (int)$_GET['bilan'] : null) ?? $last;
        $identity = $this->bilans->identity($last);
        $result = $row ? [
            'id' => (int)$row['id_bilan'], 'plan' => $row['plan'], 'analysis' => $row['analysis'],
            'etats' => $row['etats'],
            'resume' => ['sexe' => $row['sexe'], 'age' => (int)$row['age'], 'taille' => (float)$row['taille_cm'], 'poids' => (float)$row['poids_kg'], 'objectif' => $row['objectif']],
            'at' => strtotime($row['date_bilan']),
        ] : null;

        // Réponses préremplies : celles qui viennent d'être refusées, sinon celles du dernier bilan de la personne.
        $form = is_array($_SESSION['goal_form'] ?? null) ? $_SESSION['goal_form'] : null;
        unset($_SESSION['goal_form']);
        if (!$form && $last) {
            $n = fn($v) => $v === null ? '' : rtrim(rtrim((string)$v, '0'), '.');
            $form = [
                'sexe' => $last['sexe'], 'age' => (int)$last['age'], 'taille' => $n($last['taille_cm']), 'poids' => $n($last['poids_kg']),
                'cible' => $n($last['poids_cible_kg']), 'objectif' => $last['objectif'], 'rythme' => $last['rythme'], 'activite' => (int)$last['activite'],
                'grossesse' => (bool)$last['grossesse'], 'regime' => $last['regime'], 'repas' => (int)$last['repas_par_jour'],
                'allergies' => $last['allergies'], 'notes' => $last['notes'], 'ia' => (bool)$last['ia_demandee'],
            ];
        }
        $errors = is_array($_SESSION['goal_errors'] ?? null) ? $_SESSION['goal_errors'] : [];
        unset($_SESSION['goal_errors']);

        $entries = $this->journal->entries($this->journal->visitorId());

        $this->view('FrontOffice/goal/index', [
            'frontPage' => 'goal',
            'extraCss' => ['goal.css'],
            'extraJs' => ['goal.js'],
            'selectedConditions' => $selectedConditions,
            'mealsByState' => $this->recipes->byStates($ids),
            'journal' => $entries,
            'identity' => $identity,
            'form' => $form ?? [],
            'errors' => $errors,
            'result' => $result,
            'history' => $this->bilans->all(),
            'activites' => self::ACTIVITES,
            'regimes' => self::REGIMES,
            'csrf' => $_SESSION['goal_csrf'],
            'aiOn' => \GEMINI_API_KEY !== '',
        ]);
    }

    // POST /objectif/analyser : valide, calcule, demande l'analyse à l'IA, enregistre le bilan, puis revient sur la page.
    public function analyse(): void {
        $this->session();
        if (!hash_equals((string)$_SESSION['goal_csrf'], (string)($_POST['csrf'] ?? ''))) {
            $_SESSION['goal_errors'] = ['Votre session a expiré. Réessayez.'];
            $this->redirect('/objectif#questionnaire');
        }

        [$form, $errors, $contact] = $this->validate($_POST);
        if ($errors) {
            $_SESSION['goal_form'] = $form;
            $_SESSION['goal_errors'] = $errors;
            $this->redirect('/objectif#questionnaire');
        }
        if (!$this->withinRateLimit()) {
            $_SESSION['goal_form'] = $form;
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

        $id = $this->bilans->save($form, $plan, $analysis, $ids, $names, $contact);
        $this->redirect('/objectif?bilan=' . $id . '#resultat');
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

        // Pas de coordonnées à saisir : elles viendront du compte de l'utilisateur connecté (voir Bilan::identity()).
        $contact = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];

        $form = [
            'sexe' => $sexe, 'age' => (int)$age, 'taille' => $taille ?? 0, 'poids' => $poids ?? 0,
            'cible' => $cible, 'objectif' => $objectif, 'rythme' => $rythme, 'activite' => $activite,
            'grossesse' => !empty($p['grossesse']) && $sexe === 'F' && $age >= 15 && $age <= 50,
            'etats' => [], 'repas' => $repas, 'regime' => $regime,
            'allergies' => $text($p['allergies'] ?? ''), 'notes' => $text($p['notes'] ?? ''),
            'ia' => !empty($p['ia']),
        ];
        return [$form, $err, $contact];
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
