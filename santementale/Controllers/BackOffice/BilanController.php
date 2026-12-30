<?php
declare(strict_types=1);

class BilanController
{
    public function __construct(
        private Bilan $bilans,
        private TestMental $tests,
        private DemandeBilanIA $demandes,
        private HistoriqueBilan $historique,
        private AiService $ai,
        private PdfGenerator $pdf
    ) {}

    public function login(): void
    {
        if (Security::isAdmin()) {
            header('Location: index.php?space=back&page=admin.dashboard');
            exit;
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $expectedUser = defined('APPLE_ADMIN_USER') ? APPLE_ADMIN_USER : 'admin';
            $expectedPass = defined('APPLE_ADMIN_PASSWORD') ? APPLE_ADMIN_PASSWORD : 'MedlinkAdmin2026!';
            if ($username === $expectedUser && hash_equals($expectedPass, $password)) {
                $_SESSION['apple_admin_logged_in'] = true;
                header('Location: index.php?space=back&page=admin.dashboard');
                exit;
            }
            $error = 'Identifiants administrateur invalides.';
        }

        require __DIR__ . '/../../Views/BackOffice/login.php';
    }

    public function logout(): void
    {
        Security::requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        Security::verifyCsrf();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ../views/FrontOffice/login.php');
        exit;
    }

    public function markNotificationsRead(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        Security::verifyCsrf();
        NotificationService::markAllRead();

        $redirect = (string)($_POST['redirect'] ?? 'admin.dashboard');
        $allowedTargets = ['admin.dashboard', 'admin.tests', 'admin.bilans', 'admin.ai'];

        if (!in_array($redirect, $allowedTargets, true)) {
            $redirect = 'admin.dashboard';
        }

        header('Location: index.php?space=back&page=' . $redirect);
        exit;
    }

    public function index(): void
    {
        $this->adminIndex();
    }

    public function dashboard(): void
    {
        $this->adminIndex();
    }

    public function adminIndex(): void
    {
        Security::requireAdmin();

        $bilans = $this->bilans->all();
        $schemaReady = $this->bilans->hasExtendedColumns();
        $publishedCount = 0;
        $draftCount = 0;
        $iaCount = 0;
        $adminCount = 0;
        $proposalsByBilan = [];

        foreach ($bilans as $b) {
            $bid = (int)$b['idbilan'];

            if (($b['statut'] ?? '') === 'publie') {
                $publishedCount++;
            } else {
                $draftCount++;
            }

            if (($b['origine'] ?? 'ADMIN') === 'IA') {
                $iaCount++;
            } else {
                $adminCount++;
            }

            $prop = $this->historique->latestAiProposal($bid);

            if ($prop) {
                $proposalsByBilan[$bid] = $prop;
            }
        }

        $totalBilans = count($bilans);
        $publishRate = $totalBilans > 0
            ? (int)round(($publishedCount / $totalBilans) * 100)
            : 0;

        $bilanStats = [
            'total' => $totalBilans,
            'published' => $publishedCount,
            'draft' => $draftCount,
            'ia' => $iaCount,
            'admin' => $adminCount,
            'publishRate' => $publishRate,
        ];

        $flashSuccess = $_SESSION['apple_admin_flash_success'] ?? '';
        $flashError = $_SESSION['apple_admin_flash_error'] ?? '';

        unset(
            $_SESSION['apple_admin_flash_success'],
            $_SESSION['apple_admin_flash_error']
        );

        require __DIR__ . '/../../Views/BackOffice/bilan/dashboard.php';
    }

    public function aiCenter(): void
    {
        Security::requireAdmin();

        $tests = $this->tests->all();
        $bilansByTest = [];
        $proposalsByBilan = [];

        foreach ($tests as $t) {
            $tid = (int)$t['idtest'];
            $bilan = $this->bilans->findByTest($tid);

            if ($bilan) {
                $bilansByTest[$tid] = $bilan;

                $prop = $this->historique->latestAiProposal(
                    (int)$bilan['idbilan']
                );

                if ($prop) {
                    $proposalsByBilan[(int)$bilan['idbilan']] = $prop;
                }
            }
        }

        $aiConfigured = $this->ai->isConfigured();
        $highlightBilanId = filter_input(
            INPUT_GET,
            'generated_bilan',
            FILTER_VALIDATE_INT
        ) ?: 0;

        $highlightedBilan = $highlightBilanId > 0
            ? $this->bilans->find($highlightBilanId)
            : null;

        $highlightedProposal = (
            $highlightedBilan &&
            isset($proposalsByBilan[$highlightBilanId])
        )
            ? $proposalsByBilan[$highlightBilanId]
            : null;

        $flashSuccess = $_SESSION['apple_admin_flash_success'] ?? '';
        $flashError = $_SESSION['apple_admin_flash_error'] ?? '';

        unset(
            $_SESSION['apple_admin_flash_success'],
            $_SESSION['apple_admin_flash_error']
        );

        require __DIR__ . '/../../Views/BackOffice/ai/index.php';
    }

