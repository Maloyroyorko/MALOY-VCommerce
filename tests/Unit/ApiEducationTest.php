<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;

use MaloyVCommerce\Core\Http\{ApiInput,ApiResponse,Request,Response};
use MaloyVCommerce\Tests\Support\ApiResponseAssertions;
use PHPUnit\Framework\TestCase;

final class ApiEducationTest extends TestCase
{
    public function testSyntheticProfileContract(): void
    {
        $fixture=['display_name'=>'Fixture Studio','phone'=>null,'date_of_birth'=>null];
        ApiInput::allowFields($fixture,['display_name','phone','date_of_birth']);
        $request=new Request('POST','/fixture',[],['Content-Type'=>'application/json'],json_encode($fixture,JSON_THROW_ON_ERROR));
        self::assertSame($fixture,ApiInput::json($request));
        ApiResponseAssertions::closed('Profile',$fixture);
    }

    public function testUtf8BodyByteBoundary(): void
    {
        $fixture=['display_name'=>'বাংলা Studio'];
        $body=json_encode($fixture,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $request=new Request('POST','/fixture',[],['Content-Type'=>'application/json'],$body);
        self::assertSame($fixture,ApiInput::json($request,strlen($body)));
        $rejected=ApiInput::json($request,strlen($body)-1);
        self::assertInstanceOf(Response::class,$rejected);
        self::assertSame(413,$rejected->status);
    }

    public function testRateLimitResponseContract(): void
    {
        $id=str_repeat('d',24);
        $fixture=new Response('{"error":"Rate limit reached."}',429,['Retry-After'=>'30']);
        $response=ApiResponse::finalize($fixture,$id);
        self::assertSame(429,$response->status);
        self::assertSame('30',$response->headers['Retry-After']);
        self::assertSame('no-store',$response->headers['Cache-Control']);
        self::assertSame($id,$response->headers['X-Request-ID']);
        self::assertSame(['error'=>'Rate limit reached.','code'=>'rate_limited','request_id'=>$id],json_decode($response->body,true,512,JSON_THROW_ON_ERROR));
    }

    public function testMetadataResponseContract(): void
    {
        $id=str_repeat('e',24);
        $fixture=['name'=>'Synthetic fixture','api_version'=>'1','release'=>'fixture','currency'=>'BDT'];
        $response=ApiResponse::finalize(Response::json($fixture),$id);
        self::assertSame(200,$response->status);
        self::assertSame('1',$response->headers['X-API-Version']);
        self::assertSame($id,$response->headers['X-Request-ID']);
        self::assertSame('no-store',$response->headers['Cache-Control']);
        self::assertSame($fixture,json_decode($response->body,true,512,JSON_THROW_ON_ERROR));
        ApiResponseAssertions::closed('Meta',$fixture);
    }
}
