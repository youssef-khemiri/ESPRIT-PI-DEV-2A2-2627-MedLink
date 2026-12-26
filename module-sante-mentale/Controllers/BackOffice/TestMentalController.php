<?php
declare(strict_types=1);

class BackTestMentalController
{
    public function __construct(
        private TestMental $tests,
        private Bilan $bilans
    ) {}

    public function index(): void
    {
        Security::requireAdmin();
        $tests = $this->tests->all();
        $bilansByTest = [];
        foreach ($tests as $t) {
            $tid = (int)$t['idtest'];
            $bilansByTest[$tid] = $this->bilans->findByTest($tid);
        }
        $initialQuery = trim((string)($_GET['q'] ?? ''));
        require __DIR__ . '/../../Views/BackOffice/testmental/index.php';
    }

    public function dashboard(): void
    {
        Security::requireAdmin();
        $tests = $this->tests->all();
        $bilans = $this->bilans->all();
        $bilansByTest = [];
        foreach ($bilans as $b) {
            $bilansByTest[(int)$b['idtest']] = $b;
        }

        $now = time();
        $oneDay = 86400;
        $weekStart = $now - (7 * $oneDay);
        $prevWeekStart = $now - (14 * $oneDay);
        $currentYear = (int)date('Y', $now);

        $testsThisWeek = 0;
        $testsPrevWeek = 0;
        $testsThisYear = 0;
        $highScoreCount = 0;
        $scoreSum = 0;

        // 7 derniers jours pour mini graphiques SVG
        $dailyTests = [];
        $dailyPublished = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayKey = date('Y-m-d', $now - ($i * $oneDay));
            $dailyTests[$dayKey] = 0;
            $dailyPublished[$dayKey] = 0;
        }

        // 6 derniers mois pour la comparaison Tests reçus vs Bilans publiés
        $monthsFr = [
            1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr', 5 => 'Mai', 6 => 'Juin',
            7 => 'Juil', 8 => 'Août', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc',
        ];
        $monthlyComparison = [];
        for ($m = 5; $m >= 0; $m--) {
            $ts = strtotime("-{$m} months", strtotime(date('Y-m-01', $now)));
            $ym = date('Y-m', $ts);
            $monthlyComparison[$ym] = [
                'label' => $monthsFr[(int)date('n', $ts)] ?? date('M', $ts),
                'tests' => 0,
                'published' => 0,
            ];
        }

        foreach ($tests as $t) {
            $score = $this->tests->score($t);
            $scoreSum += $score;
            if ($score >= 12) {
                $highScoreCount++;
            }

            $ts = strtotime((string)$t['date']) ?: 0;
            if ($ts >= $weekStart) {
                $testsThisWeek++;
            } elseif ($ts >= $prevWeekStart) {
                $testsPrevWeek++;
            }
            if ((int)date('Y', $ts) === $currentYear) {
                $testsThisYear++;
            }

            $dayKey = date('Y-m-d', $ts);
            if (isset($dailyTests[$dayKey])) {
                $dailyTests[$dayKey]++;
            }

            $ym = date('Y-m', $ts);
            if (isset($monthlyComparison[$ym])) {
                $monthlyComparison[$ym]['tests']++;
            }
        }

        $publishedCount = 0;
        $draftCount = 0;
        $iaCount = 0;
        $adminCount = 0;
        $bilansThisWeek = 0;
        $bilansPrevWeek = 0;

        foreach ($bilans as $b) {
            $isPub = ($b['statut'] ?? '') === 'publie';
            if ($isPub) {
                $publishedCount++;
                $pubTs = strtotime((string)($b['date_publication'] ?? $b['date'])) ?: 0;
                if ($pubTs >= $weekStart) {
                    $bilansThisWeek++;
                } elseif ($pubTs >= $prevWeekStart) {
                    $bilansPrevWeek++;
                }
                $dayKey = date('Y-m-d', $pubTs);
                if (isset($dailyPublished[$dayKey])) {
                    $dailyPublished[$dayKey]++;
                }
                $ym = date('Y-m', $pubTs);
                if (isset($monthlyComparison[$ym])) {
                    $monthlyComparison[$ym]['published']++;
                }
            } else {
                $draftCount++;
            }

            if (($b['origine'] ?? 'ADMIN') === 'IA') {
                $iaCount++;
            } else {
                $adminCount++;
            }
        }

        $totalTests = count($tests);
        $totalBilans = count($bilans);
        $publishRate = $totalBilans > 0 ? (int)round(($publishedCount / $totalBilans) * 100) : 0;
        $avgScore = $totalTests > 0 ? round($scoreSum / $totalTests, 1) : 0.0;

        $stats = [
            'totalTests' => $totalTests,
            'totalBilans' => $totalBilans,
            'publishedCount' => $publishedCount,
            'draftCount' => $draftCount,
            'iaCount' => $iaCount,
            'adminCount' => $adminCount,
            'pendingCount' => max(0, $totalTests - $totalBilans),
            'highScoreCount' => $highScoreCount,
            'avgScore' => $avgScore,
            'publishRate' => $publishRate,
            'testsThisWeek' => $testsThisWeek,
            'testsPrevWeek' => $testsPrevWeek,
            'bilansThisWeek' => $bilansThisWeek,
            'bilansPrevWeek' => $bilansPrevWeek,
            'testsThisYear' => $testsThisYear,
            'currentYear' => $currentYear,
            'dailyTests' => array_values($dailyTests),
            'dailyPublished' => array_values($dailyPublished),
            'monthlyComparison' => array_values($monthlyComparison),
        ];

        require __DIR__ . '/../../Views/BackOffice/dashboard.php';
    }

    public function show(int $id): void
    {
        Security::requireAdmin();
        $test = $this->tests->find($id);
        if (!$test) {
            http_response_code(404);
            exit('Test introuvable.');
        }
        NotificationService::markReadByTest($id);
        $score = $this->tests->score($test);
        $bilan = $this->bilans->findByTest($id);
        require __DIR__ . '/../../Views/BackOffice/testmental/details.php';
    }

    // Les tests sont saisis par le patient depuis le Front Office.
    public function create(): void { http_response_code(403); exit('Action réservée au patient.'); }
    public function update(int $id): void { http_response_code(403); exit('Action réservée au patient.'); }
    public function delete(int $id): void { http_response_code(403); exit('Action réservée au patient.'); }
}
