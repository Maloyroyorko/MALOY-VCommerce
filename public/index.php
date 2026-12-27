<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Application;
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\ErrorHandler;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Core\Router;
use MaloyVCommerce\Controllers\HealthController;
use MaloyVCommerce\Controllers\HomeController;
use MaloyVCommerce\Controllers\RegistrationController;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Controllers\SessionController;
use MaloyVCommerce\Services\Auth\SessionService;
use MaloyVCommerce\Controllers\PasswordController;
use MaloyVCommerce\Services\Auth\PasswordService;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/bootstrap/autoload.php';

$config = Config::load(BASE_PATH . '/.env');
date_default_timezone_set((string) $config->get('app.timezone', 'UTC'));

$logger = new Logger(BASE_PATH . '/storage/logs/app.log', (string) $config->get('log.level', 'info'));
(new ErrorHandler($logger, (bool) $config->get('app.debug', false)))->register();

$database = new Database($config, $logger);
$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->get('/health/live', [HealthController::class, 'live']);
$router->get('/health/ready', [HealthController::class, 'ready']);
$router->post('/api/v1/auth/register', static function (Request $request) use ($database): Response {
    $controller = new RegistrationController(new RegistrationService($database->connection()));
    return $controller->register($request);
});

$sessionController = static fn(): SessionController => new SessionController(new SessionService($database->connection()));
$router->post('/api/v1/auth/login', static fn(Request $request): Response => $sessionController()->login($request));
$router->post('/api/v1/auth/logout', static fn(Request $request): Response => $sessionController()->logout($request));
$router->get('/api/v1/auth/session', static fn(Request $request): Response => $sessionController()->current($request));

$router->post('/api/v1/auth/password', static function (Request $request) use ($database): Response {
    return (new PasswordController(new PasswordService($database->connection())))->change($request);
});

(new Application($router, $config, $logger, $database))->run(Request::fromGlobals());
