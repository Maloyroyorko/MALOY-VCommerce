<?php
declare(strict_types=1);
define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/bootstrap/autoload.php';
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Database\MigrationRunner;
use MaloyVCommerce\Core\Logging\Logger;
$config=Config::load(BASE_PATH.'/.env');
$logger=new Logger(BASE_PATH.'/storage/logs/app.log','info');
$pdo=(new Database($config,$logger))->connection();
$ran=(new MigrationRunner($pdo,BASE_PATH.'/database/migrations'))->migrate();
echo $ran===[]?"No pending migrations.\n":"Applied migrations:\n - ".implode("\n - ",$ran)."\n";
