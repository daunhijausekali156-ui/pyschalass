<?php

/**
 * File ini diletakkan di public_html/index.php di DomaiNesia
 * Sesuaikan path '../psyhicalscore' dengan nama folder project Anda
 */

define('LARAVEL_START', microtime(true));

// Autoload
require __DIR__.'/../psyhicalscore/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__.'/../psyhicalscore/bootstrap/app.php';

// Set public path ke public_html
$app->bind('path.public', function() {
    return __DIR__;
});

// Run
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
)->send();

$kernel->terminate($request, $response);
