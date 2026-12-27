<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Database\Database;use MaloyVCommerce\Core\Http\Request;use MaloyVCommerce\Core\Logging\Logger;
final class Application {
 public function __construct(private readonly Router $router,private readonly Config $config,private readonly Logger $logger,private readonly Database $database){}
 public function run(Request $request):void{$id=bin2hex(random_bytes(12));$this->logger->info('HTTP request',['request_id'=>$id,'method'=>$request->method,'path'=>$request->path]);$response=$this->router->dispatch($request);header('X-Request-ID: '.$id);header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');$response->send();}
}
