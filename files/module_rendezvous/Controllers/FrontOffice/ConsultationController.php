<?php

namespace FrontOffice;

use AssistanceSync;
use ClaraMessenger;
use Consultation;
use GeminiAssistant;
use Medecin;
use Reclamation;
use RoleMedical;
use TunisiaHelper;

class ConsultationController
{
    private Medecin $medecinModel;
    private RoleMedical $roleModel;
    private Consultation $consultationModel;
    private Reclamation $reclamationModel;

    public function __construct()
    {
        $this->medecinModel      = new Medecin();
        $this->roleModel         = new RoleMedical();
        $this->consultationModel = new Consultation();
        $this->reclamationModel  = new Reclamation();
    }

    /**
     * Vérifie que l'utilisateur est connecté au module Gestion Utilisateur.
     * Le module Rendez-vous utilise la même session MEDLINKSESSID.
     */
    private function requireLogin(): int
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            header('Location: ../views/FrontOffice/login.php');
            exit;
        }

        return $userId;
    }

    public function index(): void
    {
        $userId = $this->requireLogin();

        $localisation   = trim($_GET['localisation'] ?? '');
        $specialite     = trim($_GET['specialite'] ?? '');
        $categorie      = $_GET['categorie'] ?? 'tous';
        $roleType       = trim($_GET['role_type'] ?? '');
        $dispoOnly      = $_GET['disponible'] ?? '';
        $heureSouhaitee = trim($_GET['heure_souhaitee'] ?? '');

        $medecinFilters = [
            'localisation'    => $localisation,
            'specialite'      => $specialite,
            'disponible'      => $dispoOnly,
            'heure_souhaitee' => $heureSouhaitee,
        ];

        $roleFilters = [
            'localisation'    => $localisation,
            'role_type'       => $roleType,
            'disponible'      => $dispoOnly,
            'heure_souhaitee' => $heureSouhaitee,
        ];

        $medecins = ($categorie === 'roles') ? [] : $this->medecinModel->getAll($medecinFilters);
        $roles    = ($categorie === 'medecins') ? [] : $this->roleModel->getAll($roleFilters);

        $medecinsDispos = array_filter($medecins, static fn($m) => (int) $m['disponible'] === 1);
        $rolesDispos    = array_filter($roles, static fn($r) => (int) $r['disponible'] === 1);

        $aucunPraticienDispo = (count($medecinsDispos) === 0 && count($rolesDispos) === 0);

        // Chaque utilisateur voit uniquement ses propres rendez-vous.
        $consultations = $this->consultationModel->getAllWithPraticiens([
            'user_id' => $userId
        ]);

        $specialites = $this->medecinModel->getSpecialites();

        $localisations = array_values(array_unique(array_merge(
            $this->medecinModel->getLocalisations(),
            $this->roleModel->getLocalisations()
        )));

        sort($localisations);

        $mapMarkers = $this->buildMapMarkers($medecins, $roles);
        $calendarEvents = $this->buildCalendarEvents($consultations);

        $secretaireConfig = $this->reclamationModel->getSecretaireConfig();
        $demandesModules  = $this->reclamationModel->getDemandesModules();

        $activeNav = 'front';
        $pageTitle = 'MEDLINK — Rendez-vous, Praticiens, Carte & Calendrier';

        require __DIR__ . '/../../Views/FrontOffice/consultation/index.php';
    }

    public function show(int $id): void
    {
        $userId = $this->requireLogin();

        $type = $_GET['type'] ?? 'consultation';

        $medecin      = null;
        $roleMedical  = null;
        $consultation = null;

        if ($type === 'medecin') {
            $medecin = $this->medecinModel->getById($id);
        } elseif ($type === 'role') {
            $roleMedical = $this->roleModel->getById($id);
        } else {
            // Un utilisateur ne peut consulter que ses propres rendez-vous.
            $consultation = $this->consultationModel->getById($id, $userId);
        }

        if (!$medecin && !$roleMedical && !$consultation) {
            $_SESSION['flash_error'] = "L'élément demandé est introuvable.";
            header('Location: index.php?space=front&controller=consultation&action=index');
            exit;
        }

        $secretaireConfig = $this->reclamationModel->getSecretaireConfig();
        $activeNav        = 'front';
        $pageTitle        = 'MEDLINK — Fiche détaillée';

        require __DIR__ . '/../../Views/FrontOffice/consultation/details.php';
    }

    /**
     * Route directe depuis le bouton « Prendre rendez-vous » de module_assistance.
     */
    public function bookFromAssistance(): void
    {
        $idPro       = trim((string) ($_GET['id_pro'] ?? ''));
        $idDemande   = trim((string) ($_GET['id_demande'] ?? ''));
        $date        = trim((string) ($_GET['date'] ?? ''));
        $heure       = trim((string) ($_GET['heure'] ?? ''));
        $mode        = strtolower(trim((string) ($_GET['mode'] ?? 'presentiel')));
        $returnUrl   = trim((string) ($_GET['return_url'] ?? ''));
        $callbackUrl = trim((string) ($_GET['callback_url'] ?? DEFAULT_ASSISTANCE_CALLBACK_URL));
        $token       = trim((string) ($_GET['token'] ?? ''));

        if ($idPro === '' || $idDemande === '' || !AssistanceSync::verifyBookingToken($idDemande, $idPro, $token)) {
            $_SESSION['flash_error'] = "Lien de réservation invalide ou expiré (token HMAC incorrect).";
            header('Location: index.php?space=front&controller=consultation&action=index');
            exit;
        }

        $proInt = (int) $idPro;

        $role = ($_GET['type'] ?? '') === 'medecin' ? null : $this->roleModel->getById($proInt);
        $med  = $role ? null : $this->medecinModel->getById($proInt);

        if (!$role && !$med) {
            $_SESSION['flash_error'] = "Professionnel #{$idPro} introuvable dans le module Rendez-vous.";
            header('Location: index.php?space=front&controller=consultation&action=index');
            exit;
        }

        // La demande d'assistance contient déjà tout : Clara réserve sans formulaire.
        $this->bookAutomatically((int) $idDemande, $role ? null : $proInt, $role ? $proInt : null, $mode, $callbackUrl, $returnUrl);
    }

    /** Réserve à partir de la demande d'assistance, puis la signale au module Assistance. */
    private function bookAutomatically(int $idDemande, ?int $medecinId, ?int $roleId, string $mode, string $callbackUrl, string $returnUrl): void
    {
        $userId = $this->requireLogin();
        $db = \Database::getConnection();

        // La demande doit appartenir au patient connecté.
        $q = $db->prepare('SELECT d.*, p.nom, p.prenom, p.tel, p.adresse, u.email, u.phone
            FROM DEMANDE_ASSISTANCE d
            JOIN PATIENT p ON p.idpatient = d.idpatient
            JOIN users u ON u.id = p.iduser
            WHERE d.iddemande = ? AND p.iduser = ?');
        $q->execute([$idDemande, $userId]);
        $demande = $q->fetch();

        if (!$demande) {
            $this->backToList('flash_error', "Demande d'assistance introuvable.");
        }

        // Un second clic ne doit pas créer un deuxième rendez-vous.
        foreach (AssistanceSync::getAllLinks() as $rdvId => $link) {
            $existing = (int) ($link['id_demande'] ?? 0) === $idDemande ? $this->consultationModel->getById((int) $rdvId, $userId) : null;
            if ($existing && $existing['statut'] !== 'annulee') {
                $this->backToList('flash_success', "La demande #{$idDemande} a déjà son rendez-vous (#{$rdvId}).");
            }
        }

        $praticien = $this->resolvePraticien($medecinId, $roleId);
        if (!$praticien) {
            $this->backToList('flash_error', "Ce professionnel n'est plus disponible. Choisissez-en un autre.");
        }

        $details = json_decode((string) ($demande['details_json'] ?? ''), true) ?: [];
        $wantedDate = (string) ($details['date_souhaitee'] ?? '');
        $wantedTime = substr((string) ($details['heure_souhaitee'] ?? ''), 0, 5);
        // La date et l'heure de la demande sont reprises telles quelles : Clara ne les déplace jamais.
        $back = '../views/FrontOffice/assistance.php?entity=demande&action=show&id=' . $idDemande;
        $refuse = function (string $why) use ($back): void {
            $_SESSION['flash_booking'] = $why;
            header('Location: ' . $back);
            exit;
        };
        if ($wantedDate === '' || $wantedTime === '') {
            $refuse("Indiquez la date et l'heure souhaitées dans la demande (bouton Modifier), puis réessayez.");
        }
        if ($wantedDate < date('Y-m-d')) {
            $refuse('La date demandée (' . date('d/m/Y', strtotime($wantedDate)) . ') est déjà passée. Modifiez la date de la demande : l\'heure ' . $wantedTime . ' sera conservée.');
        }
        if ($this->consultationModel->hasConflict($medecinId, $roleId, $wantedDate, $wantedTime)) {
            $refuse("{$praticien['display_name']} est déjà pris à {$wantedTime} ce jour-là. Choisissez un autre professionnel : l'heure de votre demande ne change pas.");
        }
        $slot = [$wantedDate, $wantedTime];

        $phone = TunisiaHelper::normalizePhone($demande['tel'] ?? '');
        if (!TunisiaHelper::isValidTunisianPhone($phone)) {
            $phone = TunisiaHelper::normalizePhone($demande['phone'] ?? '');
        }

        $motif = trim($demande['type_assistance']
            . (!empty($details['type_soin']) ? ' — ' . $details['type_soin'] : '')
            . ' : ' . $demande['description']);

        $data = [
            'user_id'              => $userId,
            'medecin_id'           => $medecinId,
            'role_medical_id'      => $roleId,
            'patient_nom'          => trim($demande['prenom'] . ' ' . $demande['nom']),
            'patient_telephone'    => $phone,
            'patient_email'        => (string) $demande['email'],
            'patient_localisation' => mb_substr((string) ($demande['localisation'] ?: $demande['adresse']), 0, 120),
            'date_rdv'             => $slot[0],
            'heure_rdv'            => $slot[1],
            'type_consultation'    => in_array($mode, ['whatsapp', 'en_ligne'], true) ? 'whatsapp' : 'presentiel',
            'motif'                => $motif,
        ];

        [$newId, $dispatch] = $this->saveWithClara($data, $praticien);
        $idPro = (string) ($roleId ?? $medecinId);

        AssistanceSync::saveLink($newId, [
            'id_demande'   => $idDemande,
            'id_pro'       => $idPro,
            'callback_url' => $callbackUrl,
            'return_url'   => $returnUrl,
        ]);
        AssistanceSync::sendCallback($callbackUrl, $idDemande, $idPro,
            trim($praticien['prenom'] . ' ' . $praticien['nom']), $newId, $slot[0], $slot[1], 'en attente');

        // Retour sur la demande d'assistance, qui affiche l'état de la confirmation.
        header('Location: ../views/FrontOffice/assistance.php?entity=demande&action=show&id=' . $idDemande);
        exit;
    }

    /** Bilan demandé (ou le dernier) du compte connecté, avec les noms des états de santé. */
    private function nutritionBilan(int $userId, int $bilanId): ?array
    {
        $db = \Database::getConnection();
        $q = $db->prepare('SELECT * FROM bilan_objectif WHERE id_utilisateur = ?' . ($bilanId ? ' AND id_bilan = ?' : '')
            . ' ORDER BY date_bilan DESC, id_bilan DESC LIMIT 1');
        $q->execute($bilanId ? [$userId, $bilanId] : [$userId]);
        $bilan = $q->fetch();
        if (!$bilan) {
            return null;
        }
        $names = $db->prepare('SELECT type_maladie FROM etat_sante WHERE FIND_IN_SET(id_etat_sante, ?)');
        $names->execute([(string) $bilan['etats_ids']]);
        $bilan['etats'] = implode(', ', $names->fetchAll(\PDO::FETCH_COLUMN));
        return $bilan;
    }

    private function nutritionPatient(int $userId): array
    {
        $q = \Database::getConnection()->prepare('SELECT u.first_name, u.last_name, u.email, u.phone, u.age,
                (SELECT adresse FROM PATIENT p WHERE p.iduser = u.id ORDER BY idpatient DESC LIMIT 1) AS adresse,
                (SELECT tel FROM PATIENT p WHERE p.iduser = u.id ORDER BY idpatient DESC LIMIT 1) AS tel
            FROM users u WHERE u.id = ?');
        $q->execute([$userId]);
        $u = $q->fetch() ?: [];
        return [
            'nom'          => trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')),
            'email'        => (string) ($u['email'] ?? ''),
            'age'          => (int) ($u['age'] ?? 0),
            'telephone'    => TunisiaHelper::normalizePhone((string) (!empty($u['phone']) ? $u['phone'] : ($u['tel'] ?? ''))),
            'localisation' => mb_substr((string) ($u['adresse'] ?? ''), 0, 120) ?: 'Non précisée',
        ];
    }

    private function psyRendezVous(): \PsyRendezVous
    {
        require_once dirname(__DIR__, 3) . '/santementale/Models/PsyRendezVous.php';
        return new \PsyRendezVous(\Database::getConnection());
    }

    /** Motif prérempli : seulement le score et le niveau, pas le détail des réponses. */
    private function santeMotif(int $userId, int $bilanId): string
    {
        $q = \Database::getConnection()->prepare('SELECT b.scoretotal, b.niveaustress FROM BILAN b
            JOIN testmental t ON t.idtest = b.idtest WHERE b.idbilan = ? AND t.iduser = ?');
        $q->execute([$bilanId, $userId]);
        $b = $q->fetch();
        return 'Consultation psychologique'
            . ($b ? " suite à mon bilan de santé mentale : score {$b['scoretotal']}/18, niveau " . $b['niveaustress'] . '.' : '.');
    }

    private function nutritionMotif(array $bilan, array $patient): string
    {
        $goals = ['perdre' => 'perdre du poids', 'maintenir' => 'maintenir son poids', 'prendre' => 'prendre du poids'];
        $lines = [
            'Consultation nutrition — objectif : ' . ($goals[$bilan['objectif']] ?? $bilan['objectif']),
            "Âge : {$bilan['age']} ans, taille : " . (float) $bilan['taille_cm'] . ' cm, poids : ' . (float) $bilan['poids_kg']
                . ' kg, poids visé : ' . (float) $bilan['poids_cible_kg'] . ' kg, IMC : ' . (float) $bilan['imc'],
            'Besoin conseillé : ' . (int) $bilan['calories_cibles'] . ' kcal/jour, régime : ' . $bilan['regime'],
            'État de santé : ' . ($bilan['etats'] ?: 'aucun signalé') . (!empty($bilan['grossesse']) ? ', grossesse' : ''),
        ];
        if (trim((string) $bilan['allergies']) !== '') $lines[] = 'Allergies : ' . $bilan['allergies'];
        if (trim((string) $bilan['notes']) !== '') $lines[] = 'Notes : ' . $bilan['notes'];
        return implode("\n", $lines);
    }

    /** Message de Clara, enregistrement du rendez-vous et journal d'envoi : [id du rendez-vous, envoi]. */
    private function saveWithClara(array $data, array $praticien): array
    {
        $dispatch = ClaraMessenger::dispatch($data, $praticien, $this->reclamationModel->getSecretaireConfig(), false);
        $data['whatsapp_message'] = $dispatch['message'];
        $data['whatsapp_envoye']  = !empty($dispatch['whatsapp_api_sent']) ? 1 : 0;
        $data['statut']           = 'en_attente';

        $newId = $this->consultationModel->create($data);

        $this->reclamationModel->logDispatch([
            'rdv_id'    => $newId,
            'praticien' => $praticien['display_name'],
            'phone'     => $dispatch['phone'],
            'patient'   => $data['patient_nom'],
            'wa_sent'   => $dispatch['whatsapp_api_sent'],
            'wa_msg'    => $dispatch['whatsapp_api_msg'],
        ]);
        return [$newId, $dispatch];
    }

    /** Premier créneau libre à partir de la date et de l'heure souhaitées : [date, heure] ou null. */
    private function firstFreeSlot(array $praticien, ?int $medecinId, ?int $roleId, string $date, string $time): ?array
    {
        $open  = max('08:00', substr($praticien['heure_debut'] ?? '08:00', 0, 5));
        $close = min('20:00', substr($praticien['heure_fin'] ?? '20:00', 0, 5));
        $days  = array_map('trim', explode(',', (string) ($praticien['jours_dispo'] ?? '')));
        $names = [1 => 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
        $from  = $time === '' ? $open : min(max($time, $open), $close);
        $start = max($date, date('Y-m-d'));

        for ($i = 0; $i < 60; $i++) {
            $day = date('Y-m-d', strtotime("$start +$i day"));
            if (!in_array($names[(int) date('N', strtotime($day))], $days, true)) {
                continue;
            }
            for ($t = strtotime("$day $from"); $t <= strtotime("$day $close"); $t += 1800) {
                if ($t > time() && !$this->consultationModel->hasConflict($medecinId, $roleId, $day, date('H:i', $t))) {
                    return [$day, date('H:i', $t)];
                }
            }
        }
        return null;
    }

    private function backToList(string $key, string $message): void
    {
        $_SESSION[$key] = $message;
        header('Location: index.php?space=front&controller=consultation&action=index#mes-rendez-vous');
        exit;
    }

    public function form(): void
    {
        $this->requireLogin();

        $medecins    = $this->medecinModel->getAll(['disponible' => 1]);
        $allMedecins = $this->medecinModel->getAll();
        $roles       = $this->roleModel->getAll(['disponible' => 1]);
        $allRoles    = $this->roleModel->getAll();

        $selectedMedecinId = isset($_GET['medecin_id']) ? (int) $_GET['medecin_id'] : (isset($_GET['id_medecin']) ? (int) $_GET['id_medecin'] : null);
        $selectedRoleId    = isset($_GET['role_medical_id']) ? (int) $_GET['role_medical_id'] : null;
        $selectedMode      = $_GET['mode'] ?? 'presentiel';
        $selectedDate      = $_GET['date'] ?? '';
        $patientZone       = trim($_GET['zone'] ?? '');

        // Support Santé Mentale (APPLE).
        $psyEmail = trim((string) ($_REQUEST['psy_email'] ?? ''));
        $psyName  = trim((string) ($_REQUEST['psy_name'] ?? ''));
        $idBilan  = trim((string) ($_REQUEST['idbilan'] ?? ''));

        if ($idBilan !== '') {
            $_SESSION['sante_mentale_idbilan'] = $idBilan;
        }

        if (!$selectedMedecinId && !$selectedRoleId && ($psyEmail !== '' || $psyName !== '')) {
            foreach ($allMedecins as $m) {
                $full = trim(($m['prenom'] ?? '') . ' ' . ($m['nom'] ?? ''));

                if (
                    ($psyEmail !== '' && strcasecmp($m['email'] ?? '', $psyEmail) === 0)
                    || ($psyName !== '' && (stripos($full, $psyName) !== false || stripos($psyName, $m['nom'] ?? '') !== false))
                ) {
                    $selectedMedecinId = (int) $m['id'];
                    break;
                }
            }

            if (!$selectedMedecinId) {
                foreach ($allRoles as $r) {
                    $full = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? ''));

                    if (
                        ($psyEmail !== '' && strcasecmp($r['email'] ?? '', $psyEmail) === 0)
                        || ($psyName !== '' && (stripos($full, $psyName) !== false || stripos($psyName, $r['nom'] ?? '') !== false))
                    ) {
                        $selectedRoleId = (int) $r['id'];
                        break;
                    }
                }
            }
        }

        // Depuis le module Nutrition : uniquement les nutritionnistes, formulaire prérempli avec le dossier.
        $fromNutrition = ($_GET['from'] ?? $_SESSION['old_input']['from'] ?? '') === 'nutrition';
        if ($fromNutrition) {
            $userId  = $this->requireLogin();
            $isNutri = static fn($r) => $r['role_type'] === 'Nutritionniste';
            $roles    = array_values(array_filter($roles, $isNutri));
            $allRoles = array_values(array_filter($allRoles, $isNutri));
            if (!in_array($selectedRoleId, array_map('intval', array_column($roles, 'id')), true)) {
                $selectedRoleId = isset($roles[0]) ? (int) $roles[0]['id'] : null;
            }
            if (empty($_SESSION['old_input'])) {
                $patient = $this->nutritionPatient($userId);
                $bilan   = $this->nutritionBilan($userId, (int) ($_GET['bilan'] ?? 0));
                $_SESSION['old_input'] = [
                    'praticien_type'       => 'role',
                    'patient_nom'          => $patient['nom'],
                    'patient_telephone'    => $patient['telephone'],
                    'patient_email'        => $patient['email'],
                    'patient_localisation' => $patient['localisation'],
                    'motif'                => $bilan ? $this->nutritionMotif($bilan, $patient) : 'Consultation nutrition',
                ];
            }
        }

        // Depuis le module Santé mentale : psychologues et psychiatres, sans ceux qui n'ont pas confirmé.
        $fromSante = ($_GET['from'] ?? $_SESSION['old_input']['from'] ?? '') === 'sante';
        $santeBilanId = (int) ($_GET['bilan'] ?? $_SESSION['old_input']['idbilan_sante'] ?? 0);
        if ($fromSante) {
            $userId  = $this->requireLogin();
            $mine    = $this->psyRendezVous()->requests($userId); // charge aussi la classe
            $refused = \PsyRendezVous::refused($mine);
            $isPsyMed  = static fn($m) => stripos((string) $m['specialite'], 'psych') !== false && !in_array('medecin:' . $m['id'], $refused, true);
            $isPsyRole = static fn($r) => $r['role_type'] === 'Psychologue' && !in_array('role:' . $r['id'], $refused, true);
            $medecins    = array_values(array_filter($medecins, $isPsyMed));
            $allMedecins = array_values(array_filter($allMedecins, $isPsyMed));
            $roles       = array_values(array_filter($roles, $isPsyRole));
            $allRoles    = array_values(array_filter($allRoles, $isPsyRole));
            $selectedMedecinId = in_array($selectedMedecinId, array_map('intval', array_column($medecins, 'id')), true)
                ? $selectedMedecinId : (isset($medecins[0]) ? (int) $medecins[0]['id'] : null);
            $selectedRoleId = in_array($selectedRoleId, array_map('intval', array_column($roles, 'id')), true)
                ? $selectedRoleId : (isset($roles[0]) ? (int) $roles[0]['id'] : null);
            if (empty($_SESSION['old_input'])) {
                $patient = $this->nutritionPatient($userId);
                $_SESSION['old_input'] = [
                    'praticien_type'       => $roles ? 'role' : 'medecin',
                    'patient_nom'          => $patient['nom'],
                    'patient_telephone'    => $patient['telephone'],
                    'patient_email'        => $patient['email'],
                    'patient_localisation' => $patient['localisation'],
                    'motif'                => $this->santeMotif($userId, $santeBilanId),
                ];
            }
        }

        $consultation     = null;
        $isEdit           = false;
        $secretaireConfig = $this->reclamationModel->getSecretaireConfig();
        $activeNav        = 'booking';
        $pageTitle        = 'MEDLINK — Prendre un Rendez-vous';

        require __DIR__ . '/../../Views/FrontOffice/consultation/form.php';
    }

    public function create(): void
    {
        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=front&controller=consultation&action=form');
            exit;
        }

        $validation = $this->validateConsultationInput($_POST);

        if (!empty($validation['errors'])) {
            $_SESSION['flash_error']  = implode('<br>', $validation['errors']);
            $_SESSION['field_errors'] = $validation['field_errors'];
            $_SESSION['old_input']    = $_POST;

            header('Location: index.php?space=front&controller=consultation&action=form');
            exit;
        }

        $data = $validation['data'];

        // L'identifiant vient de la session, jamais du formulaire.
        $data['user_id'] = $userId;

        $praticien = $this->resolvePraticien($data['medecin_id'], $data['role_medical_id']);

        if (!$praticien) {
            $_SESSION['flash_error'] = "Le praticien sélectionné est actuellement indisponible ou introuvable. Veuillez en choisir un autre ou consulter MediBot.";
            $_SESSION['old_input']   = $_POST;

            header('Location: index.php?space=front&controller=consultation&action=form');
            exit;
        }

        $hRdv   = substr($data['heure_rdv'], 0, 5);
        $hDebut = substr($praticien['heure_debut'] ?? '08:00', 0, 5);
        $hFin   = substr($praticien['heure_fin'] ?? '20:00', 0, 5);

        if ($hRdv < $hDebut || $hRdv > $hFin) {
            $_SESSION['flash_error']  = "L'horaire choisi ({$hRdv}) est en dehors des heures de disponibilité de {$praticien['display_name']} ({$hDebut} – {$hFin}).";
            $_SESSION['field_errors'] = ['heure_rdv' => "Choisissez un créneau entre {$hDebut} et {$hFin}."];
            $_SESSION['old_input']    = $_POST;

            header('Location: index.php?space=front&controller=consultation&action=form');
            exit;
        }

        if ($this->consultationModel->hasConflict($data['medecin_id'], $data['role_medical_id'], $data['date_rdv'], $data['heure_rdv'])) {
            $_SESSION['flash_error']  = "Ce créneau ({$hRdv} le {$data['date_rdv']}) est déjà réservé pour ce praticien. Sélectionnez un créneau libre.";
            $_SESSION['field_errors'] = ['heure_rdv' => "Créneau déjà occupé."];
            $_SESSION['old_input']    = $_POST;

            header('Location: index.php?space=front&controller=consultation&action=form');
            exit;
        }

        $secretaireConfig = $this->reclamationModel->getSecretaireConfig();
        $dispatch = ClaraMessenger::dispatch($data, $praticien, $secretaireConfig, false);

        $data['whatsapp_message'] = $dispatch['message'];
        $data['whatsapp_envoye']  = !empty($dispatch['whatsapp_api_sent']) ? 1 : 0;
        $data['statut']           = 'en_attente';

        $newId = $this->consultationModel->create($data);

        // Ancien contexte de réservation Assistance : il ne doit jamais rattacher un autre rendez-vous à une demande.
        unset($_SESSION['assistance_booking']);

        $this->reclamationModel->logDispatch([
            'rdv_id'    => $newId,
            'praticien' => $praticien['display_name'],
            'phone'     => $dispatch['phone'],
            'patient'   => $data['patient_nom'],
            'wa_sent'   => $dispatch['whatsapp_api_sent'],
            'wa_msg'    => $dispatch['whatsapp_api_msg'],
        ]);

        // Demande partie du module Santé mentale : suivie sur sa page « Mes demandes ».
        if (($_POST['from'] ?? '') === 'sante') {
            $this->psyRendezVous()->link((int) $newId, (int) ($_POST['idbilan_sante'] ?? 0));
            $_SESSION['sante_booked'] = "Clara a enregistré votre demande avec {$praticien['display_name']} le "
                . date('d/m/Y', strtotime($data['date_rdv'])) . ' à ' . substr($data['heure_rdv'], 0, 5) . '.';
            header('Location: ../santementale/index.php?space=front&page=front.demandes');
            exit;
        }

        // Demande partie du module Nutrition : retour sur sa page « Mes demandes ».
        if (($_POST['from'] ?? '') === 'nutrition') {
            $_SESSION['nutrition_booked'] = "Clara a enregistré votre demande avec {$praticien['display_name']} le "
                . date('d/m/Y', strtotime($data['date_rdv'])) . ' à ' . substr($data['heure_rdv'], 0, 5) . '.'
                . (!empty($dispatch['whatsapp_api_sent']) ? ' Le message WhatsApp a été envoyé.' : ' Le message WhatsApp a été préparé.');
            header('Location: ../module-nutrition/demandes');
            exit;
        }

        $_SESSION['flash_success'] = !empty($dispatch['whatsapp_api_sent'])
            ? "Rendez-vous #{$newId} confirmé ! Clara a envoyé automatiquement le message WhatsApp à {$praticien['display_name']} (+{$dispatch['phone']})."
            : "Rendez-vous #{$newId} confirmé ! Le message WhatsApp de Clara pour {$praticien['display_name']} (+{$dispatch['phone']}) a été préparé.";

        $_SESSION['whatsapp_dispatch'] = [
            'id'                => $newId,
            'phone'             => $dispatch['phone'],
            'url'               => $dispatch['url'] ?? '',
            'praticien'         => $praticien['display_name'],
            'message'           => $dispatch['message'],
            'mode'              => $data['type_consultation'],
            'whatsapp_provider' => $dispatch['whatsapp_provider'] ?? 'none',
            'whatsapp_api_sent' => $dispatch['whatsapp_api_sent'],
            'whatsapp_api_msg'  => $dispatch['whatsapp_api_msg'],
        ];

        header('Location: index.php?space=front&controller=consultation&action=index#mes-rendez-vous');
        exit;
    }

    public function edit(int $id): void
    {
        $userId = $this->requireLogin();

        // Vérifie que le rendez-vous appartient à l'utilisateur connecté.
        $consultation = $this->consultationModel->getById($id, $userId);

        if (!$consultation) {
            $_SESSION['flash_error'] = "Rendez-vous introuvable.";
            header('Location: index.php?space=front&controller=consultation&action=index');
            exit;
        }

        if ($consultation['statut'] === 'terminee') {
            $_SESSION['flash_error'] = "Une consultation terminée ne peut plus être modifiée.";
            header('Location: index.php?space=front&controller=consultation&action=index#mes-rendez-vous');
            exit;
        }

        $medecins    = $this->medecinModel->getAll(['disponible' => 1]);
        $allMedecins = $this->medecinModel->getAll();
        $roles       = $this->roleModel->getAll(['disponible' => 1]);
        $allRoles    = $this->roleModel->getAll();

        $selectedMedecinId = $consultation['medecin_id'] ? (int) $consultation['medecin_id'] : null;
        $selectedRoleId    = $consultation['role_medical_id'] ? (int) $consultation['role_medical_id'] : null;
        $selectedMode      = $consultation['type_consultation'];
        $selectedDate      = $consultation['date_rdv'];
        $patientZone       = $consultation['patient_localisation'];
        $isEdit            = true;

        $secretaireConfig = $this->reclamationModel->getSecretaireConfig();
        $activeNav        = 'booking';
        $pageTitle        = 'MEDLINK — Modifier le Rendez-vous #' . $id;

        require __DIR__ . '/../../Views/FrontOffice/consultation/form.php';
    }

    public function update(int $id): void
    {
        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=front&controller=consultation&action=index');
            exit;
        }

        // Vérifie que le rendez-vous appartient à l'utilisateur connecté.
        $existing = $this->consultationModel->getById($id, $userId);

        if (!$existing) {
            $_SESSION['flash_error'] = "Rendez-vous introuvable.";
            header('Location: index.php?space=front&controller=consultation&action=index');
            exit;
        }

        $validation = $this->validateConsultationInput($_POST);

        if (!empty($validation['errors'])) {
            $_SESSION['flash_error']  = implode('<br>', $validation['errors']);
            $_SESSION['field_errors'] = $validation['field_errors'];
            $_SESSION['old_input']    = $_POST;

            header('Location: index.php?space=front&controller=consultation&action=edit&id=' . $id);
            exit;
        }

        $data = $validation['data'];
        $data['user_id'] = $userId;

        $praticien = $this->resolvePraticien($data['medecin_id'], $data['role_medical_id']);

        if (!$praticien) {
            $_SESSION['flash_error'] = "Le praticien sélectionné est indisponible ou introuvable.";
            header('Location: index.php?space=front&controller=consultation&action=edit&id=' . $id);
            exit;
        }

        if ($this->consultationModel->hasConflict($data['medecin_id'], $data['role_medical_id'], $data['date_rdv'], $data['heure_rdv'], $id)) {
            $_SESSION['flash_error'] = "Ce nouveau créneau est déjà occupé pour ce praticien.";
            header('Location: index.php?space=front&controller=consultation&action=edit&id=' . $id);
            exit;
        }

        $secretaireConfig = $this->reclamationModel->getSecretaireConfig();
        $dispatch = ClaraMessenger::dispatch($data, $praticien, $secretaireConfig, true);

        $data['whatsapp_message'] = $dispatch['message'];
        $data['whatsapp_envoye']  = !empty($dispatch['whatsapp_api_sent']) ? 1 : 0;

        // Mise à jour uniquement si le rendez-vous appartient à cet utilisateur.
        $this->consultationModel->update($id, $data, $userId);

        if ($link = AssistanceSync::getLink($id)) {
            $idProCallback = (string) ($data['role_medical_id'] ?? $data['medecin_id'] ?? $link['id_pro']);
            $pratNomSimple = trim(($praticien['prenom'] ?? '') . ' ' . ($praticien['nom'] ?? ''));

            AssistanceSync::sendCallback(
                (string) ($link['callback_url'] ?? DEFAULT_ASSISTANCE_CALLBACK_URL),
                (int) $link['id_demande'],
                $idProCallback,
                $pratNomSimple,
                $id,
                $data['date_rdv'],
                $data['heure_rdv'],
                'confirmé'
            );
        }

        $this->reclamationModel->logDispatch([
            'rdv_id'    => $id,
            'praticien' => $praticien['display_name'],
            'phone'     => $dispatch['phone'],
            'patient'   => $data['patient_nom'],
            'wa_sent'   => $dispatch['whatsapp_api_sent'],
            'wa_msg'    => $dispatch['whatsapp_api_msg'],
        ]);

        $_SESSION['flash_success'] = !empty($dispatch['whatsapp_api_sent'])
            ? "Rendez-vous #{$id} mis à jour ! Clara a renvoyé automatiquement le message WhatsApp à {$praticien['display_name']} (+{$dispatch['phone']})."
            : "Rendez-vous #{$id} mis à jour ! Le message WhatsApp mis à jour pour {$praticien['display_name']} (+{$dispatch['phone']}) est enregistré.";

        $_SESSION['whatsapp_dispatch'] = [
            'id'                => $id,
            'phone'             => $dispatch['phone'],
            'url'               => $dispatch['url'] ?? '',
            'praticien'         => $praticien['display_name'],
            'message'           => $dispatch['message'],
            'mode'              => $data['type_consultation'],
            'whatsapp_provider' => $dispatch['whatsapp_provider'] ?? 'none',
            'whatsapp_api_sent' => $dispatch['whatsapp_api_sent'],
            'whatsapp_api_msg'  => $dispatch['whatsapp_api_msg'],
        ];

        header('Location: index.php?space=front&controller=consultation&action=index#mes-rendez-vous');
        exit;
    }

    public function delete(int $id): void
    {
        $userId = $this->requireLogin();

        // Vérifie que le rendez-vous appartient à l'utilisateur connecté.
        $existing = $this->consultationModel->getById($id, $userId);

        if (!$existing) {
            $_SESSION['flash_error'] = "Rendez-vous introuvable.";
        } elseif ($existing['statut'] === 'terminee') {
            $_SESSION['flash_error'] = "Impossible de supprimer une consultation déjà terminée.";
        } else {
            if ($link = AssistanceSync::getLink($id)) {
                AssistanceSync::sendCallback(
                    (string) ($link['callback_url'] ?? DEFAULT_ASSISTANCE_CALLBACK_URL),
                    (int) $link['id_demande'],
                    (string) ($link['id_pro'] ?? ''),
                    '',
                    $id,
                    (string) ($existing['date_rdv'] ?? ''),
                    (string) ($existing['heure_rdv'] ?? ''),
                    'annulé'
                );
            }

            $this->consultationModel->delete($id, $userId);

            $_SESSION['flash_success'] = "Rendez-vous #{$id} annulé et supprimé avec succès.";
        }

        header('Location: index.php?space=front&controller=consultation&action=index#mes-rendez-vous');
        exit;
    }

    public function submitReclamation(): void
    {
        header('Location: index.php?space=front&controller=consultation&action=index');
        exit;
    }

    /**
     * Passerelle inter-modules : Clara reçoit une demande.
     */
    public function receiveModuleDemande(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=front&controller=consultation&action=index#demandes-clara');
            exit;
        }

        $source      = trim((string) ($_POST['source_module'] ?? 'assistance'));
        $roleDemande = trim((string) ($_POST['role_demande'] ?? ''));
        $patientNom  = trim((string) ($_POST['patient_nom'] ?? 'Patient MEDLINK'));
        $patientTel  = TunisiaHelper::normalizePhone((string) ($_POST['patient_telephone'] ?? ''));
        $zone        = trim((string) ($_POST['patient_localisation'] ?? ''));
        $motif       = trim((string) ($_POST['motif'] ?? 'Demande d\'orientation médicale'));

        $sourceLabels = [
            'nutrition'     => 'Nutrition (Mariem Marzouk)',
            'sante_mentale' => 'Santé mentale (Tasnim Debbiche)',
            'assistance'    => 'Assistance (Khadija Arfa)',
        ];

        $sourceLabel = $sourceLabels[$source] ?? $source;

        $dispoRoles = $this->roleModel->getAll(array_filter([
            'role_type'    => $roleDemande,
            'localisation' => $zone,
            'disponible'   => 1,
        ]));

        if (empty($dispoRoles) && $roleDemande !== '') {
            $dispoRoles = $this->roleModel->getAll([
                'role_type'  => $roleDemande,
                'disponible' => 1
            ]);
        }

        $propositions = [];

        foreach ($dispoRoles as $r) {
            $propositions[] = [
                'type'    => 'role',
                'id'      => (int) $r['id'],
                'nom'     => trim($r['prenom'] . ' ' . $r['nom']),
                'meta'    => $r['role_type'] . ' · ' . $r['localisation'],
                'horaire' => substr($r['heure_debut'] ?? '08:00', 0, 5) . ' - ' . substr($r['heure_fin'] ?? '19:00', 0, 5),
                'tarif'   => number_format((float) $r['tarif'], 2) . ' DT',
                'bookUrl' => 'index.php?space=front&controller=consultation&action=form&role_medical_id=' . (int) $r['id'],
            ];
        }

        if (empty($propositions)) {
            $dispoMeds = $this->medecinModel->getAll(['disponible' => 1]);

            foreach (array_slice($dispoMeds, 0, 3) as $m) {
                $propositions[] = [
                    'type'    => 'medecin',
                    'id'      => (int) $m['id'],
                    'nom'     => TunisiaHelper::formatDrName($m['prenom'], $m['nom']),
                    'meta'    => $m['specialite'] . ' · ' . $m['localisation'],
                    'horaire' => substr($m['heure_debut'] ?? '08:30', 0, 5) . ' - ' . substr($m['heure_fin'] ?? '17:30', 0, 5),
                    'tarif'   => number_format((float) $m['tarif'], 2) . ' DT',
                    'bookUrl' => 'index.php?space=front&controller=consultation&action=form&medecin_id=' . (int) $m['id'],
                ];
            }
        }

        $countProp = count($propositions);

        $claraReply = $countProp > 0
            ? "Bonjour ! Ici Clara (secrétaire virtuelle MEDLINK). J'ai bien reçu la demande du module {$sourceLabel} pour {$patientNom}. Voici {$countProp} professionnel(s) disponible(s) en ce moment pour vous orienter :"
            : "Bonjour ! Ici Clara. J'ai bien reçu la demande du module {$sourceLabel} pour {$patientNom}, mais aucun praticien n'est disponible actuellement pour ce rôle. Vous pouvez réessayer plus tard ou poser votre question au Chatbot IA.";

        $id = $this->reclamationModel->addDemandeModule([
            'source_module'        => $source,
            'source_label'         => $sourceLabel,
            'role_demande'         => $roleDemande ?: 'Médecin / Rôle médical',
            'patient_nom'          => $patientNom,
            'patient_telephone'    => $patientTel,
            'patient_localisation' => $zone ?: 'Tunisie',
            'motif'                => $motif,
            'clara_reply'          => $claraReply,
            'propositions'         => $propositions,
            'statut'               => $countProp > 0 ? 'repondue_clara' : 'en_attente',
        ]);

        $_SESSION['flash_success'] = "Demande #{$id} reçue depuis {$sourceLabel} ! Clara a automatiquement répondu avec les praticiens disponibles.";

        header('Location: index.php?space=front&controller=consultation&action=index#demandes-clara');
        exit;
    }

    /**
     * Endpoint AJAX pour les créneaux occupés/libres.
     */
    public function slotsAjax(): void
    {
        // Les créneaux affichés ne révèlent pas les informations personnelles.
        if (ob_get_level() > 0) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        $dateRdv       = trim($_GET['date_rdv'] ?? '');
        $medecinId     = !empty($_GET['medecin_id']) ? (int) $_GET['medecin_id'] : null;
        $roleMedicalId = !empty($_GET['role_medical_id']) ? (int) $_GET['role_medical_id'] : null;
        $excludeId     = !empty($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : null;

        if ($dateRdv === '' || ($medecinId === null && $roleMedicalId === null)) {
            echo json_encode(['booked' => [], 'start' => '08:00', 'end' => '20:00']);
            exit;
        }

        $prat = $medecinId
            ? $this->medecinModel->getById($medecinId)
            : $this->roleModel->getById($roleMedicalId);

        $booked = $this->consultationModel->getBookedSlots($dateRdv, $medecinId, $roleMedicalId, $excludeId);

        echo json_encode([
            'booked' => $booked,
            'start'  => substr($prat['heure_debut'] ?? '08:30', 0, 5),
            'end'    => substr($prat['heure_fin'] ?? '17:30', 0, 5),
            'jours'  => $prat['jours_dispo'] ?? '',
        ]);

        exit;
    }

    /**
     * Endpoint AJAX pour le Chatbot IA Gemini.
     */
    public function aiChatAjax(): void
    {
        if (ob_get_level() > 0) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        $raw          = file_get_contents('php://input');
        $input        = json_decode($raw, true) ?: $_POST;
        $message      = trim((string) ($input['message'] ?? ''));
        $localisation = trim((string) ($input['localisation'] ?? ''));
        $history      = is_array($input['history'] ?? null) ? $input['history'] : [];

        if ($message === '') {
            echo json_encode([
                'ok'       => false,
                'provider' => 'fallback',
                'reply'    => "Bonjour ! Je suis MediBot (IA MEDLINK). Posez-moi n'importe quelle question sur votre santé, un rendez-vous ou un praticien.",
            ]);
            exit;
        }

        $medecins = $this->medecinModel->getAll();
        $roles    = $this->roleModel->getAll();
        $config   = $this->reclamationModel->getSecretaireConfig();

        $res = GeminiAssistant::ask($message, $localisation, $history, $medecins, $roles, $config);

        echo json_encode([
            'ok'       => true,
            'provider' => $res['provider'],
            'reply'    => $res['reply'],
        ]);

        exit;
    }

    /**
     * Endpoint AJAX pour déposer une réclamation depuis le Chatbot.
     */
    public function submitReclamationAjax(): void
    {
        if (ob_get_level() > 0) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        $raw   = file_get_contents('php://input');
        $input = json_decode($raw, true) ?: $_POST;

        $nom          = trim((string) ($input['patient_nom'] ?? ''));
        $email        = trim((string) ($input['patient_email'] ?? ''));
        $localisation = trim((string) ($input['patient_localisation'] ?? ''));
        $sujet        = trim((string) ($input['sujet'] ?? ''));
        $description  = trim((string) ($input['description'] ?? ''));

        $errors = [];

        if (mb_strlen($nom) < 3) {
            $errors[] = "Veuillez saisir votre nom complet (au moins 3 caractères).";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Veuillez saisir une adresse e-mail valide.";
        }

        if (mb_strlen($sujet) < 3) {
            $errors[] = "Veuillez préciser le sujet de votre réclamation.";
        }

        if (mb_strlen($description) < 10) {
            $errors[] = "Veuillez décrire votre réclamation en au moins 10 caractères.";
        }

        if (!empty($errors)) {
            echo json_encode([
                'ok'    => false,
                'error' => implode(' ', $errors)
            ]);
            exit;
        }

        $medecins = $this->medecinModel->getAll();
        $roles    = $this->roleModel->getAll();
        $config   = $this->reclamationModel->getSecretaireConfig();

        $aiRes = GeminiAssistant::ask(
            "Un patient signale une réclamation ({$sujet}) : {$description}. Rédige une réponse empathique, rassurante et professionnelle en 2-3 phrases confirmant la prise en charge.",
            $localisation,
            [],
            $medecins,
            $roles,
            $config
        );

        $recId = $this->reclamationModel->createReclamation([
            'patient_nom'          => $nom,
            'patient_email'        => $email,
            'patient_localisation' => $localisation,
            'sujet'                => $sujet,
            'description'          => $description,
            'reponse_ia'           => $aiRes['reply'],
        ]);

        echo json_encode([
            'ok'    => true,
            'id'    => $recId,
            'reply' => "Réclamation #{$recId} enregistrée et transmise à l'administration MEDLINK.\n\n" . $aiRes['reply'],
        ]);

        exit;
    }

    private function validateConsultationInput(array $post): array
    {
        $errors      = [];
        $fieldErrors = [];

        $cibleType     = $post['praticien_type'] ?? 'medecin';
        $medecinId     = ($cibleType === 'medecin' && !empty($post['medecin_id'])) ? (int) $post['medecin_id'] : null;
        $roleMedicalId = ($cibleType === 'role' && !empty($post['role_medical_id'])) ? (int) $post['role_medical_id'] : null;

        if ($medecinId === null && $roleMedicalId === null) {
            $msg = "Veuillez sélectionner un médecin ou un rôle médical disponible.";
            $errors[] = $msg;
            $fieldErrors[$cibleType === 'role' ? 'role_medical_id' : 'medecin_id'] = $msg;
        }

        $patientNom   = trim($post['patient_nom'] ?? '');
        $patientTel   = TunisiaHelper::normalizePhone($post['patient_telephone'] ?? '');
        $patientEmail = trim($post['patient_email'] ?? '');
        $patientLoc   = trim($post['patient_localisation'] ?? '');
        $dateRdv      = trim($post['date_rdv'] ?? '');
        $heureRdv     = trim($post['heure_rdv'] ?? '');
        $typeConsult  = $post['type_consultation'] ?? 'presentiel';
        $motif        = trim($post['motif'] ?? '');

        if (mb_strlen($patientNom) < 3) {
            $msg = "Le nom complet du patient doit contenir au moins 3 caractères.";
            $errors[] = $msg;
            $fieldErrors['patient_nom'] = $msg;
        }

        if (!TunisiaHelper::isValidTunisianPhone($patientTel)) {
            $msg = "Le numéro de téléphone tunisien doit contenir exactement 8 chiffres (ex : 20 123 456).";
            $errors[] = $msg;
            $fieldErrors['patient_telephone'] = $msg;
        }

        if (!filter_var($patientEmail, FILTER_VALIDATE_EMAIL)) {
            $msg = "Veuillez saisir une adresse e-mail valide (ex : nom@domaine.tn).";
            $errors[] = $msg;
            $fieldErrors['patient_email'] = $msg;
        }

        if (mb_strlen($patientLoc) < 2) {
            $msg = "Veuillez indiquer votre ville ou zone géographique.";
            $errors[] = $msg;
            $fieldErrors['patient_localisation'] = $msg;
        }

        $today = date('Y-m-d');

        if ($dateRdv === '' || $dateRdv < $today) {
            $msg = "La date du rendez-vous doit être égale ou postérieure à aujourd'hui.";
            $errors[] = $msg;
            $fieldErrors['date_rdv'] = $msg;
        }

        if ($heureRdv === '' || $heureRdv < '08:00' || $heureRdv > '20:00') {
            $msg = "L'heure du rendez-vous doit être comprise entre 08:00 et 20:00.";
            $errors[] = $msg;
            $fieldErrors['heure_rdv'] = $msg;
        }

        if (!in_array($typeConsult, ['presentiel', 'whatsapp'], true)) {
            $errors[] = "Veuillez choisir un mode de consultation valide (Présentiel ou WhatsApp).";
        }

        if (mb_strlen($motif) < 5) {
            $msg = "Veuillez décrire brièvement votre cas ou motif (minimum 5 caractères).";
            $errors[] = $msg;
            $fieldErrors['motif'] = $msg;
        }

        return [
            'errors'       => $errors,
            'field_errors' => $fieldErrors,
            'data'         => [
                // user_id est attribué dans create() et update() depuis la session.
                'medecin_id'           => $medecinId,
                'role_medical_id'      => $roleMedicalId,
                'patient_nom'          => $patientNom,
                'patient_telephone'    => $patientTel,
                'patient_email'        => $patientEmail,
                'patient_localisation' => $patientLoc,
                'date_rdv'             => $dateRdv,
                'heure_rdv'            => strlen($heureRdv) === 5 ? $heureRdv . ':00' : $heureRdv,
                'type_consultation'    => $typeConsult,
                'motif'                => $motif,
            ],
        ];
    }

    private function resolvePraticien(?int $medecinId, ?int $roleMedicalId): ?array
    {
        if ($medecinId !== null) {
            $m = $this->medecinModel->getById($medecinId);

            if ($m && (int) $m['disponible'] === 1) {
                $m['display_name'] = TunisiaHelper::formatDrName($m['prenom'], $m['nom']) . ' (' . $m['specialite'] . ')';
                return $m;
            }

            return null;
        }

        if ($roleMedicalId !== null) {
            $r = $this->roleModel->getById($roleMedicalId);

            if ($r && (int) $r['disponible'] === 1) {
                $r['display_name'] = $r['prenom'] . ' ' . $r['nom'] . ' (' . $r['role_type'] . ')';
                return $r;
            }

            return null;
        }

        return null;
    }

    private function buildMapMarkers(array $medecins, array $roles): array
    {
        $markers = [];

        foreach ($medecins as $m) {
            [$lat, $lng, $approx] = TunisiaHelper::resolveCoordinates(
                $m['localisation'] ?? '',
                $m['latitude'] ?? null,
                $m['longitude'] ?? null,
                (int) $m['id']
            );

            $markers[] = [
                'kind'      => 'medecin',
                'id'        => (int) $m['id'],
                'name'      => TunisiaHelper::formatDrName($m['prenom'], $m['nom']),
                'meta'      => $m['specialite'],
                'zone'      => $m['localisation'],
                'adresse'   => $m['adresse_cabinet'],
                'tel'       => TunisiaHelper::formatDisplayPhone($m['telephone']),
                'horaires'  => 'Dispo à partir de ' . substr($m['heure_debut'] ?? '08:30', 0, 5) . ' - ' . substr($m['heure_fin'] ?? '17:30', 0, 5),
                'dispo'     => (int) $m['disponible'] === 1,
                'tarif'     => number_format((float) $m['tarif'], 2) . ' DT',
                'lat'       => $lat,
                'lng'       => $lng,
                'approx'    => $approx,
                'bookUrl'   => 'index.php?space=front&controller=consultation&action=form&medecin_id=' . (int) $m['id'],
                'detailUrl' => 'index.php?space=front&controller=consultation&action=details&type=medecin&id=' . (int) $m['id'],
            ];
        }

        foreach ($roles as $r) {
            [$lat, $lng, $approx] = TunisiaHelper::resolveCoordinates(
                $r['localisation'] ?? '',
                $r['latitude'] ?? null,
                $r['longitude'] ?? null,
                (int) $r['id'] + 50
            );

            $markers[] = [
                'kind'      => 'role',
                'id'        => (int) $r['id'],
                'name'      => trim($r['prenom'] . ' ' . $r['nom']),
                'meta'      => $r['role_type'] . ' · ' . $r['service'],
                'zone'      => $r['localisation'],
                'adresse'   => $r['adresse'],
                'tel'       => TunisiaHelper::formatDisplayPhone($r['telephone']),
                'horaires'  => 'Dispo à partir de ' . substr($r['heure_debut'] ?? '08:00', 0, 5) . ' - ' . substr($r['heure_fin'] ?? '19:00', 0, 5),
                'dispo'     => (int) $r['disponible'] === 1,
                'tarif'     => number_format((float) $r['tarif'], 2) . ' DT',
                'lat'       => $lat,
                'lng'       => $lng,
                'approx'    => $approx,
                'bookUrl'   => 'index.php?space=front&controller=consultation&action=form&role_medical_id=' . (int) $r['id'],
                'detailUrl' => 'index.php?space=front&controller=consultation&action=details&type=role&id=' . (int) $r['id'],
            ];
        }

        return $markers;
    }

    private function buildCalendarEvents(array $consultations): array
    {
        $events = [];

        foreach ($consultations as $c) {
            $pratName = !empty($c['medecin_id'])
                ? TunisiaHelper::formatDrName($c['medecin_prenom'] ?? '', $c['medecin_nom'] ?? '')
                : trim(($c['role_prenom'] ?? '') . ' ' . ($c['role_nom'] ?? '') . ' (' . ($c['role_type'] ?? '') . ')');

            $isWa = ($c['type_consultation'] ?? '') === 'whatsapp';

            $events[] = [
                'id'    => (int) $c['id'],
                'title' => substr($c['heure_rdv'], 0, 5) . ' · ' . $c['patient_nom'] . ' → ' . $pratName,
                'start' => $c['date_rdv'] . 'T' . substr($c['heure_rdv'], 0, 5) . ':00',
                'color' => $isWa ? '#3f6660' : '#0f110d',
                'url'   => 'index.php?space=front&controller=consultation&action=details&type=consultation&id=' . (int) $c['id'],
                'extendedProps' => [
                    'mode'      => $isWa ? 'WhatsApp' : 'Présentiel',
                    'statut'    => $c['statut'],
                    'praticien' => $pratName,
                    'patient'   => $c['patient_nom'],
                ],
            ];
        }

        return $events;
    }
}
