<?php
/**
 * File: api/index.php
 * Entry point of the JSON API.
 *   http://localhost/isdadiretso/api/index.php/v1/products     (works everywhere)
 *   http://localhost/isdadiretso/api/v1/products               (needs mod_rewrite, see api/.htaccess)
 */
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

// Work out the path after ".../api/index.php" or ".../api".
$path = $_SERVER['PATH_INFO'] ?? '';
if ($path === '') {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $pos = strpos($uri, '/api/');
    $path = $pos === false ? '' : substr($uri, $pos + 5);
    $path = preg_replace('#^index\.php#', '', $path);
}

header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

$router = require BASE_PATH . '/config/api_routes.php';
try {
    $request = Request::capture((string) $path);
} catch (HttpException $e) {
    Response::error($e->getMessage(), $e->status);
}
$router->dispatch($request);
