<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DB_INTEGRATION_TESTS')!=='1'||$argc!==3)exit(2);
define('BASE_PATH',dirname(__DIR__,2));require BASE_PATH.'/bootstrap/autoload.php';
$config=\MaloyVCommerce\Core\Config::load(BASE_PATH.'/.env');
$pdo=(new \MaloyVCommerce\Core\Database\Database($config,new \MaloyVCommerce\Core\Logging\Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
$result=(new \MaloyVCommerce\Services\Checkout\CheckoutService($pdo))->settle((int)$argv[1],$argv[2],'pay');
if(($result['status']??null)!=='paid')exit(3);
echo $result['payment']['reference'];
