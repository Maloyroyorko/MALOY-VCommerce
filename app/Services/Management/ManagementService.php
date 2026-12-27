<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Management;
use PDO;
use MaloyVCommerce\Services\Auth\PermissionService;

final class ManagementService {
 public function __construct(private readonly PDO $pdo){}
 private function all(string $sql,array $p=[]):array{$q=$this->pdo->prepare($sql);$q->execute($p);return $q->fetchAll(PDO::FETCH_ASSOC);}
 private function one(string $sql,array $p=[]):array|false{$q=$this->pdo->prepare($sql);$q->execute($p);return $q->fetch(PDO::FETCH_ASSOC);}
 private function exec(string $sql,array $p=[]):void{$this->pdo->prepare($sql)->execute($p);}
 private function tx(callable $fn):mixed{
  for($attempt=0;;$attempt++){
   $this->pdo->beginTransaction();
   try{$v=$fn();$this->pdo->commit();return $v;}
   catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();if($attempt>=2||!($e instanceof \PDOException)||!in_array((int)($e->errorInfo[1]??0),[1213,1205],true))throw $e;usleep(random_int(10000,50000));}
  }
 }
 private function authorize(int $actor,bool $admin,bool $lock=false):void{
  if($lock)$this->one('SELECT id FROM users WHERE id=:id FOR UPDATE',['id'=>$actor]);
  if(!(new PermissionService($this->pdo))->allows($actor,$admin?'admin.manage':'seller.manage'))throw new \DomainException('Forbidden.');
 }
 private function audit(int $actor,string $action,string $type,int|string $id):void{
  $this->exec('INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(:actor,:action,:type,:id)',['actor'=>$actor,'action'=>$action,'type'=>$type,'id'=>(string)$id]);
 }
 private static function field(array $d,string $k,int $max,bool $required=true):string{
  $v=$d[$k]??'';if(!is_string($v)||strlen($v)>$max||preg_match('/[\x00-\x1f\x7f]/',$v)||($required&&trim($v)===''))throw new \InvalidArgumentException('Invalid '.$k.'.');return trim($v);
 }
 public function store(int $actor):?array{
  $this->authorize($actor,false);return $this->one('SELECT st.name,st.slug,st.description FROM seller_stores st JOIN sellers s ON s.id=st.seller_id WHERE s.user_id=:actor',['actor'=>$actor])?:null;
 }
 public function saveStore(int $actor,array $d):array{
  $name=self::field($d,'name',120);$slug=self::field($d,'slug',120);$description=self::field($d,'description',1000,false);
  if(!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$slug))throw new \InvalidArgumentException('Invalid slug.');
  return $this->tx(function()use($actor,$name,$slug,$description){
   $this->authorize($actor,false,true);
   $this->exec('INSERT INTO sellers(user_id) VALUES(:actor) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)',['actor'=>$actor]);
   $s=$this->one('SELECT id FROM sellers WHERE user_id=:actor',['actor'=>$actor]);
   $v=['id'=>$s['id'],'name'=>$name,'slug'=>$slug,'description'=>$description];
   if($this->one('SELECT seller_id FROM seller_stores WHERE seller_id=:id FOR UPDATE',['id'=>$s['id']]))$this->exec('UPDATE seller_stores SET name=:name,slug=:slug,description=:description WHERE seller_id=:id',$v);
   else $this->exec('INSERT INTO seller_stores(seller_id,name,slug,description) VALUES(:id,:name,:slug,:description)',$v);
   $this->audit($actor,'seller.store_saved','seller',(int)$s['id']);return $this->store($actor);
  });
 }
 public function dashboard(int $actor,bool $admin):array{
  $this->authorize($actor,$admin);
  if($admin){
   $counts=$this->one("SELECT (SELECT COUNT(*) FROM users) AS users,(SELECT COUNT(*) FROM sellers) AS sellers,(SELECT COUNT(*) FROM seller_stores) AS stores,(SELECT COUNT(*) FROM products) AS products,(SELECT COUNT(*) FROM inventory WHERE quantity-reserved_quantity<=5) AS low_stock");
   $sales=$this->one("SELECT COUNT(*) AS paid_orders,COALESCE(SUM(total_minor),0) AS paid_total_minor FROM orders WHERE status='paid'");$sales['paid_total_minor']=(string)$sales['paid_total_minor'];return $counts+$sales+['currency'=>'BDT'];
  }
  $p=['actor'=>$actor];$counts=$this->one("SELECT COUNT(*) AS products,COALESCE(SUM(p.status='active'),0) AS active_products FROM products p JOIN sellers s ON s.id=p.seller_id WHERE s.user_id=:actor",$p);
  $stock=$this->one("SELECT COUNT(*) AS variants,COALESCE(SUM(i.quantity-i.reserved_quantity<=5),0) AS low_stock FROM inventory i JOIN products p ON p.id=i.product_id JOIN sellers s ON s.id=p.seller_id WHERE s.user_id=:actor",$p);
  $sales=$this->one("SELECT COUNT(DISTINCT o.id) AS paid_orders,COALESCE(SUM(oi.quantity),0) AS units_sold,COALESCE(SUM(oi.unit_minor*oi.quantity),0) AS gross_minor,COALESCE(SUM(f.status IS NULL OR f.status<>'delivered'),0) AS open_lines FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN product_variants v ON v.id=oi.variant_id JOIN products p ON p.id=v.product_id JOIN sellers s ON s.id=p.seller_id LEFT JOIN order_item_fulfilment f ON f.order_item_id=oi.id WHERE o.status='paid' AND s.user_id=:actor",$p);
  $sales['gross_minor']=(string)$sales['gross_minor'];return $counts+$stock+$sales+['currency'=>'BDT'];
 }
 public function listing(int $actor,bool $admin,string $type,int $page):array{
  $this->authorize($actor,$admin);$offset=($page-1)*50;$scope=$admin?'':' AND s.user_id=:actor';$p=$admin?[]:['actor'=>$actor];
  $sql=match($type){
   'inventory'=>"SELECT i.variant_id,p.id AS product_id,p.title,v.label,v.sku,i.quantity,i.reserved_quantity,i.quantity-i.reserved_quantity AS available,s.id AS seller_id FROM inventory i JOIN product_variants v ON v.id=i.variant_id JOIN products p ON p.id=v.product_id JOIN sellers s ON s.id=p.seller_id WHERE 1=1".$scope." ORDER BY i.id DESC",
   'order-lines'=>"SELECT oi.id AS line_id,o.public_id,oi.title,oi.variant_label,oi.quantity,oi.unit_minor,o.paid_at,s.id AS seller_id,COALESCE(f.status,'unfulfilled') AS fulfilment_status FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN product_variants v ON v.id=oi.variant_id JOIN products p ON p.id=v.product_id JOIN sellers s ON s.id=p.seller_id LEFT JOIN order_item_fulfilment f ON f.order_item_id=oi.id WHERE o.status='paid'".$scope." ORDER BY oi.id DESC",
   'users'=>$admin?"SELECT u.id,u.email,u.status,(u.email_verified_at IS NOT NULL) AS verified,EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND r.name='seller') AS seller,EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND r.name='administrator') AS administrator FROM users u ORDER BY u.id DESC":null,
   'stores'=>$admin?"SELECT s.id,s.user_id,st.name,st.slug,st.description FROM sellers s LEFT JOIN seller_stores st ON st.seller_id=s.id ORDER BY s.id DESC":null,
   'orders'=>$admin?"SELECT public_id,status,currency,total_minor,created_at,paid_at FROM orders ORDER BY id DESC":null,
   'audit'=>$admin?"SELECT actor_user_id,action,object_type,object_id,created_at FROM audit_logs ORDER BY id DESC":null,
   default=>null
  };
  if($sql===null)throw new \DomainException('Forbidden.');
  $items=$this->all($sql." LIMIT 50 OFFSET $offset",$p);foreach($items as &$item)foreach(['unit_minor','total_minor'] as $key)if(isset($item[$key]))$item[$key]=(string)$item[$key];unset($item);
  return ['items'=>$items,'page'=>$page];
 }
 private function ownedLine(int $actor,bool $admin,int $line,bool $lock):array|false{
  $scope=$admin?'':' AND s.user_id=:actor';$p=['line'=>$line]+($admin?[]:['actor'=>$actor]);
  return $this->one("SELECT oi.id,o.shipping_address FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN product_variants v ON v.id=oi.variant_id JOIN products p ON p.id=v.product_id JOIN sellers s ON s.id=p.seller_id WHERE oi.id=:line AND o.status='paid'".$scope.($lock?' FOR UPDATE':''),$p);
 }
 public function shipping(int $actor,bool $admin,int $line):?array{
  $this->authorize($actor,$admin);$r=$this->ownedLine($actor,$admin,$line,false);if(!$r)return null;
  $this->audit($actor,'order.shipping_viewed','order_item',$line);return ['shipping_address'=>json_decode($r['shipping_address'],true,8,JSON_THROW_ON_ERROR)];
 }
 public function fulfil(int $actor,bool $admin,int $line,string $next):?array{
  if(!in_array($next,['processing','shipped','delivered'],true))throw new \InvalidArgumentException('Invalid fulfilment status.');
  return $this->tx(function()use($actor,$admin,$line,$next){
   $this->authorize($actor,$admin,true);if(!$this->ownedLine($actor,$admin,$line,true))return null;
   $f=$this->one('SELECT status FROM order_item_fulfilment WHERE order_item_id=:line FOR UPDATE',['line'=>$line]);$prev=$f?$f['status']:'unfulfilled';
   if($prev!==$next){
    if((['unfulfilled'=>'processing','processing'=>'shipped','shipped'=>'delivered'][$prev]??null)!==$next)throw new \InvalidArgumentException('Invalid fulfilment transition.');
    $this->exec('INSERT INTO order_item_fulfilment(order_item_id,status,updated_by) VALUES(:line,:status,:actor) ON DUPLICATE KEY UPDATE status=VALUES(status),updated_by=VALUES(updated_by)',['line'=>$line,'status'=>$next,'actor'=>$actor]);$this->audit($actor,'order.fulfilment_'.$next,'order_item',$line);
   }
   return ['line_id'=>$line,'fulfilment_status'=>$next];
  });
 }
 public function manageUser(int $actor,int $target,string $action):bool{
  if(!in_array($action,['approve_seller','revoke_seller','revoke_sessions'],true))throw new \InvalidArgumentException('Invalid account action.');
  if($actor===$target)throw new \DomainException('Cannot manage this account.');
  return $this->tx(function()use($actor,$target,$action){
   foreach([min($actor,$target),max($actor,$target)] as $id)$this->one('SELECT id FROM users WHERE id=:id FOR UPDATE',['id'=>$id]);
   $this->authorize($actor,true);$u=$this->one('SELECT status,email_verified_at FROM users WHERE id=:id',['id'=>$target]);if(!$u)return false;
   if($this->one("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:id AND r.name='administrator'",['id'=>$target]))throw new \DomainException('Administrator accounts require the local operator.');
   if($action==='approve_seller'){
    if($u['status']!=='active'||$u['email_verified_at']===null)throw new \InvalidArgumentException('Verified active account required.');
    $this->exec("INSERT INTO user_roles(user_id,role_id) SELECT :id,id FROM roles WHERE name='seller' ON DUPLICATE KEY UPDATE role_id=VALUES(role_id)",['id'=>$target]);
   }elseif($action==='revoke_seller'){
    $this->exec("DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:id AND r.name='seller'",['id'=>$target]);
    $this->exec("UPDATE products p JOIN sellers s ON s.id=p.seller_id SET p.status='archived' WHERE s.user_id=:id AND p.status='active'",['id'=>$target]);
   }
   $this->exec('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=:id AND revoked_at IS NULL',['id'=>$target]);$this->audit($actor,'admin.'.$action,'user',$target);return true;
  });
 }
 public function adminStock(int $actor,int $variant,int $qty):bool{
  if($qty<0||$qty>1000000)throw new \InvalidArgumentException('Invalid quantity.');
  return $this->tx(function()use($actor,$variant,$qty){
   $this->authorize($actor,true,true);$stock=$this->one('SELECT id,quantity,reserved_quantity FROM inventory WHERE variant_id=:id FOR UPDATE',['id'=>$variant]);if(!$stock)return false;
   if($qty<(int)$stock['reserved_quantity'])throw new \InvalidArgumentException('Quantity below reservation.');
   $this->exec('UPDATE inventory SET quantity=:qty WHERE id=:id',['qty'=>$qty,'id'=>$stock['id']]);
   $this->exec("INSERT INTO inventory_movements(inventory_id,actor_user_id,quantity_before,quantity_after,reason) VALUES(:id,:actor,:before,:after,'admin_adjustment')",['id'=>$stock['id'],'actor'=>$actor,'before'=>$stock['quantity'],'after'=>$qty]);$this->audit($actor,'admin.stock_adjusted','variant',$variant);return true;
  });
 }
 public function archive(int $actor,int $product):bool{
  return $this->tx(function()use($actor,$product){
   $this->authorize($actor,true,true);if(!$this->one('SELECT id FROM products WHERE id=:id FOR UPDATE',['id'=>$product]))return false;
   $this->exec("UPDATE products SET status='archived' WHERE id=:id",['id'=>$product]);$this->audit($actor,'admin.product_archived','product',$product);return true;
  });
 }
}
