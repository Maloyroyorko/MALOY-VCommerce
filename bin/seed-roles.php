<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/bootstrap/autoload.php';

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;

$config = Config::load(BASE_PATH . '/.env');
$logger = new Logger(BASE_PATH . '/storage/logs/app.log', 'info');
$pdo = (new Database($config, $logger))->connection();

(new RoleSeeder())->run($pdo);
echo "Role seed completed (idempotent).\n";