    public function show(int $id): void
    {
        Security::requireAdmin();

        $bilan = $this->bilans->find($id);

        if (!$bilan) {
            http_response_code(404);
            exit('Bilan introuvable.');
        }

        $test = $this->tests->find((int)$bilan['idtest']);
        $aiProposal = $this->historique->latestAiProposal($id);
        $history = $this->historique->forBilan($id);
        $aiConfigured = $this->ai->isConfigured();

        $flashSuccess = $_SESSION['apple_admin_flash_success'] ?? '';
        $flashError = $_SESSION['apple_admin_flash_error'] ?? '';

        unset(
            $_SESSION['apple_admin_flash_success'],
            $_SESSION['apple_admin_flash_error']
        );

        require __DIR__ . '/../../Views/BackOffice/bilan/details.php';
    }

    public function create(): void
    {
        Security::requireAdmin();

        $tests = $this->tests->all();
        $error = '';
        $preselectedId = filter_input(INPUT_GET, 'idtest', FILTER_VALIDATE_INT) ?: 0;
        $selectedTest = $preselectedId > 0
            ? $this->tests->find($preselectedId)
            : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();

            $testId = filter_var(
                $_POST['idtest'] ?? null,
                FILTER_VALIDATE_INT
            );

            $selectedTest = ($testId && $testId > 0)
                ? $this->tests->find($testId)
                : null;

            if (!$selectedTest) {
                $error = 'Veuillez sélectionner un test valide.';
            } elseif ($this->bilans->findByTest($testId)) {
                $error = 'Un bilan existe déjà pour ce test (unicité respectée).';
            } else {
                $data = $this->validatedBilan();

                if ($data === null) {
                    $error = 'Veuillez remplir tous les champs obligatoires.';
                } else {
                    // Un bilan manuel créé par l'admin reste en brouillon.
                    $data['idtest'] = $testId;
                    $data['scoretotal'] = $this->tests->score($selectedTest);
                    $data['statut'] = 'brouillon';
                    $data['origine'] = 'ADMIN';
                    $data['fichier_pdf'] = null;

                    $bilanId = $this->bilans->create($data);

                    $this->historique->log(
                        $bilanId,
                        'CREATION_ADMIN_BROUILLON',
                        'Bilan manuel enregistré en brouillon.'
                    );

                    $_SESSION['apple_admin_flash_success'] =
                        'Bilan créé en brouillon. Validez-le et publiez-le pour le rendre visible au patient et générer le PDF.';

                    header(
                        'Location: index.php?space=back&page=admin.bilan.show&id='
                        . $bilanId
                    );
                    exit;
                }
            }
        }

