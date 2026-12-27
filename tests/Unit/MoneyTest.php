<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Services\Shopping\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testExactMinorUnitsAndRounding():void
    {
        self::assertSame(12345,Money::minor('123.45'));
        self::assertSame('0.05',Money::decimal(5));
        self::assertSame(1,Money::percent(5,1000));
        self::assertSame(0,Money::percent(4,1000));
        self::assertSame(19800000000000000,Money::minor('198000000000000.00'));
        self::assertSame(19800000000000000,Money::percent(19800000000000000,10000));
    }
}
