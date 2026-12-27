<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Support;

use PHPUnit\Framework\Assert;

/** Validates selected closed response models against the checked-in local schema. */
final class ApiResponseAssertions
{
    public static function closed(string $name, array $data): void
    {
        $spec=json_decode(file_get_contents(BASE_PATH.'/docs/openapi.json'),true,512,JSON_THROW_ON_ERROR);
        $schema=$spec['components']['schemas'][$name];
        Assert::assertFalse($schema['additionalProperties']);
        foreach($schema['required'] as $key) Assert::assertArrayHasKey($key,$data);
        foreach($data as $key=>$value){
            Assert::assertArrayHasKey($key,$schema['properties']);
            $rule=$schema['properties'][$key];
            if(isset($rule['type'])){
                $types=(array)$rule['type'];
                $actual=match(true){
                    is_string($value)=>'string',is_int($value)=>'integer',
                    is_bool($value)=>'boolean',is_null($value)=>'null',
                    default=>'unsupported',
                };
                Assert::assertContains($actual,$types,$key);
            }
            if(array_key_exists('const',$rule))Assert::assertSame($rule['const'],$value);
            if(isset($rule['enum']))Assert::assertContains($value,$rule['enum']);
            if(isset($rule['pattern']))Assert::assertMatchesRegularExpression('~'.$rule['pattern'].'~D',$value);
            if(isset($rule['minimum']))Assert::assertGreaterThanOrEqual($rule['minimum'],$value);
            if(isset($rule['maximum']))Assert::assertLessThanOrEqual($rule['maximum'],$value);
        }
    }
}
