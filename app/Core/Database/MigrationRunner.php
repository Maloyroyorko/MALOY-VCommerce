<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Database;
use PDO;use RuntimeException;
final class MigrationRunner {
 public function __construct(private readonly PDO $pdo,private readonly string $migrationPath){}
 public function migrate():array{
  $lockName='maloy_vcommerce_migrations';$lock=$this->pdo->prepare('SELECT GET_LOCK(:name,10)');$lock->execute(['name'=>$lockName]);if((int)$lock->fetchColumn()!==1)throw new RuntimeException('Could not acquire migration lock.');
  try{
   $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,migration VARCHAR(190) NOT NULL UNIQUE,batch INT UNSIGNED NOT NULL,applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
   $applied=$this->pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);$files=glob(rtrim($this->migrationPath,'/').'/*.php')?:[];sort($files,SORT_STRING);$batch=(int)$this->pdo->query('SELECT COALESCE(MAX(batch),0)+1 FROM schema_migrations')->fetchColumn();$ran=[];
   foreach($files as $file){$migrationName=basename($file);if(in_array($migrationName,$applied,true))continue;$migration=require $file;if(!is_callable($migration))throw new RuntimeException("Migration {$migrationName} must return a callable.");$migration($this->pdo);$stmt=$this->pdo->prepare('INSERT INTO schema_migrations(migration,batch) VALUES(:migration,:batch)');$stmt->execute(['migration'=>$migrationName,'batch'=>$batch]);$ran[]=$migrationName;}
   return $ran;
  }finally{$release=$this->pdo->prepare('SELECT RELEASE_LOCK(:name)');$release->execute(['name'=>$lockName]);}
 }
}
