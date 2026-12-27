<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Application;use MaloyVCommerce\Core\Config;use MaloyVCommerce\Core\Database\Database;use MaloyVCommerce\Core\ErrorHandler;use MaloyVCommerce\Core\Http\Request;use MaloyVCommerce\Core\Logging\Logger;use MaloyVCommerce\Core\Router;use MaloyVCommerce\Controllers\HealthController;use MaloyVCommerce\Controllers\HomeController;
define('BASE_PATH',dirname(__DIR__));require BASE_PATH.'/bootstrap/autoload.php';
$config=Config::load(BASE_PATH.'/.env');date_default_timezone_set((string)$config->get('app.timezone','UTC'));
$logger=new Logger(BASE_PATH.'/storage/logs/app.log',(string)$config->get('log.level','info'));(new ErrorHandler($logger,(bool)$config->get('app.debug',false)))->register();
$database=new Database($config,$logger);$router=new Router();$router->get('/',[HomeController::class,'index']);$router->get('/health/live',[HealthController::class,'live']);$router->get('/health/ready',[HealthController::class,'ready']);
(new Application($router,$config,$logger,$database))->run(Request::fromGlobals());
