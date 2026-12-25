<?php
class FrontDemandeController {private $m,$p;function __construct(){$this->m=new DemandeAssistance();$this->p=new Patient();}function index(){$demandes=$this->m->all();$syncMap=(new AssistanceRdvSync())->allMap();require __DIR__.'/../../Views/FrontOffice/demande/index.php';}function show($id){$demande=$this->m->find($id);if(!$demande){header('Location: '.BASE_URL.'/index.php');exit;}$msgModel=new DemandeMessage();$msgModel->markReadByRole((int)$id,'client');$messages=$msgModel->forDemande((int)$id);$sync=(new AssistanceRdvSync())->findByDemande((int)$id);require __DIR__.'/../../Views/FrontOffice/demande/details.php';}
function sendMessage($id){if($_SERVER['REQUEST_METHOD']==='POST'){$text=trim($_POST['message']??'');if($text!==''){(new DemandeMessage())->send((int)$id,'client',$text);}}header('Location: '.BASE_URL.'/index.php?entity=demande&action=show&id='.(int)$id.'#chat-demande');exit;}
function create(){$patients=$this->p->all();if($_SERVER['REQUEST_METHOD']==='POST'){$newId=$this->m->create($this->data());if($newId>0){(new AssistanceRdvSync())->processDemande($newId);header('Location: '.BASE_URL.'/index.php?entity=demande&action=show&id='.$newId);exit;}header('Location: '.BASE_URL.'/index.php?entity=demande');exit;} $demande=null;require __DIR__.'/../../Views/FrontOffice/demande/form.php';}
function update($id){$demande=$this->m->find($id);$patients=$this->p->all();if(!$demande){header('Location: '.BASE_URL.'/index.php');exit;}if($_SERVER['REQUEST_METHOD']==='POST'){$this->m->update($id,$this->data($demande['piece_jointe']??null,$demande['details_json']??null));(new AssistanceRdvSync())->processDemande((int)$id);header('Location: '.BASE_URL.'/index.php?entity=demande&action=show&id='.(int)$id);exit;}require __DIR__.'/../../Views/FrontOffice/demande/form.php';}
function delete($id){if($_SERVER['REQUEST_METHOD']==='POST')$this->m->delete($id);header('Location: '.BASE_URL.'/index.php?entity=demande');exit;}
function geocode(){
    header('Content-Type: application/json; charset=utf-8');
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        echo json_encode(['found' => false]);
        return;
    }
    $results = [];
    if (function_exists('curl_init')) {
        $queries = [$q, $q . ', Tunisie'];
        foreach ($queries as $query) {
            $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=fr&q=' . rawurlencode($query);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_HTTPHEADER => ['User-Agent: MEDLINK-Assistance/1.0'],
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($raw) && $code >= 200 && $code < 300) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded[0])) {
                    $results = $decoded;
                    break;
                }
            }
        }
    }
    if (!empty($results[0])) {
        echo json_encode([
            'found' => true,
            'lat' => (float)$results[0]['lat'],
            'lon' => (float)$results[0]['lon'],
            'display_name' => (string)$results[0]['display_name'],
        ], JSON_UNESCAPED_UNICODE);
        return;
    }
    echo json_encode(['found' => false]);
}
function exportPdf(){$demandes=$this->m->all();require __DIR__.'/../../Views/Shared/demande_report.php';}
function downloadReport(){
    $demandes=$this->m->all();
    $filename='rapport_demandes_'.date('Y-m-d').'.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    $out=fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['ID','Patient','Type d\'assistance','Description','Détails spécifiques','Localisation','Date','Priorité','Statut'],';');
    foreach($demandes as $d){
        $formattedDetails = DemandeAssistance::formatDetails($d);
        $detailsSummary = implode(' | ', array_map(function($item){ return $item['label'].': '.$item['value']; }, $formattedDetails));
        fputcsv($out,[
            $d['iddemande'],
            trim(($d['prenom']??'').' '.($d['nom']??'')),
            $d['type_assistance'],
            $d['description'],
            $detailsSummary,
            $d['localisation'],
            $d['date_demande'],
            $d['priorite'],
            $d['statut']
        ],';');
    }
    fclose($out);
    exit;
}
private function data(?string $existingAttachment = null, ?string $existingDetailsJson = null){
    $prio=$_POST['priorite']??'Faible';
    if(!in_array($prio,['Faible','Moyen','Élevé'],true))$prio='Faible';
    $idPatient = (int)($_POST['idpatient']??0);
    $lat = (isset($_POST['lat']) && $_POST['lat'] !== '' && is_numeric($_POST['lat'])) ? (float)$_POST['lat'] : null;
    $lon = (isset($_POST['lon']) && $_POST['lon'] !== '' && is_numeric($_POST['lon'])) ? (float)$_POST['lon'] : null;
    [$pointService, $distanceKm] = $this->nearestServicePoint($lat, $lon);

    $typeAssistance = trim((string)($_POST['type_assistance'] ?? ''));
    $typesConfig = DemandeAssistance::typesConfig();
    $existingDetails = DemandeAssistance::decodeDetails($existingDetailsJson);
    $postedDetails = is_array($_POST['details'] ?? null) ? $_POST['details'] : [];
    $cleanDetails = [];

    if (isset($typesConfig[$typeAssistance])) {
        foreach ($typesConfig[$typeAssistance]['fields'] as $field) {
            $k = $field['key'];
            if ($field['type'] === 'file') {
                $uploaded = $this->handleUploadField('details_file_' . $k, $existingDetails[$k] ?? null);
                if ($uploaded !== null && $uploaded !== '') {
                    $cleanDetails[$k] = $uploaded;
                }
            } else {
                $val = trim((string)($postedDetails[$k] ?? ''));
                if ($val !== '') {
                    $cleanDetails[$k] = $val;
                }
            }
        }
    }

    $desc = trim((string)($_POST['description'] ?? ''));
    if ($desc === '') {
        foreach (['description_besoins', 'description_situation', 'infos_supplementaires', 'instructions'] as $fallbackKey) {
            if (!empty($cleanDetails[$fallbackKey])) {
                $desc = $cleanDetails[$fallbackKey];
                break;
            }
        }
    }

    $loc = trim((string)($_POST['localisation'] ?? ''));
    if ($loc === '') {
        foreach (['adresse_intervention', 'adresse_livraison', 'adresse_personne', 'destination', 'adresse_depart'] as $locKey) {
            if (!empty($cleanDetails[$locKey])) {
                $loc = $cleanDetails[$locKey];
                break;
            }
        }
    }

    return [
        'idpatient'=>$idPatient,
        'type_assistance'=>$typeAssistance,
        'description'=>$desc,
        'details_json'=>!empty($cleanDetails) ? json_encode($cleanDetails, JSON_UNESCAPED_UNICODE) : null,
        'localisation'=>$loc,
        'date_demande'=>$_POST['date_demande']??date('Y-m-d'),
        'priorite'=>$prio,
        'piece_jointe'=>$this->handleUpload($existingAttachment),
        'lat'=>$lat,
        'lon'=>$lon,
        'point_service'=>$pointService,
        'distance_km'=>$distanceKm,
    ];
}
private function nearestServicePoint(?float $lat, ?float $lon): array {
    if ($lat === null || $lon === null) {
        return [null, null];
    }
    $assistants = [
        ['Équipe Tunis Centre', 36.8065, 10.1815],
        ['Équipe Ariana / Nord', 36.8665, 10.1647],
        ['Équipe Ben Arous / Sud', 36.7531, 10.2189],
        ['Équipe Nabeul / Cap Bon', 36.4561, 10.7376],
        ['Équipe Bizerte', 37.2744, 9.8739],
        ['Équipe Sousse / Sahel', 35.8256, 10.6369],
        ['Équipe Monastir', 35.7643, 10.8113],
        ['Équipe Sfax', 34.7406, 10.7603],
        ['Équipe Kairouan', 35.6781, 10.0963],
        ['Équipe Gabès', 33.8815, 10.0982],
        ['Équipe Gafsa', 34.4250, 8.7842],
        ['Équipe Médenine / Djerba', 33.3549, 10.5055],
    ];
    $bestName = null;
    $bestKm = INF;
    foreach ($assistants as [$name, $aLat, $aLon]) {
        $dLat = deg2rad($aLat - $lat);
        $dLon = deg2rad($aLon - $lon);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($aLat)) * sin($dLon / 2) ** 2;
        $km = 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
        if ($km < $bestKm) {
            $bestKm = $km;
            $bestName = $name;
        }
    }
    return [$bestName, $bestName !== null ? round($bestKm, 2) : null];
}
private function handleUpload(?string $existing = null): ?string {
    return $this->handleUploadField('piece_jointe', $existing);
}
private function handleUploadField(string $fieldName, ?string $existing = null): ?string {
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }
    $file = $_FILES[$fieldName];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return $existing;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        http_response_code(422);
        exit('Le fichier ne doit pas dépasser 5 Mo.');
    }
    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];
    if (!in_array($ext, $allowed, true)) {
        http_response_code(422);
        exit('Format de fichier non autorisé (PDF, JPG, PNG, WEBP, DOC, DOCX uniquement).');
    }
    $dir = __DIR__ . '/../../uploads/demandes';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $filename = 'demande_' . uniqid('', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        return $filename;
    }
    return $existing;
}}
