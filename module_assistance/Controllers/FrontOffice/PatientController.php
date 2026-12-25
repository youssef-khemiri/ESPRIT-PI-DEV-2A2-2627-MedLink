<?php
class FrontPatientController {private $m;function __construct(){$this->m=new Patient();} function index(){$patients=$this->m->all();require __DIR__.'/../../Views/FrontOffice/patient/index.php';} function show($id){$patient=$this->m->find($id);if(!$patient){header('Location: '.BASE_URL.'/index.php?entity=patient');exit;}require __DIR__.'/../../Views/FrontOffice/patient/details.php';}
function create(){if($_SERVER['REQUEST_METHOD']==='POST'){$this->m->create($this->data());header('Location: '.BASE_URL.'/index.php?entity=patient');exit;}$patient=null;require __DIR__.'/../../Views/FrontOffice/patient/form.php';}
function update($id){$patient=$this->m->find($id);if(!$patient){header('Location: '.BASE_URL.'/index.php?entity=patient');exit;}if($_SERVER['REQUEST_METHOD']==='POST'){$this->m->update($id,$this->data($patient['photo']??null));header('Location: '.BASE_URL.'/index.php?entity=patient');exit;}require __DIR__.'/../../Views/FrontOffice/patient/form.php';}
function delete($id){if($_SERVER['REQUEST_METHOD']==='POST')$this->m->delete($id);header('Location: '.BASE_URL.'/index.php?entity=patient');exit;}
private function data(?string $existingPhoto=null){foreach(['tel','contact_urgence'] as $n){$v=trim($_POST[$n]??'');if(!preg_match('/^[0-9]{8}$/',$v)){http_response_code(422);exit('Les numéros de téléphone doivent contenir exactement 8 chiffres.');}}$lat=(isset($_POST['lat'])&&$_POST['lat']!==''&&is_numeric($_POST['lat']))?(float)$_POST['lat']:null;$lon=(isset($_POST['lon'])&&$_POST['lon']!==''&&is_numeric($_POST['lon']))?(float)$_POST['lon']:null;return ['nom'=>trim($_POST['nom']??''),'prenom'=>trim($_POST['prenom']??''),'date_naissance'=>$_POST['date_naissance']??'','tel'=>$_POST['tel'],'adresse'=>trim($_POST['adresse']??''),'lat'=>$lat,'lon'=>$lon,'contact_urgence'=>$_POST['contact_urgence'],'photo'=>$this->handlePhoto($existingPhoto)];}
private function handlePhoto(?string $existing=null):?string{
    if(!empty($_POST['remove_photo'])){$this->deletePhoto($existing);$existing=null;}
    if(empty($_FILES['photo'])||($_FILES['photo']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return $existing;
    $f=$_FILES['photo'];
    if(($f['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK){http_response_code(422);exit('Échec du téléversement de la photo.');}
    if(($f['size']??0)>3*1024*1024){http_response_code(422);exit('La photo ne doit pas dépasser 3 Mo.');}
    $info=@getimagesize($f['tmp_name']);
    $map=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
    if(!$info||!isset($map[$info[2]])){http_response_code(422);exit('Photo invalide (JPG, PNG ou WEBP uniquement).');}
    $dir=__DIR__.'/../../uploads/patients';
    if(!is_dir($dir))@mkdir($dir,0755,true);
    $name='patient_'.uniqid('',true).'.'.$map[$info[2]];
    if(move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){$this->deletePhoto($existing);return $name;}
    return $existing;
}
private function deletePhoto(?string $name):void{if($name){$p=__DIR__.'/../../uploads/patients/'.basename($name);if(is_file($p))@unlink($p);}}}
