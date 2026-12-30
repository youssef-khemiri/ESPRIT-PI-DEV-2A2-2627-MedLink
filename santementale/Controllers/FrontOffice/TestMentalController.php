<?php
declare(strict_types=1);

class TestMentalController
{
    public function __construct(
        private TestMental $tests,
        private Bilan $bilans,
        private DemandeBilanIA $demandes,
        private HistoriqueBilan $historique,
        private AiService $ai,
        private PdfGenerator $pdf
    ) {}

    public function index(): void
    {
        $this->frontIndex();
    }

    public function show(int $id): void
    {
        $_GET['id'] = $id;
        $this->result();
    }

    public function update(int $id): void
    {
        $_GET['id'] = $id;
        $this->edit();
    }

    public function frontIndex(): void
    {
        $tests = $this->tests->allForPatient(
            Security::currentPatientId(),
            Security::ownedTestIds()
        );
        $testsWithBilan = [];
        $publishedBilans = [];
        foreach ($tests as $item) {
            $id = (int)$item['idtest'];
            $bilan = $this->bilans->findByTest($id);
            $testsWithBilan[$id] = $bilan !== null;
            if ($bilan && ($bilan['statut'] ?? '') === 'publie') {
                $publishedBilans[$id] = $bilan;
            }
        }
        require __DIR__ . '/../../Views/FrontOffice/testmental/index.php';
    }

