<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;
final class Response {
 public function __construct(public readonly string $body,public readonly int $status=200,public readonly array $headers=['Content-Type'=>'text/html; charset=UTF-8']) {}
 public static function json(array $data,int $status=200):self{return new self(json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$status,['Content-Type'=>'application/json; charset=UTF-8','Cache-Control'=>'no-store']);}
 public function send():void{http_response_code($this->status);foreach($this->headers as $name=>$value)header($name.': '.$value);echo $this->body;}
}
