<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Logging;
final class Logger {
 private const LEVELS=['debug'=>100,'info'=>200,'notice'=>250,'warning'=>300,'error'=>400,'critical'=>500];
 private const SECRET_FIELDS=['password','password_hash','current_password','new_password','token','access_token','refresh_token','id_token','session_token','session_token_hash','verification_token','reset_token','authorization','cookie','set_cookie','secret','client_secret','code_verifier','code','app_key','db_password','mysql_root_password','document_service_token','private_key','content_bytes','body'];
 public function __construct(private readonly string $file,private readonly string $minimumLevel='info'){}
 public function debug(string $m,array $c=[]):void{$this->write('debug',$m,$c);}
 public function info(string $m,array $c=[]):void{$this->write('info',$m,$c);}
 public function warning(string $m,array $c=[]):void{$this->write('warning',$m,$c);}
 public function error(string $m,array $c=[]):void{$this->write('error',$m,$c);}
 private function write(string $level,string $message,array $context):void{
  if((self::LEVELS[$level]??999)<(self::LEVELS[$this->minimumLevel]??200))return;
  $dir=dirname($this->file);if(!is_dir($dir))mkdir($dir,0770,true);
  $record=['timestamp'=>gmdate('c'),'level'=>$level,'message'=>substr($message,0,512),'context'=>$this->sanitize($context)];
  file_put_contents($this->file,json_encode($record,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR).PHP_EOL,FILE_APPEND|LOCK_EX);
 }
 private function sanitize(array $context,int $depth=0):array{
  if($depth>=5)return ['limited'=>'[DEPTH_LIMIT]'];
  $out=[];foreach(array_slice($context,0,64,true) as $key=>$value){
   $normalized=str_replace('-','_',strtolower((string)$key));$field=substr((string)$key,0,128);
   if(in_array($normalized,self::SECRET_FIELDS,true))$out[$field]='[REDACTED]';
   elseif(is_array($value))$out[$field]=$this->sanitize($value,$depth+1);
   elseif(is_string($value))$out[$field]=substr($value,0,1024);
   elseif(is_scalar($value)||$value===null)$out[$field]=$value;
   else $out[$field]='[NON_SCALAR]';
  }return $out;
 }
}
