<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Models/Security.php';
require_once __DIR__ . '/Models/TestMental.php';
require_once __DIR__ . '/Models/Bilan.php';
require_once __DIR__ . '/Models/DemandeBilanIA.php';
require_once __DIR__ . '/Models/HistoriqueBilan.php';
require_once __DIR__ . '/Models/AiService.php';
    require_once __DIR__ . '/Models/PsyRendezVous.php';
require_once __DIR__ . '/Models/PdfGenerator.php';
require_once __DIR__ . '/Models/NotificationService.php';
require_once __DIR__ . '/Models/I18n.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Controllers/FrontOffice/TestMentalController.php';
require_once __DIR__ . '/Controllers/FrontOffice/BilanController.php';
require_once __DIR__ . '/Controllers/FrontOffice/UserController.php';
require_once __DIR__ . '/Controllers/BackOffice/TestMentalController.php';
require_once __DIR__ . '/Controllers/BackOffice/BilanController.php';
require_once __DIR__ . '/Controllers/BackOffice/UserController.php';

Security::startSession();
require_once __DIR__ . '/../views/shared/require_login.php';
medlink_require_login();
$requestedSpace = $_GET['space'] ?? (Security::isAdmin() ? 'back' : 'front');
define('APP_SCOPE', ($requestedSpace === 'back') ? 'admin' : 'front');
if (APP_SCOPE === 'front') {
    NotificationService::loadPatientState(Security::currentPatientId());
}

