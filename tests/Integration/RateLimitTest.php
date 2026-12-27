<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Core\Http\{RateLimiter,RatePolicy};
use PHPUnit\Framework\TestCase;

final class RateLimitTest extends TestCase {
 private \PDO $pdo;
 private const PEER='192.0.2.19'; // documentation address, used only as an in-memory label
 protected function setUp():void{
  if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
  $this->pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
  (new MigrationRunner($this->pdo,BASE_PATH.'/database/migrations'))->migrate();
 }
 private function seed(string $scope,string $peer,int $hits):void{
  // Avoid straddling a minute boundary during the two bounded fixture operations.
  $seconds=(int)$this->pdo->query('SELECT UNIX_TIMESTAMP() MOD 60')->fetchColumn();
  if($seconds>=57)sleep(60-$seconds);
  $q=$this->pdo->prepare('INSERT INTO rate_limit_windows(scope,bucket,window_start,hits) VALUES(?,?,FLOOR(UNIX_TIMESTAMP()/60)*60,?) ON DUPLICATE KEY UPDATE window_start=VALUES(window_start),hits=VALUES(hits)');
  $q->execute([$scope,RatePolicy::bucket($peer),$hits]);
 }
 private function clear(string $scope,string $peer):void{
  $this->pdo->prepare('DELETE FROM rate_limit_windows WHERE scope=? AND bucket=?')->execute([$scope,RatePolicy::bucket($peer)]);
 }
 public function testAtomicAdmissionAndWindowReset():void{
  $peer=self::PEER;$this->seed('auth',$peer,RatePolicy::LIMITS['auth']-1);
  $workers=[];$start=microtime(true);
  try{
   // Exactly two child processes, real disposable MySQL, no network targets.
   for($i=0;$i<2;$i++){
    $p=proc_open([PHP_BINARY,BASE_PATH.'/tests/fixtures/rate-window-worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,BASE_PATH);
    self::assertIsResource($p);fclose($pipes[0]);$workers[]=[$p,$pipes];
   }
   $results=[];
   while($workers){[$p,$pipes]=array_shift($workers);$results[]=trim(stream_get_contents($pipes[1]));$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$err);}
   sort($results);self::assertSame(['admitted','limited'],$results);
   self::assertLessThan(20,microtime(true)-$start,'Bounded two-process fixture exceeded time budget.');
   $limiter=new RateLimiter($this->pdo);
   $retry=$limiter->admit('auth',$peer);self::assertGreaterThan(0,$retry);self::assertLessThanOrEqual(60,$retry);
   $this->pdo->prepare("UPDATE rate_limit_windows SET window_start=0 WHERE scope='auth' AND bucket=?")->execute([RatePolicy::bucket($peer)]);
   self::assertSame(0,$limiter->admit('auth',$peer));
   $q=$this->pdo->prepare("SELECT hits FROM rate_limit_windows WHERE scope='auth' AND bucket=?");$q->execute([RatePolicy::bucket($peer)]);self::assertSame(1,(int)$q->fetchColumn());
  }finally{
   foreach($workers as [$p,$pipes]){proc_terminate($p);fclose($pipes[1]);fclose($pipes[2]);proc_close($p);}
   $this->clear('auth',$peer);
  }
 }
 public function testRealHttpLimitAndRecovery():void{
  $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);self::assertIsResource($socket);
  $host=stream_socket_get_name($socket,false);fclose($socket);$log=tempnam(sys_get_temp_dir(),'rate-http-');
  $proc=proc_open([PHP_BINARY,'-S',$host,'-t',BASE_PATH.'/public'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH);
  try{
   self::assertIsResource($proc);fclose($pipes[0]);$ready=false;
   for($i=0;$i<50;$i++){$probe=@stream_socket_client('tcp://'.$host,$errno,$errstr,0.1);if(is_resource($probe)){fclose($probe);$ready=true;break;}usleep(100000);}self::assertTrue($ready);
   $call=static function(string $path)use($host):array{
    $ctx=stream_context_create(['http'=>['method'=>'GET','ignore_errors'=>true,'timeout'=>5,'follow_location'=>0]]);
    $body=file_get_contents('http://'.$host.$path,false,$ctx);$headers=http_get_last_response_headers();
    return [(int)explode(' ',$headers[0],3)[1],json_decode($body,true),strtolower(implode("\n",$headers))];
   };
   $this->seed('read','127.0.0.1',RatePolicy::LIMITS['read']);
   [$status,$body,$headers]=$call('/api/v1/meta');
   self::assertSame(429,$status);self::assertSame('rate_limited',$body['code']);
   self::assertMatchesRegularExpression('/retry-after: [1-9][0-9]?\s*(?:\n|$)/',$headers);
   self::assertStringContainsString('cache-control: no-store',$headers);
   self::assertSame(200,$call('/health/live')[0]);
   $this->pdo->prepare("UPDATE rate_limit_windows SET window_start=0 WHERE scope='read' AND bucket=?")->execute([RatePolicy::bucket('127.0.0.1')]);
   self::assertSame(200,$call('/api/v1/meta')[0]);
  }finally{if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}if(is_file($log))unlink($log);$this->clear('read','127.0.0.1');}
 }
}
