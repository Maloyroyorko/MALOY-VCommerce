<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core;
final class Config {
 public function __construct(private readonly array $values){}
 public static function load(string $envFile):self{
  if(is_file($envFile)&&is_readable($envFile))foreach(file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[] as $line){
   $line=trim($line);if($line===''||str_starts_with($line,'#')||!str_contains($line,'='))continue;
   [$key,$value]=explode('=',$line,2);$key=trim($key);$value=trim($value);
   if($value!==''&&(($value[0]==='"'&&str_ends_with($value,'"'))||($value[0]==="'"&&str_ends_with($value,"'"))))$value=substr($value,1,-1);
   if($key!==''&&getenv($key)===false){putenv($key.'='.$value);$_ENV[$key]=$value;}
  }
  return new self(['documents.renderer'=>self::env('DOCUMENT_RENDERER','local'),'documents.service_token'=>self::env('DOCUMENT_SERVICE_TOKEN',''),'oidc.enabled'=>filter_var(self::env('OIDC_ENABLED','false'),FILTER_VALIDATE_BOOL),'oidc.issuer'=>self::env('OIDC_ISSUER','http://127.0.0.1:8080'),'checkout.test_payments'=>filter_var(self::env('CHECKOUT_TEST_PAYMENTS','false'),FILTER_VALIDATE_BOOL),'app.name'=>self::env('APP_NAME','MALOY VCommerce'),'app.env'=>self::env('APP_ENV','production'),'app.debug'=>filter_var(self::env('APP_DEBUG','false'),FILTER_VALIDATE_BOOL),'app.url'=>self::env('APP_URL','http://localhost'),'app.key'=>self::env('APP_KEY',''),'app.timezone'=>self::env('APP_TIMEZONE','UTC'),'log.level'=>self::env('LOG_LEVEL','info'),'db.connection'=>self::env('DB_CONNECTION','mysql'),'db.host'=>self::env('DB_HOST','127.0.0.1'),'db.port'=>self::env('DB_PORT','3306'),'db.database'=>self::env('DB_DATABASE',''),'db.username'=>self::env('DB_USERNAME',''),'db.password'=>self::env('DB_PASSWORD','')]);
 }
 public function get(string $key,mixed $default=null):mixed{return $this->values[$key]??$default;}
 private static function env(string $key,string $default):string{$value=getenv($key);return $value===false?$default:$value;}
}
