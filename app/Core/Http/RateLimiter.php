<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;

use PDO;

/** Transactional fixed-window admission, backed by at most 4 x 256 rows. */
final class RateLimiter {
 public function __construct(private readonly PDO $pdo){}
 /** Returns zero when admitted, otherwise seconds until the fixed window resets. */
 public function admit(string $scope,string $peer):int {
  $limit=RatePolicy::LIMITS[$scope]??throw new \InvalidArgumentException('Unknown rate scope.');
  $bucket=RatePolicy::bucket($peer);
  $this->pdo->beginTransaction();
  try{
   $args=['scope'=>$scope,'bucket'=>$bucket];
   $q=$this->pdo->prepare('INSERT INTO rate_limit_windows(scope,bucket,window_start,hits) VALUES(:scope,:bucket,0,0) ON DUPLICATE KEY UPDATE hits=hits');
   $q->execute($args);
   $q=$this->pdo->prepare('SELECT window_start,hits,UNIX_TIMESTAMP() AS now_seconds FROM rate_limit_windows WHERE scope=:scope AND bucket=:bucket FOR UPDATE');
   $q->execute($args);$row=$q->fetch(PDO::FETCH_ASSOC);
   $now=(int)$row['now_seconds'];$start=intdiv($now,RatePolicy::WINDOW_SECONDS)*RatePolicy::WINDOW_SECONDS;
   $hits=(int)$row['window_start']===$start?(int)$row['hits']:0;
   if($hits>=$limit){$this->pdo->commit();return max(1,$start+RatePolicy::WINDOW_SECONDS-$now);}
   $q=$this->pdo->prepare('UPDATE rate_limit_windows SET window_start=:start,hits=:hits WHERE scope=:scope AND bucket=:bucket');
   $q->execute($args+['start'=>$start,'hits'=>$hits+1]);
   $this->pdo->commit();return 0;
  }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
}
