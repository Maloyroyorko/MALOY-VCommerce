<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Database\Database;use MaloyVCommerce\Core\Http\{Request,Response,ApiResponse,SecurityHeaders,RatePolicy,RateLimiter};use MaloyVCommerce\Core\Logging\{Logger,AuditWriter};
final class Application {
 public function __construct(private readonly Router $router,private readonly Config $config,private readonly Logger $logger,private readonly Database $database){}
 public function run(Request $request):void{
  $id=bin2hex(random_bytes(12));$api=ApiResponse::applies($request);
  $path=Request::normalizePath($request->path);
  $method=strtoupper($request->method);
  // Keep the log to registered route labels, not arbitrary incoming paths or query data.
  $label=in_array($method.' '.$path,$this->router->operations(),true)?$path:'[unmatched]';
  $this->logger->info('HTTP request',['request_id'=>$id,'method'=>in_array($method,['GET','POST','PUT','DELETE','PATCH','HEAD','OPTIONS'],true)?$method:'OTHER','path'=>$label]);
  $scope=RatePolicy::scope($request);
  AuditWriter::begin($id);
  try{
   if($scope!==null&&strlen($request->body)>Request::MAX_BODY_BYTES)$response=Response::json(['error'=>'Body too large.'],413);
   else{
    $retry=$scope===null?0:(new RateLimiter($this->database->connection()))->admit($scope,$request->remoteAddress);
    if($retry>0)$response=new Response('{"error":"Request limit reached."}',429,['Content-Type'=>'application/json','Cache-Control'=>'no-store','Retry-After'=>(string)$retry]);
    else $response=$this->router->dispatch($request);
   }
   // A final read-response guard; domain pagination limits allocations before this boundary.
   if($scope!==null&&in_array($method,['GET','HEAD'],true)&&strlen($response->body)>2097152)$response=Response::json(['error'=>'Response too large.'],503);
  }
  catch(\Throwable $e){
   if($scope===null)throw $e;
   $this->logger->error('API request failed',['request_id'=>$id,'exception'=>$e::class]);
   $response=Response::json(['error'=>'Internal Server Error'],500);
  }
  finally{AuditWriter::end();}
  if($api)$response=ApiResponse::finalize($response,$id);
  $this->logger->info('HTTP response',['request_id'=>$id,'path'=>$label,'status'=>$response->status]);
  header_remove('X-Powered-By');header('X-Request-ID: '.$id);
  SecurityHeaders::apply($response)->send();
 }
}
