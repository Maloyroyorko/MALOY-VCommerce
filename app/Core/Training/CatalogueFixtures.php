<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Training;

final class CatalogueFixtures {
    public const EMAIL = 'catalogue-fixture@example.invalid';
    public const CATEGORY = ['name'=>'Accessories','slug'=>'demo-accessories'];
    public const BRAND = ['name'=>'Studio Goods','slug'=>'demo-studio'];
    public const INITIAL_STOCK = 25;
    public const PRODUCTS = [
        ['DEMO-BAG','demo-day-bag','Everyday Canvas Bag','A lightweight everyday canvas carry bag.','1290.00'],
        ['DEMO-BOTTLE','demo-water-bottle','Steel Water Bottle','A reusable brushed-steel bottle.','890.00'],
        ['DEMO-NOTE','demo-notebook','Studio Notebook','A lined notebook for everyday notes.','350.00'],
    ];
}
