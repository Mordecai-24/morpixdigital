<?php
declare(strict_types=1);

/**
 * Front controller: every request that is not a real file ends up here.
 */

define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

require ROOT_PATH . '/vendor/autoload.php';

use App\Core\Env;
use App\Core\Router;
use App\Security\SecurityHeaders;

Env::load(ROOT_PATH . '/.env');

date_default_timezone_set('Africa/Nairobi');

// Show errors while developing; log them quietly in production.
error_reporting(E_ALL);
ini_set('display_errors', Env::isDebug() ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . '/storage/logs/php-error.log');

set_exception_handler(static function (Throwable $exception): void {
    error_log((string) $exception);

    if (!headers_sent()) {
        http_response_code(500);
    }

    echo Env::isDebug()
        ? '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES, 'UTF-8') . '</pre>'
        : 'Something went wrong. Please try again later.';
});

SecurityHeaders::send();

$routes = require ROOT_PATH . '/config/routes.php';

(new Router($routes, ROOT_PATH . '/pages'))->dispatch();