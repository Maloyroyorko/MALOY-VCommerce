<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Services\Catalogue\CatalogueService;
use PHPUnit\Framework\TestCase;

final class CatalogueHttpTest extends TestCase
{
    public function testRealCatalogueHttpWorkflow():void
    {
        if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
        $pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
        (new MigrationRunner($pdo,BASE_PATH.'/database/migrations'))->migrate();(new RoleSeeder())->run($pdo);
        $svc=new CatalogueService($pdo);$suffix=bin2hex(random_bytes(6));$email='catalogue-http-'.$suffix.'@example.test';$pass='catalogue-http-password';
        (new RegistrationService($pdo))->register($email,$pass);
        $q=$pdo->prepare('SELECT id FROM users WHERE email=:email');$q->execute(['email'=>$email]);$owner=(int)$q->fetchColumn();
        $pdo->prepare("UPDATE users SET status='active',email_verified_at=CURRENT_TIMESTAMP WHERE id=:id")->execute(['id'=>$owner]);
        $pdo->prepare("INSERT INTO user_roles(user_id,role_id) SELECT :id,id FROM roles WHERE name='seller'")->execute(['id'=>$owner]);
        $category=$svc->saveTaxonomy('category',['name'=>'HTTP category','slug'=>'http-'.$suffix]);
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);self::assertIsResource($socket);
        $host=stream_socket_get_name($socket,false);fclose($socket);$log=tempnam(sys_get_temp_dir(),'catalogue-http-');
        $proc=proc_open([PHP_BINARY,'-S',$host,'-t',BASE_PATH.'/public'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH,array_merge(getenv(),['APP_ENV'=>'test','CHECKOUT_TEST_PAYMENTS'=>'true']));
        self::assertIsResource($proc);fclose($pipes[0]);
        $call=static function(string $method,string $path,mixed $data=null,?string $token=null,string $type='application/json')use($host):array{
            $headers="Content-Type: ".$type."\r\n";if($token!==null)$headers.="Authorization: Bearer ".$token."\r\n";
            $context=stream_context_create(['http'=>['method'=>$method,'header'=>$headers,'content'=>$data===null?'':($type==='application/json'?json_encode($data,JSON_THROW_ON_ERROR):$data),'ignore_errors'=>true,'timeout'=>10,'follow_location'=>0]]);
            $body=file_get_contents('http://'.$host.$path,false,$context);$responseHeaders=http_get_last_response_headers();
            $status=(int)explode(' ',$responseHeaders[0]??'',3)[1];
            return [$status,json_decode($body?:'',true),$body];
        };
        try{
            $ready=false;for($i=0;$i<50;$i++){$probe=@stream_socket_client('tcp://'.$host,$errno,$errstr,0.1);if(is_resource($probe)){fclose($probe);$ready=true;break;}usleep(100000);}
            self::assertTrue($ready);
            foreach(['/management.html','/assets/js/management.js','/assets/css/management.css','/checkout.html','/assets/js/checkout.js','/cart.html','/assets/js/shopping.js','/assets/css/shopping.css','/catalogue.html','/product.html','/seller.html','/assets/js/catalogue.js','/assets/js/seller.js','/assets/css/catalogue.css'] as $path)self::assertSame(200,$call('GET',$path)[0]);
            self::assertSame(200,$call('GET','/api/v1/catalogue/taxonomy')[0]);
            self::assertSame(401,$call('GET','/api/v1/seller/products')[0]);
            [$status,$login]=$call('POST','/api/v1/auth/login',['email'=>$email,'password'=>$pass]);self::assertSame(200,$status);$token=$login['access_token'];
            self::assertSame(403,$call('GET','/api/v1/admin/catalogue/taxonomy',null,$token)[0]);
            [$status,$product]=$call('POST','/api/v1/seller/product',['category_id'=>$category,'sku'=>strtoupper('HTTP-'.$suffix),'slug'=>'http-product-'.$suffix,'title'=>'HTTP Catalogue','description'=>'Synthetic fixture','price'=>'40.00','status'=>'active'],$token);
            self::assertSame(201,$status);$id=$product['id'];
            self::assertSame(404,$call('GET','/api/v1/catalogue/product?id='.$id)[0]);
            [$status,$variant]=$call('POST','/api/v1/seller/variant',['product_id'=>$id,'sku'=>strtoupper('HTTP-V-'.$suffix),'label'=>'Standard'],$token);self::assertSame(201,$status);
            self::assertSame(204,$call('POST','/api/v1/seller/stock',['product_id'=>$id,'variant_id'=>$variant['id'],'quantity'=>9],$token)[0]);
            [$status,$detail]=$call('GET','/api/v1/catalogue/product?id='.$id);self::assertSame(200,$status);self::assertSame(9,(int)$detail['available']);
            self::assertSame(1,$call('GET','/api/v1/catalogue/products?category='.$category.'&in_stock=1')[1]['total']);
            self::assertSame(401,$call('GET','/api/v1/cart')[0]);
            self::assertSame(403,$call('GET','/api/v1/admin/coupons',null,$token)[0]);
            self::assertSame('0.00',$call('GET','/api/v1/cart',null,$token)[1]['total']);
            self::assertSame(200,$call('POST','/api/v1/wishlist/items',['product_id'=>$id],$token)[0]);
            self::assertCount(1,$call('GET','/api/v1/wishlist',null,$token)[1]['items']);
            [$status,$cart]=$call('POST','/api/v1/wishlist/move',['product_id'=>$id,'variant_id'=>$variant['id'],'quantity'=>2],$token);
            self::assertSame(200,$status);self::assertSame('80.00',$cart['total']);
            self::assertSame([],$call('GET','/api/v1/wishlist',null,$token)[1]['items']);
            [$status,$cart]=$call('PUT','/api/v1/cart/items',['variant_id'=>$variant['id'],'quantity'=>3,'price'=>'0.01'],$token);
            self::assertSame(422,$status);
            self::assertSame('80.00',$call('GET','/api/v1/cart',null,$token)[1]['total']);
            [$status,$cart]=$call('PUT','/api/v1/cart/items',['variant_id'=>$variant['id'],'quantity'=>3],$token);
            self::assertSame(200,$status);self::assertSame('120.00',$cart['total']);
            self::assertSame(422,$call('POST','/api/v1/cart/items',['variant_id'=>$variant['id'],'quantity'=>9],$token)[0]);
            self::assertSame(9,(int)$call('GET','/api/v1/catalogue/product?id='.$id)[1]['available']);
            self::assertSame(200,$call('DELETE','/api/v1/cart/items',['variant_id'=>$variant['id']],$token)[0]);
            self::assertSame('0.00',$call('GET','/api/v1/cart',null,$token)[1]['total']);
            self::assertSame(200,$call('POST','/api/v1/cart/items',['variant_id'=>$variant['id'],'quantity'=>1],$token)[0]);
            self::assertSame(422,$call('POST','/api/v1/cart/coupon',['code'=>'NOTFOUND-'.$suffix],$token)[0]);
            self::assertSame(200,$call('DELETE','/api/v1/cart/coupon',null,$token)[0]);
            self::assertSame(401,$call('GET','/api/v1/orders')[0]);
            [$status,$address]=$call('POST','/api/v1/addresses',['label'=>'Home','recipient_name'=>'HTTP fixture','phone'=>'0000000000','address_line_1'=>'Fixture','city'=>'Dhaka','country_code'=>'BD'],$token);self::assertSame(201,$status);
            $key=bin2hex(random_bytes(16));
            [$status,$order]=$call('POST','/api/v1/checkout',['address_id'=>$address['id'],'request_key'=>$key],$token);self::assertSame(200,$status);
            self::assertSame('pending',$order['status']);self::assertSame(4000,(int)$order['total_minor']);
            $ref=$order['public_id'];
            self::assertSame($ref,$call('POST','/api/v1/checkout',['address_id'=>$address['id'],'request_key'=>$key],$token)[1]['public_id']);
            self::assertSame(404,$call('GET','/api/v1/orders/invoice?ref='.$ref,null,$token)[0]);
            [$status,$paid]=$call('POST','/api/v1/orders/pay-test',['ref'=>$ref],$token);self::assertSame(200,$status);self::assertSame('paid',$paid['status']);
            self::assertSame('TEST-'.$ref,$call('GET','/api/v1/orders/invoice?ref='.$ref,null,$token)[1]['invoice_number']);
            self::assertSame(409,$call('POST','/api/v1/orders/cancel',['ref'=>$ref],$token)[0]);
            self::assertSame(8,(int)$call('GET','/api/v1/catalogue/product?id='.$id)[1]['available']);
            self::assertSame(200,$call('POST','/api/v1/cart/items',['variant_id'=>$variant['id'],'quantity'=>1],$token)[0]);
            self::assertSame(401,$call('GET','/api/v1/seller/dashboard')[0]);
            self::assertSame(403,$call('GET','/api/v1/admin/dashboard',null,$token)[0]);
            self::assertSame(200,$call('PUT','/api/v1/seller/store',['name'=>'HTTP store','slug'=>'http-store-'.$suffix,'description'=>'Fixture'],$token)[0]);
            self::assertSame('HTTP store',$call('GET','/api/v1/seller/store',null,$token)[1]['store']['name']);
            self::assertSame(1,(int)$call('GET','/api/v1/seller/dashboard',null,$token)[1]['paid_orders']);
            [$status,$lines]=$call('GET','/api/v1/seller/order-lines',null,$token);self::assertSame(200,$status);self::assertCount(1,$lines['items']);
            $line=(int)$lines['items'][0]['line_id'];
            self::assertSame(200,$call('POST','/api/v1/seller/fulfilment',['line_id'=>$line,'status'=>'processing'],$token)[0]);
            self::assertSame('processing',$call('GET','/api/v1/orders/detail?ref='.$ref,null,$token)[1]['items'][0]['fulfilment_status']);
            self::assertSame(200,$call('GET','/api/v1/seller/shipping?line='.$line,null,$token)[0]);
            $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jX1sAAAAASUVORK5CYII=',true);
            [$status,$image]=$call('POST','/api/v1/seller/image?product_id='.$id,$png,$token,'image/png');self::assertSame(201,$status);
            [$status,,$imageBody]=$call('GET','/api/v1/catalogue/image?id='.$image['id']);self::assertSame(200,$status);self::assertSame($png,$imageBody);
            self::assertSame(204,$call('DELETE','/api/v1/seller/product',['id'=>$id],$token)[0]);
            self::assertSame(404,$call('GET','/api/v1/catalogue/product?id='.$id)[0]);self::assertSame(404,$call('GET','/api/v1/catalogue/image?id='.$image['id'])[0]);
            self::assertSame(200,$call('GET','/api/v1/seller/product?id='.$id,null,$token)[0]);
            self::assertFalse($call('GET','/api/v1/cart',null,$token)[1]['valid']);
            self::assertSame(200,$call('DELETE','/api/v1/cart/items',['variant_id'=>$variant['id']],$token)[0]);
        }finally{
            proc_terminate($proc);proc_close($proc);unlink($log);
            $pdo->prepare('DELETE FROM orders WHERE user_id=:id')->execute(['id'=>$owner]);
            $pdo->prepare('DELETE p FROM products p JOIN sellers s ON s.id=p.seller_id WHERE s.user_id=:id')->execute(['id'=>$owner]);
            $pdo->prepare('DELETE FROM sellers WHERE user_id=:id')->execute(['id'=>$owner]);
            $pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id=:id')->execute(['id'=>$owner]);
            $pdo->prepare("DELETE FROM audit_logs WHERE action='user.registered' AND object_id=:id")->execute(['id'=>(string)$owner]);
            $pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$owner]);
            $pdo->prepare('DELETE FROM categories WHERE id=:id')->execute(['id'=>$category]);
        }
    }
}
