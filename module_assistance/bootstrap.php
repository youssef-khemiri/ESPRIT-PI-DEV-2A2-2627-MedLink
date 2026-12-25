<?php
/**
 * Bootstrap réutilisable pour exécution autonome (index.php)
 * et intégration via le Gateway interne du User Module (sans exécuter index.php).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Models/Database.php';
require_once __DIR__ . '/Models/Patient.php';
require_once __DIR__ . '/Models/DemandeAssistance.php';
require_once __DIR__ . '/Models/ChatAssistant.php';
require_once __DIR__ . '/Models/Notification.php';
require_once __DIR__ . '/Models/DemandeMessage.php';
require_once __DIR__ . '/Models/AssistanceAnalyzerAgent.php';
require_once __DIR__ . '/Models/RendezVousApiClient.php';
require_once __DIR__ . '/Models/AssistanceRdvSync.php';
require_once __DIR__ . '/Models/IntervenantInterne.php';
require_once __DIR__ . '/Models/BoCalendrier.php';
require_once __DIR__ . '/Models/Lang.php';
Lang::init();

require_once __DIR__ . '/Controllers/FrontOffice/PatientController.php';
require_once __DIR__ . '/Controllers/FrontOffice/DemandeController.php';
require_once __DIR__ . '/Controllers/FrontOffice/ChatController.php';
require_once __DIR__ . '/Controllers/FrontOffice/NotificationController.php';
require_once __DIR__ . '/Controllers/BackOffice/PatientController.php';
require_once __DIR__ . '/Controllers/BackOffice/DemandeController.php';
require_once __DIR__ . '/Controllers/BackOffice/IntervenantController.php';
require_once __DIR__ . '/Controllers/BackOffice/CalendrierController.php';
require_once __DIR__ . '/Controllers/Api/RendezVousSyncController.php';
