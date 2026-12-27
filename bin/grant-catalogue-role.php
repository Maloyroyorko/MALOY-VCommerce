<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Logging\Logger;
define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/bootstrap/autoload.php';

if($argc!==3||!filter_var($argv[1],FILTER_VALIDATE_EMAIL)||!in_array($argv[2],['seller','administrator'],true)){
    fwrite(STDERR,"Usage: php bin/grant-catalogue-role.php EMAIL seller|administrator\n");exit(1);
}
$pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/app.log','error')))->connection();
$pdo->beginTransaction();
try{
    $q=$pdo->prepare("SELECT id FROM users WHERE email=:email AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
    $q->execute(['email'=>strtolower(trim($argv[1]))]);$id=$q->fetchColumn();
    if($id===false)throw new RuntimeException('Verified account not found.');
    $q=$pdo->prepare('SELECT id FROM roles WHERE name=:role');$q->execute(['role'=>$argv[2]]);$role=$q->fetchColumn();
    if($role===false)throw new RuntimeException('Run role seeder first.');
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(:user,:role) ON DUPLICATE KEY UPDATE role_id=VALUES(role_id)')->execute(['user'=>$id,'role'=>$role]);
    $pdo->prepare("INSERT INTO audit_logs(action,object_type,object_id,metadata) VALUES('operator.role_granted','user',:id,JSON_OBJECT('role',:role))")->execute(['id'=>(string)$id,'role'=>$argv[2]]);
    $pdo->commit(); echo "Role granted by local operator.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Role grant failed. Verify account and migrations.\n");exit(1);}
