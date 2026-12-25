<?php

/**
 * Vercel serverless entry point for the Laravel application.
 *
 * The function filesystem is read-only except for /tmp, so Laravel's writable
 * runtime paths (compiled Blade views and framework caches) are redirected to
 * /tmp before the framework boots. Database sessions and cache keep the app
 * stateless between invocations.
 */

$runtimePaths = [
    'VIEW_COMPILED_PATH' => '/tmp/views',
    'APP_CONFIG_CACHE' => '/tmp/cache/config.php',
    'APP_EVENTS_CACHE' => '/tmp/cache/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/cache/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/cache/routes-v7.php',
    'APP_SERVICES_CACHE' => '/tmp/cache/services.php',
];

foreach ($runtimePaths as $key => $path) {
    if (getenv($key) === false) {
        putenv("{$key}={$path}");
        $_ENV[$key] = $path;
        $_SERVER[$key] = $path;
    }
}

foreach (['/tmp/views', '/tmp/cache'] as $directory) {
    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
}

require __DIR__.'/../public/index.php';
