<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DB_INTEGRATION_TESTS')!=='1'||$argc!==3)exit(2);
define('BASE_PATH',dirname(__DIR__,2));require BASE_PATH.'/bootstrap/autoload.php';
$config=\MaloyVCommerce\Core\Config::load(BASE_PATH.'/.env');
$pdo=(new \MaloyVCommerce\Core\Database\Database($config,new \MaloyVCommerce\Core\Logging\Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
try{(new \MaloyVCommerce\Services\Checkout\CheckoutService($pdo))->place((int)$argv[1],(int)$argv[2],bin2hex(random_bytes(16)));echo 'accepted';}
catch(InvalidArgumentException $e){if($e->getMessage()!=='Cart stock changed; update your cart.')throw $e;echo 'stock-limit';}
