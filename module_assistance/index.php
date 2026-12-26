<?php
require_once __DIR__ . '/Controllers/Gateway/bootstrap.php';
$area=(($_GET['url']??'')==='admin')?'back':($_GET['area']??'front');
$entity=$_GET['entity']??(($area==='front')?'home':'demande');
$action=$_GET['action']??'index';
$id=(int)($_GET['id']??0);
if($area==='front'&&$entity==='home'){require __DIR__.'/Views/FrontOffice/home.php';exit;}
if($area==='back'){
  $c=$entity==='patient'?new BackPatientController():($entity==='intervenant'?new BackIntervenantController():($entity==='calendrier'?new BackCalendrierController():new BackDemandeController()));
}else{
  $c=$entity==='patient'?new FrontPatientController():($entity==='chat'?new FrontChatController():($entity==='notification'?new FrontNotificationController():($entity==='rdv_sync'?new RendezVousSyncController():new FrontDemandeController())));
}
if(!method_exists($c,$action)){http_response_code(404);exit('Action non disponible');}
if(in_array($action,['show','update','delete','editStatus','read','sendMessage','messages','replyMessage','analyzeRdv','toggle','assignIntervenant','removeBusySlot']))$c->$action($id);else $c->$action();
