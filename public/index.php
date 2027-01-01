<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Short-circuit legacy app polling (e.g. /api/state-get.php) before booting Laravel
if (isset($_SERVER['REQUEST_URI']) && str_starts_with($_SERVER['REQUEST_URI'], '/api/') && str_contains($_SERVER['REQUEST_URI'], '.php')) {
    http_response_code(410);
    header('Content-Type: application/json');
    echo '{"gone":true}';
    exit;
}

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
