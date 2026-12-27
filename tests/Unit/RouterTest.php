<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Http\Request;use MaloyVCommerce\Core\Http\Response;use MaloyVCommerce\Core\Router;use PHPUnit\Framework\TestCase;
final class RouterTest extends TestCase {
 public function testGetRouteDispatches():void{$r=new Router();$r->get('/health/live',static fn(Request $q):Response=>Response::json(['status'=>'alive']));$response=$r->dispatch(new Request('GET','/health/live'));self::assertSame(200,$response->status);self::assertSame('{"status":"alive"}',$response->body);}
 public function testUnknownRouteAndWrongMethodReturn404():void{$r=new Router();$r->get('/resource',static fn():Response=>Response::json([]));self::assertSame(404,$r->dispatch(new Request('GET','/missing'))->status);self::assertSame(404,$r->dispatch(new Request('POST','/resource'))->status);}
}
