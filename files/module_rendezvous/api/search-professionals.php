<?php
/**
 * Endpoint API inter-modules : POST /rendezvous/api/search-professionals.php
 * Règle stricte : uniquement 4 professions gérées (sans aucun mélange entre professions)
 *   - Infirmier
 *   - Kinésithérapeute
 *   - Médecin
 *   - Assistant à domicile
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Services/TunisiaHelper.php';
require_once __DIR__ . '/../Models/Medecin.php';
require_once __DIR__ . '/../Models/RoleMedical.php';
require_once __DIR__ . '/../Models/Consultation.php';
require_once __DIR__ . '/../Models/Reclamation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée (POST requis).'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody   = (string) file_get_contents('php://input');
$apiKey    = $_SERVER['HTTP_X_MEDLINK_KEY'] ?? '';
$signature = $_SERVER['HTTP_X_MEDLINK_SIGNATURE'] ?? '';

if ($apiKey === '' || !hash_equals(MEDLINK_API_SECRET, $apiKey)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Clé API X-MEDLINK-KEY invalide.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$expectedSig = hash_hmac('sha256', $rawBody, MEDLINK_API_SECRET);
if ($signature === '' || !hash_equals($expectedSig, $signature)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Signature HMAC X-MEDLINK-SIGNATURE invalide.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode($rawBody, true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Corps JSON invalide.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idDemande        = (int) ($input['id_demande'] ?? 0);
$typeAssistance   = trim((string) ($input['type_assistance'] ?? ''));
$profession       = trim((string) ($input['profession_recherchee'] ?? ''));
$specialite       = trim((string) ($input['specialite'] ?? ''));
$modeIntervention = strtolower(trim((string) ($input['mode_intervention'] ?? 'cabinet')));
$localisationRaw  = trim((string) ($input['localisation'] ?? ''));
$city             = trim(explode(',', $localisationRaw)[0] ?? '');
$dateSouhaitee    = trim((string) ($input['date_souhaitee'] ?? date('Y-m-d', strtotime('+1 day'))));
$heureSouhaitee   = trim((string) ($input['heure_souhaitee'] ?? '09:00'));

$allowedProfessions = [
    'Infirmier',
    'Kinésithérapeute',
    'Médecin',
    'Assistant à domicile',
];

// Toute autre profession => tableau vide immédiatement
if (!in_array($profession, $allowedProfessions, true)) {
    echo json_encode([
        'ok'            => true,
        'id_demande'    => $idDemande,
        'professionals' => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$roleModel    = new RoleMedical();
$medecinModel = new Medecin();
$consultModel = new Consultation();
$recModel     = new Reclamation();

$professionals = [];

if ($profession === 'Médecin') {
    // UNIQUEMENT les médecins disponibles correspondant à la spécialité
    $medFilters = ['disponible' => 1];
    if ($specialite !== '') {
        $medFilters['specialite'] = $specialite;
    }
    if ($city !== '') {
        $medFilters['localisation'] = $city;
    }
    $meds = $medecinModel->getAll($medFilters);
    if (empty($meds) && !empty($medFilters['localisation'])) {
        unset($medFilters['localisation']);
        $meds = $medecinModel->getAll($medFilters);
    }

    foreach ($meds as $m) {
        $booked = $consultModel->getBookedSlots($dateSouhaitee, (int) $m['id'], null);
        $slots  = buildAvailableSlots(
            substr($m['heure_debut'] ?? '08:30', 0, 5),
            substr($m['heure_fin'] ?? '17:30', 0, 5),
            $booked,
            $dateSouhaitee,
            $heureSouhaitee
        );
        if (empty($slots)) {
            continue;
        }
        $photo = !empty($m['photo']) ? '/rendezvous/' . ltrim((string) $m['photo'], '/') : '';
        $professionals[] = [
            'id'                => (string) $m['id'],
            'nom'               => (string) $m['nom'],
            'prenom'            => (string) $m['prenom'],
            'photo'             => $photo,
            'profession'        => 'Médecin',
            'specialite'        => (string) $m['specialite'],
            'presentation'      => TunisiaHelper::formatDrName($m['prenom'], $m['nom']) . ' — ' . $m['specialite'] . ' (' . ($m['localisation'] ?? '') . ').',
            'zone_intervention' => (string) ($m['localisation'] ?? ''),
            'type_service'      => $modeIntervention === 'domicile' ? 'À domicile et cabinet' : 'Cabinet et téléconsultation',
            'accepte_domicile'  => true,
            'coordonnees'       => TunisiaHelper::formatDisplayPhone((string) $m['telephone']) . ' / ' . ($m['email'] ?? ''),
            'disponibilites'    => $slots,
        ];
    }
} else {
    // Correspondance stricte pour les 3 rôles paramédicaux
    $roleTypesMap = [
        'Infirmier'            => ['Infirmier', 'Infirmier à domicile'],
        'Kinésithérapeute'     => ['Kinésithérapeute'],
        'Assistant à domicile' => ['Aide-soignant'],
    ];
    $targetRoleTypes = $roleTypesMap[$profession];

    $matchedRoles = [];
    foreach ($targetRoleTypes as $rt) {
        $filters = ['disponible' => 1, 'role_type' => $rt];
        if ($city !== '') {
            $filters['localisation'] = $city;
        }
        $rows = $roleModel->getAll($filters);
        foreach ($rows as $row) {
            $matchedRoles[(int) $row['id']] = $row;
        }
    }

    // Repli géographique uniquement dans la MÊME profession (jamais vers une autre profession)
    if (empty($matchedRoles)) {
        foreach ($targetRoleTypes as $rt) {
            $rows = $roleModel->getAll(['disponible' => 1, 'role_type' => $rt]);
            foreach ($rows as $row) {
                $matchedRoles[(int) $row['id']] = $row;
            }
        }
    }

    foreach ($matchedRoles as $r) {
        $booked = $consultModel->getBookedSlots($dateSouhaitee, null, (int) $r['id']);
        $slots  = buildAvailableSlots(
            substr($r['heure_debut'] ?? '08:00', 0, 5),
            substr($r['heure_fin'] ?? '19:00', 0, 5),
            $booked,
            $dateSouhaitee,
            $heureSouhaitee
        );
        if (empty($slots)) {
            continue;
        }
        $photo = !empty($r['photo']) ? '/rendezvous/' . ltrim((string) $r['photo'], '/') : '';
        $professionals[] = [
            'id'                => (string) $r['id'],
            'nom'               => (string) $r['nom'],
            'prenom'            => (string) $r['prenom'],
            'photo'             => $photo,
            'profession'        => $profession,
            'specialite'        => (string) ($r['service'] ?: $r['role_type']),
            'presentation'      => trim($profession . ' — ' . ($r['service'] ?? 'Soins & accompagnement') . ' (' . ($r['localisation'] ?? '') . ').'),
            'zone_intervention' => (string) ($r['localisation'] ?? ''),
            'type_service'      => 'À domicile et cabinet',
            'accepte_domicile'  => true,
            'coordonnees'       => TunisiaHelper::formatDisplayPhone((string) $r['telephone']) . ' / ' . ($r['email'] ?? ''),
            'disponibilites'    => $slots,
        ];
    }
}

$countProp = count($professionals);
$recModel->addDemandeModule([
    'source_module'        => 'assistance',
    'source_label'         => 'Assistance (Khadija Arfa) · API #' . $idDemande,
    'role_demande'         => $profession,
    'patient_nom'          => 'Demande API #' . $idDemande,
    'patient_telephone'    => '',
    'patient_localisation' => $localisationRaw ?: 'Tunisie',
    'motif'                => trim($typeAssistance . ($specialite !== '' ? ' — ' . $specialite : '')),
    'clara_reply'          => $countProp > 0
        ? "Clara a traité la demande API #{$idDemande} ({$profession}) et transmis {$countProp} professionnel(s) vérifié(s)."
        : "Clara a traité la demande API #{$idDemande} ({$profession}) : aucun professionnel disponible trouvé.",
    'propositions'         => array_map(static function ($p) use ($dateSouhaitee, $heureSouhaitee) {
        return [
            'type'    => $p['profession'] === 'Médecin' ? 'medecin' : 'role',
            'id'      => (int) $p['id'],
            'nom'     => trim($p['prenom'] . ' ' . $p['nom']),
            'meta'    => $p['specialite'] . ' · ' . $p['zone_intervention'],
            'horaire' => $p['disponibilites'][0] ?? ($dateSouhaitee . ' ' . $heureSouhaitee),
            'tarif'   => '',
            'bookUrl' => 'index.php?space=front&controller=consultation&action=form&'
                . ($p['profession'] === 'Médecin' ? 'medecin_id=' : 'role_medical_id=') . (int) $p['id']
                . '&date=' . urlencode($dateSouhaitee),
        ];
    }, array_slice($professionals, 0, 4)),
    'statut'               => $countProp > 0 ? 'repondue_clara' : 'en_attente',
]);

echo json_encode([
    'ok'            => true,
    'id_demande'    => $idDemande,
    'professionals' => $professionals,
], JSON_UNESCAPED_UNICODE);

function buildAvailableSlots(string $start, string $end, array $booked, string $date, string $preferred): array
{
    $slots = [];
    $cur   = strtotime($date . ' ' . $start);
    $stop  = strtotime($date . ' ' . $end);
    if ($cur === false || $stop === false) {
        return [];
    }
    while ($cur <= $stop && count($slots) < 6) {
        $hhmm = date('H:i', $cur);
        if (!in_array($hhmm, $booked, true) && ($preferred === '' || $hhmm >= $preferred)) {
            $slots[] = $date . ' ' . $hhmm;
        }
        $cur += 3600;
    }
    return $slots;
}
