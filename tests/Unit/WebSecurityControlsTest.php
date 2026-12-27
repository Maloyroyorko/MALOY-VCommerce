<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;
use MaloyVCommerce\Core\Http\{ApiInput,ApiResponse,Request,Response,SecurityHeaders};
use MaloyVCommerce\Core\Logging\Logger;
use PHPUnit\Framework\TestCase;

final class WebSecurityControlsTest extends TestCase{
 public function testBrowserHeaderDefaultsAndRoutePolicies():void{
  $r=SecurityHeaders::apply(new Response('<h1>Fixture</h1>'));
  self::assertSame('nosniff',$r->headers['X-Content-Type-Options']);
  self::assertSame('DENY',$r->headers['X-Frame-Options']);
  self::assertSame('no-referrer',$r->headers['Referrer-Policy']);
  self::assertSame('camera=(), microphone=(), geolocation=()',$r->headers['Permissions-Policy']);
  self::assertStringContainsString("script-src 'self'",$r->headers['Content-Security-Policy']);
  self::assertStringContainsString("frame-ancestors 'none'",$r->headers['Content-Security-Policy']);
  $strict="default-src 'none'; sandbox";$d=SecurityHeaders::apply(new Response('fixture',200,['Content-Type'=>'text/plain','Content-Security-Policy'=>$strict,'Content-Disposition'=>'attachment']));
  self::assertSame($strict,$d->headers['Content-Security-Policy']);self::assertSame('attachment',$d->headers['Content-Disposition']);
  $json=SecurityHeaders::apply(ApiResponse::finalize(Response::json(['error'=>'private fixture detail'],500),str_repeat('a',24)));
  self::assertSame('no-store',$json->headers['Cache-Control']);self::assertStringNotContainsString('private fixture detail',$json->body);
 }
 public function testInputContractWithSyntheticData():void{
  $make=static fn(string $body,string $type='application/json')=>new Request('POST','/fixture',[],['Content-Type'=>$type],$body);
  $ordinary=['display_name'=>"O'Connor & Sons",'city'=>'Dhaka'];
  self::assertSame($ordinary,ApiInput::json($make(json_encode($ordinary,JSON_THROW_ON_ERROR))));
  foreach(['null','[]','true','42','"text"'] as $invalid)self::assertSame(422,ApiInput::json($make($invalid))->status);
  self::assertSame(400,ApiInput::json($make('{'))->status);
  self::assertSame(415,ApiInput::json($make('{}','text/plain'))->status);
  self::assertSame(413,ApiInput::json($make('{"name":"fixture"}'),8)->status);
  self::assertSame('',ApiInput::bearer(new Request('GET','/fixture',[],['Authorization'=>'Bearer fixture'])));
  $token=str_repeat('a',64);self::assertSame($token,ApiInput::bearer(new Request('GET','/fixture',[],['authorization'=>'Bearer '.$token])));
 }
 public function testStructuredLoggingRedactsNestedCredentialsAndBoundsFields():void{
  $file=tempnam(sys_get_temp_dir(),'security-fixture-');
  try{
   (new Logger($file,'debug'))->info('fixture',['Authorization'=>'fixture-secret-1','nested'=>['access_token'=>'fixture-secret-2','code_verifier'=>'fixture-secret-3','document_service_token'=>'fixture-secret-4','Set-Cookie'=>'fixture-secret-5'],'name'=>str_repeat('x',2048),'request_id'=>'fixture']);
   $raw=file_get_contents($file);$record=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
   self::assertStringNotContainsString('fixture-secret-',$raw);
   self::assertSame('[REDACTED]',$record['context']['Authorization']);
   self::assertSame('[REDACTED]',$record['context']['nested']['Set-Cookie']);
   self::assertSame(1024,strlen($record['context']['name']));
   self::assertSame('fixture',$record['context']['request_id']);
  }finally{unlink($file);}
 }
 public function testDeploymentConfigurationGuardrails():void{
  $nginx=file_get_contents(BASE_PATH.'/nginx/default.conf');
  foreach(['server_tokens off;','client_max_body_size 512k;','limit_req_status 429;','limit_conn_status 429;','fastcgi_read_timeout 30s;','location = /index.php','fastcgi_hide_header X-Powered-By;','add_header X-Frame-Options DENY always;','frame-ancestors','internal|resources'] as $expected)self::assertStringContainsString($expected,$nginx);
  $compose=file_get_contents(BASE_PATH.'/docker-compose.yml');
  self::assertStringContainsString('127.0.0.1:8080:80',$compose);
  self::assertStringContainsString("documentnet:\n    driver: bridge\n    internal: true",$compose);
  $env=file_get_contents(BASE_PATH.'/.env.example');self::assertStringContainsString('APP_DEBUG=false',$env);self::assertStringContainsString('OIDC_ENABLED=false',$env);self::assertStringContainsString('CHECKOUT_TEST_PAYMENTS=false',$env);
  self::assertStringContainsString(".env\n",file_get_contents(BASE_PATH.'/.dockerignore'));
  self::assertStringContainsString("!/storage/private/.gitkeep",file_get_contents(BASE_PATH.'/.gitignore'));
 }
}
