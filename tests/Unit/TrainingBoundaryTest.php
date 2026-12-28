<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Training\{CatalogueFixtures,TrainingBoundary};
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TrainingBoundaryTest extends TestCase {
    private function config(array $changes=[]): Config {
        return new Config(array_replace(['app.env'=>'local','app.url'=>'http://127.0.0.1:8080','db.connection'=>'mysql','db.host'=>'mysql','db.port'=>'3306','db.database'=>'maloy_vcommerce'],$changes));
    }
    public function testDocumentedLocalScopesAreAccepted(): void {
        TrainingBoundary::assertFixtureScope($this->config());
        TrainingBoundary::assertFixtureScope($this->config(['app.env'=>'testing','db.host'=>'127.0.0.1','db.database'=>'maloy_vcommerce_test']));
        TrainingBoundary::assertFixtureScope($this->config(['db.host'=>'localhost']));
        self::assertTrue(true);
    }
    public function testUnsafeOrUnrelatedConfigurationsAreRejectedBeforeConnection(): void {
        foreach ([
            ['app.env'=>'production'],['app.url'=>'https://example.invalid'],['db.host'=>'db.example.invalid'],
            ['db.database'=>'unrelated'],['db.connection'=>'sqlite'],['db.port'=>'3307'],
            ['app.url'=>'http://127.0.0.1:8081'],['db.host'=>'mysql;dbname=other']
        ] as $change) {
            try {TrainingBoundary::assertFixtureScope($this->config($change));self::fail('Unexpected training scope accepted.');}
            catch (RuntimeException $e) {self::assertStringContainsString('Training fixtures require',$e->getMessage());}
        }
    }
    public function testCatalogueManifestHasOnlyThreeDistinctSyntheticProducts(): void {
        self::assertSame('catalogue-fixture@example.invalid',CatalogueFixtures::EMAIL);
        self::assertCount(3,CatalogueFixtures::PRODUCTS);
        self::assertCount(3,array_unique(array_column(CatalogueFixtures::PRODUCTS,0)));
        self::assertSame(25,CatalogueFixtures::INITIAL_STOCK);
        foreach(CatalogueFixtures::PRODUCTS as [$sku,$slug,$title,$description,$price]) {
            self::assertStringStartsWith('DEMO-',$sku);
            self::assertStringStartsWith('demo-',$slug);
            self::assertMatchesRegularExpression('/^[0-9]+\.[0-9]{2}$/',$price);
            self::assertNotEmpty($title);self::assertNotEmpty($description);
        }
    }
}
