<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Services\Documents\{InvoicePdf,WorkerClient};
use PHPUnit\Framework\TestCase;

final class InvoicePdfTest extends TestCase {
 public function testPdfStructureAndPagination():void{
  $lines=array_fill(0,46,'Local fixture (paid) \ example');
  $pdf=InvoicePdf::render($lines);
  self::assertStringStartsWith("%PDF-1.4\n",$pdf);self::assertStringEndsWith("%%EOF\n",$pdf);
  self::assertStringContainsString('/Count 2',$pdf);self::assertStringContainsString('Local fixture \(paid\) \\\\ example',$pdf);
  self::assertMatchesRegularExpression('/startxref\n[0-9]+\n%%EOF\n$/',$pdf);
  preg_match('/startxref\n([0-9]+)\n/',$pdf,$m);self::assertSame('xref',substr($pdf,(int)$m[1],4));
 }
 public function testRealAuthenticatedWorker():void{
  $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);self::assertIsResource($socket);
  $host=stream_socket_get_name($socket,false);fclose($socket);$port=(int)substr(strrchr($host,':'),1);
  $secret=bin2hex(random_bytes(32));$previous=getenv('DOCUMENT_SERVICE_TOKEN');putenv('DOCUMENT_SERVICE_TOKEN='.$secret);
  $log=tempnam(sys_get_temp_dir(),'document-worker-');
  $proc=proc_open([PHP_BINARY,'-S',$host,'-t',BASE_PATH.'/internal/document-worker',BASE_PATH.'/internal/document-worker/router.php'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH);
  putenv($previous===false?'DOCUMENT_SERVICE_TOKEN':'DOCUMENT_SERVICE_TOKEN='.$previous);
  try{
   self::assertIsResource($proc);fclose($pipes[0]);$ready=false;
   for($i=0;$i<50;$i++){$s=@stream_socket_client('tcp://'.$host,$errno,$errstr,0.1);if(is_resource($s)){fclose($s);$ready=true;break;}usleep(100000);}
   self::assertTrue($ready);$lines=['MALOY VCommerce local test invoice','Total BDT 20.30'];
   $client=WorkerClient::loopbackForTest($secret,$port);
   self::assertSame(InvoicePdf::render($lines),$client->render($lines));
   $ctx=stream_context_create(['http'=>['method'=>'GET','header'=>"Authorization: Bearer ".$secret."\r\n",'ignore_errors'=>true,'timeout'=>3]]);
   self::assertSame('{"status":"ready"}',file_get_contents('http://'.$host.'/health',false,$ctx));
   $this->expectException(\RuntimeException::class);
   WorkerClient::loopbackForTest(bin2hex(random_bytes(32)),$port)->render($lines);
  }finally{if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}if(is_file($log))unlink($log);}
 }
}
