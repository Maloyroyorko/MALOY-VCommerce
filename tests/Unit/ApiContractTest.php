<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\{Config,Router};
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Core\Http\{ApiInput,ApiResponse,Request,Response};
use PHPUnit\Framework\TestCase;

final class ApiContractTest extends TestCase {
 public function testSpecificationMatchesActualRouteRegistry():void{
  $config=Config::load(BASE_PATH.'/.env');
  $db=new Database($config,new Logger(BASE_PATH.'/storage/logs/test.log','error'));
  $factory=require BASE_PATH.'/bootstrap/routes.php';$router=$factory($db,$config);
  $spec=json_decode(file_get_contents(BASE_PATH.'/docs/openapi.json'),true,512,JSON_THROW_ON_ERROR);
  self::assertSame('3.1.0',$spec['openapi']);
  $actual=array_values(array_filter($router->operations(),static fn(string $x):bool=>str_contains($x,' /api/v1/')));
  $documented=[];$ids=[];
  foreach($spec['paths'] as $path=>$methods)foreach($methods as $method=>$op){
   $documented[]=strtoupper($method).' '.$path;
   self::assertArrayNotHasKey($op['operationId'],$ids);$ids[$op['operationId']]=true;
   self::assertArrayHasKey('security',$op);self::assertNotEmpty($op['responses']);self::assertSame('#/components/responses/E429',$op['responses']['429']['$ref']);
   if(str_starts_with($path,'/api/v1/admin/')||str_starts_with($path,'/api/v1/seller/'))self::assertSame([['bearerAuth'=>[]]],$op['security']);
  }
  sort($documented,SORT_STRING);self::assertSame($actual,$documented);
  $visit=static function(array $node)use(&$visit,$spec):void{
   foreach($node as $key=>$value){
    if($key==='$ref'){self::assertStringStartsWith('#/',$value);$target=$spec;foreach(explode('/',substr($value,2)) as $part){self::assertArrayHasKey($part,$target);$target=$target[$part];}}
    elseif(is_array($value))$visit($value);
   }
  };$visit($spec);
 }
 public function testVersionedInventoryAndPropertyPolicy():void{
  $spec=json_decode(file_get_contents(BASE_PATH.'/docs/openapi.json'),true,512,JSON_THROW_ON_ERROR);
  $inventory=json_decode(file_get_contents(BASE_PATH.'/docs/api-inventory.json'),true,512,JSON_THROW_ON_ERROR);
  self::assertSame('1',$inventory['version']);
  $expected=[];
  foreach($spec['paths'] as $path=>$methods)foreach($methods as $method=>$op){
   $access=$op['x-permission']??($op['security']===[]?'public':($op['security']===[[],['bearerAuth'=>[]]]?'optional-session':'session'));
   $expected[strtoupper($method).' '.$path]=$access;
   if(isset($op['x-permission']))self::assertSame([['bearerAuth'=>[]]],$op['security']);
  }
  $actual=[];
  foreach($inventory['operations'] as $op){
   $key=$op['method'].' '.$op['path'];
   self::assertArrayNotHasKey($key,$actual);
   $actual[$key]=$op['access'];
  }
  ksort($actual);ksort($expected);
  self::assertCount(79,$actual);self::assertSame($expected,$actual);
  foreach(['profile','addresses','sessions/revoke','cart/items','cart/coupon','wishlist/items','wishlist/move','checkout','orders/pay-test','orders/cancel','documents','documents/invoice'] as $path){
   foreach($spec['paths']['/api/v1/'.$path] as $op){
    $schema=$op['requestBody']['content']['application/json']['schema']??null;
    if($schema!==null)self::assertFalse($schema['additionalProperties']);
   }
  }
  ApiInput::allowFields(['display_name'=>'Fixture'],['display_name']);
  $this->expectException(\InvalidArgumentException::class);
  ApiInput::allowFields(['display_name'=>'Fixture','reference_label'=>'Fixture'],['display_name']);
 }
 public function testBoundedJsonSizeAndDepth():void{
  $request=static fn(string $body):Request=>new Request('POST','/api/v1/profile',[],['Content-Type'=>'application/json'],$body);
  $body=json_encode(['display_name'=>str_repeat('a',64)],JSON_THROW_ON_ERROR);
  self::assertIsArray(ApiInput::json($request($body),strlen($body)));
  self::assertSame(413,ApiInput::json($request($body),strlen($body)-1)->status);
  self::assertSame(400,ApiInput::json($request('{"data":{"x":{"y":"fixture"}}}'),8192,3)->status);
 }
 public function testJsonAndResponseContract():void{
  $request=static fn(string $body,string $type='application/json'):Request=>new Request('POST','/api/v1/meta',[],['CONTENT-TYPE'=>$type],$body);
  self::assertSame([],ApiInput::json($request('{}')));
  self::assertSame(['name'=>'test'],ApiInput::json($request('{"name":"test"}')));
  self::assertSame(422,ApiInput::json($request('[]'))->status);
  self::assertSame(400,ApiInput::json($request('{'))->status);
  self::assertSame(415,ApiInput::json($request('{}','text/plain'))->status);
  self::assertSame(413,ApiInput::json($request('{}'),1)->status);
  $id=str_repeat('a',24);$response=ApiResponse::finalize(Response::json(['error'=>'Not found.'],404),$id);
  self::assertSame(['error'=>'Not found.','code'=>'not_found','request_id'=>$id],json_decode($response->body,true));
  self::assertSame($id,$response->headers['X-Request-ID']);
  self::assertSame('1',$response->headers['X-API-Version']);
  $response=ApiResponse::finalize(Response::json(['error'=>'Private exception detail'],500),$id);
  self::assertStringNotContainsString('Private exception detail',$response->body);
  self::assertSame('',ApiResponse::finalize(new Response('',204),$id)->body);
  self::assertSame('binary',ApiResponse::finalize(new Response('binary',200,['Content-Type'=>'image/png']),$id)->body);
 }
 public function testMethodContract():void{
  $router=new Router();$router->get('/api/v1/example',static fn()=>Response::json([]));
  $response=$router->dispatch(new Request('POST','/api/v1/example'));
  self::assertSame(405,$response->status);self::assertSame('GET',$response->headers['Allow']);
  self::assertSame(404,$router->dispatch(new Request('GET','/api/v1/missing'))->status);
  $this->expectException(\LogicException::class);$router->get('/api/v1/example',static fn()=>Response::json([]));
 }
}
