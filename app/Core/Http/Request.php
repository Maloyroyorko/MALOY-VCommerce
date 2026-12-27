<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;
final class Request {
 public const MAX_BODY_BYTES=524288;
 public function __construct(public readonly string $method,public readonly string $path,public readonly array $query=[],public readonly array $headers=[],public readonly string $body='',public readonly string $remoteAddress='') {}
 public static function fromGlobals(): self {
  $uri=(string)($_SERVER['REQUEST_URI']??'/');$path=parse_url($uri,PHP_URL_PATH);$headers=function_exists('getallheaders')?getallheaders():[];
  return new self(strtoupper((string)($_SERVER['REQUEST_METHOD']??'GET')),self::normalizePath(is_string($path)?$path:'/'),$_GET,is_array($headers)?$headers:[],(string)file_get_contents('php://input',false,null,0,self::MAX_BODY_BYTES+1),(string)($_SERVER['REMOTE_ADDR']??''));
 }
 public static function normalizePath(string $path): string {$path='/'.trim($path,'/');return $path==='//'?'/':$path;}
}
