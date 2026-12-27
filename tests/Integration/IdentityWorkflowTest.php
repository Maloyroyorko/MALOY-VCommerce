<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\{Database,MigrationRunner};
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\{RegistrationService,RecoveryService,LocalMailbox,SessionService,PasswordService,PermissionService,AccountService};
use MaloyVCommerce\Core\Http\{PermissionMiddleware,Request,Response};
use MaloyVCommerce\Controllers\{AccountController,RecoveryController};
use PHPUnit\Framework\TestCase;

final class IdentityWorkflowTest extends TestCase
{
    private \PDO $pdo;
    private string $mail;
    private array $ids = [];
    private const OLD = 'original-test-password';
    private const NEW = 'replacement-test-password';

    protected function setUp(): void
    {
        if (getenv('DB_INTEGRATION_TESTS') !== '1') self::markTestSkipped('Disposable MySQL required.');
        $this->pdo = (new Database(Config::load(BASE_PATH . '/.env'), new Logger(BASE_PATH . '/storage/logs/test.log', 'error')))->connection();
        (new MigrationRunner($this->pdo, BASE_PATH . '/database/migrations'))->migrate();
        (new RoleSeeder())->run($this->pdo);
        $this->mail = sys_get_temp_dir() . '/vcommerce-mail-' . bin2hex(random_bytes(12));
    }

    protected function tearDown(): void
    {
        foreach ($this->ids as $id) {
            $this->pdo->prepare('DELETE FROM audit_logs WHERE actor_user_id = :id')->execute(['id'=>$id]);
            $this->pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id IS NULL AND action = 'user.registered' AND object_id = :id")->execute(['id'=>(string)$id]);
            $this->pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id'=>$id]);
        }
        if (isset($this->mail) && is_dir($this->mail)) {
            foreach (glob($this->mail . '/*.json') ?: [] as $file) unlink($file);
            rmdir($this->mail);
        }
    }

    private function account(): array
    {
        $email = 'identity-' . bin2hex(random_bytes(8)) . '@example.test';
        self::assertTrue((new RegistrationService($this->pdo))->register($email, self::OLD));
        $q = $this->pdo->prepare('SELECT id FROM users WHERE email = :email');
        $q->execute(['email'=>$email]);
        $id = (int) $q->fetchColumn();
        $this->ids[] = $id;
        return [$email,$id];
    }

    private function recovery(): RecoveryService { return new RecoveryService($this->pdo, new LocalMailbox($this->mail)); }

    private function message(string $email, string $purpose): string
    {
        foreach (glob($this->mail . '/*.json') ?: [] as $file) {
            $data = json_decode(file_get_contents($file), true, 8, JSON_THROW_ON_ERROR);
            if ($data['to'] === $email && $data['purpose'] === $purpose) {
                self::assertSame(0600, fileperms($file) & 0777);
                return $data['token'];
            }
        }
        self::fail('Expected private mail not found');
    }

    private function verified(): array
    {
        [$email,$id] = $this->account();
        $recovery = $this->recovery();
        $recovery->request($email, 'verify');
        self::assertTrue($recovery->consume($this->message($email, 'verify'), 'verify'));
        return [$email,$id];
    }

    public function testRegistrationVerificationAndResetLifecycle(): void
    {
        [$email,$id] = $this->account();
        $r = $this->recovery();
        $s = new SessionService($this->pdo);
        self::assertNull($s->login($email, self::OLD));
        $q = $this->pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE action = 'user.registered' AND object_id = :id");
        $q->execute(['id'=>(string)$id]);
        self::assertSame(1, (int)$q->fetchColumn());
        $r->request($email, 'verify');
        $verify = $this->message($email, 'verify');
        $q = $this->pdo->prepare('SELECT token_hash FROM email_verification_tokens WHERE user_id = :id');
        $q->execute(['id'=>$id]);
        self::assertSame(hash('sha256', $verify), $q->fetchColumn());
        $r->request($email, 'verify');
        self::assertCount(1, glob($this->mail . '/*.json'));
        self::assertTrue($r->consume($verify, 'verify'));
        self::assertFalse($r->consume($verify, 'verify'));
        $token = $s->login($email, self::OLD);
        self::assertIsString($token);
        $r->request($email, 'reset');
        $reset = $this->message($email, 'reset');
        $q = $this->pdo->prepare('SELECT token_hash FROM password_reset_tokens WHERE user_id = :id');
        $q->execute(['id'=>$id]);
        self::assertSame(hash('sha256', $reset), $q->fetchColumn());
        self::assertTrue($r->consume($reset, 'reset', self::NEW));
        self::assertFalse($r->consume($reset, 'reset', self::OLD));
        self::assertNull($s->authenticate($token));
        self::assertNull($s->login($email, self::OLD));
        self::assertIsString($s->login($email, self::NEW));
        $events = (new AccountService($this->pdo))->audit($id);
        self::assertContains('user.email_verified', array_column($events,'action'));
        self::assertContains('user.password_reset', array_column($events,'action'));
        self::assertStringNotContainsString($reset, json_encode($events));
    }

