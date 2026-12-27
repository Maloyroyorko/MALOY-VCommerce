<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
final class Router {
 private array $routes=[];
 public function get(string $path,callable|array $handler):void{$this->add('GET',$path,$handler);}
 public function post(string $path,callable|array $handler):void{$this->add('POST',$path,$handler);}
 public function add(string $method,string $path,callable|array $handler):void{$this->routes[strtoupper($method).' '.Request::normalizePath($path)]=$handler;}
 public function dispatch(Request $request):Response{
  $handler=$this->routes[strtoupper($request->method).' '.Request::normalizePath($request->path)]??null;
  if($handler===null)return Response::json(['error'=>'Not Found'],404);
  $response=is_array($handler)?(new $handler[0]())->{$handler[1]}($request):$handler($request);
  if(!$response instanceof Response)throw new \LogicException('Route handlers must return an HTTP Response.');
  return $response;
 }
}
