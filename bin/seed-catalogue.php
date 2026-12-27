<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Services\Catalogue\CatalogueService;

define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/bootstrap/autoload.php';
$config=Config::load(BASE_PATH.'/.env');
if(!in_array($config->get('app.env'),['local','testing'],true)){
    fwrite(STDERR,"Synthetic catalogue seeding is local/testing only.\n");exit(1);
}
$pdo=(new Database($config,new Logger(BASE_PATH.'/storage/logs/app.log','error')))->connection();
(new RoleSeeder())->run($pdo);
$catalogue=new CatalogueService($pdo);
$email='catalogue-fixture@example.invalid';
$registration=new RegistrationService($pdo);
$created=$registration->register($email,bin2hex(random_bytes(24)));
$q=$pdo->prepare('SELECT id FROM users WHERE email=:email');$q->execute(['email'=>$email]);$user=(int)$q->fetchColumn();
if($created){
    $pdo->prepare("UPDATE users SET status='active',email_verified_at=CURRENT_TIMESTAMP WHERE id=:id")->execute(['id'=>$user]);
    $pdo->prepare("INSERT INTO user_roles(user_id,role_id) SELECT :id,id FROM roles WHERE name='seller'")->execute(['id'=>$user]);
}else{
    $q=$pdo->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:id AND r.name='seller'");
    $q->execute(['id'=>$user]);if(!$q->fetchColumn()){fwrite(STDERR,"Fixture account conflict.\n");exit(1);}
}
$tax=$catalogue->taxonomy(true);
$lookup=static function(array $rows,string $slug):?int{foreach($rows as $row)if($row['slug']===$slug)return (int)$row['id'];return null;};
$category=$lookup($tax['categories'],'demo-accessories')??$catalogue->saveTaxonomy('category',['name'=>'Accessories','slug'=>'demo-accessories']);
$brand=$lookup($tax['brands'],'demo-studio')??$catalogue->saveTaxonomy('brand',['name'=>'Studio Goods','slug'=>'demo-studio']);
foreach([
    ['DEMO-BAG','demo-day-bag','Everyday Canvas Bag','A lightweight everyday canvas carry bag.','1290.00'],
    ['DEMO-BOTTLE','demo-water-bottle','Steel Water Bottle','A reusable brushed-steel bottle.','890.00'],
    ['DEMO-NOTE','demo-notebook','Studio Notebook','A lined notebook for everyday notes.','350.00'],
] as [$sku,$slug,$title,$description,$price]){
    $q=$pdo->prepare('SELECT p.id,s.user_id FROM products p JOIN sellers s ON s.id=p.seller_id WHERE p.sku=:sku');$q->execute(['sku'=>$sku]);$existing=$q->fetch(PDO::FETCH_ASSOC);
    if($existing){if((int)$existing['user_id']!==$user)throw new RuntimeException('Fixture SKU conflict.');$id=(int)$existing['id'];}
    else $id=$catalogue->saveProduct($user,['category_id'=>$category,'brand_id'=>$brand,'sku'=>$sku,'slug'=>$slug,'title'=>$title,'description'=>$description,'price'=>$price,'status'=>'active']);
    $q=$pdo->prepare('SELECT id FROM product_variants WHERE product_id=:id AND sku=:sku');$q->execute(['id'=>$id,'sku'=>$sku.'-STD']);$variant=$q->fetchColumn();
    if($variant===false){$variant=$catalogue->saveVariant($user,['product_id'=>$id,'sku'=>$sku.'-STD','label'=>'Standard','attributes'=>['size'=>'Standard'],'price_delta'=>'0.00']);$catalogue->setStock($user,$id,$variant,25);}
}
echo "Synthetic catalogue seeded. Fixture account has no published password.\n";
