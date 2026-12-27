<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Http\{Request,RatePolicy};
use PHPUnit\Framework\TestCase;
final class RatePolicyTest extends TestCase {
 public function testFixedScopesAndPeerIdentity():void{
  self::assertSame('auth',RatePolicy::scope(new Request('POST','/api/v1/auth/login')));
  self::assertSame('read',RatePolicy::scope(new Request('GET','/api/v1/meta')));
  self::assertSame('write',RatePolicy::scope(new Request('PUT','/api/v1/profile')));
  self::assertSame('oidc',RatePolicy::scope(new Request('POST','/oidc/token')));
  self::assertNull(RatePolicy::scope(new Request('GET','/health/live')));
  self::assertSame(RatePolicy::bucket('::1'),RatePolicy::bucket('0:0:0:0:0:0:0:1'));
  self::assertSame(0,RatePolicy::bucket(''));
  $r=new Request('GET','/api/v1/meta',[],['X-Forwarded-For'=>'192.0.2.10'],'','127.0.0.1');
  self::assertSame('127.0.0.1',$r->remoteAddress);
  self::assertLessThanOrEqual(255,RatePolicy::bucket($r->remoteAddress));
 }
}
