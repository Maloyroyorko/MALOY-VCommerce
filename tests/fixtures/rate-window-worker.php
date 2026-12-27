<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DB_INTEGRATION_TESTS')!=='1'||$argc!==1)exit(2);
define('BASE_PATH',dirname(__DIR__,2));require BASE_PATH.'/bootstrap/autoload.php';
$config=\MaloyVCommerce\Core\Config::load(BASE_PATH.'/.env');
$pdo=(new \MaloyVCommerce\Core\Database\Database($config,new \MaloyVCommerce\Core\Logging\Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
echo (new \MaloyVCommerce\Core\Http\RateLimiter($pdo))->admit('auth','192.0.2.19')===0?'admitted':'limited';
