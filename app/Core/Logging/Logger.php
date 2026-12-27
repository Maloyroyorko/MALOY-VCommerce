<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Logging;
final class Logger {
 private const LEVELS=['debug'=>100,'info'=>200,'notice'=>250,'warning'=>300,'error'=>400,'critical'=>500];
 public function __construct(private readonly string $file,private readonly string $minimumLevel='info'){}
 public function debug(string $m,array $c=[]):void{$this->write('debug',$m,$c);}
 public function info(string $m,array $c=[]):void{$this->write('info',$m,$c);}
 public function warning(string $m,array $c=[]):void{$this->write('warning',$m,$c);}
 public function error(string $m,array $c=[]):void{$this->write('error',$m,$c);}
 private function write(string $level,string $message,array $context):void{
  if((self::LEVELS[$level]??999)<(self::LEVELS[$this->minimumLevel]??200))return;
  $dir=dirname($this->file);if(!is_dir($dir))mkdir($dir,0770,true);
  $record=['timestamp'=>gmdate('c'),'level'=>$level,'message'=>$message,'context'=>$this->sanitize($context)];
  file_put_contents($this->file,json_encode($record,JSON_UNESCAPED_SLASHES).PHP_EOL,FILE_APPEND|LOCK_EX);
 }
 private function sanitize(array $context):array{
  foreach($context as $key=>$value){if(in_array(strtolower((string)$key),['password','token','authorization','cookie','secret','client_secret'],true))$context[$key]='[REDACTED]';elseif(is_array($value))$context[$key]=$this->sanitize($value);elseif(!is_scalar($value)&&$value!==null)$context[$key]='[NON_SCALAR]';}
  return $context;
 }
}
