<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Catalogue\CatalogueService;
use PHPUnit\Framework\TestCase;

final class CatalogueSeedTest extends TestCase
{
    public function testSyntheticSeedIsRepeatable():void
    {
        if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
        $pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
        (new MigrationRunner($pdo,BASE_PATH.'/database/migrations'))->migrate();(new RoleSeeder())->run($pdo);
        $q=$pdo->query("SELECT id FROM users WHERE email='catalogue-fixture@example.invalid'");
        if($q->fetchColumn()!==false)self::markTestSkipped('Existing operator fixture will not be modified.');
        $exists=$pdo->query("SELECT (SELECT COUNT(*) FROM categories WHERE slug='demo-accessories')+(SELECT COUNT(*) FROM brands WHERE slug='demo-studio')")->fetchColumn();
        if((int)$exists>0)self::markTestSkipped('Existing taxonomy will not be modified.');
        try{
            for($i=0;$i<2;$i++){
                $env=array_replace(getenv(),['APP_URL'=>'http://127.0.0.1:8080']);
                $proc=proc_open([PHP_BINARY,BASE_PATH.'/bin/seed-catalogue.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,BASE_PATH,$env);
                self::assertIsResource($proc);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
                self::assertSame(0,proc_close($proc),$out.$err);
            }
            $svc=new CatalogueService($pdo);
            $category=(int)$pdo->query("SELECT id FROM categories WHERE slug='demo-accessories'")->fetchColumn();
            $list=$svc->listing(['category'=>(string)$category]);self::assertSame(3,$list['total']);
            foreach($list['items'] as $item){$detail=$svc->detail((int)$item['id']);self::assertCount(1,$detail['variants']);self::assertSame(25,(int)$detail['available']);}
        }finally{
            $id=$pdo->query("SELECT id FROM users WHERE email='catalogue-fixture@example.invalid'")->fetchColumn();
            if($id!==false){
                $pdo->prepare('DELETE p FROM products p JOIN sellers s ON s.id=p.seller_id WHERE s.user_id=:id')->execute(['id'=>$id]);
                $pdo->prepare('DELETE FROM sellers WHERE user_id=:id')->execute(['id'=>$id]);
                $pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id=:id')->execute(['id'=>$id]);
                $pdo->prepare("DELETE FROM audit_logs WHERE action='user.registered' AND object_id=:id")->execute(['id'=>(string)$id]);
                $pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$id]);
            }
            $pdo->exec("DELETE FROM categories WHERE slug='demo-accessories'");
            $pdo->exec("DELETE FROM brands WHERE slug='demo-studio'");
        }
    }
}
