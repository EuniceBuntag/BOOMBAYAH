<?php
/**
 * File: bootstrap.php
 * Loaded first by index.php (web pages) and api/index.php (JSON API).
 * - registers the class autoloader
 * - loads configuration from .env
 * - configures error handling and the secure session
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__);

require BASE_PATH . '/core/Autoloader.php';
require BASE_PATH . '/core/helpers.php';
Autoloader::register([
    'core', 'config', 'controllers', 'models', 'services', 'repositories', 'adapters',
    'factories', 'strategies', 'decorators', 'observers', 'states', 'middleware',
]);

Env::load(BASE_PATH . '/.env', BASE_PATH . '/.env.example');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Asia/Manila'));

// Safe error handling: show details only in local debug mode, always log.
$debug = Env::bool('APP_DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
error_reporting(E_ALL);

Session::start();
