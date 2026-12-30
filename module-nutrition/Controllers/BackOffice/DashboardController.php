<?php
namespace Controllers\BackOffice;

use Controllers\Controller;
use Models\Advice;
use Models\HealthCondition;
use Models\Stats;

class DashboardController extends Controller {
    public function __construct(private Advice $advice, private HealthCondition $conditions, private Stats $stats) {}

    public function index(): void {
        $conditions = $this->conditions->all();
        $allAdvice = $this->advice->all();
        $counts = $this->advice->countByCondition();

        // Conseils par état de santé (même règle de rapprochement que le Front Office).
        $rows = [];
        foreach ($conditions as $c) {
            $rows[] = [
                'id' => (int)$c['id_etat_sante'],
                'name' => $c['type_maladie'],
                'count' => $counts[mb_strtolower(trim($c['type_maladie']))] ?? 0,
            ];
        }
        $withoutAdvice = array_values(array_filter($rows, fn($r) => $r['count'] === 0));
        $withoutPhoto = array_values(array_filter($allAdvice, fn($a) => trim((string)$a['image_path']) === ''));

        $recent = $allAdvice;
        usort($recent, fn($a, $b) => (int)$b['id_conseil'] <=> (int)$a['id_conseil']);

        $byCondition = $this->stats->bilansByCondition();
        $bilansPerDay = $this->stats->bilansPerDay(7);

        $this->view('BackOffice/dashboard/index', [
            'pageTitle' => 'Tableau de bord',
            'activeNav' => 'dashboard',
            'totalConditions' => count($conditions),
            'totalAdvice' => count($allAdvice),
            'totalRecipes' => $this->stats->recipes(),
            'totalBilans' => $this->stats->bilans(),
            'totalJournal' => $this->stats->journalEntries(),
            'rows' => $rows,
            'covered' => count($rows) - count($withoutAdvice),
            'withoutAdvice' => $withoutAdvice,
            'withoutPhoto' => $withoutPhoto,
            'recent' => array_slice($recent, 0, 5),
            'bilansPerDay' => $bilansPerDay,
            'journalPerDay' => $this->stats->journalPerDay(7),
            'byGoal' => $this->stats->byGoal(),
            'bySource' => $this->stats->bySource(),
            'byCondition' => $byCondition,
            'latestBilans' => $this->stats->latestBilans(5),
        ]);
    }
}
