<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Dukungan akses tanpa "/public" (mis. http://localhost/aplikasi-inventory-barang/ di XAMPP):
// .htaccess di folder utama meneruskan request ke sini, lalu SCRIPT_NAME disesuaikan.
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$requestPath = $_SERVER['REQUEST_URI'] ?? '';
if ($scriptDir !== '' && ! str_starts_with($requestPath, $scriptDir) && str_ends_with($scriptDir, '/public')) {
    $rootDir = substr($scriptDir, 0, -7);
    if ($rootDir === '' || str_starts_with($requestPath, $rootDir.'/') || $requestPath === $rootDir) {
        $_SERVER['SCRIPT_NAME'] = $rootDir.'/index.php';
        $_SERVER['PHP_SELF'] = $rootDir.'/index.php';
    }
}

// Pemasangan otomatis: salin .env.example -> .env dan buat APP_KEY bila belum ada.
$envFile = __DIR__.'/../.env';
if (! file_exists($envFile) && file_exists($envFile.'.example')) {
    @copy($envFile.'.example', $envFile);
}
if (is_file($envFile) && is_writable($envFile) && preg_match('/^APP_KEY=\s*$/m', $envContent = (string) file_get_contents($envFile))) {
    @file_put_contents($envFile, preg_replace('/^APP_KEY=\s*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $envContent, 1));
}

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
