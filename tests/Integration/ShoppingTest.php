<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\{RegistrationService,SessionService,PermissionService};
use MaloyVCommerce\Services\Catalogue\CatalogueService;
use MaloyVCommerce\Services\Shopping\ShoppingService;
use MaloyVCommerce\Controllers\ShoppingController;
use MaloyVCommerce\Core\Http\{PermissionMiddleware,Request,Response};
use PHPUnit\Framework\TestCase;

final class ShoppingTest extends TestCase
{
    private \PDO $pdo;
    private ShoppingService $shop;
    private CatalogueService $catalogue;
    private array $users=[];
    private string $suffix;
    private int $category;
    private int $seller;
    private int $product;
    private int $variant;
    private const PASSWORD='shopping-fixture-password';

    protected function setUp():void
    {
        if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
        $this->pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
        (new MigrationRunner($this->pdo,BASE_PATH.'/database/migrations'))->migrate();(new RoleSeeder())->run($this->pdo);
        $this->suffix=bin2hex(random_bytes(5));$this->shop=new ShoppingService($this->pdo);$this->catalogue=new CatalogueService($this->pdo);
        $this->category=$this->catalogue->saveTaxonomy('category',['name'=>'Shopping fixture','slug'=>'shopping-'.$this->suffix]);
        [$this->seller]=$this->account('seller');[$this->product,$this->variant]=$this->product('one');
    }
    protected function tearDown():void
    {
        if(!isset($this->pdo))return;
        foreach($this->users as $id){
            $this->pdo->prepare('DELETE FROM carts WHERE user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare('DELETE FROM wishlists WHERE user_id=:id')->execute(['id'=>$id]);
        }
        foreach($this->users as $id){
            $this->pdo->prepare('DELETE p FROM products p JOIN sellers s ON s.id=p.seller_id WHERE s.user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare('DELETE FROM sellers WHERE user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare("DELETE FROM audit_logs WHERE action='user.registered' AND object_id=:id")->execute(['id'=>(string)$id]);
            $this->pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$id]);
        }
        if(isset($this->category))$this->pdo->prepare('DELETE FROM categories WHERE id=:id')->execute(['id'=>$this->category]);
        if(isset($this->suffix))$this->pdo->prepare('DELETE FROM coupons WHERE code LIKE :code')->execute(['code'=>'T-'.strtoupper($this->suffix).'%']);
    }
    private function account(string $role='customer'):array
    {
        $email='shopping-'.bin2hex(random_bytes(8)).'@example.test';(new RegistrationService($this->pdo))->register($email,self::PASSWORD);
        $q=$this->pdo->prepare('SELECT id FROM users WHERE email=:email');$q->execute(['email'=>$email]);$id=(int)$q->fetchColumn();$this->users[]=$id;
        $this->pdo->prepare("UPDATE users SET status='active',email_verified_at=CURRENT_TIMESTAMP WHERE id=:id")->execute(['id'=>$id]);
        if($role!=='customer')$this->pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT :id,id FROM roles WHERE name=:role')->execute(['id'=>$id,'role'=>$role]);
        return [$id,$email];
    }
    private function product(string $key):array
    {
        $id=$this->catalogue->saveProduct($this->seller,['category_id'=>$this->category,'sku'=>strtoupper('SHOP-'.$key.'-'.$this->suffix),'slug'=>'shop-'.$key.'-'.$this->suffix,'title'=>'Shopping fixture '.$key,'description'=>'Fixture','price'=>'10.10','status'=>'active']);
        $variant=$this->catalogue->saveVariant($this->seller,['product_id'=>$id,'sku'=>strtoupper('SHOP-V-'.$key.'-'.$this->suffix),'label'=>'Default','price_delta'=>'0.05']);
        $this->catalogue->setStock($this->seller,$id,$variant,10);
        return [$id,$variant];
    }
    public function testPersistentCartQuantityTotalsAndIsolation():void
    {
        [$a]=$this->account();[$b]=$this->account();
        self::assertSame('0.00',$this->shop->cart($a)['total']);
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,2,true));
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,3,true));
        $cart=(new ShoppingService($this->pdo))->cart($a);
        self::assertCount(1,$cart['items']);self::assertSame(5,(int)$cart['items'][0]['quantity']);self::assertSame('50.75',$cart['total']);
        self::assertSame([],$this->shop->cart($b)['items']);
        self::assertFalse($this->shop->changeQuantity($b,$this->variant,1));self::assertFalse($this->shop->removeCart($b,$this->variant));
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,4));self::assertSame('40.60',$this->shop->cart($a)['total']);
        try{$this->shop->changeQuantity($a,$this->variant,7,true);self::fail('Stock check missing');}catch(\InvalidArgumentException){self::assertSame('40.60',$this->shop->cart($a)['total']);}
        $this->pdo->prepare('UPDATE products SET price=12.00 WHERE id=:id')->execute(['id'=>$this->product]);
        $cart=$this->shop->cart($a);self::assertTrue($cart['items'][0]['price_changed']);self::assertSame('48.20',$cart['total']);
        $this->catalogue->setStock($this->seller,$this->product,$this->variant,3);
        $cart=$this->shop->cart($a);self::assertFalse($cart['valid']);self::assertSame('0.00',$cart['total']);self::assertCount(1,$cart['items']);
        self::assertTrue($this->shop->removeCart($a,$this->variant));self::assertSame([],$this->shop->cart($a)['items']);
    }
    public function testWishlistMoveAndRollback():void
    {
        [$a]=$this->account();[$b]=$this->account();[$p2,$v2]=$this->product('two');
        self::assertTrue($this->shop->addWish($a,$this->product));self::assertTrue($this->shop->addWish($a,$this->product));
        self::assertCount(1,$this->shop->wishlist($a)['items']);self::assertSame([],$this->shop->wishlist($b)['items']);
        self::assertFalse($this->shop->removeWish($b,$this->product));self::assertFalse($this->shop->moveWish($a,$this->product,$v2,1));
        try{$this->shop->moveWish($a,$this->product,$this->variant,11);self::fail('Expected stock error');}catch(\InvalidArgumentException){self::assertCount(1,$this->shop->wishlist($a)['items']);self::assertSame([],$this->shop->cart($a)['items']);}
        self::assertTrue($this->shop->moveWish($a,$this->product,$this->variant,2));self::assertCount(0,$this->shop->wishlist($a)['items']);self::assertSame('20.30',$this->shop->cart($a)['total']);
        self::assertTrue($this->shop->addWish($a,$p2));self::assertTrue($this->shop->removeWish($a,$p2));self::assertSame([],$this->shop->wishlist($a)['items']);
    }
    public function testCouponEligibilityServerTotalsAndCaps():void
    {
        [$a]=$this->account();$prefix='T-'.strtoupper($this->suffix);$code=$prefix.'-PCT';
        $this->shop->saveCoupon(['code'=>$code,'kind'=>'percent','amount_minor'=>1250,'minimum_minor'=>2000,'maximum_discount_minor'=>200]);
        self::assertFalse($this->shop->applyCoupon($a,$code));self::assertTrue($this->shop->changeQuantity($a,$this->variant,2,true));
        self::assertTrue($this->shop->applyCoupon($a,$code));$cart=$this->shop->cart($a);self::assertSame('20.30',$cart['subtotal']);self::assertSame('2.00',$cart['discount']);self::assertSame('18.30',$cart['total']);
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,1));self::assertFalse($this->shop->cart($a)['coupon']['eligible']);self::assertSame('0.00',$this->shop->cart($a)['discount']);
        $fixed=$prefix.'-FIX';$this->shop->saveCoupon(['code'=>$fixed,'kind'=>'fixed','amount_minor'=>100000]);self::assertTrue($this->shop->applyCoupon($a,$fixed));self::assertSame('0.00',$this->shop->cart($a)['total']);
        $this->shop->clearCoupon($a);self::assertNull($this->shop->cart($a)['coupon']);self::assertSame('10.15',$this->shop->cart($a)['total']);
        $expired=$prefix.'-OLD';$this->shop->saveCoupon(['code'=>$expired,'kind'=>'fixed','amount_minor'=>100,'ends_at'=>'2020-01-01 00:00:00']);self::assertFalse($this->shop->applyCoupon($a,$expired));
        $future=$prefix.'-NEW';$this->shop->saveCoupon(['code'=>$future,'kind'=>'fixed','amount_minor'=>100,'starts_at'=>'2037-01-01 00:00:00']);self::assertFalse($this->shop->applyCoupon($a,$future));
    }
    public function testControllerPermissionsAndRejectsExtraProperties():void
    {
        [$a,$aEmail]=$this->account();[$admin,$adminEmail]=$this->account('administrator');
        $s=new SessionService($this->pdo);$mw=new PermissionMiddleware($s,new PermissionService($this->pdo));$ctl=new ShoppingController($this->shop);
        $at=$s->login($aEmail,self::PASSWORD);$bt=$s->login($adminEmail,self::PASSWORD);
        $r=static fn($token,$data)=>new Request('POST','/',[],['Authorization'=>'Bearer '.$token,'Content-Type'=>'application/json'],json_encode($data));
        $next=fn(Request $r,int $id):Response=>$ctl->handle($r,$id,'cart.add');
        self::assertSame(401,$mw->handle(new Request('POST','/'),'shopping.own',$next)->status);
        $result=$mw->handle($r($at,['variant_id'=>$this->variant,'quantity'=>2,'user_id'=>$admin,'price'=>'0.01']),'shopping.own',$next);
        self::assertSame(422,$result->status);self::assertSame([],$this->shop->cart($a)['items']);
        $result=$mw->handle($r($at,['variant_id'=>$this->variant,'quantity'=>2]),'shopping.own',$next);
        self::assertSame(200,$result->status);self::assertSame('20.30',json_decode($result->body,true)['total']);self::assertSame([],$this->shop->cart($admin)['items']);
        self::assertSame(422,$mw->handle($r($at,['variant_id'=>$this->variant,'quantity'=>-1]),'shopping.own',$next)->status);
        $coupon=fn(Request $r,int $id):Response=>$ctl->handle($r,$id,'coupons.save');
        $data=['code'=>'T-'.strtoupper($this->suffix).'-ADMIN','kind'=>'fixed','amount_minor'=>100];
        self::assertSame(403,$mw->handle($r($at,$data),'shopping.coupons.manage',$coupon)->status);
        self::assertSame(204,$mw->handle($r($bt,$data),'shopping.coupons.manage',$coupon)->status);
    }
    public function testConcurrentSameCartAddSerializes():void
    {
        [$a]=$this->account();$this->catalogue->setStock($this->seller,$this->product,$this->variant,3);
        $workers=[];
        try{
            for($i=0;$i<2;$i++){
                $proc=proc_open([PHP_BINARY,BASE_PATH.'/tests/fixtures/cart-worker.php',(string)$a,(string)$this->variant],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,BASE_PATH);
                self::assertIsResource($proc);fclose($pipes[0]);$workers[]=[$proc,$pipes];
            }
            $results=[];
            while($workers){[$proc,$pipes]=array_shift($workers);$out=trim(stream_get_contents($pipes[1]));$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($proc),$err);$results[]=$out;}
            sort($results);self::assertSame(['accepted','stock-limit'],$results);self::assertSame(2,(int)$this->shop->cart($a)['items'][0]['quantity']);
            // Cart does not reserve or decrement stock.
            self::assertSame(3,(int)$this->catalogue->detail($this->product)['available']);
        }finally{foreach($workers as [$proc,$pipes]){proc_terminate($proc);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);}}
    }
}
