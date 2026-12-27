<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Shopping;

use PDO;

final class ShoppingService
{
    private const MAX_LINES=100;
    private const AVAILABLE="p.status='active' AND p.currency='BDT' AND c.active=1 AND (b.id IS NULL OR b.active=1) AND v.active=1";

    public function __construct(private readonly PDO $pdo) {}

    public function cart(int $user): array
    {
        if($this->pdo->inTransaction())return $this->readCart($user);
        $this->pdo->beginTransaction();
        try{$result=$this->readCart($user);$this->pdo->commit();return $result;}
        catch(\Throwable $e){$this->rollback();throw $e;}
    }

    private function readCart(int $user): array
    {
        $q=$this->pdo->prepare('SELECT id,coupon_id FROM carts WHERE user_id=:user');$q->execute(['user'=>$user]);$cart=$q->fetch(PDO::FETCH_ASSOC);
        if(!$cart)return ['items'=>[],'currency'=>'BDT','subtotal'=>'0.00','discount'=>'0.00','total'=>'0.00','coupon'=>null,'valid'=>true];
        $q=$this->pdo->prepare("SELECT ci.variant_id,ci.product_id,ci.quantity,ci.unit_price_snapshot,
            p.title,v.label,p.currency,p.price+v.price_delta AS unit_price,i.quantity-i.reserved_quantity AS available,
            (".self::AVAILABLE.") AS visible
            FROM cart_items ci JOIN products p ON p.id=ci.product_id JOIN product_variants v ON v.id=ci.variant_id
            JOIN inventory i ON i.variant_id=v.id JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id
            WHERE ci.cart_id=:id ORDER BY ci.id");
        $q->execute(['id'=>$cart['id']]);$items=$q->fetchAll(PDO::FETCH_ASSOC);
        $subtotal=0;$valid=true;
        foreach($items as &$line){
            $current=Money::minor((string)$line['unit_price']);$snapshot=Money::minor((string)$line['unit_price_snapshot']);
            $line['price_changed']=$current!==$snapshot;
            $line['available_for_cart']=(bool)$line['visible']&&(int)$line['quantity']<=(int)$line['available'];
            $line['line_total']=Money::decimal($current*(int)$line['quantity']);
            if($line['available_for_cart'])$subtotal+=$current*(int)$line['quantity'];else $valid=false;
            unset($line['visible']);
        }unset($line);
        $coupon=null;$discount=0;
        if($cart['coupon_id']!==null){
            $coupon=$this->couponById((int)$cart['coupon_id'],$subtotal);
            $discount=$coupon['eligible']?$coupon['discount_minor']:0;
            unset($coupon['discount_minor']);
        }
        return ['items'=>$items,'currency'=>'BDT','subtotal'=>Money::decimal($subtotal),'discount'=>Money::decimal($discount),'total'=>Money::decimal($subtotal-$discount),'coupon'=>$coupon,'valid'=>$valid];
    }

    public function changeQuantity(int $user,int $variant,int $quantity,bool $increment=false): bool
    {
        self::quantity($quantity);$this->pdo->beginTransaction();
        try{
            $cart=$this->lockContainer('carts',$user);
            $ok=$this->writeLine($cart,$variant,$quantity,$increment);
            if(!$ok){$this->pdo->rollBack();return false;}
            $this->pdo->commit();return true;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    private function writeLine(int $cart,int $variant,int $quantity,bool $increment): bool
    {
        $q=$this->pdo->prepare('SELECT quantity FROM cart_items WHERE cart_id=:cart AND variant_id=:variant FOR UPDATE');
        $q->execute(['cart'=>$cart,'variant'=>$variant]);$existing=$q->fetchColumn();
        if(!$increment&&$existing===false)return false;
        $desired=$increment?($existing===false?0:(int)$existing)+$quantity:$quantity;
        self::quantity($desired);
        if($existing===false){
            $q=$this->pdo->prepare('SELECT COUNT(*) FROM cart_items WHERE cart_id=:cart');$q->execute(['cart'=>$cart]);
            if((int)$q->fetchColumn()>=self::MAX_LINES)throw new \InvalidArgumentException('Cart item limit reached.');
        }
        $q=$this->pdo->prepare("SELECT p.id AS product_id,p.price+v.price_delta AS price,i.quantity-i.reserved_quantity AS available
            FROM product_variants v JOIN products p ON p.id=v.product_id JOIN inventory i ON i.variant_id=v.id
            JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id
            WHERE v.id=:variant AND ".self::AVAILABLE.' FOR UPDATE');
        $q->execute(['variant'=>$variant]);$item=$q->fetch(PDO::FETCH_ASSOC);
        if(!$item)return false;
        if($desired>(int)$item['available'])throw new \InvalidArgumentException('Requested quantity exceeds available stock.');
        $this->pdo->prepare('INSERT INTO cart_items(cart_id,product_id,variant_id,quantity,unit_price_snapshot)
            VALUES(:cart,:product,:variant,:quantity,:price)
            ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),unit_price_snapshot=VALUES(unit_price_snapshot)')
            ->execute(['cart'=>$cart,'product'=>$item['product_id'],'variant'=>$variant,'quantity'=>$desired,'price'=>$item['price']]);
        $this->pdo->prepare('UPDATE carts SET updated_at=CURRENT_TIMESTAMP WHERE id=:id')->execute(['id'=>$cart]);
        return true;
    }

    public function removeCart(int $user,int $variant): bool
    {
        $this->pdo->beginTransaction();
        try{
            $cart=$this->lockContainer('carts',$user);
            $q=$this->pdo->prepare('DELETE FROM cart_items WHERE cart_id=:cart AND variant_id=:variant');$q->execute(['cart'=>$cart,'variant'=>$variant]);
            $ok=$q->rowCount()===1;$this->pdo->commit();return $ok;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    public function wishlist(int $user): array
    {
        $q=$this->pdo->prepare("SELECT p.id AS product_id,p.title,p.price,p.currency,
            (p.status='active' AND c.active=1 AND (b.id IS NULL OR b.active=1) AND EXISTS(SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.active=1)) AS visible,
            (SELECT MIN(id) FROM product_images WHERE product_id=p.id) AS image_id
            FROM wishlist_items wi JOIN wishlists w ON w.id=wi.wishlist_id JOIN products p ON p.id=wi.product_id
            JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE w.user_id=:user ORDER BY wi.id DESC");
        $q->execute(['user'=>$user]);return ['items'=>$q->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function addWish(int $user,int $product): bool
    {
        $this->pdo->beginTransaction();
        try{
            $list=$this->lockContainer('wishlists',$user);
            $q=$this->pdo->prepare("SELECT p.id FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id
                WHERE p.id=:product AND p.status='active' AND c.active=1 AND (b.id IS NULL OR b.active=1)
                AND EXISTS(SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.active=1)");
            $q->execute(['product'=>$product]);if(!$q->fetchColumn()){$this->pdo->rollBack();return false;}
            $q=$this->pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE wishlist_id=:list AND product_id=:product');
            $q->execute(['list'=>$list,'product'=>$product]);if((int)$q->fetchColumn()>0){$this->pdo->commit();return true;}
            $q=$this->pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE wishlist_id=:list');$q->execute(['list'=>$list]);
            if((int)$q->fetchColumn()>=self::MAX_LINES)throw new \InvalidArgumentException('Wishlist limit reached.');
            $this->pdo->prepare('INSERT INTO wishlist_items(wishlist_id,product_id) VALUES(:list,:product)')->execute(['list'=>$list,'product'=>$product]);
            $this->pdo->commit();return true;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    public function removeWish(int $user,int $product): bool
    {
        $this->pdo->beginTransaction();
        try{
            $list=$this->lockContainer('wishlists',$user);
            $q=$this->pdo->prepare('DELETE FROM wishlist_items WHERE wishlist_id=:list AND product_id=:product');$q->execute(['list'=>$list,'product'=>$product]);
            $ok=$q->rowCount()===1;$this->pdo->commit();return $ok;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    public function moveWish(int $user,int $product,int $variant,int $quantity): bool
    {
        self::quantity($quantity);$this->pdo->beginTransaction();
        try{
            // Same lock order for all moves. Cart and wish mutations lock the owning account first.
            $cart=$this->lockContainer('carts',$user);$list=$this->lockContainer('wishlists',$user);
            $q=$this->pdo->prepare('SELECT wi.id FROM wishlist_items wi JOIN product_variants v ON v.product_id=wi.product_id
                WHERE wi.wishlist_id=:list AND wi.product_id=:product AND v.id=:variant');
            $q->execute(['list'=>$list,'product'=>$product,'variant'=>$variant]);
            if(!$q->fetchColumn()||!$this->writeLine($cart,$variant,$quantity,true)){$this->pdo->rollBack();return false;}
            $this->pdo->prepare('DELETE FROM wishlist_items WHERE wishlist_id=:list AND product_id=:product')->execute(['list'=>$list,'product'=>$product]);
            $this->pdo->commit();return true;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    public function applyCoupon(int $user,string $code): bool
    {
        $code=self::code($code);$this->pdo->beginTransaction();
        try{
            $cart=$this->lockContainer('carts',$user);
            $q=$this->pdo->prepare('SELECT id FROM coupons WHERE code=:code');$q->execute(['code'=>$code]);$id=$q->fetchColumn();
            $subtotal=Money::minor($this->cart($user)['subtotal']);
            if($id===false||!$this->couponById((int)$id,$subtotal)['eligible']){$this->pdo->rollBack();return false;}
            $this->pdo->prepare('UPDATE carts SET coupon_id=:coupon WHERE id=:id')->execute(['coupon'=>$id,'id'=>$cart]);
            $this->pdo->commit();return true;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    public function clearCoupon(int $user): void
    {
        $this->pdo->beginTransaction();
        try{$cart=$this->lockContainer('carts',$user);$this->pdo->prepare('UPDATE carts SET coupon_id=NULL WHERE id=:id')->execute(['id'=>$cart]);$this->pdo->commit();}
        catch(\Throwable $e){$this->rollback();throw $e;}
    }

    private function couponById(int $id,int $subtotal): array
    {
        $q=$this->pdo->prepare('SELECT code,kind,amount_minor,minimum_minor,maximum_discount_minor,
            (active=1 AND (starts_at IS NULL OR starts_at<=CURRENT_TIMESTAMP) AND (ends_at IS NULL OR ends_at>CURRENT_TIMESTAMP)) AS usable
            FROM coupons WHERE id=:id');$q->execute(['id'=>$id]);$c=$q->fetch(PDO::FETCH_ASSOC);
        if(!$c)return ['code'=>null,'eligible'=>false,'discount_minor'=>0];
        $eligible=(bool)$c['usable']&&$subtotal>0&&$subtotal>=(int)$c['minimum_minor'];
        $discount=0;
        if($eligible){
            $discount=$c['kind']==='fixed'?(int)$c['amount_minor']:Money::percent($subtotal,(int)$c['amount_minor']);
            if($c['maximum_discount_minor']!==null)$discount=min($discount,(int)$c['maximum_discount_minor']);
            $discount=min($subtotal,$discount);
        }
        return ['code'=>$c['code'],'eligible'=>$eligible,'discount_minor'=>$discount];
    }

    public function saveCoupon(array $data,?int $actor=null): void
    {
        if($actor!==null){
            $this->pdo->beginTransaction();
            try{
                $this->saveCoupon($data);
                $this->pdo->prepare("INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(:actor,'admin.coupon_saved','coupon',:code)")->execute(['actor'=>$actor,'code'=>self::code($data['code']??null)]);
                $this->pdo->commit();return;
            }catch(\Throwable $e){$this->rollback();throw $e;}
        }
        $code=self::code($data['code']??null);$kind=$data['kind']??null;
        $amount=$data['amount_minor']??null;$minimum=$data['minimum_minor']??0;$maximum=$data['maximum_discount_minor']??null;
        if(!in_array($kind,['fixed','percent'],true)||!is_int($amount)||$amount<1||$amount>($kind==='percent'?10000:1000000000000)
            ||!is_int($minimum)||$minimum<0||$minimum>1000000000000||($maximum!==null&&(!is_int($maximum)||$maximum<1||$maximum>1000000000000))
            ||!is_bool($data['active']??true))throw new \InvalidArgumentException('Invalid coupon.');
        $starts=self::date($data['starts_at']??null);$ends=self::date($data['ends_at']??null);
        if($starts!==null&&$ends!==null&&$ends<=$starts)throw new \InvalidArgumentException('Invalid coupon dates.');
        $this->pdo->prepare('INSERT INTO coupons(code,kind,amount_minor,minimum_minor,maximum_discount_minor,active,starts_at,ends_at)
            VALUES(:code,:kind,:amount,:minimum,:maximum,:active,:starts,:ends)
            ON DUPLICATE KEY UPDATE kind=VALUES(kind),amount_minor=VALUES(amount_minor),minimum_minor=VALUES(minimum_minor),
                maximum_discount_minor=VALUES(maximum_discount_minor),active=VALUES(active),starts_at=VALUES(starts_at),ends_at=VALUES(ends_at)')
            ->execute(['code'=>$code,'kind'=>$kind,'amount'=>$amount,'minimum'=>$minimum,'maximum'=>$maximum,'active'=>(int)($data['active']??true),'starts'=>$starts,'ends'=>$ends]);
    }

    public function coupons(): array
    {
        return ['items'=>$this->pdo->query('SELECT code,kind,amount_minor,minimum_minor,maximum_discount_minor,active,starts_at,ends_at FROM coupons ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC)];
    }

    private function lockContainer(string $table,int $user): int
    {
        if(!in_array($table,['carts','wishlists'],true))throw new \LogicException('Unknown container.');
        $q=$this->pdo->prepare("SELECT id FROM users WHERE id=:user AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
        $q->execute(['user'=>$user]);if(!$q->fetchColumn())throw new \InvalidArgumentException('Account not available.');
        $this->pdo->prepare("INSERT INTO $table(user_id) VALUES(:user) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)")->execute(['user'=>$user]);
        $q=$this->pdo->prepare("SELECT id FROM $table WHERE user_id=:user FOR UPDATE");$q->execute(['user'=>$user]);return (int)$q->fetchColumn();
    }
    private function rollback():void{if($this->pdo->inTransaction())$this->pdo->rollBack();}
    private static function quantity(int $quantity):void{if($quantity<1||$quantity>99)throw new \InvalidArgumentException('Quantity must be 1–99.');}
    private static function code(mixed $value):string{
        if(!is_string($value))throw new \InvalidArgumentException('Invalid coupon code.');
        $value=strtoupper(trim($value));if(!preg_match('/\A[A-Z0-9][A-Z0-9-]{2,31}\z/',$value))throw new \InvalidArgumentException('Invalid coupon code.');return $value;
    }
    private static function date(mixed $value):?string{
        if($value===null)return null;
        if(!is_string($value))throw new \InvalidArgumentException('Invalid coupon time.');
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$value,new \DateTimeZone('UTC'));
        if(!$date||$date->format('Y-m-d H:i:s')!==$value||$value<'1970-01-02 00:00:00'||$value>'2037-12-31 23:59:59')throw new \InvalidArgumentException('Invalid coupon time.');
        return $value;
    }
}
