<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Documents;

final class WorkerClient {
 private string $endpoint='http://document-worker:8090/render';
 public function __construct(private readonly string $token){
  if(!preg_match('/\A[0-9a-f]{64}\z/',$token))throw new \RuntimeException('Document service credential not configured.');
 }
 /** Used only by process-based integration tests; no public route accepts a service destination. */
 public static function loopbackForTest(string $token,int $port):self{
  if($port<1||$port>65535)throw new \InvalidArgumentException('Invalid fixture port.');
  $client=new self($token);$client->endpoint='http://127.0.0.1:'.$port.'/render';return $client;
 }
 public function render(array $lines):string{
  $payload=json_encode(['lines'=>$lines],JSON_THROW_ON_ERROR);
  if(strlen($payload)>65536)throw new \InvalidArgumentException('Invoice payload too large.');
  $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nAuthorization: Bearer ".$this->token."\r\nConnection: close\r\n",'content'=>$payload,'timeout'=>3,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true]]);
  $stream=@fopen($this->endpoint,'rb',false,$ctx);
  if($stream===false)throw new \RuntimeException('Document service unavailable.');
  try{
   $meta=stream_get_meta_data($stream);$headers=$meta['wrapper_data']??[];
   if(!preg_match('~\AHTTP/\S+ 200(?: |$)~',$headers[0]??'')||!in_array('content-type: application/pdf',array_map('strtolower',$headers),true))throw new \RuntimeException('Document service rejected request.');
   $body=stream_get_contents($stream,InvoicePdf::MAX_BYTES+1);
   if($body===false||strlen($body)>InvoicePdf::MAX_BYTES||!str_starts_with($body,'%PDF-1.4')||!str_ends_with($body,"%%EOF\n"))throw new \RuntimeException('Invalid document response.');
   return $body;
  }finally{fclose($stream);}
 }
}
