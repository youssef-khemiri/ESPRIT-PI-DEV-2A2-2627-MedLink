
<?php
/**
 * Point d'entrée API réservé au callback du module Rendez-vous.
 *
 * Les interfaces Front Office et Back Office doivent passer
 * par les passerelles authentifiées du site MEDLink.
 */

// Autoriser uniquement le callback API exact.
$entity = (string)($_GET['entity'] ?? '');
$action = (string)($_GET['action'] ?? '');

if (
    $entity !== 'rdv_sync'
    || $action !== 'callback'
    || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
) {
    http_response_code(403);
    exit('Accès direct au module Assistance interdit.');
}

// Charger les modèles et le contrôleur API.
require_once __DIR__ . '/Controllers/Gateway/bootstrap.php';

// Traiter le callback.
// La clé API et la signature HMAC sont vérifiées par le contrôleur.
$controller = new RendezVousSyncController();
$controller->callback();
