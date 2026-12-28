<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Core\Training\{CatalogueFixtures,TrainingBoundary};

define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/bootstrap/autoload.php';
try {
    $config=Config::load(BASE_PATH.'/.env');
    TrainingBoundary::assertFixtureScope($config);
    $pdo=(new Database($config,new Logger(BASE_PATH.'/storage/logs/app.log','error')))->connection();
    $role=$pdo->prepare("SELECT COUNT(*) FROM users u JOIN user_roles ur ON u.id=ur.user_id JOIN roles r ON r.id=ur.role_id WHERE u.email=:email AND r.name='seller'");
    $role->execute(['email'=>CatalogueFixtures::EMAIL]);
    if ((int)$role->fetchColumn()!==1) throw new RuntimeException('Fixture owner or role missing.');
    $query=$pdo->prepare('SELECT COUNT(*) FROM products p JOIN sellers s ON p.seller_id=s.id JOIN users u ON s.user_id=u.id JOIN product_variants v ON v.product_id=p.id WHERE p.sku=:sku AND v.sku=:variant AND u.email=:email');
    foreach (CatalogueFixtures::PRODUCTS as [$sku]) {
        $query->execute(['sku'=>$sku,'variant'=>$sku.'-STD','email'=>CatalogueFixtures::EMAIL]);
        if ((int)$query->fetchColumn()!==1) throw new RuntimeException('Fixture identity or variant missing.');
    }
    echo "Training fixture identity verified: 3 products and variants, dedicated synthetic seller. No records changed.\n";
} catch (Throwable $e) {
    fwrite(STDERR,"Training fixture verification failed. Check local configuration and fixture setup.\n");
    exit(1);
}
