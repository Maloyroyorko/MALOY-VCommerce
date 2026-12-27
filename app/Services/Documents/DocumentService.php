<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Documents;
use PDO;
use MaloyVCommerce\Services\Checkout\CheckoutService;

final class DocumentService {
 public const MAX_UPLOAD=262144;
 public const MAX_NOTES=20;
 public function __construct(private readonly PDO $pdo,private readonly ?\Closure $renderer=null){}
 private function one(string $sql,array $params):array|false{$q=$this->pdo->prepare($sql);$q->execute($params);return $q->fetch(PDO::FETCH_ASSOC);}
 private function exec(string $sql,array $params):void{$q=$this->pdo->prepare($sql);$q->execute($params);}
 private function tx(callable $fn):mixed{
  $this->pdo->beginTransaction();try{$r=$fn();$this->pdo->commit();return $r;}catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
 private function lock(int $user):void{
  if(!$this->one("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE",[$user]))throw new \DomainException('Account unavailable.');
 }
 private static function ref(string $ref):void{if(!preg_match('/\A[0-9a-f]{32}\z/',$ref))throw new \InvalidArgumentException('Invalid document reference.');}
 private function audit(int $user,string $action,string $ref):void{
  $this->exec("INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(?,?,'document',?)",[$user,$action,$ref]);
 }
 public function list(int $user,int $page):array{
  if($page<1||$page>1000)throw new \InvalidArgumentException('Invalid page.');
  $offset=($page-1)*50;
  $q=$this->pdo->prepare("SELECT public_id,kind,title,media_type,size_bytes,sha256,created_at FROM documents WHERE user_id=? ORDER BY id DESC LIMIT 50 OFFSET $offset");$q->execute([$user]);
  return ['items'=>$q->fetchAll(PDO::FETCH_ASSOC),'page'=>$page];
 }
 private function insert(int $user,string $kind,string $title,string $type,string $bytes,?int $order):array{
  $ref=bin2hex(random_bytes(16));$hash=hash('sha256',$bytes);
  $this->exec('INSERT INTO documents(public_id,user_id,order_id,kind,title,media_type,size_bytes,sha256,content_bytes) VALUES(?,?,?,?,?,?,?,?,?)',[$ref,$user,$order,$kind,$title,$type,strlen($bytes),$hash,$bytes]);
  $this->audit($user,$kind==='note'?'document.uploaded':'document.invoice_created',$ref);
  return $this->one('SELECT public_id,kind,title,media_type,size_bytes,sha256,created_at FROM documents WHERE public_id=? AND user_id=?',[$ref,$user]);
 }
 public function upload(int $user,string $title,string $bytes):array{
  $title=trim($title);
  if(!preg_match('/\A[A-Za-z0-9][A-Za-z0-9 ._-]{0,79}\z/',$title))throw new \InvalidArgumentException('Invalid title.');
  if(strlen($bytes)<1||strlen($bytes)>self::MAX_UPLOAD||!preg_match('//u',$bytes)||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$bytes))throw new \InvalidArgumentException('Only non-empty UTF-8 text without binary control characters is supported.');
  return $this->tx(function()use($user,$title,$bytes){
   $this->lock($user);
   $r=$this->one("SELECT COUNT(*) AS count FROM documents WHERE user_id=? AND kind='note'",[$user]);
   if((int)$r['count']>=self::MAX_NOTES)throw new \OverflowException('Document quota reached.');
   return $this->insert($user,'note',$title,'text/plain',$bytes,null);
  });
 }
 public function invoice(int $user,string $orderRef):?array{
  self::ref($orderRef);
  // Existing invoice snapshots are immutable and are returned without regenerating bytes.
  $q=$this->one("SELECT d.public_id,d.kind,d.title,d.media_type,d.size_bytes,d.sha256,d.created_at FROM documents d JOIN orders o ON o.id=d.order_id AND o.user_id=d.user_id WHERE d.user_id=? AND o.public_id=? AND o.status='paid'",[$user,$orderRef]);
  if($q)return $q;
  $order=(new CheckoutService($this->pdo))->detail($user,$orderRef);
  if(!$order||$order['status']!=='paid')return null;
  $lines=InvoicePdf::lines($order);
  $pdf=$this->renderer===null?InvoicePdf::render($lines):($this->renderer)($lines);
  if(!is_string($pdf)||strlen($pdf)>InvoicePdf::MAX_BYTES||!str_starts_with($pdf,'%PDF-1.4')||!str_ends_with($pdf,"%%EOF\n"))throw new \RuntimeException('Invalid invoice document.');
  return $this->tx(function()use($user,$orderRef,$pdf){
   $this->lock($user);
   $o=$this->one("SELECT id FROM orders WHERE user_id=? AND public_id=? AND status='paid' FOR UPDATE",[$user,$orderRef]);if(!$o)return null;
   $existing=$this->one('SELECT public_id,kind,title,media_type,size_bytes,sha256,created_at FROM documents WHERE user_id=? AND order_id=?',[$user,$o['id']]);
   return $existing?:$this->insert($user,'invoice','Invoice '.$orderRef,'application/pdf',$pdf,(int)$o['id']);
  });
 }
 public function download(int $user,string $ref):?array{
  self::ref($ref);
  return $this->tx(function()use($user,$ref){
   $this->lock($user);
   $r=$this->one('SELECT public_id,kind,media_type,size_bytes,sha256,content_bytes FROM documents WHERE user_id=? AND public_id=?',[$user,$ref]);
   if(!$r)return null;
   if(strlen($r['content_bytes'])!==(int)$r['size_bytes']||!hash_equals($r['sha256'],hash('sha256',$r['content_bytes'])))throw new \RuntimeException('Stored document integrity failure.');
   $this->audit($user,'document.downloaded',$ref);return $r;
  });
 }
 public function deleteNote(int $user,string $ref):bool{
  self::ref($ref);
  return $this->tx(function()use($user,$ref){
   $this->lock($user);
   $q=$this->pdo->prepare("DELETE FROM documents WHERE user_id=? AND public_id=? AND kind='note'");$q->execute([$user,$ref]);
   if($q->rowCount()!==1)return false;$this->audit($user,'document.deleted',$ref);return true;
  });
 }
}