        require __DIR__ . '/../../Views/BackOffice/bilan/form.php';
    }

    public function edit(): void
    {
        Security::requireAdmin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $bilan = $this->bilans->find($id);

        if (!$bilan) {
            http_response_code(404);
            exit('Bilan introuvable.');
        }

        $tests = $this->tests->all();
        $aiProposal = $this->historique->latestAiProposal($id);
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();

            $testId = filter_var(
                $_POST['idtest'] ?? null,
                FILTER_VALIDATE_INT
            );

            $test = ($testId && $testId > 0)
                ? $this->tests->find($testId)
                : null;

            if (!$test) {
                $error = 'Veuillez sélectionner un test valide.';
            } elseif (
                ($existing = $this->bilans->findByTest($testId)) &&
                (int)$existing['idbilan'] !== $id
            ) {
                $error = 'Un bilan existe déjà pour ce test.';
            } else {
                $data = $this->validatedBilan();

                if ($data === null) {
                    $error = 'Veuillez remplir tous les champs obligatoires.';
                } else {
                    $wasPublished = ($bilan['statut'] ?? 'brouillon') === 'publie';

                    $data['idtest'] = $testId;
                    $data['scoretotal'] = $this->tests->score($test);
                    $data['statut'] = 'brouillon';

                    if ($wasPublished && !empty($bilan['fichier_pdf'])) {
                        $this->pdf->deleteStoredFile(
                            (string)$bilan['fichier_pdf']
                        );
                    }

                    $this->bilans->update($id, $data);

                    $this->historique->log(
                        $id,
                        $wasPublished
                            ? 'MODIFICATION_RETOUR_BROUILLON'
                            : 'MODIFICATION_BROUILLON',
                        'Modification enregistrée ; validation et republication requises avant régénération PDF.'
                    );

                    $_SESSION['apple_admin_flash_success'] = $wasPublished
                        ? 'Le bilan modifié est repassé en brouillon. Validez et republiez-le pour régénérer le PDF.'
                        : 'Modifications enregistrées en brouillon.';

                    header(
                        'Location: index.php?space=back&page=admin.bilan.show&id='
                        . $id
                    );
                    exit;
                }
            }
        }

        require __DIR__ . '/../../Views/BackOffice/bilan/form.php';
    }

    public function publish(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        Security::verifyCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $bilan = $this->bilans->find($id);

        if (!$bilan) {
            http_response_code(404);
            exit('Bilan introuvable.');
        }

        $test = $this->tests->find((int)$bilan['idtest']);

        if (!$test) {
            http_response_code(404);
            exit('Test associé introuvable.');
        }

        foreach (
            ['niveaustress', 'etatpsychologique', 'interpretation', 'recommandation']
            as $req
        ) {
            if (trim((string)($bilan[$req] ?? '')) === '') {
                $_SESSION['apple_admin_flash_error'] =
                    'Impossible de publier : tous les champs du bilan doivent être renseignés.';

                header(
                    'Location: index.php?space=back&page=admin.bilan.edit&id='
                    . $id
                );
                exit;
            }
        }

        if (!empty($bilan['fichier_pdf'])) {
            $this->pdf->deleteStoredFile((string)$bilan['fichier_pdf']);
        }

        $this->bilans->publish($id, null);

        $publishedBilan = $this->bilans->find($id) ?: $bilan;
        $pdfPath = $this->pdf->generateForBilan($publishedBilan, $test);

        $this->bilans->setPdfPath($id, $pdfPath);

        $this->historique->log(
            $id,
            'PUBLICATION_ET_PDF',
            'Bilan publié et PDF généré : ' . basename($pdfPath)
        );

        $_SESSION['apple_admin_flash_success'] =
            'Bilan publié avec succès et PDF généré.';

        header(
            'Location: index.php?space=back&page=admin.bilan.show&id=' . $id
        );
        exit;
    }

    public function regeneratePdf(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        Security::verifyCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $bilan = $this->bilans->find($id);

        if (!$bilan || ($bilan['statut'] ?? '') !== 'publie') {
            $_SESSION['apple_admin_flash_error'] =
                'Le PDF ne peut être régénéré que pour un bilan publié.';

            header('Location: index.php?space=back&page=admin.bilans');
            exit;
        }

        $test = $this->tests->find((int)$bilan['idtest']);

        if (!$test) {
            http_response_code(404);
            exit('Test associé introuvable.');
        }

        if (!empty($bilan['fichier_pdf'])) {
            $this->pdf->deleteStoredFile((string)$bilan['fichier_pdf']);
        }

        $pdfPath = $this->pdf->generateForBilan($bilan, $test);
        $this->bilans->setPdfPath($id, $pdfPath);

        $this->historique->log(
            $id,
            'REGENERATION_PDF',
            'PDF régénéré : ' . basename($pdfPath)
        );

        $_SESSION['apple_admin_flash_success'] =
            'Le document PDF a été régénéré.';

        header(
            'Location: index.php?space=back&page=admin.bilan.show&id=' . $id
        );
        exit;
    }

    public function generateAi(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        Security::verifyCsrf();

        $testId = filter_input(INPUT_POST, 'idtest', FILTER_VALIDATE_INT) ?: 0;
        $test = $this->tests->find($testId);

        if (!$test) {
            http_response_code(404);
            exit('Test introuvable.');
        }

        $score = $this->tests->score($test);
        $existing = $this->bilans->findByTest($testId);
        $demandeId = $this->demandes->create($testId, 'ADMIN');
        $returnToAi = ($_POST['return_to'] ?? '') === 'ai';

        try {
            $generated = $this->ai->generateBilan($test, $score);

            if ($existing) {
                $bilanId = (int)$existing['idbilan'];

                // Ne jamais écraser automatiquement un bilan existant.
                $this->historique->log(
                    $bilanId,
                    'PROPOSITION_IA',
                    json_encode([
                        'demandeur' => 'ADMIN',
                        'niveaustress' => $generated['niveaustress'],
                        'etatpsychologique' => $generated['etatpsychologique'],
                        'interpretation' => $generated['interpretation'],
                        'recommandation' => $generated['recommandation'],
                    ], JSON_UNESCAPED_UNICODE)
                );

                $this->demandes->markSuccess($demandeId);

                $_SESSION['apple_admin_flash_success'] =
                    'Un bilan existait déjà pour ce test. Une proposition IA a été générée et attachée pour examen (sans écraser le bilan actuel).';

                $target = $returnToAi
                    ? 'index.php?space=back&page=admin.ai&generated_bilan=' . $bilanId
                    : 'index.php?space=back&page=admin.bilan.show&id=' . $bilanId;

                header('Location: ' . $target);
                exit;
            }

            $bilanId = $this->bilans->create([
                'idtest' => $testId,
                'scoretotal' => $score,
                'niveaustress' => $generated['niveaustress'],
                'etatpsychologique' => $generated['etatpsychologique'],
                'interpretation' => $generated['interpretation'],
                'recommandation' => $generated['recommandation'],
                'statut' => 'publie',
                'origine' => $this->ai->isConfigured() ? 'IA' : 'AUTO',
                'fichier_pdf' => null,
            ]);

            $createdBilan = $this->bilans->find($bilanId);

            if ($createdBilan) {
                $pdfPath = $this->pdf->generateForBilan(
                    $createdBilan,
                    $test
                );

                $this->bilans->setPdfPath($bilanId, $pdfPath);
            }

            $this->historique->log(
                $bilanId,
                'CREATION_IA_PUBLIEE',
                'Bilan généré par IA (demande admin) et publié automatiquement.'
            );

            $this->demandes->markSuccess($demandeId);

            $_SESSION['apple_admin_flash_success'] =
                'Bilan généré par IA, publié et converti en PDF.';

            $target = $returnToAi
                ? 'index.php?space=back&page=admin.ai&generated_bilan=' . $bilanId
                : 'index.php?space=back&page=admin.bilan.show&id=' . $bilanId;

            header('Location: ' . $target);
            exit;

        } catch (Throwable $e) {
            $this->demandes->markFailed($demandeId, $e->getMessage());

            $_SESSION['apple_admin_flash_error'] = $e->getMessage();

            if ($returnToAi) {
                header('Location: index.php?space=back&page=admin.ai');
            } elseif ($existing) {
                header(
                    'Location: index.php?space=back&page=admin.bilan.show&id='
                    . (int)$existing['idbilan']
                );
            } else {
                header(
                    'Location: index.php?space=back&page=admin.test.show&id='
                    . $testId
                );
            }

            exit;
        }
    }

    public function downloadPdf(int $id): void
    {
        Security::requireAdmin();

        $bilan = $this->bilans->find($id);

        if (!$bilan || ($bilan['statut'] ?? '') !== 'publie') {
            http_response_code(404);
            exit('PDF disponible uniquement pour un bilan publié.');
        }

        $path = PdfGenerator::resolveSafePath(
            $bilan['fichier_pdf'] ?? null
        );

        if ($path === null) {
            http_response_code(404);
            exit('Fichier PDF introuvable. Cliquez sur « Régénérer le PDF ».');
        }

        header('Content-Type: application/pdf');

        header(
            'Content-Disposition: inline; filename="bilan-medlink-'
            . (int)$bilan['idbilan'] . '.pdf"'
        );

        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');

        readfile($path);
        exit;
    }

    public function delete(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        Security::verifyCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;

        if ($id > 0) {
            $bilan = $this->bilans->find($id);

            if ($bilan && !empty($bilan['fichier_pdf'])) {
                $this->pdf->deleteStoredFile(
                    (string)$bilan['fichier_pdf']
                );
            }

            $this->bilans->delete($id);
        }

        header('Location: index.php?space=back&page=admin.bilans&deleted=1');
        exit;
    }

    public function sendPositiveNotification(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&page=admin.dashboard');
            exit;
        }

        Security::verifyCsrf();

        $message = trim((string)($_POST['positive_message'] ?? ''));
        NotificationService::setDailyPositive($message);

        $_SESSION['apple_admin_flash_success'] =
            'Notification positive du jour envoyée aux patients.';

        header('Location: index.php?space=back&page=admin.dashboard');
        exit;
    }

    public function sendWellnessNotification(): void
    {
        Security::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&page=admin.dashboard');
            exit;
        }

        Security::verifyCsrf();

        $message = trim((string)($_POST['wellness_message'] ?? ''));
        NotificationService::setWellnessBreak($message);

        $_SESSION['apple_admin_flash_success'] =
            'Notification pause bien-être envoyée aux patients.';

        header('Location: index.php?space=back&page=admin.dashboard');
        exit;
    }

    private function validatedBilan(): ?array
    {
        $fields = [
            'niveaustress',
            'etatpsychologique',
            'interpretation',
            'recommandation'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = trim((string)($_POST[$field] ?? ''));

            if ($value === '') {
                return null;
            }

            $data[$field] = $value;
        }

        $data['niveaustress'] = mb_substr(
            $data['niveaustress'],
            0,
            100
        );

        $data['etatpsychologique'] = mb_substr(
            $data['etatpsychologique'],
            0,
            150
        );

        return $data;
    }
}