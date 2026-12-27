<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Http\{Response,SecurityHeaders};
use MaloyVCommerce\Core\Logging\AuditWriter;
use MaloyVCommerce\Services\Documents\WorkerClient;
use PHPUnit\Framework\TestCase;

final class SecurityRegressionTest extends TestCase
{
    public function testOptionalFeaturesDefaultOffAndMalformedFlagsFailClosed():void
    {
        $keys=['APP_ENV','APP_DEBUG','OIDC_ENABLED','CHECKOUT_TEST_PAYMENTS','DOCUMENT_RENDERER','DOCUMENT_SERVICE_TOKEN'];
        $old=[];foreach($keys as $key){$old[$key]=getenv($key);putenv($key);}
        try{
            $config=Config::load(BASE_PATH.'/.missing-m15-fixture');
            self::assertSame('production',$config->get('app.env'));
            self::assertFalse($config->get('app.debug'));
            self::assertFalse($config->get('oidc.enabled'));
            self::assertFalse($config->get('checkout.test_payments'));
            self::assertSame('local',$config->get('documents.renderer'));
            self::assertSame('',$config->get('documents.service_token'));
            putenv('OIDC_ENABLED=invalid');putenv('CHECKOUT_TEST_PAYMENTS=invalid');
            $config=Config::load(BASE_PATH.'/.missing-m15-fixture');
            self::assertFalse($config->get('oidc.enabled'));
            self::assertFalse($config->get('checkout.test_payments'));
        }finally{foreach($old as $key=>$value)putenv($value===false?$key:$key.'='.$value);}
    }

    public function testResponseDefaultsPreserveStricterPoliciesAndBinaryBodies():void
    {
        $policy="default-src 'none'; frame-ancestors 'none'";
        $html=SecurityHeaders::apply(new Response('<p>Fixture</p>',200,['Content-Type'=>'text/html','content-security-policy'=>$policy]));
        self::assertSame($policy,$html->headers['content-security-policy']);
        self::assertArrayNotHasKey('Content-Security-Policy',$html->headers);
        self::assertSame('DENY',$html->headers['X-Frame-Options']);
        self::assertSame('nosniff',$html->headers['X-Content-Type-Options']);
        self::assertSame('no-referrer',$html->headers['Referrer-Policy']);
        $body="Fixture bytes\x00";
        $bin=SecurityHeaders::apply(new Response($body,200,['Content-Type'=>'application/pdf','Cache-Control'=>'no-store']));
        self::assertSame($body,$bin->body);
        self::assertSame('no-store',$bin->headers['Cache-Control']);
        self::assertArrayNotHasKey('Content-Security-Policy',$bin->headers);
    }

    public function testAuditContextCannotBeOverwrittenAndResetsAfterScope():void
    {
        AuditWriter::end();
        try{
            AuditWriter::begin(str_repeat('a',24));
            try{AuditWriter::begin(str_repeat('b',24));self::fail('Nested context accepted.');}
            catch(\LogicException){self::assertTrue(true);}
        }finally{AuditWriter::end();}
        AuditWriter::begin(str_repeat('c',24));AuditWriter::end();
        $this->expectException(\InvalidArgumentException::class);
        AuditWriter::begin('fixture');
    }

    public function testWorkerFixtureTransportUnavailableInProduction():void
    {
        $old=getenv('APP_ENV');putenv('APP_ENV=production');
        try{
            $this->expectException(\LogicException::class);
            WorkerClient::loopbackForTest(str_repeat('a',64),8090);
        }finally{putenv($old===false?'APP_ENV':'APP_ENV='.$old);}
    }
}
