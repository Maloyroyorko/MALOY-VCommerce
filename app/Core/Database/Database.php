<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Database;
use MaloyVCommerce\Core\Config;use MaloyVCommerce\Core\Logging\Logger;use PDO;use PDOException;use RuntimeException;
final class Database {
 private ?PDO $pdo=null;
 public function __construct(private readonly Config $config,private readonly Logger $logger){}
 public function connection():PDO{
  if($this->pdo instanceof PDO)return $this->pdo;
  if($this->config->get('db.connection')!=='mysql')throw new RuntimeException('Only MySQL is supported.');
  $host=(string)$this->config->get('db.host');$port=(string)$this->config->get('db.port');$name=(string)$this->config->get('db.database');$user=(string)$this->config->get('db.username');$pass=(string)$this->config->get('db.password');
  if($name===''||$user==='')throw new RuntimeException('Database name and username must be configured.');
  try{$this->pdo=new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$host,$port,$name),$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_STRINGIFY_FETCHES=>false,PDO::ATTR_TIMEOUT=>3]);$this->pdo->exec('SET SESSION innodb_lock_wait_timeout=5');return $this->pdo;}
  catch(PDOException $e){$this->logger->error('Database connection failed',['exception'=>$e::class]);throw new RuntimeException('Database connection is unavailable.',0,$e);}
 }
 public function ping():bool{return (int)$this->connection()->query('SELECT 1')->fetchColumn()===1;}
}
