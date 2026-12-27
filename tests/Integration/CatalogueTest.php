<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\{RegistrationService,SessionService,PermissionService};
use MaloyVCommerce\Services\Catalogue\CatalogueService;
use MaloyVCommerce\Controllers\CatalogueController;
use MaloyVCommerce\Core\Http\{PermissionMiddleware,Request,Response};
use PHPUnit\Framework\TestCase;

final class CatalogueTest extends TestCase
{
    private \PDO $pdo;
    private CatalogueService $catalogue;
    private array $users=[];
    private string $suffix;
    private int $category;
    private int $brand;
    private const PASSWORD='catalogue-fixture-password';
    protected function setUp(): void
    {
        if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
        $this->pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
        (new MigrationRunner($this->pdo,BASE_PATH.'/database/migrations'))->migrate();
        (new RoleSeeder())->run($this->pdo);
        $this->catalogue=new CatalogueService($this->pdo);
        $this->suffix=bin2hex(random_bytes(6));
        $this->category=$this->catalogue->saveTaxonomy('category',['name'=>'Fixture category','slug'=>'category-'.$this->suffix]);
        $this->brand=$this->catalogue->saveTaxonomy('brand',['name'=>'Fixture brand','slug'=>'brand-'.$this->suffix]);
    }
    protected function tearDown(): void
    {
        foreach($this->users as $id){
            $this->pdo->prepare('DELETE p FROM products p JOIN sellers s ON s.id=p.seller_id WHERE s.user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare('DELETE FROM sellers WHERE user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id=:id')->execute(['id'=>$id]);
            $this->pdo->prepare("DELETE FROM audit_logs WHERE action='user.registered' AND object_id=:id")->execute(['id'=>(string)$id]);
            $this->pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$id]);
        }
        if(isset($this->category))$this->pdo->prepare('DELETE FROM categories WHERE id=:id')->execute(['id'=>$this->category]);
        if(isset($this->brand))$this->pdo->prepare('DELETE FROM brands WHERE id=:id')->execute(['id'=>$this->brand]);
    }
    private function account(string $role='seller'): array
    {
        $email='catalogue-'.bin2hex(random_bytes(8)).'@example.test';
        (new RegistrationService($this->pdo))->register($email,self::PASSWORD);
        $q=$this->pdo->prepare('SELECT id FROM users WHERE email=:email');$q->execute(['email'=>$email]);$id=(int)$q->fetchColumn();$this->users[]=$id;
        $this->pdo->prepare("UPDATE users SET status='active',email_verified_at=CURRENT_TIMESTAMP WHERE id=:id")->execute(['id'=>$id]);
        if($role!=='customer')$this->pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT :id,id FROM roles WHERE name=:role')->execute(['id'=>$id,'role'=>$role]);
        return [$id,$email];
    }
    private function data(string $key,string $price='25.00',string $status='active'): array
    {
        return ['category_id'=>$this->category,'brand_id'=>$this->brand,'sku'=>strtoupper($key.'-'.$this->suffix),'slug'=>$key.'-'.$this->suffix,'title'=>'Canvas '.$key.' '.$this->suffix,'description'=>'Synthetic catalogue test','price'=>$price,'status'=>$status];
    }
    private function variant(int $owner,int $product,string $key,int $qty=5): int
    {
        $v=$this->catalogue->saveVariant($owner,['product_id'=>$product,'sku'=>strtoupper('V-'.$key.'-'.$this->suffix),'label'=>'Standard','attributes'=>['colour'=>'Black'],'price_delta'=>'2.50']);
        self::assertIsInt($v);self::assertTrue($this->catalogue->setStock($owner,$product,$v,$qty));return $v;
    }
    public function testListingSearchFiltersOrderingPaginationAndVisibility(): void
    {
        [$owner]=$this->account();
        $a=$this->catalogue->saveProduct($owner,$this->data('one','10.00'));
        $b=$this->catalogue->saveProduct($owner,$this->data('two','30.00'));
        $draft=$this->catalogue->saveProduct($owner,$this->data('draft','20.00','draft'));
        $empty=$this->catalogue->saveProduct($owner,$this->data('empty'));
        $this->variant($owner,$a,'one',2);$this->variant($owner,$b,'two',0);$this->variant($owner,$draft,'draft',1);
        self::assertNull($this->catalogue->detail($draft));self::assertNull($this->catalogue->detail($empty));
        $filters=['category'=>(string)$this->category,'brand'=>(string)$this->brand,'sort'=>'price_desc','limit'=>'1'];
        $page=$this->catalogue->listing($filters);
        self::assertSame(2,$page['total']);self::assertSame($b,(int)$page['items'][0]['id']);
        $filters['page']='2';self::assertSame($a,(int)$this->catalogue->listing($filters)['items'][0]['id']);
        self::assertSame(1,$this->catalogue->listing(['category'=>(string)$this->category,'q'=>'Canvas one','in_stock'=>'1','max_price'=>'20.00'])['total']);
        self::assertSame(0,$this->catalogue->listing(['category'=>(string)$this->category,'q'=>'%'])['total']);
        self::assertSame(1,$this->catalogue->listing(['category'=>(string)$this->category,'min_price'=>'20.00'])['total']);
        $detail=$this->catalogue->detail($a);self::assertSame('12.50',$detail['variants'][0]['price']);self::assertSame(['colour'=>'Black'],$detail['variants'][0]['attributes']);
        self::assertSame(2,(int)$detail['available']);
        $this->catalogue->saveTaxonomy('category',['id'=>$this->category,'name'=>'Fixture category','slug'=>'category-'.$this->suffix,'active'=>false]);
        self::assertNull($this->catalogue->detail($a));
    }
    public function testOwnershipInventoryImageAndValidation(): void
    {
        [$a]=$this->account();[$b]=$this->account();
        $data=$this->data('owned');$id=$this->catalogue->saveProduct($a,$data);$v=$this->variant($a,$id,'owned',7);
        self::assertNull($this->catalogue->detail($id,$b));self::assertNull($this->catalogue->saveProduct($b,$data+['id'=>$id]));
        self::assertFalse($this->catalogue->archive($b,$id));self::assertFalse($this->catalogue->setStock($b,$id,$v,1));
        self::assertNull($this->catalogue->saveVariant($b,['product_id'=>$id,'sku'=>strtoupper('NO-'.$this->suffix),'label'=>'No']));
        $this->pdo->prepare('UPDATE inventory SET reserved_quantity=2 WHERE variant_id=:v')->execute(['v'=>$v]);
        try{$this->catalogue->setStock($a,$id,$v,1);self::fail('Reservation protected');}catch(\InvalidArgumentException){self::assertSame(5,(int)$this->catalogue->detail($id)['available']);}
        self::assertTrue($this->catalogue->setStock($a,$id,$v,10));self::assertSame(8,(int)$this->catalogue->detail($id)['available']);
        $q=$this->pdo->prepare('SELECT COUNT(*) FROM inventory_movements m JOIN inventory i ON i.id=m.inventory_id WHERE i.variant_id=:v');$q->execute(['v'=>$v]);self::assertSame(2,(int)$q->fetchColumn());
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jX1sAAAAASUVORK5CYII=',true);
        self::assertNull($this->catalogue->addImage($b,$id,$png,'image/png'));
        $image=$this->catalogue->addImage($a,$id,$png,'image/png');self::assertIsInt($image);
        self::assertSame($png,$this->catalogue->image($image)['image_bytes']);self::assertNull($this->catalogue->image($image,$b));
        self::assertFalse($this->catalogue->deleteImage($b,$id,$image));
        try{$this->catalogue->addImage($a,$id,'invalid','image/png');self::fail('Invalid image accepted');}catch(\InvalidArgumentException){self::assertCount(1,$this->catalogue->detail($id)['images']);}
        self::assertTrue($this->catalogue->archive($a,$id));self::assertNull($this->catalogue->detail($id));self::assertNull($this->catalogue->image($image));
        self::assertTrue($this->catalogue->deleteImage($a,$id,$image));self::assertNull($this->catalogue->image($image,$a));
    }
    public function testControllerAndRoleSeparation(): void
    {
        [$seller,$sellerEmail]=$this->account();[$customer,$customerEmail]=$this->account('customer');[$admin,$adminEmail]=$this->account('administrator');
        $s=new SessionService($this->pdo);$p=new PermissionService($this->pdo);$mw=new PermissionMiddleware($s,$p);$ctl=new CatalogueController($this->catalogue);
        $token=$s->login($sellerEmail,self::PASSWORD);$customerToken=$s->login($customerEmail,self::PASSWORD);$adminToken=$s->login($adminEmail,self::PASSWORD);
        $request=fn($t,$d)=>new Request('POST','/',[],['Authorization'=>'Bearer '.$t,'Content-Type'=>'application/json'],json_encode($d));
        $next=fn(Request $r,int $id)=>$ctl->handle($r,'product.save',$id);
        self::assertSame(401,$mw->handle(new Request('POST','/'),'catalogue.manage.own',$next)->status);
        self::assertSame(403,$mw->handle($request($customerToken,$this->data('refused')),'catalogue.manage.own',$next)->status);
        self::assertSame(403,$mw->handle($request($adminToken,$this->data('refused')),'catalogue.manage.own',$next)->status);
        self::assertSame(201,$mw->handle($request($token,$this->data('allowed')),'catalogue.manage.own',$next)->status);
        self::assertSame(409,$mw->handle($request($token,$this->data('allowed')),'catalogue.manage.own',$next)->status);
        self::assertFalse($p->allows($seller,'catalogue.taxonomy.manage'));self::assertTrue($p->allows($admin,'catalogue.taxonomy.manage'));
        self::assertSame(422,$ctl->handle(new Request('GET','/', ['sort'=>'invalid']),'list')->status);
        self::assertSame(422,$ctl->handle(new Request('GET','/', ['limit'=>'1000']),'list')->status);
        self::assertSame(422,$mw->handle($request($token,array_replace($this->data('bad'),['price'=>'-1'])),'catalogue.manage.own',$next)->status);
    }
}
