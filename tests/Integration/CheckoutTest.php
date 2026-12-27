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
use MaloyVCommerce\Controllers\CheckoutController;
use MaloyVCommerce\Core\Http\{PermissionMiddleware,Request,Response};
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../Support/ApiResponseAssertions.php';

final class CheckoutTest extends TestCase
{
    private \PDO $pdo;
    private ShoppingService $shop;
    private CheckoutService $checkout;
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
        $this->suffix=bin2hex(random_bytes(5));$this->shop=new ShoppingService($this->pdo);$this->catalogue=new CatalogueService($this->pdo);$this->checkout=new CheckoutService($this->pdo);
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
    public function testOrderSnapshotPaymentIdempotencyAndOwnership():void {
        [$a]=$this->account();[$b]=$this->account();
        $address=$this->address($a);$key=bin2hex(random_bytes(16));
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,2,true));
        $this->shop->saveCoupon(['code'=>'T-'.strtoupper($this->suffix).'-PAY','kind'=>'fixed','amount_minor'=>100]);
        self::assertTrue($this->shop->applyCoupon($a,'T-'.strtoupper($this->suffix).'-PAY'));
        $o=$this->checkout->place($a,$address,$key);$ref=$o['public_id'];
        self::assertSame('pending',$o['status']);self::assertSame(1930,(int)$o['total_minor']);self::assertSame(2,(int)$this->stock()['reserved_quantity']);
        self::assertSame(10,(int)$this->stock()['quantity']);self::assertSame([],$this->shop->cart($a)['items']);
        self::assertSame($ref,$this->checkout->place($a,$address,$key)['public_id']);
        self::assertNull($this->checkout->detail($b,$ref));self::assertNull($this->checkout->settle($b,$ref,'pay'));
        (new AccountService($this->pdo))->deleteAddress($a,$address);
        $paid=$this->checkout->settle($a,$ref,'pay');
        self::assertSame('paid',$paid['status']);self::assertSame('Fixture street',$paid['shipping_address']['address_line_1']);
        self::assertSame(1930,(int)$paid['payment']['amount_minor']);self::assertSame('local_test',$paid['payment']['provider']);
        self::assertSame('TEST-'.$ref,$paid['invoice_number']);
        self::assertSame($paid['payment']['reference'],$this->checkout->settle($a,$ref,'pay')['payment']['reference']);
        self::assertSame('paid',$this->checkout->settle($a,$ref,'cancel')['status']);
        self::assertSame(8,(int)$this->stock()['quantity']);self::assertSame(0,(int)$this->stock()['reserved_quantity']);
        self::assertCount(1,$this->checkout->history($a)['items']);self::assertCount(0,$this->checkout->history($b)['items']);
        $q=$this->pdo->prepare('SELECT COUNT(*) FROM coupon_redemptions cr JOIN orders o ON o.id=cr.order_id WHERE o.public_id=:ref');$q->execute(['ref'=>$ref]);self::assertSame(1,(int)$q->fetchColumn());
    }
    public function testCancellationExpiryAndStockLimits():void {
        [$a]=$this->account();[$b]=$this->account();
        self::assertTrue($this->shop->changeQuantity($b,$this->variant,8,true));$addr=$this->address($b);
        $o=$this->create($a,4);$ref=$o['public_id'];
        try{$this->checkout->place($b,$addr,bin2hex(random_bytes(16)));self::fail('Stock limit missing');}catch(\InvalidArgumentException){self::assertSame(4,(int)$this->stock()['reserved_quantity']);}
        self::assertCount(1,$this->shop->cart($b)['items']);
        self::assertSame('cancelled',$this->checkout->settle($a,$ref,'cancel')['status']);
        self::assertSame(0,(int)$this->stock()['reserved_quantity']);self::assertSame(10,(int)$this->stock()['quantity']);
        $o=$this->checkout->place($b,$addr,bin2hex(random_bytes(16)));self::assertSame(8,(int)$this->stock()['reserved_quantity']);
        $this->pdo->prepare('UPDATE orders SET expires_at=CURRENT_TIMESTAMP-INTERVAL 1 MINUTE WHERE public_id=:ref')->execute(['ref'=>$o['public_id']]);
        self::assertGreaterThanOrEqual(1,$this->checkout->expireDue());
        self::assertSame('expired',$this->checkout->settle($b,$o['public_id'],'pay')['status']);
        self::assertSame(0,(int)$this->stock()['reserved_quantity']);self::assertSame(10,(int)$this->stock()['quantity']);
    }
    public function testRevalidatePriceAndAddressAndDisabledPayment():void {
        [$a]=$this->account();[$b]=$this->account();$address=$this->address($a);
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,1,true));
        try{$this->checkout->place($a,$this->address($b),bin2hex(random_bytes(16)));self::fail('Expected address rejection');}catch(\InvalidArgumentException){self::assertSame(0,(int)$this->stock()['reserved_quantity']);}
        $this->pdo->prepare('UPDATE products SET price=12.00 WHERE id=:id')->execute(['id'=>$this->product]);
        try{$this->checkout->place($a,$address,bin2hex(random_bytes(16)));self::fail('Expected price confirmation');}catch(\InvalidArgumentException){self::assertSame(0,(int)$this->stock()['reserved_quantity']);}
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,1));
        $o=$this->checkout->place($a,$address,bin2hex(random_bytes(16)));self::assertSame(1205,(int)$o['total_minor']);
        $controller=new CheckoutController($this->checkout,false);
        $request=new Request('POST','/',[],['Content-Type'=>'application/json'],json_encode(['ref'=>$o['public_id']]));
        self::assertSame(403,$controller->handle($request,$a,'pay')->status);
        self::assertSame('pending',$this->checkout->detail($a,$o['public_id'])['status']);
        $this->checkout->settle($a,$o['public_id'],'cancel');
    }
    public function testConcurrentReservationsNeverOversell():void {
        [$a]=$this->account();[$b]=$this->account();$workers=[];
        foreach([$a,$b] as $u)self::assertTrue($this->shop->changeQuantity($u,$this->variant,6,true));
        try{
            foreach([$a,$b] as $u){
                $address=$this->address($u);
                $p=proc_open([PHP_BINARY,BASE_PATH.'/tests/fixtures/checkout-worker.php',(string)$u,(string)$address],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,BASE_PATH);
                self::assertIsResource($p);fclose($pipes[0]);$workers[]=[$p,$pipes];
            }
            $results=[];
            while($workers){[$p,$pipes]=array_shift($workers);$results[]=trim(stream_get_contents($pipes[1]));$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$err);}
            sort($results);self::assertSame(['accepted','stock-limit'],$results);self::assertSame(6,(int)$this->stock()['reserved_quantity']);
            foreach([$a,$b] as $u)foreach($this->checkout->history($u)['items'] as $o)$this->checkout->settle($u,$o['public_id'],'cancel');
            self::assertSame(0,(int)$this->stock()['reserved_quantity']);
        }finally{foreach($workers as [$p,$pipes]){proc_terminate($p);fclose($pipes[1]);fclose($pipes[2]);proc_close($p);}}
    }

    public function testConcurrentSettlementIsIdempotent():void{
        [$a]=$this->account();$workers=[];
        self::assertTrue($this->shop->changeQuantity($a,$this->variant,2,true));
        $code='T-'.strtoupper($this->suffix).'-RACE';
        $this->shop->saveCoupon(['code'=>$code,'kind'=>'fixed','amount_minor'=>100]);
        self::assertTrue($this->shop->applyCoupon($a,$code));
        $order=$this->checkout->place($a,$this->address($a),bin2hex(random_bytes(16)));$ref=$order['public_id'];
        $start=microtime(true);
        try{
            for($i=0;$i<2;$i++){
                $p=proc_open([PHP_BINARY,BASE_PATH.'/tests/fixtures/settle-worker.php',(string)$a,$ref],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,BASE_PATH);
                self::assertIsResource($p);fclose($pipes[0]);$workers[]=[$p,$pipes];
            }
            $results=[];
            while($workers){[$p,$pipes]=array_shift($workers);$results[]=trim(stream_get_contents($pipes[1]));$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$err);}
            self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/',$results[0]);self::assertSame($results[0],$results[1]);
            self::assertLessThan(20,microtime(true)-$start);
            self::assertSame(8,(int)$this->stock()['quantity']);self::assertSame(0,(int)$this->stock()['reserved_quantity']);
            $q=$this->pdo->prepare('SELECT COUNT(*) FROM order_payments p JOIN orders o ON o.id=p.order_id WHERE o.public_id=?');$q->execute([$ref]);self::assertSame(1,(int)$q->fetchColumn());
            $q=$this->pdo->prepare('SELECT COUNT(*) FROM coupon_redemptions cr JOIN orders o ON o.id=cr.order_id WHERE o.public_id=?');$q->execute([$ref]);self::assertSame(1,(int)$q->fetchColumn());
        }finally{foreach($workers as [$p,$pipes]){proc_terminate($p);fclose($pipes[1]);fclose($pipes[2]);proc_close($p);}}
    }

    public function testPrivateDocumentsAndPaidInvoiceOverHttp():void{
        [$a,$emailA]=$this->account();[$b,$emailB]=$this->account();
        $session=new SessionService($this->pdo);$tokenA=$session->login($emailA,self::PASSWORD);$tokenB=$session->login($emailB,self::PASSWORD);
        self::assertIsString($tokenA);self::assertIsString($tokenB);
        $order=$this->create($a);$ref=$order['public_id'];
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);self::assertIsResource($socket);$host=stream_socket_get_name($socket,false);fclose($socket);
        $old=getenv('DOCUMENT_RENDERER');putenv('DOCUMENT_RENDERER=local');$log=tempnam(sys_get_temp_dir(),'document-http-');
        $proc=proc_open([PHP_BINARY,'-S',$host,'-t',BASE_PATH.'/public'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH);
        putenv($old===false?'DOCUMENT_RENDERER':'DOCUMENT_RENDERER='.$old);
        try{
            self::assertIsResource($proc);fclose($pipes[0]);$ready=false;
            for($i=0;$i<50;$i++){$s=@stream_socket_client('tcp://'.$host,$errno,$errstr,0.1);if(is_resource($s)){fclose($s);$ready=true;break;}usleep(100000);}self::assertTrue($ready);
            $call=static function(string $method,string $path,?string $token=null,mixed $data=null,string $type='application/json')use($host):array{
              $headers='Content-Type: '.$type."\r\n";if($token!==null)$headers.='Authorization: Bearer '.$token."\r\n";
              $body=$data===null?'':($type==='application/json'?json_encode($data,JSON_THROW_ON_ERROR):$data);
              $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>$headers,'content'=>$body,'ignore_errors'=>true,'timeout'=>10,'follow_location'=>0]]);
              $body=file_get_contents('http://'.$host.'/api/v1/'.$path,false,$ctx);$h=http_get_last_response_headers();
              return [(int)explode(' ',$h[0]??'',3)[1],json_decode($body?:'',true),$body,$h];
            };
            self::assertSame(404,$call('GET','orders/detail?ref='.$ref,$tokenB)[0]);
            self::assertSame(200,$call('GET','orders/detail?ref='.$ref,$tokenA)[0]);
            self::assertSame(403,$call('GET','admin/summary',$tokenA)[0]);
            self::assertSame(403,$call('GET','seller/dashboard',$tokenA)[0]);
            $address=$this->address($a);
            self::assertSame(404,$call('DELETE','addresses',$tokenB,['id'=>$address])[0]);
            self::assertNotEmpty($call('GET','addresses',$tokenA)[1]['addresses']);
            self::assertSame(422,$call('POST','cart/items',$tokenA,['variant_id'=>$this->variant,'quantity'=>1,'reference_label'=>'Fixture'])[0]);
            self::assertSame([],$call('GET','cart',$tokenA)[1]['items']);
            self::assertSame(422,$call('GET','documents?page=1001',$tokenA)[0]);
            self::assertSame(401,$call('GET','documents')[0]);self::assertSame(200,$call('GET','documents',$tokenA)[0]);
            self::assertSame(404,$call('POST','documents/invoice',$tokenA,['order_ref'=>$ref])[0]);
            self::assertSame(415,$call('POST','documents?title=Fixture',$tokenA,['text'=>'note'])[0]);
            self::assertSame(422,$call('POST','documents?title=Fixture',$tokenA,'','text/plain')[0]);
            self::assertSame(422,$call('POST','documents?title=Fixture',$tokenA,"fixture\x00text",'text/plain')[0]);
            $content="Private fixture note\nSecond line.";
            [$status,$doc]=$call('POST','documents?title=Fixture%20note',$tokenA,$content,'text/plain');
            self::assertSame(201,$status);self::assertSame(hash('sha256',$content),$doc['sha256']);self::assertSame(strlen($content),(int)$doc['size_bytes']);
            \MaloyVCommerce\Tests\Support\ApiResponseAssertions::closed('Document',$doc);
            $keys=array_keys($doc);sort($keys);
            self::assertSame(['created_at','kind','media_type','public_id','sha256','size_bytes','title'],$keys);
            self::assertIsInt($doc['size_bytes']);self::assertSame('note',$doc['kind']);
            self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/',$doc['public_id']);
            self::assertSame(422,$call('POST','documents/invoice',$tokenA,['order_ref'=>$ref,'reference_label'=>'Fixture'])[0]);
            $id=$doc['public_id'];self::assertSame(404,$call('GET','documents/download?ref='.$id,$tokenB)[0]);
            self::assertSame(404,$call('DELETE','documents',$tokenB,['ref'=>$id])[0]);self::assertSame([],$call('GET','documents',$tokenB)[1]['items']);
            [$status,,$raw,$headers]=$call('GET','documents/download?ref='.$id,$tokenA);self::assertSame(200,$status);self::assertSame($content,$raw);self::assertStringContainsString('content-disposition: attachment',strtolower(implode("\n",$headers)));
            self::assertStringContainsString('x-content-type-options: nosniff',strtolower(implode("\n",$headers)));
            self::assertStringContainsString("default-src 'none'; sandbox",strtolower(implode("\n",$headers)));
            self::assertStringContainsString('cache-control: no-store',strtolower(implode("\n",$headers)));
            self::assertSame(413,$call('POST','documents?title=Large',$tokenA,str_repeat('a',262145),'text/plain')[0]);
            self::assertSame('paid',$this->checkout->settle($a,$ref,'pay')['status']);
            self::assertSame(404,$call('POST','documents/invoice',$tokenB,['order_ref'=>$ref])[0]);
            [$status,$invoice]=$call('POST','documents/invoice',$tokenA,['order_ref'=>$ref]);self::assertSame(200,$status);self::assertSame('application/pdf',$invoice['media_type']);
            self::assertSame($invoice,$call('POST','documents/invoice',$tokenA,['order_ref'=>$ref])[1]);
            [$status,,$pdf,$headers]=$call('GET','documents/download?ref='.$invoice['public_id'],$tokenA);self::assertSame(200,$status);self::assertStringStartsWith('%PDF-1.4',$pdf);self::assertStringContainsString('Total paid BDT 20.30',$pdf);self::assertSame($invoice['sha256'],hash('sha256',$pdf));
            self::assertSame(404,$call('DELETE','documents',$tokenA,['ref'=>$invoice['public_id']])[0]);
            self::assertSame(204,$call('DELETE','documents',$tokenA,['ref'=>$id])[0]);self::assertSame(404,$call('GET','documents/download?ref='.$id,$tokenA)[0]);
            self::assertCount(1,$call('GET','documents',$tokenA)[1]['items']);
            $q=$this->pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE actor_user_id=? AND object_type='document' AND action IN ('document.uploaded','document.downloaded','document.invoice_created','document.deleted')");$q->execute([$a]);self::assertSame(5,(int)$q->fetchColumn());
        }finally{if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}if(is_file($log))unlink($log);}
    }
}
