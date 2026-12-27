<?php
declare(strict_types=1);
namespace MaloyVCommerce\\Database\\Seeders;
use PDO;
final class RoleSeeder {
 private const ROLES=[['customer','Registered customer account'],['seller','Approved seller account'],['administrator','Platform administrator'],['researcher','Authorized security lab researcher']];
 public function run(PDO $pdo): void {
  $stmt=$pdo->prepare('INSERT INTO roles(name,description) VALUES(:name,:description) ON DUPLICATE KEY UPDATE description=VALUES(description)');
  $pdo->beginTransaction(); try { foreach(self::ROLES as [$name,$description]) $stmt->execute(['name'=>$name,'description'=>$description]); $pdo->commit(); }
  catch(\\Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
 }
}
