<?php

/**
 * Vercel Serverless Entrypoint for Laravel 11 (PT Megah Abadi ERP).
 * Prepares writable /tmp directories & pre-seeded SQLite snapshot before booting Laravel.
 */

// 1. Instant CORS preflight handler for /api/integration/* (even on cold start / file:// Origin: null)
// Non-OPTIONS requests receive single CORS headers from IntegrationApiMiddleware / exception handler + vercel.json
// (avoiding duplicate "Access-Control-Allow-Origin: *, *" which browsers reject).
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
if (str_starts_with($requestUri, '/api/integration') && strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization, X-Requested-With, X-ERP-API-KEY, Origin');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit;
}

// 2. CRITICAL Vercel PHP fix: normalize SCRIPT_NAME & PHP_SELF so Symfony's Request::prepareBaseUrl()
// does NOT strip '/api' from '/api/integration/*' when the serverless entrypoint lives at api/index.php.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

$tmpDirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/storage/fonts',
    '/tmp/dompdf',
    '/tmp/dompdf/temp',
    '/tmp/dompdf/fonts',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Instant Demo SQLite Fallback ONLY when DB_CONNECTION is unset or explicitly 'sqlite'
// When DB_CONNECTION=pgsql (Supabase), connect directly without touching /tmp/database.sqlite
$dbConnection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'sqlite';
if ($dbConnection === 'sqlite') {
    $targetDb = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '/tmp/database.sqlite';
    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_SERVER['DB_CONNECTION'] = 'sqlite';
    putenv('DB_CONNECTION=sqlite');
    $_ENV['DB_DATABASE'] = $targetDb;
    $_SERVER['DB_DATABASE'] = $targetDb;
    putenv("DB_DATABASE={$targetDb}");

    $seedSnapshot = __DIR__ . '/../database/vercel_demo.sqlite';
    if (! file_exists($targetDb) && file_exists($seedSnapshot)) {
        @copy($seedSnapshot, $targetDb);
        @chmod($targetDb, 0666);
    }
}

// Ensure Laravel bootstrap cache & view paths always point to writable /tmp on Vercel
$vercelEnvDefaults = [
    'VERCEL' => '1',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
];

foreach ($vercelEnvDefaults as $key => $value) {
    if (! isset($_ENV[$key]) && ! isset($_SERVER[$key]) && getenv($key) === false) {
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }
}

require __DIR__ . '/../public/index.php';
