<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Logging\Logger;
use PHPUnit\Framework\TestCase;
final class LoggerTest extends TestCase {
 public function testSensitiveContextIsRedacted():void{$file=sys_get_temp_dir().'/vcommerce-'.bin2hex(random_bytes(4)).'.log';try{(new Logger($file,'debug'))->info('auth',['password'=>'not-to-log','request_id'=>'unit']);$line=file_get_contents($file);self::assertIsString($line);self::assertStringContainsString('[REDACTED]',$line);self::assertStringNotContainsString('not-to-log',$line);}finally{if(is_file($file))unlink($file);}}
}