    public function testExpiryAndGenericResponse(): void
    {
        [$email,$id] = $this->account();
        $r = $this->recovery();
        $ctl = new RecoveryController($r);
        $request = static fn(string $address): Request => new Request('POST','/',[],['Content-Type'=>'application/json'],json_encode(['email'=>$address]));
        $known = $ctl->issue($request($email), 'verify');
        $unknown = $ctl->issue($request('unknown-' . $email), 'verify');
        self::assertSame(202, $known->status);
        self::assertSame($known->body, $unknown->body);
        $token = $this->message($email,'verify');
        $this->pdo->prepare('UPDATE email_verification_tokens SET expires_at = CURRENT_TIMESTAMP - INTERVAL 1 SECOND WHERE user_id = :id')->execute(['id'=>$id]);
        self::assertFalse($r->consume($token,'verify'));
        self::assertFalse($r->consume($token,'reset',self::NEW));
        self::assertNull((new SessionService($this->pdo))->login($email,self::OLD));
        self::assertCount(1, glob($this->mail . '/*.json'));
    }

    public function testResetExpiryAndNewRequestRevokesPriorToken(): void
    {
        [$email,$id] = $this->verified();
        $r = $this->recovery();
        $r->request($email,'reset');
        $old = $this->message($email,'reset');
        $this->pdo->prepare('UPDATE password_reset_tokens SET expires_at=CURRENT_TIMESTAMP - INTERVAL 1 SECOND, created_at=CURRENT_TIMESTAMP - INTERVAL 61 SECOND WHERE user_id=:id')->execute(['id'=>$id]);
        self::assertFalse($r->consume($old,'reset',self::NEW));
        $r->request($email,'reset');
        $new = null;
        foreach (glob($this->mail . '/*.json') ?: [] as $file) {
            $data = json_decode(file_get_contents($file),true);
            if ($data['purpose'] === 'reset' && $data['token'] !== $old) $new = $data['token'];
        }
        self::assertIsString($new);
        self::assertFalse($r->consume($old,'reset',self::NEW));
        self::assertTrue($r->consume($new,'reset',self::NEW));
        self::assertFalse($r->consume($new,'reset',self::OLD));
    }

    public function testPasswordChangeInvalidatesOutstandingReset(): void
    {
        [$email,$id] = $this->verified();
        $r = $this->recovery();
        $r->request($email,'reset');
        $reset = $this->message($email,'reset');
        $session = (new SessionService($this->pdo))->login($email,self::OLD);
        self::assertIsString($session);
        self::assertTrue((new PasswordService($this->pdo))->change($session,self::OLD,self::NEW));
        self::assertFalse($r->consume($reset,'reset',self::OLD));
    }

    public function testProfileAddressOwnershipAndDefault(): void
    {
        [, $a] = $this->verified();
        [, $b] = $this->verified();
        $svc = new AccountService($this->pdo);
        $svc->updateProfile($a, ['display_name'=>'Alice','date_of_birth'=>'2000-01-01']);
        self::assertSame('Alice',$svc->profile($a)['display_name']);
        self::assertNull($svc->profile($b)['display_name']);
        $address = ['label'=>'home','recipient_name'=>'Alice','phone'=>'12345','address_line_1'=>'Test Street','city'=>'Dhaka','country_code'=>'BD','is_default'=>true];
        $one = $svc->saveAddress($a,null,$address);
        $two = $svc->saveAddress($a,null,$address);
        self::assertIsInt($one);
        self::assertIsInt($two);
        self::assertCount(2,$svc->addresses($a));
        self::assertSame([0,1],array_map('intval',array_column($svc->addresses($a),'is_default')));
        self::assertSame([], $svc->addresses($b));
        self::assertNull($svc->saveAddress($b,$one,$address));
        self::assertFalse($svc->deleteAddress($b,$one));
        self::assertSame($one,$svc->saveAddress($a,$one,$address));
        self::assertTrue($svc->deleteAddress($a,$two));
        self::assertCount(1,$svc->addresses($a));
        $svc->updateProfile($a,[]);
        self::assertNull($svc->profile($a)['display_name']);
    }

    public function testPermissionMiddlewareAndSessionOwnership(): void
    {
        [$email,$a] = $this->verified();
        [$other,$b] = $this->verified();
        $s = new SessionService($this->pdo);
        $svc = new AccountService($this->pdo);
        $p = new PermissionService($this->pdo);
        $mw = new PermissionMiddleware($s,$p);
        $token = $s->login($email,self::OLD);
        $otherToken = $s->login($other,self::OLD);
        self::assertIsString($token);
        self::assertIsString($otherToken);
        $request = new Request('GET','/',[],['Authorization'=>'Bearer ' . $token]);
        $next = static fn(Request $r,int $id): Response => Response::json(['id'=>$id]);
        self::assertSame(401,$mw->handle(new Request('GET','/'),'profile.own',$next)->status);
        self::assertSame(403,$mw->handle($request,'admin.summary',$next)->status);
        self::assertSame(403,$mw->handle($request,'unknown.permission',$next)->status);
        self::assertSame(['id'=>$a],json_decode($mw->handle($request,'profile.own',$next)->body,true));
        $this->pdo->prepare("INSERT INTO user_roles (user_id,role_id) SELECT :id,id FROM roles WHERE name='administrator'")->execute(['id'=>$a]);
        self::assertSame(200,$mw->handle($request,'admin.summary',$next)->status);
        $sessions = $svc->sessions($a);
        self::assertCount(1,$sessions);
        self::assertArrayNotHasKey('session_token_hash',$sessions[0]);
        $id = (int)$sessions[0]['id'];
        self::assertFalse($svc->revokeSession($b,$id));
        self::assertSame($a,$s->authenticate($token));
        self::assertTrue($svc->revokeSession($a,$id));
        self::assertNull($s->authenticate($token));
        self::assertSame($b,$s->authenticate($otherToken));
        self::assertContains('session.revoked',array_column($svc->audit($a),'action'));
    }
}
