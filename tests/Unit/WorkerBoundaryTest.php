<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Services\Documents\{InvoicePdf,WorkerClient};
use PHPUnit\Framework\TestCase;

final class WorkerBoundaryTest extends TestCase {
 public function testInvalidCredentialRejectedBeforeTransport():void{
  $this->expectException(\RuntimeException::class);
  new WorkerClient('fixture');
 }
 public function testFixtureTransportUnavailableOutsideTesting():void{
  $previous=getenv('APP_ENV');putenv('APP_ENV=local');
  try{
   $this->expectException(\LogicException::class);
   WorkerClient::loopbackForTest(str_repeat('a',64),12345);
  }finally{putenv($previous===false?'APP_ENV':'APP_ENV='.$previous);}
 }
 public function testTextOnlyPayloadRejectedBeforeTransport():void{
  $this->expectException(\InvalidArgumentException::class);
  (new WorkerClient(str_repeat('a',64)))->render([str_repeat('a',87)]);
 }
 public function testUnexpectedLocalResponsesRejected():void{
  $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);self::assertIsResource($socket);
  $host=stream_socket_get_name($socket,false);fclose($socket);$port=(int)substr(strrchr($host,':'),1);
  $previous=getenv('APP_ENV');putenv('APP_ENV=testing');
  $log=tempnam(sys_get_temp_dir(),'worker-response-');
  $proc=proc_open([PHP_BINARY,'-S',$host,BASE_PATH.'/tests/fixtures/worker-response-fixture.php'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH);
  try{
   self::assertIsResource($proc);fclose($pipes[0]);$ready=false;
   for($i=0;$i<50;$i++){$probe=@stream_socket_client('tcp://'.$host,$errno,$errstr,0.1);if(is_resource($probe)){fclose($probe);$ready=true;break;}usleep(100000);}
   self::assertTrue($ready);
   $client=WorkerClient::loopbackForTest(str_repeat('a',64),$port);
   self::assertSame(InvoicePdf::render(['Fixture result']),$client->render(['valid fixture']));
   foreach(['redirect fixture','media fixture','encoded fixture'] as $label){
    try{$client->render([$label]);self::fail('Unexpected response was accepted.');}
    catch(\RuntimeException $e){self::assertContains($e->getMessage(),['Document service rejected request.','Invalid document response.']);}
   }
  }finally{putenv($previous===false?'APP_ENV':'APP_ENV='.$previous);if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}if(is_file($log))unlink($log);}
 }
 public function testTextBoundary():void{
  InvoicePdf::validateLines(array_fill(0,InvoicePdf::MAX_LINES,str_repeat('a',86)));
  self::assertStringStartsWith('%PDF-1.4',InvoicePdf::render(['Bounded fixture']));
  $this->expectException(\InvalidArgumentException::class);
  InvoicePdf::validateLines(array_fill(0,InvoicePdf::MAX_LINES+1,'fixture'));
 }
}
