<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
define('BASE_PATH',dirname(__DIR__));require BASE_PATH.'/bootstrap/autoload.php';
$config=\MaloyVCommerce\Core\Config::load(BASE_PATH.'/.env');
$pdo=(new \MaloyVCommerce\Core\Database\Database($config,new \MaloyVCommerce\Core\Logging\Logger(BASE_PATH.'/storage/logs/app.log','info')))->connection();
$count=(new \MaloyVCommerce\Services\Checkout\CheckoutService($pdo))->expireDue();
echo "Expired reservations processed: ".$count.PHP_EOL;
