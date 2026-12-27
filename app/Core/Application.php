<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Database\Database;use MaloyVCommerce\Core\Http\{Request,Response,ApiResponse};use MaloyVCommerce\Core\Logging\Logger;
final class Application {
 public function __construct(private readonly Router $router,private readonly Config $config,private readonly Logger $logger,private readonly Database $database){}
 public function run(Request $request):void{
  $id=bin2hex(random_bytes(12));$api=ApiResponse::applies($request);
  $this->logger->info('HTTP request',['request_id'=>$id,'method'=>$request->method,'path'=>$request->path]);
  try{$response=$api&&strlen($request->body)>Request::MAX_BODY_BYTES?Response::json(['error'=>'Body too large.'],413):$this->router->dispatch($request);}
  catch(\Throwable $e){
   if(!$api)throw $e;
   $this->logger->error('API request failed',['request_id'=>$id,'exception'=>$e::class]);
   $response=Response::json(['error'=>'Internal Server Error'],500);
  }
  if($api)$response=ApiResponse::finalize($response,$id);
  header('X-Request-ID: '.$id);header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');
  $response->send();
 }
}
