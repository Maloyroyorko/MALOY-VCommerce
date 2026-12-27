<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Config;
use PHPUnit\Framework\TestCase;
final class ConfigTest extends TestCase {
 public function testDefaultsLoadWithoutEnvFile():void{$config=Config::load(BASE_PATH.'/.missing-env');self::assertSame('MALOY VCommerce',$config->get('app.name'));self::assertSame('mysql',$config->get('db.connection'));}
 public function testUnknownKeyUsesDefault():void{$config=Config::load(BASE_PATH.'/.missing-env');self::assertSame('fallback',$config->get('unknown','fallback'));}
}
