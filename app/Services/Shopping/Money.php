<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Shopping;

final class Money
{
    public static function minor(string $decimal): int
    {
        if(!preg_match('/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/',$decimal))throw new \InvalidArgumentException('Invalid decimal amount.');
        [$whole,$fraction]=array_pad(explode('.',$decimal,2),2,'');
        return (int)$whole*100+(int)str_pad($fraction,2,'0');
    }
    public static function decimal(int $minor): string
    {
        if($minor<0)throw new \InvalidArgumentException('Invalid amount.');
        return intdiv($minor,100).'.'.str_pad((string)($minor%100),2,'0',STR_PAD_LEFT);
    }
    public static function percent(int $minor,int $basisPoints): int
    {
        // Integer arithmetic and half-up rounding, without a large multiplication overflow.
        return intdiv($minor,10000)*$basisPoints+intdiv(($minor%10000)*$basisPoints+5000,10000);
    }
}
