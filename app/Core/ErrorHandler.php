<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Http\{Response,SecurityHeaders};
use MaloyVCommerce\Core\Logging\Logger;
use Throwable;
final class ErrorHandler {
 // Debug configuration remains compatible; HTTP responses never expose exception detail.
 public function __construct(private readonly Logger $logger,private readonly bool $debug=false){}
 public function register():void{
  set_exception_handler(function(Throwable $e):void{
   $id=bin2hex(random_bytes(12));
   $this->logger->error('Unhandled application exception',['exception'=>$e::class,'request_id'=>$id]);
   header_remove('X-Powered-By');header('X-Request-ID: '.$id);
   SecurityHeaders::apply(Response::json(['error'=>'Internal Server Error','request_id'=>$id],500))->send();
  });
  set_error_handler(static function(int $severity,string $message,string $file,int $line):bool{if(!(error_reporting()&$severity))return false;throw new \ErrorException($message,0,$severity,$file,$line);});
 }
}
