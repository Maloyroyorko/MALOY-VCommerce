<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
final class Router {
 private array $routes=[];
 public function get(string $path,callable|array $handler):void{$this->add('GET',$path,$handler);}
 public function post(string $path,callable|array $handler):void{$this->add('POST',$path,$handler);}
 public function add(string $method,string $path,callable|array $handler):void{
  $key=strtoupper($method).' '.Request::normalizePath($path);
  if(isset($this->routes[$key]))throw new \LogicException('Duplicate route registration.');
  $this->routes[$key]=$handler;
 }
 /** Internal route manifest for contract checks; not an HTTP endpoint. */
 public function operations():array{$keys=array_keys($this->routes);sort($keys,SORT_STRING);return $keys;}
 public function dispatch(Request $request):Response{
  $path=Request::normalizePath($request->path);$handler=$this->routes[strtoupper($request->method).' '.$path]??null;
  if($handler===null){
   if(str_starts_with($path,'/api/v1/')){
    $allowed=[];foreach($this->routes as $key=>$unused){[$method,$route]=explode(' ',$key,2);if($route===$path)$allowed[]=$method;}
    if($allowed){sort($allowed,SORT_STRING);return new Response('{"error":"Method not allowed."}',405,['Content-Type'=>'application/json; charset=UTF-8','Cache-Control'=>'no-store','Allow'=>implode(', ',$allowed)]);}
   }
   return Response::json(['error'=>'Not Found'],404);
  }
  $response=is_array($handler)?(new $handler[0]())->{$handler[1]}($request):$handler($request);
  if(!$response instanceof Response)throw new \LogicException('Route handlers must return an HTTP Response.');
  return $response;
 }
}
