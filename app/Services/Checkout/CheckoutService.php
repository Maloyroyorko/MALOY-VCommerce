<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Checkout;

use PDO;
use MaloyVCommerce\Services\Shopping\Money;

final class CheckoutService
{
    public function __construct(private readonly PDO $pdo) {}

    private function one(string $sql,array $args):array|false {
        $q=$this->pdo->prepare($sql);$q->execute($args);return $q->fetch(PDO::FETCH_ASSOC);
    }
    private function all(string $sql,array $args):array {
        $q=$this->pdo->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    private function exec(string $sql,array $args):void {
        $this->pdo->prepare($sql)->execute($args);
    }
    private function transaction(callable $fn):mixed {
        for($attempt=0;;$attempt++){
            $this->pdo->beginTransaction();
            try{$value=$fn();$this->pdo->commit();return $value;}
            catch(\Throwable $e){
                if($this->pdo->inTransaction())$this->pdo->rollBack();
                // All effects are database-local and rolled back before a bounded retry.
                if($attempt>=2||!($e instanceof \PDOException)||!in_array((int)($e->errorInfo[1]??0),[1213,1205],true))throw $e;
                usleep(random_int(10000,50000)*($attempt+1));
            }
        }
    }
    private function lockUser(int $user,bool $active=true):void {
        $row=$this->one('SELECT id,status,email_verified_at FROM users WHERE id=:id FOR UPDATE',['id'=>$user]);
        if(!$row||($active&&($row['status']!=='active'||$row['email_verified_at']===null)))throw new \InvalidArgumentException('Account unavailable.');
    }
    private static function key(string $key):void {
        if(!preg_match('/\A[0-9a-f]{32}\z/',$key))throw new \InvalidArgumentException('Invalid reference.');
    }
    private function audit(int $user,string $action,string $reference):void {
        $this->exec("INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(:user,:action,'order',:ref)",['user'=>$user,'action'=>$action,'ref'=>$reference]);
    }

    public function place(int $user,int $address,string $key):array {
        self::key($key);
        return $this->transaction(function()use($user,$address,$key){
            $this->lockUser($user);
            $repeat=$this->one('SELECT public_id FROM orders WHERE user_id=:user AND request_key=:key',['user'=>$user,'key'=>$key]);
            if($repeat)return $this->detail($user,$repeat['public_id']);
            if($this->one("SELECT id FROM orders WHERE user_id=:user AND status='pending' LIMIT 1",['user'=>$user]))
                throw new \InvalidArgumentException('Resolve the existing pending order first.');
            $shipping=$this->one('SELECT recipient_name,phone,address_line_1,address_line_2,city,region,postal_code,country_code FROM user_addresses WHERE id=:id AND user_id=:user FOR UPDATE',['id'=>$address,'user'=>$user]);
            if(!$shipping)throw new \InvalidArgumentException('Shipping address unavailable.');
            $cart=$this->one('SELECT id,coupon_id FROM carts WHERE user_id=:user FOR UPDATE',['user'=>$user]);
            if(!$cart)throw new \InvalidArgumentException('Cart is empty.');
            $lines=$this->all('SELECT variant_id,quantity,unit_price_snapshot FROM cart_items WHERE cart_id=:cart ORDER BY variant_id FOR UPDATE',['cart'=>$cart['id']]);
            if(!$lines||count($lines)>100)throw new \InvalidArgumentException('Cart is empty or invalid.');
            $subtotal=0;$snapshots=[];
            foreach($lines as $line){
                $stock=$this->one("SELECT i.id,i.quantity,i.reserved_quantity,p.title,v.label,p.price+v.price_delta AS price
                    FROM product_variants v JOIN products p ON p.id=v.product_id JOIN inventory i ON i.variant_id=v.id
                    JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id
                    WHERE v.id=:variant AND p.status='active' AND p.currency='BDT' AND c.active=1 AND (b.id IS NULL OR b.active=1) AND v.active=1 FOR UPDATE",['variant'=>$line['variant_id']]);
                $qty=(int)$line['quantity'];
                if(!$stock||$qty<1||$qty>99||$qty>(int)$stock['quantity']-(int)$stock['reserved_quantity'])throw new \InvalidArgumentException('Cart stock changed; update your cart.');
                $price=Money::minor((string)$stock['price']);
                if($price!==Money::minor((string)$line['unit_price_snapshot']))throw new \InvalidArgumentException('Price changed; update the cart item to confirm its new price.');
                $subtotal+=$price*$qty;
                $snapshots[]=['variant'=>$line['variant_id'],'title'=>$stock['title'],'label'=>$stock['label'],'quantity'=>$qty,'unit'=>$price];
                $this->exec('UPDATE inventory SET reserved_quantity=reserved_quantity+:qty WHERE id=:id',['qty'=>$qty,'id'=>$stock['id']]);
            }
            $discount=0;$code=null;
            if($cart['coupon_id']!==null){
                $coupon=$this->one('SELECT code,kind,amount_minor,minimum_minor,maximum_discount_minor,(active=1 AND (starts_at IS NULL OR starts_at<=CURRENT_TIMESTAMP) AND (ends_at IS NULL OR ends_at>CURRENT_TIMESTAMP)) AS usable FROM coupons WHERE id=:id FOR UPDATE',['id'=>$cart['coupon_id']]);
                if(!$coupon||!$coupon['usable']||$subtotal<=0||$subtotal<(int)$coupon['minimum_minor'])throw new \InvalidArgumentException('Coupon no longer eligible; update the cart.');
                $code=$coupon['code'];
                $discount=$coupon['kind']==='fixed'?(int)$coupon['amount_minor']:Money::percent($subtotal,(int)$coupon['amount_minor']);
                if($coupon['maximum_discount_minor']!==null)$discount=min($discount,(int)$coupon['maximum_discount_minor']);
                $discount=min($subtotal,$discount);
            }
            $reference=bin2hex(random_bytes(16));
            $this->exec('INSERT INTO orders(user_id,public_id,request_key,subtotal_minor,discount_minor,total_minor,shipping_address,coupon_code,expires_at)
                VALUES(:user,:ref,:key,:subtotal,:discount,:total,:shipping,:coupon,CURRENT_TIMESTAMP+INTERVAL 15 MINUTE)',
                ['user'=>$user,'ref'=>$reference,'key'=>$key,'subtotal'=>$subtotal,'discount'=>$discount,'total'=>$subtotal-$discount,'shipping'=>json_encode($shipping,JSON_THROW_ON_ERROR),'coupon'=>$code]);
            $id=(int)$this->pdo->lastInsertId();
            foreach($snapshots as $line)$this->exec('INSERT INTO order_items(order_id,variant_id,title,variant_label,quantity,unit_minor) VALUES(:order,:variant,:title,:label,:quantity,:unit)',['order'=>$id]+$line);
            $this->exec('DELETE FROM cart_items WHERE cart_id=:id',['id'=>$cart['id']]);
            $this->exec('UPDATE carts SET coupon_id=NULL WHERE id=:id',['id'=>$cart['id']]);
            $this->audit($user,'order.placed',$reference);
            return $this->detail($user,$reference);
        });
    }

    public function settle(int $user,string $reference,string $action):?array {
        self::key($reference);
        if(!in_array($action,['pay','cancel','expire'],true))throw new \InvalidArgumentException('Invalid order action.');
        return $this->transaction(function()use($user,$reference,$action){
            $this->lockUser($user,$action!=='expire');
            $order=$this->one('SELECT *,expires_at<=CURRENT_TIMESTAMP AS expired FROM orders WHERE public_id=:ref AND user_id=:user FOR UPDATE',['ref'=>$reference,'user'=>$user]);
            if(!$order)return null;
            if($order['status']!=='pending')return $this->detail($user,$reference);
            if($action==='expire'&&!$order['expired'])return $this->detail($user,$reference);
            $new=$order['expired']?'expired':($action==='pay'?'paid':'cancelled');
            $lines=$this->all('SELECT variant_id,quantity FROM order_items WHERE order_id=:id ORDER BY variant_id',['id'=>$order['id']]);
            foreach($lines as $line){
                $stock=$this->one('SELECT id,quantity,reserved_quantity FROM inventory WHERE variant_id=:variant FOR UPDATE',['variant'=>$line['variant_id']]);
                $qty=(int)$line['quantity'];
                if(!$stock||(int)$stock['reserved_quantity']<$qty||(int)$stock['quantity']<$qty)throw new \RuntimeException('Inventory reservation inconsistent.');
                $after=(int)$stock['quantity']-($new==='paid'?$qty:0);
                $this->exec('UPDATE inventory SET reserved_quantity=reserved_quantity-:qty,quantity=:after WHERE id=:id',['qty'=>$qty,'after'=>$after,'id'=>$stock['id']]);
                if($new==='paid')$this->exec("INSERT INTO inventory_movements(inventory_id,actor_user_id,quantity_before,quantity_after,reason) VALUES(:id,:actor,:before,:after,'order_paid')",['id'=>$stock['id'],'actor'=>$user,'before'=>$stock['quantity'],'after'=>$after]);
            }
            if($new==='paid'){
                $this->exec("INSERT INTO order_payments(order_id,reference,provider,amount_minor,currency) VALUES(:id,:ref,'local_test',:amount,:currency)",['id'=>$order['id'],'ref'=>bin2hex(random_bytes(16)),'amount'=>$order['total_minor'],'currency'=>$order['currency']]);
                if($order['coupon_code']!==null)$this->exec('INSERT INTO coupon_redemptions(order_id,coupon_code,discount_minor) VALUES(:id,:code,:discount)',['id'=>$order['id'],'code'=>$order['coupon_code'],'discount'=>$order['discount_minor']]);
                $this->exec("UPDATE orders SET status='paid',paid_at=CURRENT_TIMESTAMP WHERE id=:id",['id'=>$order['id']]);
            }else $this->exec('UPDATE orders SET status=:status WHERE id=:id',['status'=>$new,'id'=>$order['id']]);
            $this->audit($user,'order.'.$new,$reference);
            return $this->detail($user,$reference);
        });
    }

    public function expireDue():int {
        $rows=$this->all("SELECT user_id,public_id FROM orders WHERE status='pending' AND expires_at<=CURRENT_TIMESTAMP ORDER BY expires_at,id LIMIT 100",[]);
        $count=0;
        foreach($rows as $row){
            $result=$this->settle((int)$row['user_id'],$row['public_id'],'expire');
            if($result&&$result['status']==='expired')$count++;
        }
        return $count;
    }

    public function history(int $user):array {
        $items=$this->all('SELECT public_id,status,currency,total_minor,created_at,expires_at,paid_at FROM orders WHERE user_id=:user ORDER BY id DESC LIMIT 100',['user'=>$user]);
        foreach($items as &$item)$item['total_minor']=(string)$item['total_minor'];unset($item);
        return ['items'=>$items];
    }
    public function detail(int $user,string $reference):?array {
        self::key($reference);
        if(!$this->pdo->inTransaction())return $this->transaction(fn()=>$this->detail($user,$reference));
        $row=$this->one('SELECT id,public_id,status,currency,subtotal_minor,discount_minor,total_minor,shipping_address,coupon_code,created_at,expires_at,paid_at FROM orders WHERE public_id=:ref AND user_id=:user',['ref'=>$reference,'user'=>$user]);
        if(!$row)return null;
        $items=$this->all('SELECT oi.variant_id,oi.title,oi.variant_label,oi.quantity,oi.unit_minor,COALESCE(f.status,\'unfulfilled\') AS fulfilment_status FROM order_items oi LEFT JOIN order_item_fulfilment f ON f.order_item_id=oi.id WHERE oi.order_id=:id ORDER BY oi.id',['id'=>$row['id']]);
        $payment=$this->one('SELECT reference,provider,amount_minor,currency,created_at FROM order_payments WHERE order_id=:id',['id'=>$row['id']]);
        unset($row['id']);$row['shipping_address']=json_decode($row['shipping_address'],true,8,JSON_THROW_ON_ERROR);
        foreach(['subtotal_minor','discount_minor','total_minor'] as $field)$row[$field]=(string)$row[$field];
        foreach($items as &$item)$item['unit_minor']=(string)$item['unit_minor'];unset($item);
        if($payment)$payment['amount_minor']=(string)$payment['amount_minor'];
        $row['items']=$items;$row['payment']=$payment?:null;
        $row['invoice_number']=$row['status']==='paid'?'TEST-'.$row['public_id']:null;
        return $row;
    }
}
