<?php
declare(strict_types=1);

namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Controllers\PasswordController;
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Database\MigrationRunner;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\PasswordService;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Services\Auth\SessionService;
use PHPUnit\Framework\TestCase;

final class PasswordServiceTest extends TestCase
{
    private \PDO $pdo;
    private array $ids = [];
    private string $email;
    private int $id;
    private const OLD = 'original-test-password';
    private const NEW = 'replacement-test-password';

    protected function setUp(): void
    {
        if (getenv('DB_INTEGRATION_TESTS') !== '1') {
            self::markTestSkipped('Disposable MySQL integration database required.');
        }
        $this->pdo = (new Database(Config::load(BASE_PATH . '/.env'),
            new Logger(BASE_PATH . '/storage/logs/test.log', 'error')))->connection();
        (new MigrationRunner($this->pdo, BASE_PATH . '/database/migrations'))->migrate();
        (new RoleSeeder())->run($this->pdo);
        [$this->email, $this->id] = $this->account();
    }

    private function account(): array
    {
        $email = 'password-' . bin2hex(random_bytes(8)) . '@example.test';
        (new RegistrationService($this->pdo))->register($email, self::OLD);
        $query = $this->pdo->prepare('SELECT id FROM users WHERE email = :email');
        $query->execute(['email' => $email]);
        $id = (int) $query->fetchColumn();
        $this->ids[] = $id;
        $this->pdo->prepare("UPDATE users SET status = 'active', email_verified_at = CURRENT_TIMESTAMP WHERE id = :id")
            ->execute(['id' => $id]);
        return [$email, $id];
    }

    protected function tearDown(): void
    {
        foreach ($this->ids as $id) {
            $this->pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id = :id")->execute(['id' => $id]);
            $this->pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id IS NULL AND action = 'user.registered' AND object_id = :id")->execute(['id' => (string) $id]);
            $this->pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
        }
    }

    private function token(SessionService $sessions, ?string $email = null): string
    {
        $token = $sessions->login($email ?? $this->email, self::OLD);
        self::assertIsString($token);
        return $token;
    }

    public function testChangeHashesPasswordRevokesAllOwnSessionsAndLeavesOtherAccountUntouched(): void
    {
        $sessions = new SessionService($this->pdo);
        $first = $this->token($sessions);
        $second = $this->token($sessions);
        [$otherEmail, $otherId] = $this->account();
        $other = $this->token($sessions, $otherEmail);
        $service = new PasswordService($this->pdo);
        self::assertTrue($service->change($first, self::OLD, self::NEW));
        self::assertNull($sessions->authenticate($first));
        self::assertNull($sessions->authenticate($second));
        self::assertSame($otherId, $sessions->authenticate($other));
        self::assertNull($sessions->login($this->email, self::OLD));
        self::assertIsString($sessions->login($this->email, self::NEW));
        self::assertIsString($sessions->login($otherEmail, self::OLD));
        $query = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $query->execute(['id' => $this->id]);
        $hash = $query->fetchColumn();
        self::assertIsString($hash);
        self::assertNotSame(self::NEW, $hash);
        self::assertTrue(password_verify(self::NEW, $hash));
        self::assertFalse(password_verify(self::OLD, $hash));
        $audit = $this->pdo->prepare("SELECT object_id, metadata FROM audit_logs WHERE actor_user_id = :id AND action = 'user.password_changed'");
        $audit->execute(['id' => $this->id]);
        $rows = $audit->fetchAll(\PDO::FETCH_ASSOC);
        self::assertCount(1, $rows);
        self::assertSame((string) $this->id, $rows[0]['object_id']);
        self::assertNull($rows[0]['metadata']);
        self::assertFalse($service->change($first, self::NEW, self::OLD));
    }

    public function testWrongCurrentPasswordDoesNotChangePasswordOrRevokeSession(): void
    {
        $sessions = new SessionService($this->pdo);
        $token = $this->token($sessions);
        $service = new PasswordService($this->pdo);
        self::assertFalse($service->change($token, 'incorrect-test-password', self::NEW));
        self::assertSame($this->id, $sessions->authenticate($token));
        self::assertNull($sessions->login($this->email, self::NEW));
        self::assertIsString($sessions->login($this->email, self::OLD));
        $query = $this->pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE actor_user_id = :id AND action = 'user.password_changed'");
        $query->execute(['id' => $this->id]);
        self::assertSame(0, (int) $query->fetchColumn());
    }

    public function testExpiredRevokedAndSuspendedSessionsCannotChangePassword(): void
    {
        $sessions = new SessionService($this->pdo);
        $service = new PasswordService($this->pdo);
        $expired = $this->token($sessions);
        $this->pdo->prepare('UPDATE user_sessions SET expires_at = CURRENT_TIMESTAMP - INTERVAL 1 SECOND WHERE user_id = :id')
            ->execute(['id' => $this->id]);
        self::assertFalse($service->change($expired, self::OLD, self::NEW));
        $revoked = $this->token($sessions);
        self::assertTrue($sessions->logout($revoked));
        self::assertFalse($service->change($revoked, self::OLD, self::NEW));
        $active = $this->token($sessions);
        $this->pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = :id")->execute(['id' => $this->id]);
        self::assertFalse($service->change($active, self::OLD, self::NEW));
        self::assertFalse($service->change(str_repeat('0', 64), self::OLD, self::NEW));
    }

    public function testControllerValidationAndSuccessfulChange(): void
    {
        $sessions = new SessionService($this->pdo);
        $token = $this->token($sessions);
        $controller = new PasswordController(new PasswordService($this->pdo));
        $headers = ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'];
        $body = static fn(string $current, string $new): string => json_encode(
            ['current_password' => $current, 'new_password' => $new], JSON_THROW_ON_ERROR);
        self::assertSame(401, $controller->change(new Request('POST', '/'))->status);
        self::assertSame(415, $controller->change(new Request('POST', '/', [], ['Authorization' => 'Bearer ' . $token]))->status);
        self::assertSame(413, $controller->change(new Request('POST', '/', [], $headers, str_repeat(' ', 4097)))->status);
        self::assertSame(400, $controller->change(new Request('POST', '/', [], $headers, '{'))->status);
        self::assertSame(422, $controller->change(new Request('POST', '/', [], $headers, '{}'))->status);
        foreach (['short', str_repeat('x', 73), "contains\0nul-character", self::OLD] as $invalid) {
            self::assertSame(422, $controller->change(new Request('POST', '/', [], $headers, $body(self::OLD, $invalid)))->status);
        }
        self::assertSame(401, $controller->change(new Request('POST', '/', [], $headers, $body('wrong-test-password', self::NEW)))->status);
        $response = $controller->change(new Request('POST', '/', [], $headers, $body(self::OLD, self::NEW)));
        self::assertSame(204, $response->status);
        self::assertSame('no-store', $response->headers['Cache-Control']);
        self::assertSame('', $response->body);
        self::assertSame(401, $controller->change(new Request('POST', '/', [], $headers, $body(self::NEW, self::OLD)))->status);
    }
}
