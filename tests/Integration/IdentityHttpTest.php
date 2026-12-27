<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../Support/ApiResponseAssertions.php';

final class IdentityHttpTest extends TestCase
{
    public function testRealHttpIdentityWorkflow(): void
    {
        if (getenv('DB_INTEGRATION_TESTS') !== '1') self::markTestSkipped('Disposable MySQL required.');
        $pdo = (new Database(Config::load(BASE_PATH . '/.env'), new Logger(BASE_PATH . '/storage/logs/test.log','error')))->connection();
        (new MigrationRunner($pdo, BASE_PATH . '/database/migrations'))->migrate();
        (new RoleSeeder())->run($pdo);
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertIsResource($socket);
        $host = stream_socket_get_name($socket,false);
        fclose($socket);
        $log = tempnam(sys_get_temp_dir(),'vcommerce-http-');
        $proc = proc_open([PHP_BINARY,'-S',$host,'-t',BASE_PATH . '/public'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,BASE_PATH);
        self::assertIsResource($proc);
        fclose($pipes[0]);
        $email = 'http-' . bin2hex(random_bytes(8)) . '@example.test';
        $password = 'http-original-test-password';
        $mail = BASE_PATH . '/storage/private/mail';
        $call = static function(string $method,string $path,?array $data=null,?string $token=null) use ($host): array {
            $headers = "Content-Type: application/json\r\n";
            if ($token !== null) $headers .= "Authorization: Bearer " . $token . "\r\n";
            $context = stream_context_create(['http'=>['method'=>$method,'header'=>$headers,'content'=>$data === null ? '' : json_encode($data, JSON_THROW_ON_ERROR),'ignore_errors'=>true,'timeout'=>10,'follow_location'=>0]]);
            $body = file_get_contents('http://' . $host . $path,false,$context);
            $responseHeaders = http_get_last_response_headers();
            $status = (int) explode(' ', $responseHeaders[0] ?? '',3)[1];
            return [$status, json_decode($body ?: '',true), $body, $responseHeaders];
        };
        try {
            $ready = false;
            for ($i=0;$i<50;$i++) {
                $probe = @stream_socket_client('tcp://' . $host,$errno,$errstr,0.1);
                if (is_resource($probe)) { fclose($probe); $ready = true; break; }
                usleep(100000);
            }
            self::assertTrue($ready);
            self::assertSame(200,$call('GET','/health/live')[0]);
            self::assertSame(200,$call('GET','/health/ready')[0]);
            self::assertSame(200,$call('GET','/account.html')[0]);
            [$status,,$home,$homeHeaders]=$call('GET','/');
            self::assertSame(200,$status);self::assertStringContainsString('MALOY VCommerce',$home);
            $homeHeaderText=strtolower(implode("\n",$homeHeaders));
            self::assertStringContainsString('x-frame-options: deny',$homeHeaderText);
            self::assertStringContainsString('x-content-type-options: nosniff',$homeHeaderText);
            self::assertStringContainsString('referrer-policy: no-referrer',$homeHeaderText);
            self::assertStringContainsString("frame-ancestors 'none'",$homeHeaderText);
            self::assertStringNotContainsString('x-powered-by:',$homeHeaderText);
            [$status,$meta,,$headers]=$call('GET','/api/v1/meta');
            self::assertSame(200,$status);self::assertSame('1',$meta['api_version']);
            $headerText=strtolower(implode("\n",$headers));
            self::assertStringContainsString('x-api-version: 1',$headerText);
            self::assertMatchesRegularExpression('/x-request-id: [0-9a-f]{24}/',$headerText);
            [$status,$missing,,$headers]=$call('GET','/api/v1/not-found');
            self::assertSame(404,$status);self::assertSame('not_found',$missing['code']);
            self::assertStringContainsString('x-request-id: '.$missing['request_id'],strtolower(implode("\n",$headers)));
            [$status,$wrong,,$headers]=$call('POST','/api/v1/meta');
            self::assertSame(405,$status);self::assertSame('method_not_allowed',$wrong['code']);
            self::assertStringContainsString('allow: get',strtolower(implode("\n",$headers)));
            [$status,$denied,,$headers]=$call('GET','/api/v1/profile');
            self::assertSame(401,$status);self::assertSame('authentication_required',$denied['code']);
            self::assertStringContainsString('www-authenticate: bearer',strtolower(implode("\n",$headers)));
            self::assertStringContainsString('cache-control: no-store',strtolower(implode("\n",$headers)));
            self::assertStringContainsString('x-frame-options: deny',strtolower(implode("\n",$headers)));
            self::assertStringNotContainsString('set-cookie:',strtolower(implode("\n",$headers)));
            self::assertSame(202,$call('POST','/api/v1/auth/register',['email'=>$email,'password'=>$password])[0]);
            self::assertSame(401,$call('POST','/api/v1/auth/login',['email'=>$email,'password'=>$password])[0]);
            self::assertSame(202,$call('POST','/api/v1/auth/verify/request',['email'=>$email])[0]);
            $verification = null;
            foreach (glob($mail . '/*.json') ?: [] as $file) {
                $message = json_decode(file_get_contents($file),true);
                if ($message['to'] === $email && $message['purpose'] === 'verify') $verification = $message['token'];
            }
            self::assertIsString($verification);
            self::assertSame(204,$call('POST','/api/v1/auth/verify/confirm',['token'=>$verification])[0]);
            [$status,$login] = $call('POST','/api/v1/auth/login',['email'=>$email,'password'=>$password]);
            self::assertSame(200,$status);
            self::assertSame(['access_token','token_type','expires_in'],array_keys($login));
            self::assertSame('Bearer',$login['token_type']);
            self::assertSame(28800,$login['expires_in']);
            \MaloyVCommerce\Tests\Support\ApiResponseAssertions::closed('Token',$login);
            $token = $login['access_token'];
            self::assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/',$token);
            $q=$pdo->prepare('SELECT id,password_hash FROM users WHERE email=?');$q->execute([$email]);$row=$q->fetch();
            self::assertTrue(password_verify($password,$row['password_hash']));
            self::assertNotSame($password,$row['password_hash']);
            $q=$pdo->prepare('SELECT session_token_hash FROM user_sessions WHERE user_id=?');$q->execute([$row['id']]);
            self::assertSame(hash('sha256',$token),$q->fetchColumn());
            self::assertSame(401,$call('GET','/api/v1/profile',null,'fixture')[0]);
            self::assertSame(401,$call('GET','/api/v1/profile',null,str_repeat('0',64))[0]);
            self::assertSame(403,$call('GET','/api/v1/admin/dashboard',null,$token)[0]);
            self::assertSame(422,$call('PUT','/api/v1/profile',['display_name'=>123],$token)[0]);
            self::assertSame(401,$call('GET','/api/v1/profile')[0]);
            self::assertSame(403,$call('GET','/api/v1/admin/summary',null,$token)[0]);
            $ordinary="O'Connor & Sons";
            self::assertSame(204,$call('PUT','/api/v1/profile',['display_name'=>$ordinary],$token)[0]);
            [$status,$profile,,$profileHeaders]=$call('GET','/api/v1/profile',null,$token);
            self::assertSame(200,$status);self::assertSame($ordinary,$profile['display_name']);
            self::assertStringContainsString('cache-control: no-store',strtolower(implode("\n",$profileHeaders)));
            self::assertArrayNotHasKey('password_hash',$profile);
            self::assertArrayNotHasKey('session_token_hash',$profile);
            \MaloyVCommerce\Tests\Support\ApiResponseAssertions::closed('Profile',$profile);
            self::assertSame(['display_name','phone','date_of_birth'],array_keys($profile));
            self::assertNull($profile['phone']);self::assertNull($profile['date_of_birth']);
            self::assertSame(422,$call('PUT','/api/v1/profile',['display_name'=>'Fixture','reference_label'=>'Fixture'],$token)[0]);
            self::assertSame($profile,$call('GET','/api/v1/profile',null,$token)[1]);
            self::assertSame(422,$call('GET','/api/v1/catalogue/products?limit=51')[0]);
            $address = ['label'=>'home','recipient_name'=>'HTTP fixture','phone'=>'12345','address_line_1'=>'Test Street','city'=>'Dhaka','country_code'=>'BD','is_default'=>true];
            [$status,$created] = $call('POST','/api/v1/addresses',$address,$token);
            self::assertSame(201,$status);
            $address['id'] = $created['id'];
            self::assertSame(204,$call('PUT','/api/v1/addresses',$address,$token)[0]);
            self::assertCount(1,$call('GET','/api/v1/addresses',null,$token)[1]['addresses']);
            self::assertSame(204,$call('DELETE','/api/v1/addresses',['id'=>$address['id']],$token)[0]);
            self::assertSame([],$call('GET','/api/v1/addresses',null,$token)[1]['addresses']);
            self::assertSame(204,$call('DELETE','/api/v1/profile',null,$token)[0]);
            self::assertNull($call('GET','/api/v1/profile',null,$token)[1]['display_name']);
            [$status,$second] = $call('POST','/api/v1/auth/login',['email'=>$email,'password'=>$password]);
            self::assertSame(200,$status);
            [$status,$list] = $call('GET','/api/v1/sessions',null,$token);
            self::assertSame(200,$status);
            self::assertCount(2,$list['sessions']);
            self::assertSame(204,$call('POST','/api/v1/sessions/revoke',['id'=>(int)$list['sessions'][0]['id']],$token)[0]);
            self::assertSame(401,$call('GET','/api/v1/auth/session',null,$second['access_token'])[0]);
            self::assertSame(200,$call('GET','/api/v1/audit',null,$token)[0]);
            self::assertSame(204,$call('POST','/api/v1/auth/password',['current_password'=>$password,'new_password'=>'http-replacement-test-password'],$token)[0]);
            self::assertSame(401,$call('GET','/api/v1/profile',null,$token)[0]);
            self::assertSame(202,$call('POST','/api/v1/auth/reset/request',['email'=>$email])[0]);
            $reset = null;
            foreach (glob($mail . '/*.json') ?: [] as $file) {
                $message = json_decode(file_get_contents($file),true);
                if ($message['to'] === $email && $message['purpose'] === 'reset') $reset = $message['token'];
            }
            self::assertIsString($reset);
            self::assertSame(204,$call('POST','/api/v1/auth/reset/confirm',['token'=>$reset,'new_password'=>'http-final-test-password'])[0]);
            [$status,$login] = $call('POST','/api/v1/auth/login',['email'=>$email,'password'=>'http-final-test-password']);
            self::assertSame(200,$status);
            self::assertSame(204,$call('POST','/api/v1/auth/logout',null,$login['access_token'])[0]);
            self::assertSame(401,$call('GET','/api/v1/profile',null,$login['access_token'])[0]);
            [$status,$expiring]=$call('POST','/api/v1/auth/login',['email'=>$email,'password'=>'http-final-test-password']);
            self::assertSame(200,$status);
            $pdo->prepare('UPDATE user_sessions SET expires_at=CURRENT_TIMESTAMP-INTERVAL 1 SECOND WHERE session_token_hash=?')->execute([hash('sha256',$expiring['access_token'])]);
            self::assertSame(401,$call('GET','/api/v1/auth/session',null,$expiring['access_token'])[0]);
            // Seed only disposable active sessions; a real login must retain at most ten.
            $oldest=bin2hex(random_bytes(32));
            $insert=$pdo->prepare('INSERT INTO user_sessions(user_id,session_token_hash,expires_at) VALUES(?,?,CURRENT_TIMESTAMP+INTERVAL 8 HOUR)');
            $insert->execute([$row['id'],hash('sha256',$oldest)]);
            for($i=1;$i<10;$i++)$insert->execute([$row['id'],hash('sha256',bin2hex(random_bytes(32)))]);
            [$status,$quotaLogin]=$call('POST','/api/v1/auth/login',['email'=>$email,'password'=>'http-final-test-password']);
            self::assertSame(200,$status);
            $q=$pdo->prepare('SELECT COUNT(*) FROM user_sessions WHERE user_id=? AND revoked_at IS NULL AND expires_at>CURRENT_TIMESTAMP');$q->execute([$row['id']]);
            self::assertSame(10,(int)$q->fetchColumn());
            self::assertSame(401,$call('GET','/api/v1/auth/session',null,$oldest)[0]);
            self::assertSame(200,$call('GET','/api/v1/auth/session',null,$quotaLogin['access_token'])[0]);
        } finally {
            proc_terminate($proc);
            proc_close($proc);
            unlink($log);
            foreach (glob($mail . '/*.json') ?: [] as $file) {
                $data = json_decode(file_get_contents($file),true);
                if (($data['to'] ?? '') === $email) unlink($file);
            }
            $q = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $q->execute(['email'=>$email]);
            $id = $q->fetchColumn();
            if ($id !== false) {
                $pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id = :id')->execute(['id'=>$id]);
                $pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id IS NULL AND action='user.registered' AND object_id=:id")->execute(['id'=>(string)$id]);
                $pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$id]);
            }
        }
    }
}
