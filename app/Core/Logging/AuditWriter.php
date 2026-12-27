<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Logging;
use PDO;

/** Domain audit events inherit a server-generated HTTP correlation ID, never a caller header. */
final class AuditWriter {
 private static ?string $requestId=null;
 public static function begin(string $requestId):void{
  if(!preg_match('/\A[0-9a-f]{24}\z/',$requestId))throw new \InvalidArgumentException('Invalid request context.');
  if(self::$requestId!==null)throw new \LogicException('Request context already active.');
  self::$requestId=$requestId;
 }
 public static function end():void{self::$requestId=null;}
 /** Use the caller's existing transaction; never commit independently. Metadata is explicitly authored by the domain. */
 public static function record(PDO $pdo,?int $actor,string $action,string $type,?string $objectId=null,?array $metadata=null):void{
  $args=[$actor,$action,$type,$objectId,self::$requestId];
  if($metadata===null){
   $pdo->prepare('INSERT INTO audit_logs(actor_user_id,action,object_type,object_id,request_id) VALUES(?,?,?,?,?)')->execute($args);
  }else{
   $pdo->prepare('INSERT INTO audit_logs(actor_user_id,action,object_type,object_id,request_id,metadata) VALUES(?,?,?,?,?,?)')->execute([...$args,json_encode($metadata,JSON_THROW_ON_ERROR)]);
  }
 }
}
