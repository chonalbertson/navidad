<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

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

if (
    isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI']) &&
    str_ends_with(strtolower($_SERVER['SCRIPT_NAME']), '/public/index.php')
) {
    $publicDir = substr($_SERVER['SCRIPT_NAME'], 0, -strlen('/index.php'));
    $rootDir = substr($publicDir, 0, -strlen('/public'));
    if (
        $rootDir !== '' &&
        stripos($_SERVER['REQUEST_URI'], $publicDir) !== 0 &&
        (stripos($_SERVER['REQUEST_URI'], $rootDir.'/') === 0 || strcasecmp($_SERVER['REQUEST_URI'], $rootDir) === 0 || stripos($_SERVER['REQUEST_URI'], $rootDir.'?') === 0)
    ) {
        $matchedRoot = substr($_SERVER['REQUEST_URI'], 0, strlen($rootDir));
        $_SERVER['SCRIPT_NAME'] = $matchedRoot.'/index.php';
        if (isset($_SERVER['PHP_SELF'])) {
            $_SERVER['PHP_SELF'] = $matchedRoot.'/index.php';
        }
    }
}

$app->handleRequest(Request::capture());
