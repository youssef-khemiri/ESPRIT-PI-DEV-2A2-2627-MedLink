<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/SanteMentaleGatewayController.php';

$action = (string)($_GET['action'] ?? 'health');
SanteMentaleGatewayController::dispatch($action);
