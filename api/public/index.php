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

// Aislamiento estricto de .env en Apache mod_php (evita contaminación putenv/getenv de apps hermanas en XAMPP)
if (PHP_SAPI !== 'cli' && is_file(dirname(__DIR__).'/.env')) {
    \Illuminate\Support\Env::disablePutenv();
    \Dotenv\Dotenv::create(
        \Dotenv\Repository\RepositoryBuilder::createWithDefaultAdapters()->make(),
        dirname(__DIR__)
    )->safeLoad();
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
