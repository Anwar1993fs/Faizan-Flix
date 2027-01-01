<?php
declare(strict_types=1);

define('FF_START', microtime(true));
define('FF_ROOT', dirname(__DIR__, 2));

// PSR-4 style autoloader for App\*
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = FF_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $rel . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once FF_ROOT . '/app/Helpers/functions.php';

use App\Authentication\Session;
use App\Core\Config;
use App\Core\Logger;
use App\Core\Response;

Config::load(FF_ROOT . '/config');
Logger::init(FF_ROOT . '/storage/logs');

date_default_timezone_set((string)Config::get('app.timezone', 'UTC'));

$debug = (bool)Config::get('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(static function (\Throwable $e) use ($debug): void {
    Logger::error($e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);
    if ($debug) {
        http_response_code(500);
        echo '<pre>' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
        exit;
    }
    Response::error(500);
});

Session::start();
