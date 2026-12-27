<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Services\Oidc\{Provider,SigningKey};
use PHPUnit\Framework\TestCase;

final class OidcHttpTest extends TestCase {
 public function testRealLocalProvider():void{
  if(getenv('DB_INTEGRATION_TESTS')!=='1')self::markTestSkipped('Disposable MySQL required.');
  $pdo=(new Database(Config::load(BASE_PATH.'/.env'),new Logger(BASE_PATH.'/storage/logs/test.log','error')))->connection();
  (new MigrationRunner($pdo,BASE_PATH.'/database/migrations'))->migrate();(new RoleSeeder())->run($pdo);
  $email='oidc-'.bin2hex(random_bytes(8)).'@example.test';$password='local-test-password-long';
  (new RegistrationService($pdo))->register($email,$password);
  $q=$pdo->prepare("UPDATE users SET status='active',email_verified_at=CURRENT_TIMESTAMP WHERE email=?");$q->execute([$email]);
  $q=$pdo->prepare('SELECT id FROM users WHERE email=?');$q->execute([$email]);$user=(int)$q->fetchColumn();
  $pdo->prepare('UPDATE user_profiles SET display_name=? WHERE user_id=?')->execute(['OIDC Fixture',$user]);
  $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);self::assertIsResource($socket);$host=stream_socket_get_name($socket,false);fclose($socket);
  $issuer='http://'.$host;$callback=$issuer.'/oidc-callback.html';
  $key=BASE_PATH.'/storage/private/oidc-signing.pem';$created=!file_exists($key);if($created)SigningKey::create($key);
  $beforeE=getenv('OIDC_ENABLED');$beforeI=getenv('OIDC_ISSUER');$beforeEnv=getenv('APP_ENV');
  putenv('OIDC_ENABLED=true');putenv('OIDC_ISSUER='.$issuer);putenv('APP_ENV=testing');
  $log=tempnam(sys_get_temp_dir(),'oidc-http-');$proc=proc_open([PHP_BINARY,'-S',$host,'-t',BASE_PATH.'/public'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH);
  try{
   self::assertIsResource($proc);fclose($pipes[0]);
   $ready=false;for($i=0;$i<50;$i++){$s=@stream_socket_client('tcp://'.$host,$errno,$errstr,0.1);if(is_resource($s)){fclose($s);$ready=true;break;}usleep(100000);}self::assertTrue($ready);
   $call=static function(string $method,string $path,?array $data=null,?string $token=null,bool $form=false)use($issuer):array{
    $headers='Content-Type: '.($form?'application/x-www-form-urlencoded':'application/json')."\r\nOrigin: ".$issuer."\r\n";
    if($token!==null)$headers.='Authorization: Bearer '.$token."\r\n";
    $body=$data===null?'':($form?http_build_query($data):json_encode($data,JSON_THROW_ON_ERROR));
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>$headers,'content'=>$body,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>10]]);
    $body=file_get_contents($issuer.$path,false,$ctx);$headers=http_get_last_response_headers();
    return [(int)explode(' ',$headers[0]??'',3)[1],json_decode($body?:'',true),$body,$headers];
   };
   [$status,$discovery]=$call('GET','/.well-known/openid-configuration');self::assertSame(200,$status);self::assertSame($issuer,$discovery['issuer']);self::assertSame(['S256'],$discovery['code_challenge_methods_supported']);
   [$status,$jwks]=$call('GET','/oidc/jwks');self::assertSame(200,$status);self::assertSame('RS256',$jwks['keys'][0]['alg']);self::assertArrayNotHasKey('d',$jwks['keys'][0]);
   [$status,$login]=$call('POST','/api/v1/auth/login',['email'=>$email,'password'=>$password]);self::assertSame(200,$status);$session=$login['access_token'];
   $request=static function(string $scope):array{
    $v=SigningKey::b64(random_bytes(32));return [$v,['client_id'=>Provider::CLIENT,'redirect_uri'=>'','response_type'=>'code','scope'=>$scope,'state'=>SigningKey::b64(random_bytes(32)),'nonce'=>SigningKey::b64(random_bytes(32)),'code_challenge'=>SigningKey::b64(hash('sha256',$v,true)),'code_challenge_method'=>'S256']];
   };
   [$verifier,$auth]=$request('openid profile email');$auth['redirect_uri']=$callback;
   self::assertSame(400,$call('GET','/oidc/authorize?'.http_build_query(array_replace($auth,['scope'=>'openid invalid'])))[0]);
   [$status,,$html]=$call('GET','/oidc/authorize?'.http_build_query($auth));self::assertSame(200,$status);self::assertStringContainsString('Sign in and allow',$html);
   self::assertSame(401,$call('POST','/oidc/authorize',$auth+['approve'=>true])[0]);
   [$status,$denied]=$call('POST','/oidc/authorize',$auth+['approve'=>false],$session);self::assertSame(200,$status);parse_str(parse_url($denied['redirect_uri'],PHP_URL_QUERY),$deny);self::assertSame('access_denied',$deny['error']);self::assertSame($auth['state'],$deny['state']);
   [$status,$accepted]=$call('POST','/oidc/authorize',$auth+['approve'=>true],$session);self::assertSame(200,$status);parse_str(parse_url($accepted['redirect_uri'],PHP_URL_QUERY),$result);self::assertSame($auth['state'],$result['state']);self::assertSame($issuer,$result['iss']);
   $exchange=['grant_type'=>'authorization_code','client_id'=>Provider::CLIENT,'redirect_uri'=>$callback,'code'=>$result['code'],'code_verifier'=>$verifier];
   self::assertSame(400,$call('POST','/oidc/token',array_replace($exchange,['code_verifier'=>SigningKey::b64(random_bytes(32))]),null,true)[0]);
   [$status,$tokens,,$headers]=$call('POST','/oidc/token',$exchange,null,true);self::assertSame(200,$status);self::assertSame(300,$tokens['expires_in']);self::assertSame('openid profile email',$tokens['scope']);self::assertStringContainsString('cache-control: no-store',strtolower(implode("\n",$headers)));
   $decode=static fn(string $s)=>base64_decode(strtr($s,'-_','+/'),true);
   [$h,$payload,$signature]=explode('.',$tokens['id_token']);$head=json_decode($decode($h),true);$claims=json_decode($decode($payload),true);
   self::assertSame($jwks['keys'][0]['kid'],$head['kid']);self::assertSame('RS256',$head['alg']);self::assertSame((string)$user,$claims['sub']);self::assertSame($issuer,$claims['iss']);self::assertSame(Provider::CLIENT,$claims['aud']);self::assertSame($auth['nonce'],$claims['nonce']);self::assertGreaterThan(time(),$claims['exp']);
   $private=openssl_pkey_get_private(file_get_contents($key));$pub=openssl_pkey_get_details($private)['key'];self::assertSame(1,openssl_verify($h.'.'.$payload,$decode($signature),$pub,OPENSSL_ALGO_SHA256));
   self::assertSame(400,$call('POST','/oidc/token',$exchange,null,true)[0]);
   [$status,$info]=$call('GET','/oidc/userinfo',null,$tokens['access_token']);self::assertSame(200,$status);self::assertSame(['sub'=>(string)$user,'email'=>$email,'email_verified'=>true,'name'=>'OIDC Fixture'],$info);
   self::assertSame(401,$call('GET','/api/v1/profile',null,$tokens['access_token'])[0]);self::assertSame(401,$call('GET','/oidc/userinfo',null,$session)[0]);
   [$v2,$a2]=$request('openid');$a2['redirect_uri']=$callback;
   [$status,$accepted]=$call('POST','/oidc/authorize',$a2+['approve'=>true],$session);self::assertSame(200,$status);parse_str(parse_url($accepted['redirect_uri'],PHP_URL_QUERY),$r2);
   [$status,$limited]=$call('POST','/oidc/token',['grant_type'=>'authorization_code','client_id'=>Provider::CLIENT,'redirect_uri'=>$callback,'code'=>$r2['code'],'code_verifier'=>$v2],null,true);self::assertSame(200,$status);
   self::assertSame(['sub'=>(string)$user],$call('GET','/oidc/userinfo',null,$limited['access_token'])[1]);
   [$status,$grants]=$call('GET','/oidc/consents',null,$session);self::assertSame(200,$status);self::assertCount(2,$grants['grants']);
   self::assertSame(204,$call('POST','/oidc/consents/revoke',null,$session)[0]);self::assertSame(401,$call('GET','/oidc/userinfo',null,$tokens['access_token'])[0]);
   [$v3,$a3]=$request('openid');$a3['redirect_uri']=$callback;[$status,$accepted]=$call('POST','/oidc/authorize',$a3+['approve'=>true],$session);self::assertSame(200,$status);parse_str(parse_url($accepted['redirect_uri'],PHP_URL_QUERY),$r3);
   self::assertSame(204,$call('POST','/api/v1/auth/logout',null,$session)[0]);
   self::assertSame(400,$call('POST','/oidc/token',['grant_type'=>'authorization_code','client_id'=>Provider::CLIENT,'redirect_uri'=>$callback,'code'=>$r3['code'],'code_verifier'=>$v3],null,true)[0]);
  }finally{
   if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}if(is_file($log))unlink($log);if($created&&is_file($key))unlink($key);
   foreach(['OIDC_ENABLED'=>$beforeE,'OIDC_ISSUER'=>$beforeI,'APP_ENV'=>$beforeEnv] as $k=>$value)putenv($value===false?$k:$k.'='.$value);
   $pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id=?')->execute([$user]);$pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id IS NULL AND action='user.registered' AND object_id=?")->execute([(string)$user]);$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
  }
 }
}