try {
    $db = Config::getConnexion();
    $userModel = new User($db);
    $frontUserController = new FrontUserController($userModel);
    $backUserController = new BackUserController($userModel);
    $testModel = new TestMental($db);
    $bilanModel = new Bilan($db);
    $demandeModel = new DemandeBilanIA($db);
    $historiqueModel = new HistoriqueBilan($db);
    $aiService = new AiService();
    $pdfGenerator = new PdfGenerator();

    $testController = new TestMentalController(
        $testModel,
        $bilanModel,
        $demandeModel,
        $historiqueModel,
        $aiService,
        $pdfGenerator
    );
    $frontBilanController = new FrontBilanController($bilanModel);
    $backTestController = new BackTestMentalController($testModel, $bilanModel);
    $bilanController = new BilanController(
        $bilanModel,
        $testModel,
        $demandeModel,
        $historiqueModel,
        $aiService,
        $pdfGenerator
    );

    $front = [
        'front.home',
        'front.tests',
        'front.test.create',
        'front.test.result',
        'front.test.edit',
        'front.test.delete',
        'front.test.generate_ai',
        'front.bilans',
        'front.demandes',
        'front.bilan.show',
        'front.bilan.pdf',
        'front.module.nutrition',
        'front.module.assistance',
        'front.module.rdv',
        'front.module.marketplace',
        'front.positive.dismiss',
        'front.wellness.dismiss',
        'front.wellness.complete',
        'front.suggestion.dismiss',
        'front.lang',
        'front.emotions',
        'front.emotion.save',
        'front.relax',
        'front.journal',
        'front.journal.save',
        'front.journal.delete',
        'front.questions',
        'front.question.send',
        'front.avatar',
        'front.avatar.save',
        'front.calmroom.save',
        'front.memory.save',
        'front.memory.delete',
        'front.logout',
        'front.notifications',
        'front.bilan.consult_specialist',
        'front.login',
        'front.register',
        'front.profile',
    ];
    $admin = [
        'admin.login',
        'admin.logout',
        'admin.dashboard',
        'admin.tests',
        'admin.test.show',
        'admin.bilans',
        'admin.bilan.show',
        'admin.bilan.create',
        'admin.bilan.edit',
        'admin.bilan.publish',
        'admin.bilan.generate_ai',
        'admin.bilan.pdf',
        'admin.bilan.pdf_regen',
        'admin.bilan.delete',
        'admin.ai',
        'admin.notifications.read',
        'admin.positive.send',
        'admin.wellness.send',
        'admin.question.answer',
        'admin.alert.handle',
        'admin.referral.assign',
        'admin.bilan.refer_psy',
        'admin.users',
        'admin.user.create',
        'admin.user.edit',
        'admin.user.delete',
    ];

    $allowed = APP_SCOPE === 'admin' ? $admin : $front;
    $default = APP_SCOPE === 'admin'
        ? (Security::isAdmin() ? 'admin.dashboard' : 'admin.login')
        : 'front.home';
    $page = $_GET['page'] ?? $default;

    if (!in_array($page, $allowed, true)) {
        http_response_code(404);
        exit('Page introuvable dans cet espace.');
    }

    // La connexion administrateur est celle de MEDLINK : requireAdmin() y renvoie les visiteurs.
    if (APP_SCOPE === 'admin' && $page === 'admin.login' && Security::isAdmin()) {
        header('Location: index.php?space=back&page=admin.dashboard');
        exit;
    }
    if (APP_SCOPE === 'admin') {
        Security::requireAdmin();
    }

    // Compteurs réels et notifications pour la barre de navigation de l'espace administration
    $GLOBALS['vxNavCounts'] = ['pendingTests' => 0, 'draftBilans' => 0, 'notifications' => 0];
    $GLOBALS['vxAdminNotifications'] = [];
    $GLOBALS['vxUnreadNotifs'] = [];
    if (APP_SCOPE === 'admin' && Security::isAdmin()) {
        $pendingTests = (int)$db->query(
            'SELECT COUNT(*) FROM TESTMENTAL t LEFT JOIN BILAN b ON b.idtest = t.idtest WHERE b.idbilan IS NULL'
        )->fetchColumn();
        $draftBilans = (int)$db->query(
            "SELECT COUNT(*) FROM BILAN WHERE statut = 'brouillon'"
        )->fetchColumn();
        $allNotifs = NotificationService::all(12);
        $unreadNotifs = NotificationService::unread();
        $GLOBALS['vxNavCounts'] = [
            'pendingTests' => $pendingTests,
            'draftBilans' => $draftBilans,
            'notifications' => count($unreadNotifs),
        ];
        $GLOBALS['vxAdminNotifications'] = $allNotifs;
        $GLOBALS['vxUnreadNotifs'] = $unreadNotifs;
    }

    $GLOBALS['appleDailyPositive'] = APP_SCOPE === 'front' ? NotificationService::getDailyPositive() : null;
    $GLOBALS['appleWellnessBreak'] = APP_SCOPE === 'front' ? NotificationService::getWellnessBreak() : null;
    $GLOBALS['applePersonalizedSuggestion'] = APP_SCOPE === 'front'
        ? NotificationService::getPersonalizedSuggestion($db, Security::ownedTestIds())
        : null;
    $GLOBALS['appleWeeklySummary'] = APP_SCOPE === 'front'
        ? NotificationService::getWeeklySummary($db, Security::ownedTestIds())
        : null;

    // Demande de rendez-vous restée sans confirmation : notification pour choisir un autre professionnel.
    $GLOBALS['psyRelance'] = null;
    if (APP_SCOPE === 'front' && ($uid = Security::currentPatientId())) {
        $psyRequests = (new PsyRendezVous($db))->requests((int)$uid);
        $GLOBALS['psyRelance'] = PsyRendezVous::aRelancer($psyRequests) ? $psyRequests[0] : null;
    }

    switch ($page) {
        // Espace patient — Santé mentale (APPLE)
        case 'front.home':
            require __DIR__ . '/Views/FrontOffice/home.php';
            break;
        case 'front.tests':
            $testController->index();
            break;
        case 'front.test.create':
            $testController->create();
            break;
        case 'front.test.result':
            $testController->result();
            break;
        case 'front.test.edit':
            $testController->edit();
            break;
        case 'front.test.delete':
            $testController->delete();
            break;
        case 'front.test.generate_ai':
            $testController->generateAi();
            break;
        case 'front.bilans':
            $frontBilanController->index();
            break;
        case 'front.demandes':
            $patientId = Security::currentPatientId();
            $requests = $patientId ? (new PsyRendezVous($db))->requests((int)$patientId) : [];
            $booked = (string)($_SESSION['sante_booked'] ?? '');
            unset($_SESSION['sante_booked']);
            require __DIR__ . '/Views/FrontOffice/testmental/demandes.php';
            break;
        case 'front.bilan.show':
            $viewedBilanId = (int)($_GET['id'] ?? 0);
            if ($viewedBilanId > 0) {
                $_SESSION['apple_weekly_viewed_bilans'][$viewedBilanId] = date('Y-m-d');
                NotificationService::savePatientState(Security::currentPatientId());
            }
            $frontBilanController->show($viewedBilanId);
            break;
        case 'front.bilan.pdf':
            $frontBilanController->downloadPdf((int)($_GET['id'] ?? 0));
            break;

        // Autres modules MEDLINK indépendants (« À venir »)
        case 'front.module.nutrition':
        case 'front.module.assistance':
        case 'front.module.rdv':
        case 'front.module.marketplace':
            $moduleKey = $page;
            require __DIR__ . '/Views/FrontOffice/coming_soon.php';
            break;

        // Administration — APPLE Santé mentale
        case 'admin.login':
            $bilanController->login();
            break;
        case 'admin.logout':
            $bilanController->logout();
            break;
        case 'admin.dashboard':
            $backTestController->dashboard();
            break;
        case 'admin.tests':
            $backTestController->index();
            break;
        case 'admin.test.show':
            $backTestController->show((int)($_GET['id'] ?? 0));
            break;
        case 'admin.bilans':
            $bilanController->adminIndex();
            break;
        case 'admin.bilan.show':
            $bilanController->show((int)($_GET['id'] ?? 0));
            break;
        case 'admin.bilan.create':
            $bilanController->create();
            break;
        case 'admin.bilan.edit':
            $bilanController->edit();
            break;
        case 'admin.bilan.publish':
            $bilanController->publish();
            break;
        case 'admin.bilan.generate_ai':
            $bilanController->generateAi();
            break;
        case 'admin.bilan.pdf':
            $bilanController->downloadPdf((int)($_GET['id'] ?? 0));
            break;
        case 'admin.bilan.pdf_regen':
            $bilanController->regeneratePdf();
            break;
        case 'admin.bilan.delete':
            $bilanController->delete();
            break;
        case 'admin.ai':
            $bilanController->aiCenter();
            break;
        case 'admin.notifications.read':
            $bilanController->markNotificationsRead();
            break;
        case 'admin.positive.send':
            $bilanController->sendPositiveNotification();
            break;
        case 'admin.wellness.send':
            $bilanController->sendWellnessNotification();
            break;
        case 'admin.question.answer':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                NotificationService::answerConfidentialQuestion(
                    (string)($_POST['question_id'] ?? ''),
                    (string)($_POST['answer'] ?? '')
                );
                $_SESSION['apple_admin_flash_success'] = 'Réponse confidentielle envoyée au patient.';
            }
            header('Location: index.php?space=back&page=admin.dashboard');
            exit;
        case 'admin.alert.handle':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                NotificationService::markAlertHandled(
                    (string)($_POST['alert_id'] ?? ''),
                    (string)($_POST['action_note'] ?? '')
                );
                $_SESSION['apple_admin_flash_success'] = 'Alerte marquée comme traitée et enregistrée dans l’historique.';
            }
            header('Location: index.php?space=back&page=admin.dashboard');
            exit;
        case 'admin.referral.assign':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                NotificationService::assignSpecialistWithAi((string)($_POST['referral_id'] ?? ''));
                $_SESSION['apple_admin_flash_success'] = 'Spécialiste sélectionné par filtrage IA et envoyé au patient.';
            }
            header('Location: index.php?space=back&page=admin.dashboard');
            exit;
        case 'admin.bilan.refer_psy':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $bilanId = (int)($_POST['idbilan'] ?? 0);
                $bilan = $bilanId > 0 ? $bilanModel->find($bilanId) : null;
                if ($bilan) {
                    NotificationService::requestSpecialistConsultation(
                        $bilanId,
                        (int)($bilan['scoretotal'] ?? 0),
                        (string)($bilan['niveaustress'] ?? ''),
                        (string)($bilan['recommandation'] ?? '')
                    );
                    $ref = NotificationService::getPatientReferralForBilan($bilanId);
                    if ($ref && !empty($ref['id'])) {
                        NotificationService::assignSpecialistWithAi((string)$ref['id']);
                    }
                    $_SESSION['apple_admin_flash_success'] = 'Patient orienté vers un spécialiste (filtrage IA) et transmis au module Rendez-vous.';
                }
            }
            header('Location: index.php?space=back&page=admin.bilan.show&id=' . (int)($_POST['idbilan'] ?? 0));
            exit;
        case 'front.positive.dismiss':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION['apple_positive_dismissed_date'] = date('Y-m-d');
            }
            $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php?space=front&page=front.home';
            header('Location: ' . $redirect);
            exit;
        case 'front.wellness.dismiss':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION['apple_wellness_dismissed_date'] = date('Y-m-d');
            }
            $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php?space=front&page=front.home';
            header('Location: ' . $redirect);
            exit;
        case 'front.wellness.complete':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION['apple_wellness_dismissed_date'] = date('Y-m-d');
                $_SESSION['apple_weekly_activities'][] = date('Y-m-d');
                NotificationService::savePatientState(Security::currentPatientId());
                $_SESSION['apple_goal_achievement'] = 'Bravo ! Vous avez pris un moment pour votre pause bien-être. Chaque petit pas compte.';
            }
            $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php?space=front&page=front.home';
            header('Location: ' . $redirect);
            exit;
        case 'front.suggestion.dismiss':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION['apple_suggestion_dismissed_date'] = date('Y-m-d');
            }
            $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php?space=front&page=front.home';
            header('Location: ' . $redirect);
            exit;
        case 'front.lang':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                I18n::setLocale((string)($_POST['lang'] ?? 'fr'));
            }
            $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php?space=front&page=front.home';
            header('Location: ' . $redirect);
            exit;
        case 'front.emotions':
            require __DIR__ . '/Views/FrontOffice/emotions/index.php';
            break;
        case 'front.relax':
            require __DIR__ . '/Views/FrontOffice/relax/index.php';
            break;
        case 'front.journal':
            require __DIR__ . '/Views/FrontOffice/journal/index.php';
            break;
        case 'front.journal.save':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $title = trim((string)($_POST['journal_title'] ?? ''));
                $content = trim((string)($_POST['journal_content'] ?? ''));
                if ($content !== '') {
                    $entries = $_SESSION['apple_private_journal'] ?? [];
                    if (!is_array($entries)) {
                        $entries = [];
                    }
                    array_unshift($entries, [
                        'id' => bin2hex(random_bytes(6)),
                        'date' => date('Y-m-d H:i'),
                        'title' => mb_substr($title !== '' ? $title : 'Note du jour', 0, 100),
                        'content' => mb_substr($content, 0, 2000),
                    ]);
                    $_SESSION['apple_private_journal'] = array_slice($entries, 0, 50);
                    NotificationService::savePatientState(Security::currentPatientId());
                    $_SESSION['apple_goal_achievement'] = 'Note enregistrée dans votre journal privé.';
                }
            }
            header('Location: index.php?space=front&page=front.journal');
            exit;
        case 'front.logout':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();
            }
            header('Location: ../index.php');
            exit;
        case 'front.journal.delete':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $delId = (string)($_POST['entry_id'] ?? '');
                $entries = $_SESSION['apple_private_journal'] ?? [];
                if (is_array($entries) && $delId !== '') {
                    $_SESSION['apple_private_journal'] = array_values(array_filter(
                        $entries,
                        static fn(array $e): bool => ($e['id'] ?? '') !== $delId
                    ));
                    NotificationService::savePatientState(Security::currentPatientId());
                }
            }
            header('Location: index.php?space=front&page=front.journal');
            exit;
        case 'front.logout':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();
            }
            header('Location: ../index.php');
            exit;
        case 'front.questions':
            require __DIR__ . '/Views/FrontOffice/questions/index.php';
            break;
        case 'front.login':
        case 'front.register':
            header('Location: ../views/FrontOffice/login.php');
            exit;
        case 'front.profile':
            $frontUserController->profile();
            break;
        case 'admin.users':
            $backUserController->index();
            break;
        case 'admin.user.create':
            $backUserController->create();
            break;
        case 'admin.user.edit':
            $backUserController->edit((int)($_GET['id'] ?? 0));
            break;
        case 'admin.user.delete':
            $backUserController->delete();
            break;
        case 'front.notifications':
            require __DIR__ . '/Views/FrontOffice/notifications/index.php';
            break;
        case 'front.bilan.consult_specialist':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $bilanId = (int)($_POST['idbilan'] ?? 0);
                $bilan = $bilanId > 0 ? $bilanModel->find($bilanId) : null;
                if ($bilan) {
                    NotificationService::requestSpecialistConsultation(
                        $bilanId,
                        (int)($bilan['scoretotal'] ?? 0),
                        (string)($bilan['niveaustress'] ?? ''),
                        (string)($bilan['recommandation'] ?? '')
                    );
                    $_SESSION['apple_patient_flash_success'] = 'Votre demande « Consulter un spécialiste » a été transmise au Back Office Rendez-vous.';
                }
            }
            header('Location: index.php?space=front&page=front.bilan.show&id=' . (int)($_POST['idbilan'] ?? 0));
            exit;
        case 'front.question.send':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $q = trim((string)($_POST['question_text'] ?? ''));
                if ($q !== '') {
                    NotificationService::addConfidentialQuestion(session_id(), $q);
                    $_SESSION['apple_patient_flash_success'] = 'Votre question confidentielle a bien été envoyée à un professionnel.';
                }
            }
            header('Location: index.php?space=front&page=front.questions');
            exit;
        case 'front.avatar':
            require __DIR__ . '/Views/FrontOffice/avatar/index.php';
            break;
        case 'front.avatar.save':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $name = trim((string)($_POST['avatar_name'] ?? 'Mon avatar'));
                $color = (string)($_POST['avatar_color'] ?? '#263653');
                $emotion = (string)($_POST['avatar_emotion'] ?? 'calme');
                $allowedColors = ['#263653', '#28C76F', '#3B82F6', '#FF5A4E', '#FF9F43'];
                $allowedEmotions = ['heureux', 'calme', 'fatigue', 'stresse', 'triste'];
                if (!in_array($color, $allowedColors, true)) $color = '#263653';
                if (!in_array($emotion, $allowedEmotions, true)) $emotion = 'calme';

                $avatar = $_SESSION['apple_avatar'] ?? ['history' => []];
                $history = is_array($avatar['history'] ?? null) ? $avatar['history'] : [];
                array_unshift($history, ['date' => date('Y-m-d H:i'), 'emotion' => $emotion]);
                $_SESSION['apple_avatar'] = [
                    'name' => mb_substr($name !== '' ? $name : 'Mon avatar', 0, 40),
                    'color' => $color,
                    'emotion' => $emotion,
                    'history' => array_slice($history, 0, 30),
                ];
                NotificationService::savePatientState(Security::currentPatientId());
                $_SESSION['apple_goal_achievement'] = 'Votre avatar émotionnel a été mis à jour.';
            }
            header('Location: index.php?space=front&page=front.avatar');
            exit;
        case 'front.calmroom.save':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $wall = (string)($_POST['room_wall'] ?? '#F4F1EA');
                $plants = (int)($_POST['room_plants'] ?? 1);
                $light = (string)($_POST['room_light'] ?? 'douce');
                $allowedWalls = ['#F4F1EA', '#E8F3EC', '#EFEAF8', '#141B2D'];
                $allowedLights = ['douce', 'tamisee', 'jour'];
                if (!in_array($wall, $allowedWalls, true)) $wall = '#F4F1EA';
                if (!in_array($light, $allowedLights, true)) $light = 'douce';
                $plants = max(0, min(3, $plants));
                $_SESSION['apple_calm_room'] = [
                    'wall' => $wall,
                    'plants' => $plants,
                    'light' => $light,
                ];
                NotificationService::savePatientState(Security::currentPatientId());
                $_SESSION['apple_goal_achievement'] = 'Votre pièce de calme a été décorée et enregistrée.';
            }
            header('Location: index.php?space=front&page=front.relax');
            exit;
        case 'front.memory.save':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $type = (string)($_POST['memory_type'] ?? 'moment');
                if (!in_array($type, ['moment', 'citation', 'photo'], true)) {
                    $type = 'moment';
                }
                $title = trim((string)($_POST['memory_title'] ?? ''));
                $content = trim((string)($_POST['memory_content'] ?? ''));
                // Date du souvenir : c'est elle qui fixe le rappel annuel.
                $memoryDate = (string)($_POST['memory_date'] ?? '');
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $memoryDate);
                if (!$parsed || $parsed->format('Y-m-d') !== $memoryDate || $memoryDate > date('Y-m-d')) {
                    $memoryDate = date('Y-m-d');
                }
                $imageData = '';
                if (!empty($_FILES['memory_photo']['tmp_name']) && is_uploaded_file($_FILES['memory_photo']['tmp_name'])) {
                    $size = (int)($_FILES['memory_photo']['size'] ?? 0);
                    $mime = mime_content_type($_FILES['memory_photo']['tmp_name']) ?: '';
                    if ($size > 0 && $size <= 512000 && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                        $rawImg = file_get_contents($_FILES['memory_photo']['tmp_name']);
                        if (is_string($rawImg)) {
                            $imageData = 'data:' . $mime . ';base64,' . base64_encode($rawImg);
                        }
                    }
                }
                if ($title !== '' || $content !== '' || $imageData !== '') {
                    $memories = $_SESSION['apple_memories_museum'] ?? [];
                    if (!is_array($memories)) {
                        $memories = [];
                    }
                    array_unshift($memories, [
                        'id' => bin2hex(random_bytes(6)),
                        'type' => $type,
                        'title' => mb_substr($title !== '' ? $title : 'Bon souvenir', 0, 100),
                        'content' => mb_substr($content, 0, 1000),
                        'image' => $imageData,
                        'date' => $memoryDate,
                    ]);
                    $_SESSION['apple_memories_museum'] = array_slice($memories, 0, 30);
                    NotificationService::savePatientState(Security::currentPatientId());
                    $_SESSION['apple_goal_achievement'] = 'Souvenir ajouté à votre musée privé.';
                }
            }
            header('Location: index.php?space=front&page=front.journal');
            exit;
        case 'front.logout':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();
            }
            header('Location: ../index.php');
            exit;
        case 'front.memory.delete':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $delId = (string)($_POST['memory_id'] ?? '');
                $memories = $_SESSION['apple_memories_museum'] ?? [];
                if (is_array($memories) && $delId !== '') {
                    $_SESSION['apple_memories_museum'] = array_values(array_filter(
                        $memories,
                        static fn(array $m): bool => ($m['id'] ?? '') !== $delId
                    ));
                    NotificationService::savePatientState(Security::currentPatientId());
                }
            }
            header('Location: index.php?space=front&page=front.journal');
            exit;
        case 'front.logout':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();
            }
            header('Location: ../index.php');
            exit;
        case 'front.emotion.save':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Security::verifyCsrf();
                $date = (string)($_POST['emotion_date'] ?? date('Y-m-d'));
                $emotion = (string)($_POST['emotion'] ?? '');
                $allowedEmotions = ['heureux', 'calme', 'fatigue', 'stresse', 'triste'];
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && in_array($emotion, $allowedEmotions, true)) {
                    $_SESSION['apple_emotions'][$date] = $emotion;
                    if ($date === date('Y-m-d')) {
                        if (!isset($_SESSION['apple_avatar']) || !is_array($_SESSION['apple_avatar'])) {
                            $_SESSION['apple_avatar'] = ['name' => 'Mon avatar', 'color' => '#263653', 'emotion' => $emotion, 'history' => []];
                        }
                        $_SESSION['apple_avatar']['emotion'] = $emotion;
                        $history = $_SESSION['apple_avatar']['history'] ?? [];
                        array_unshift($history, ['date' => date('Y-m-d H:i'), 'emotion' => $emotion]);
                        $_SESSION['apple_avatar']['history'] = array_slice($history, 0, 30);
                    }
                    NotificationService::savePatientState(Security::currentPatientId());
                    $_SESSION['apple_goal_achievement'] = 'Émotion enregistrée pour le ' . $date . '. Prendre conscience de ses émotions est un grand pas.';
                }
            }
            header('Location: index.php?space=front&page=front.emotions');
            exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur</title><body style="font-family:Arial;padding:30px"><h1>Connexion impossible</h1><p>Vérifiez que MySQL fonctionne et que la base <b>sante_mentale</b> existe. Vérifiez aussi config.php.</p><p>Détail technique : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p></body></html>';
}
