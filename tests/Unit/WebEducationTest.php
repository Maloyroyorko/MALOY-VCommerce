<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;

use MaloyVCommerce\Core\Http\{ApiInput,ApiResponse,Request,Response};
use MaloyVCommerce\Core\Logging\Logger;
use PHPUnit\Framework\TestCase;

final class WebEducationTest extends TestCase
{
    public function testDependencyManifestPolicy(): void
    {
        $manifest=json_decode(file_get_contents(BASE_PATH.'/composer.json'),true,512,JSON_THROW_ON_ERROR);
        self::assertSame('^8.4',$manifest['require']['php']);
        self::assertSame([], $manifest['config']['allow-plugins']);
        self::assertArrayNotHasKey('repositories',$manifest);
        self::assertSame(['test','test:unit','test:integration'],array_keys($manifest['scripts']));
        self::assertSame('MIT',$manifest['license']);
    }

    public function testOrdinaryUnicodeTextRoundTrips(): void
    {
        foreach (['O’Connor & Sons','বাংলা Studio','Café Notebook'] as $name) {
            $fixture=['display_name'=>$name];
            $request=new Request('POST','/fixture',[],['Content-Type'=>'application/json'],json_encode($fixture,JSON_THROW_ON_ERROR));
            self::assertSame($fixture,ApiInput::json($request));
            $response=Response::json($fixture);
            self::assertSame($fixture,json_decode($response->body,true,512,JSON_THROW_ON_ERROR));
            self::assertSame('application/json; charset=UTF-8',$response->headers['Content-Type']);
        }
    }

    public function testLogCorrelationAndSecretRedaction(): void
    {
        $file=tempnam(sys_get_temp_dir(),'web-education-');
        self::assertIsString($file);
        try {
            $logger=new Logger($file,'info');
            $id=str_repeat('b',24);
            $logger->info('fixture.started',['request_id'=>$id,'password'=>'synthetic-not-a-credential']);
            $logger->info('fixture.finished',['request_id'=>$id,'status'=>200]);
            $lines=file($file,FILE_IGNORE_NEW_LINES);
            self::assertCount(2,$lines);
            $first=json_decode($lines[0],true,512,JSON_THROW_ON_ERROR);
            $second=json_decode($lines[1],true,512,JSON_THROW_ON_ERROR);
            self::assertSame($id,$first['context']['request_id']);
            self::assertSame($id,$second['context']['request_id']);
            self::assertSame('[REDACTED]',$first['context']['password']);
            self::assertSame(200,$second['context']['status']);
        } finally {unlink($file);}
    }

    public function testGenericServiceFailureContract(): void
    {
        $id=str_repeat('c',24);
        $response=ApiResponse::finalize(Response::json(['error'=>'Synthetic internal service detail'],503),$id);
        self::assertSame(503,$response->status);
        self::assertSame('no-store',$response->headers['Cache-Control']);
        self::assertSame($id,$response->headers['X-Request-ID']);
        self::assertSame(['error'=>'Internal Server Error','code'=>'internal_error','request_id'=>$id],json_decode($response->body,true,512,JSON_THROW_ON_ERROR));
    }
}
