<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Http\Request;
use PHPUnit\Framework\TestCase;
final class RequestTest extends TestCase {
 public function testPathNormalization():void{self::assertSame('/health/live',Request::normalizePath('/health/live/'));}
 public function testRootNormalization():void{self::assertSame('/',Request::normalizePath('/'));}
}
