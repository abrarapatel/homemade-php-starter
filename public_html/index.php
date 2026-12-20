<?php
// public_html/index.php

$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require $vendorAutoload;
}

// Start session for authentication
session_start();

// Simple autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

App\Core\Env::loadOnce(__DIR__ . '/../.env');

// Define Base URL
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$basePath = '';
if (preg_match('#^(.*?)(?:/public_html|/public)?/index\.php$#', $scriptName, $matches)) {
    $basePath = $matches[1];
}
define('BASE_URL', $basePath . '/');

use App\Core\Router;

$router = new Router();
$router->resolve();
