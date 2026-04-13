<?php
require_once __DIR__ . '/../../vendor/autoload.php';
loadEnv();

use Baykuz\Controllers\AuthController;

header('Content-Type: application/json');

$controller = new AuthController();
$controller->login();
