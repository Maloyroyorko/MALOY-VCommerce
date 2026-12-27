<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
use MaloyVCommerce\Core\Http\Response;use MaloyVCommerce\Core\Logging\Logger;use Throwable;
final class ErrorHandler {
 public function __construct(private readonly Logger $logger,private readonly bool $debug=false){}
 public function register():void{
  set_exception_handler(function(Throwable $e):void{$this->logger->error('Unhandled application exception',['exception'=>$e::class,'message'=>$e->getMessage(),'file'=>$e->getFile(),'line'=>$e->getLine()]);Response::json($this->debug?['error'=>'Internal Server Error','detail'=>$e->getMessage()]:['error'=>'Internal Server Error'],500)->send();});
  set_error_handler(static function(int $severity,string $message,string $file,int $line):bool{if(!(error_reporting()&$severity))return false;throw new \ErrorException($message,0,$severity,$file,$line);});
 }
}
