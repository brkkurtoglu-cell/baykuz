<?php
require_once __DIR__ . '/../vendor/autoload.php';
loadEnv();

use Baykuz\Controllers\DashboardController;

if (!isAuthenticated()) {
    redirect('/login.php');
}

$controller = new DashboardController();
$controller->index();
