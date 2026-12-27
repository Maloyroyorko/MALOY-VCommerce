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
use MaloyVCommerce\Services\Checkout\CheckoutService;
use MaloyVCommerce\Services\Auth\AccountService;
use MaloyVCommerce\Controllers\ManagementController;
use MaloyVCommerce\Services\Management\ManagementService;
use MaloyVCommerce\Core\Http\{PermissionMiddleware,Request,Response};
use PHPUnit\Framework\TestCase;

final class ManagementTest extends TestCase
{
    private \PDO $pdo;
    private ShoppingService $shop;
    private CheckoutService $checkout;
    private ManagementService $management;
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
        $this->suffix=bin2hex(random_bytes(5));$this->shop=new ShoppingService($this->pdo);$this->catalogue=new CatalogueService($this->pdo);$this->checkout=new CheckoutService($this->pdo);$this->management=new ManagementService($this->pdo);
        $this->category=$this->catalogue->saveTaxonomy('category',['name'=>'Shopping fixture','slug'=>'shopping-'.$this->suffix]);
        [$this->seller]=$this->account('seller');[$this->product,$this->variant]=$this->product('one');
    }
    protected function tearDown():void
    {
        if(!isset($this->pdo))return;
        foreach($this->users as $id){
            $this->pdo->prepare('DELETE FROM orders WHERE user_id=:id')->execute(['id'=>$id]);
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
    private function address(int $user):int {
        return (new AccountService($this->pdo))->saveAddress($user,null,['label'=>'Home','recipient_name'=>'Test Customer','phone'=>'0000000000','address_line_1'=>'Fixture street','city'=>'Dhaka','country_code'=>'BD']);
    }
    private function stock():array {
        $q=$this->pdo->prepare('SELECT quantity,reserved_quantity FROM inventory WHERE variant_id=:id');$q->execute(['id'=>$this->variant]);return $q->fetch();
    }
    private function create(int $user,int $qty=2):array {
        self::assertTrue($this->shop->changeQuantity($user,$this->variant,$qty,true));
        return $this->checkout->place($user,$this->address($user),bin2hex(random_bytes(16)));
    }
    public function testStorePersistenceAndScope():void{
        [$b]=$this->account('seller');[$customer]=$this->account();[$admin]=$this->account('administrator');
        $slug='store-'.$this->suffix;$d=['name'=>'Fixture store','slug'=>$slug,'description'=>'Description'];
        self::assertNull($this->management->store($this->seller));self::assertSame($d,$this->management->saveStore($this->seller,$d));
        self::assertSame($d,(new ManagementService($this->pdo))->store($this->seller));
        $d2=['name'=>'Other store','slug'=>$slug.'-b','description'=>'Other'];self::assertSame($d2,$this->management->saveStore($b,$d2));
        try{$this->management->saveStore($b,array_replace($d2,['slug'=>$slug]));self::fail('Duplicate slug');}catch(\PDOException $e){self::assertSame('23000',$e->getCode());}
        self::assertSame($d,$this->management->store($this->seller));self::assertSame($d2,$this->management->store($b));
        self::assertCount(1,$this->management->listing($this->seller,false,'inventory',1)['items']);self::assertCount(0,$this->management->listing($b,false,'inventory',1)['items']);
        self::assertGreaterThanOrEqual(2,count($this->management->listing($admin,true,'stores',1)['items']));
        try{$this->management->saveStore($customer,$d);self::fail('Customer denied');}catch(\DomainException){self::assertTrue(true);}
    }
    public function testPaidFulfilmentAndAnalytics():void{
        [$customer]=$this->account();[$other]=$this->account('seller');[$admin]=$this->account('administrator');
        $o=$this->create($customer,2);$ref=$o['public_id'];
        self::assertSame([],$this->management->listing($this->seller,false,'order-lines',1)['items']);
        $paid=$this->checkout->settle($customer,$ref,'pay');self::assertSame('paid',$paid['status']);
        $lines=$this->management->listing($this->seller,false,'order-lines',1)['items'];self::assertCount(1,$lines);$line=(int)$lines[0]['line_id'];
        self::assertSame('unfulfilled',$lines[0]['fulfilment_status']);self::assertSame([],$this->management->listing($other,false,'order-lines',1)['items']);
        self::assertNull($this->management->shipping($other,false,$line));self::assertNull($this->management->fulfil($other,false,$line,'processing'));
        self::assertSame('Fixture street',$this->management->shipping($this->seller,false,$line)['shipping_address']['address_line_1']);
        try{$this->management->fulfil($this->seller,false,$line,'delivered');self::fail('Invalid transition');}catch(\InvalidArgumentException){self::assertTrue(true);}
        self::assertSame('processing',$this->management->fulfil($this->seller,false,$line,'processing')['fulfilment_status']);
        self::assertSame('processing',$this->management->fulfil($this->seller,false,$line,'processing')['fulfilment_status']);
        self::assertSame('shipped',$this->management->fulfil($admin,true,$line,'shipped')['fulfilment_status']);
        self::assertSame('delivered',$this->management->fulfil($this->seller,false,$line,'delivered')['fulfilment_status']);
        self::assertSame('delivered',$this->checkout->detail($customer,$ref)['items'][0]['fulfilment_status']);
        $sales=$this->management->dashboard($this->seller,false);self::assertSame(1,(int)$sales['paid_orders']);self::assertSame(2,(int)$sales['units_sold']);self::assertSame('2030',$sales['gross_minor']);self::assertSame(0,(int)$sales['open_lines']);
        self::assertSame('0',$this->management->dashboard($other,false)['gross_minor']);
        self::assertContains($ref,array_column($this->management->listing($admin,true,'orders',1)['items'],'public_id'));
        $events=$this->management->listing($admin,true,'audit',1)['items'];self::assertContains('order.fulfilment_delivered',array_column($events,'action'));self::assertArrayNotHasKey('metadata',$events[0]);
    }
    public function testAdminRoleAndInventory():void{
        [$admin,$email]=$this->account('administrator');[$customer,$customerEmail]=$this->account();
        $session=new SessionService($this->pdo);$permission=new PermissionService($this->pdo);$token=$session->login($customerEmail,self::PASSWORD);
        self::assertTrue($this->management->manageUser($admin,$customer,'approve_seller'));self::assertNull($session->authenticate($token));self::assertTrue($permission->allows($customer,'seller.manage'));
        $id=$this->catalogue->saveProduct($customer,['category_id'=>$this->category,'sku'=>'APPROVED-'.strtoupper($this->suffix),'slug'=>'approved-product-'.$this->suffix,'title'=>'Approved product','description'=>'Fixture','price'=>'1.00','status'=>'active']);
        self::assertIsInt($id);self::assertTrue($this->management->manageUser($admin,$customer,'revoke_seller'));self::assertFalse($permission->allows($customer,'seller.manage'));
        self::assertSame('archived',$this->catalogue->detail($id,$customer)['status']);self::assertFalse($this->catalogue->archive($customer,$id));
        self::assertTrue($this->management->adminStock($admin,$this->variant,12));self::assertSame(12,(int)$this->stock()['quantity']);
        $o=$this->create($customer,2);
        try{$this->management->adminStock($admin,$this->variant,1);self::fail('Reserved stock protected');}catch(\InvalidArgumentException){self::assertSame(2,(int)$this->stock()['reserved_quantity']);}
        $this->checkout->settle($customer,$o['public_id'],'cancel');self::assertTrue($this->management->archive($admin,$this->product));self::assertNull($this->catalogue->detail($this->product));
        try{$this->management->manageUser($admin,$admin,'revoke_sessions');self::fail('Self administration blocked');}catch(\DomainException){self::assertTrue(true);}
        $ctl=new ManagementController($this->management);$mw=new PermissionMiddleware($session,$permission);$req=static fn($t)=>new Request('GET','/',[],['Authorization'=>'Bearer '.$t]);$next=fn(Request $r,int $id)=>$ctl->handle($r,$id,true,'users');
        self::assertSame(401,$mw->handle(new Request('GET','/'),'admin.manage',$next)->status);self::assertSame(403,$mw->handle($req($session->login($customerEmail,self::PASSWORD)),'admin.manage',$next)->status);
        $res=$mw->handle($req($session->login($email,self::PASSWORD)),'admin.manage',$next);self::assertSame(200,$res->status);self::assertArrayNotHasKey('password_hash',json_decode($res->body,true)['items'][0]);
        self::assertContains('admin.stock_adjusted',array_column($this->management->listing($admin,true,'audit',1)['items'],'action'));
    }
}