    public function create(): void
    {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $data = $this->validatedData();
            if ($data === null) {
                $error = 'Veuillez répondre à toutes les questions (valeurs entre 0 et 3).';
            } else {
                $id = $this->tests->create($data, Security::currentPatientId());
                Security::registerOwnedTest($id);
                $score = $this->tests->score($data);
                NotificationService::notifyAdminNewTest($id, $data['nomtest'], $score, $data);
                $_SESSION['apple_patient_flash_success'] = 'Votre test a été envoyé avec succès.';
                $_SESSION['apple_goal_achievement'] = 'Félicitations ! Vous avez complété votre suivi personnel aujourd\'hui.';
                header('Location: index.php?space=front&page=front.test.result&id=' . $id);
                exit;
            }
        }
        require __DIR__ . '/../../Views/FrontOffice/testmental/form.php';
    }

    public function result(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $test = $this->tests->find($id);
        if (!$test) {
            http_response_code(404);
            exit('Résultat introuvable.');
        }
        if (!Security::ownsTest($test)) {
            http_response_code(403);
            exit('Accès non autorisé à ce test.');
        }

        $score = $this->tests->score($test);
        $bilan = $this->bilans->findPublishedByTest($id);
        $existingAnyBilan = $this->bilans->findByTest($id);
        $aiConfigured = $this->ai->isConfigured();
        $patientSuccess = $_SESSION['apple_patient_flash_success'] ?? '';
        $aiError = $_SESSION['apple_ai_flash_error'] ?? '';
        $aiSuccess = $_SESSION['apple_ai_flash_success'] ?? '';
        unset($_SESSION['apple_patient_flash_success'], $_SESSION['apple_ai_flash_error'], $_SESSION['apple_ai_flash_success']);

        require __DIR__ . '/../../Views/FrontOffice/testmental/details.php';
    }

    public function generateAi(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        Security::verifyCsrf();

        $id = filter_input(INPUT_POST, 'idtest', FILTER_VALIDATE_INT) ?: 0;
        $test = $this->tests->find($id);
        if (!$test) {
            http_response_code(404);
            exit('Test introuvable.');
        }
        if (!Security::ownsTest($test)) {
            http_response_code(403);
            exit('Accès non autorisé.');
        }

        $existing = $this->bilans->findByTest($id);
        $score = $this->tests->score($test);
        $demandeId = $this->demandes->create($id, 'PATIENT');

        try {
            if ($existing) {
                $origine = $existing['origine'] ?? 'ADMIN';
                if ($origine === 'IA' || $origine === 'AUTO') {
                    $this->demandes->markSuccess($demandeId);
                    $_SESSION['apple_ai_flash_success'] = ($existing['statut'] === 'publie')
                        ? 'Un bilan IA est déjà publié pour ce test.'
                        : 'Ce bilan est actuellement en cours de révision par l’administrateur.';
                    header('Location: index.php?space=front&page=front.test.result&id=' . $id);
                    exit;
                }

                // Un bilan manuel ADMIN existe déjà : l'IA produit une proposition à examiner, jamais un 2e bilan final.
                $generated = $this->ai->generateBilan($test, $score);
                $this->historique->log(
                    (int)$existing['idbilan'],
                    'PROPOSITION_IA',
                    json_encode([
                        'demandeur' => 'PATIENT',
                        'niveaustress' => $generated['niveaustress'],
                        'etatpsychologique' => $generated['etatpsychologique'],
                        'interpretation' => $generated['interpretation'],
                        'recommandation' => $generated['recommandation'],
                    ], JSON_UNESCAPED_UNICODE)
                );
                $this->demandes->markSuccess($demandeId);
                $_SESSION['apple_ai_flash_success'] = 'Un suivi administrateur existe déjà pour ce test. Une proposition IA complémentaire a été transmise à l’administrateur pour examen.';
                header('Location: index.php?space=front&page=front.test.result&id=' . $id);
                exit;
            }

            // Aucun bilan existant : génération IA + contrôles de sécurité + publication auto + PDF.
            $generated = $this->ai->generateBilan($test, $score);
            $bilanId = $this->bilans->create([
                'idtest' => $id,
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
                $pdfPath = $this->pdf->generateForBilan($createdBilan, $test);
                $this->bilans->setPdfPath($bilanId, $pdfPath);
            }

            $this->historique->log($bilanId, 'CREATION_IA_PUBLIEE', 'Bilan généré (demande patient) et publié automatiquement après contrôles.');
            $this->demandes->markSuccess($demandeId);
            $_SESSION['apple_ai_flash_success'] = 'Votre bilan a été généré et publié.';
        } catch (Throwable $e) {
            $this->demandes->markFailed($demandeId, $e->getMessage());
            $_SESSION['apple_ai_flash_error'] = $e->getMessage();
        }

        header('Location: index.php?space=front&page=front.test.result&id=' . $id);
        exit;
    }

    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $test = $this->tests->find($id);
        if (!$test) {
            http_response_code(404);
            exit('Test introuvable.');
        }
        if (!Security::ownsTest($test)) {
            http_response_code(403);
            exit('Accès non autorisé.');
        }
        if ($this->bilans->findByTest($id)) {
            http_response_code(403);
            exit('Ce questionnaire est verrouillé car un bilan a déjà été créé.');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $data = $this->validatedData();
            if ($data === null) {
                $error = 'Veuillez répondre à toutes les questions.';
            } else {
                $this->tests->update($id, $data);
                header('Location: index.php?space=front&page=front.tests&updated=1');
                exit;
            }
        }
        require __DIR__ . '/../../Views/FrontOffice/testmental/form.php';
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        Security::verifyCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $test = $id > 0 ? $this->tests->find($id) : null;
        if (!$test || !Security::ownsTest($test)) {
            http_response_code(403);
            exit('Action non autorisée.');
        }
        if ($this->bilans->findByTest($id)) {
            header('Location: index.php?space=front&page=front.tests&locked=1');
            exit;
        }
        $this->tests->delete($id);
        NotificationService::markReadByTest($id);
        header('Location: index.php?space=front&page=front.tests&deleted=1');
        exit;
    }

    private function validatedData(): ?array
    {
        $keys = ['etatmental', 'ideenoir', 'estimesoi', 'isolement', 'desepoir', 'souffrance'];
        $nom = trim((string)($_POST['nomtest'] ?? 'Test de bien-être psychologique'));
        if ($nom === '') {
            $nom = 'Test de bien-être psychologique';
        }
        $data = ['nomtest' => mb_substr($nom, 0, 150)];
        foreach ($keys as $key) {
            $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
            if ($value === false || $value === null || $value < 0 || $value > 3) {
                return null;
            }
            $data[$key] = $value;
        }
        return $data;
    }
}
