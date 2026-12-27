<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Documents;

final class WorkerClient {
 private const ENDPOINT='http://document-worker:8090/render';
 private const MAX_REQUEST_BYTES=65536;
 private ?int $fixturePort=null;
 public function __construct(private readonly string $token){
  if(!preg_match('/\A[0-9a-f]{64}\z/',$token))throw new \RuntimeException('Document service credential not configured.');
 }
 /** Process-based PHPUnit fixtures only. Never accepts a URL, host or protocol. */
 public static function loopbackForTest(string $token,int $port):self{
  if(getenv('APP_ENV')!=='testing')throw new \LogicException('Fixture transport is test-only.');
  if($port<1||$port>65535)throw new \InvalidArgumentException('Invalid fixture port.');
  $client=new self($token);$client->fixturePort=$port;return $client;
 }
 public function render(array $lines):string{
  InvoicePdf::validateLines($lines);
  $payload=json_encode(['lines'=>$lines],JSON_THROW_ON_ERROR);
  if(strlen($payload)>self::MAX_REQUEST_BYTES)throw new \InvalidArgumentException('Invoice payload too large.');
  $endpoint=$this->fixturePort===null?self::ENDPOINT:'http://127.0.0.1:'.$this->fixturePort.'/render';
  $ctx=stream_context_create(['http'=>[
   'method'=>'POST','header'=>"Content-Type: application/json\r\nAccept: application/pdf\r\nAuthorization: Bearer ".$this->token."\r\nConnection: close\r\n",
   'content'=>$payload,'timeout'=>3,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true,
   'protocol_version'=>1.1,'request_fulluri'=>false,
  ]]);
  $stream=@fopen($endpoint,'rb',false,$ctx);
  if($stream===false)throw new \RuntimeException('Document service unavailable.');
  try{
   $headers=stream_get_meta_data($stream)['wrapper_data']??[];
   if(!preg_match('~\AHTTP/1\.[01] 200(?: |$)~',$headers[0]??''))throw new \RuntimeException('Document service rejected request.');
   $fields=[];
   foreach(array_slice($headers,1) as $header){
    if(!str_contains($header,':'))throw new \RuntimeException('Invalid document response.');
    [$key,$value]=explode(':',$header,2);
    $fields[strtolower($key)][]=trim($value);
   }
   if(($fields['content-type']??[])!==['application/pdf']||isset($fields['content-encoding'])||isset($fields['transfer-encoding'])
      ||count($fields['content-length']??[])!==1||!preg_match('/\A[0-9]{1,6}\z/',$fields['content-length'][0]))
       throw new \RuntimeException('Invalid document response.');
   $length=(int)$fields['content-length'][0];
   if($length<1||$length>InvoicePdf::MAX_BYTES)throw new \RuntimeException('Invalid document response.');
   $body=stream_get_contents($stream,$length+1);
   if($body===false||stream_get_meta_data($stream)['timed_out']||strlen($body)!==$length
     ||!str_starts_with($body,'%PDF-1.4')||!str_ends_with($body,"%%EOF\n"))throw new \RuntimeException('Invalid document response.');
   return $body;
  }finally{fclose($stream);}
 }
}
