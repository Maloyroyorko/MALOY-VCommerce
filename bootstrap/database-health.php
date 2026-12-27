<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Config;use MaloyVCommerce\Core\Database\Database;use MaloyVCommerce\Core\Logging\Logger;
return static function():bool{$base=dirname(__DIR__);$config=Config::load($base.'/.env');$logger=new Logger($base.'/storage/logs/app.log','error');return(new Database($config,$logger))->ping();};
