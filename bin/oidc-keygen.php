<?php
declare(strict_types=1);
define('BASE_PATH',dirname(__DIR__));require BASE_PATH.'/bootstrap/autoload.php';
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Services\Oidc\SigningKey;
$config=Config::load(BASE_PATH.'/.env');
if(!in_array($config->get('app.env'),['local','test','testing'],true)){fwrite(STDERR,"Local/test only.\n");exit(1);}
$path=BASE_PATH.'/storage/private/oidc-signing.pem';
try{SigningKey::create($path);echo "Local signing key created; preserve storage/private securely.\n";}
catch(\Throwable $e){fwrite(STDERR,"Key creation failed or key already exists.\n");exit(1);}
