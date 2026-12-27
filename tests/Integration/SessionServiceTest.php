<?php
declare(strict_types=1);

namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Controllers\SessionController;
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Database\MigrationRunner;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Services\Auth\SessionService;
use PHPUnit\Framework\TestCase;

final class SessionServiceTest extends TestCase
{
    private \PDO $pdo;
    private string $email;
    private int $id;
    private const PASSWORD = 'a-strong-test-password';

    protected function setUp(): void
    {
        if (getenv('DB_INTEGRATION_TESTS') !== '1') {
            self::markTestSkipped('Disposable MySQL integration database required.');
        }
        $this->pdo = (new Database(Config::load(BASE_PATH . '/.env'),
            new Logger(BASE_PATH . '/storage/logs/test.log', 'error')))->connection();
        (new MigrationRunner($this->pdo, BASE_PATH . '/database/migrations'))->migrate();
        (new RoleSeeder())->run($this->pdo);
        $this->email = 'session-' . bin2hex(random_bytes(8)) . '@example.test';
        (new RegistrationService($this->pdo))->register($this->email, self::PASSWORD);
        $query = $this->pdo->prepare('SELECT id FROM users WHERE email = :email');
        $query->execute(['email' => $this->email]);
        $this->id = (int) $query->fetchColumn();
    }

    protected function tearDown(): void
    {
        if (isset($this->id)) {
            $this->pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id = :id")
                ->execute(['id' => $this->id]);
            $this->pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $this->id]);
        }
    }

    private function activate(): void
    {
        // Only disposable test fixtures are activated directly; production activation is M02.6.
        $this->pdo->prepare("UPDATE users SET status = 'active', email_verified_at = CURRENT_TIMESTAMP WHERE id = :id")
            ->execute(['id' => $this->id]);
    }

    public function testPendingWrongAndUnknownCredentialsAreRejected(): void
    {
        $service = new SessionService($this->pdo);
        self::assertNull($service->login($this->email, self::PASSWORD));
        $this->activate();
        self::assertNull($service->login($this->email, 'not-the-right-password'));
        self::assertNull($service->login('absent-' . $this->email, self::PASSWORD));
        self::assertNull($service->login($this->email, "bad\0password"));
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM user_sessions WHERE user_id = :id');
        $query->execute(['id' => $this->id]);
        self::assertSame(0, (int) $query->fetchColumn());
    }

    public function testSessionDigestRotationRevocationAndAudit(): void
    {
        $this->activate();
        $service = new SessionService($this->pdo);
        $first = $service->login(strtoupper($this->email), self::PASSWORD);
        self::assertIsString($first);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first);
        $query = $this->pdo->prepare('SELECT session_token_hash FROM user_sessions WHERE user_id = :id');
        $query->execute(['id' => $this->id]);
        self::assertSame(hash('sha256', $first), $query->fetchColumn());
        self::assertSame($this->id, $service->authenticate($first));

        $second = $service->login($this->email, self::PASSWORD, $first);
        self::assertIsString($second);
        self::assertNotSame($first, $second);
        self::assertNull($service->authenticate($first));
        self::assertSame($this->id, $service->authenticate($second));
        self::assertTrue($service->logout($second));
        self::assertFalse($service->logout($second));
        self::assertNull($service->authenticate($second));
        $audit = $this->pdo->prepare("SELECT COUNT(*) FROM audit_logs
            WHERE actor_user_id = :id AND action IN ('session.login', 'session.logout')");
        $audit->execute(['id' => $this->id]);
        self::assertSame(3, (int) $audit->fetchColumn());
    }

    public function testExpiryAndAccountSuspension(): void
    {
        $this->activate();
        $service = new SessionService($this->pdo);
        $token = $service->login($this->email, self::PASSWORD);
        self::assertIsString($token);
        $this->pdo->prepare('UPDATE user_sessions SET expires_at = CURRENT_TIMESTAMP - INTERVAL 1 SECOND
            WHERE user_id = :id')->execute(['id' => $this->id]);
        self::assertNull($service->authenticate($token));
        $fresh = $service->login($this->email, self::PASSWORD);
        self::assertIsString($fresh);
        $this->pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = :id")
            ->execute(['id' => $this->id]);
        self::assertNull($service->authenticate($fresh));
        self::assertNull($service->login($this->email, self::PASSWORD));
    }

    public function testControllerLoginCurrentAndLogout(): void
    {
        $this->activate();
        $controller = new SessionController(new SessionService($this->pdo));
        $headers = ['Content-Type' => 'application/json'];
        $body = json_encode(['email' => $this->email, 'password' => self::PASSWORD], JSON_THROW_ON_ERROR);
        self::assertSame(415, $controller->login(new Request('POST', '/'))->status);
        self::assertSame(400, $controller->login(new Request('POST', '/', [], $headers, '{'))->status);
        self::assertSame(422, $controller->login(new Request('POST', '/', [], $headers, '{}'))->status);
        self::assertSame(413, $controller->login(new Request('POST', '/', [], $headers, str_repeat(' ', 4097)))->status);
        self::assertSame(401, $controller->current(new Request('GET', '/'))->status);
        $response = $controller->login(new Request('POST', '/', [], $headers, $body));
        self::assertSame(200, $response->status);
        self::assertSame('no-store', $response->headers['Cache-Control']);
        $payload = json_decode($response->body, true, 8, JSON_THROW_ON_ERROR);
        self::assertSame(28800, $payload['expires_in']);
        $auth = ['Authorization' => 'Bearer ' . $payload['access_token']];
        $current = $controller->current(new Request('GET', '/', [], $auth));
        self::assertSame(['user_id' => $this->id], json_decode($current->body, true));
        self::assertSame(204, $controller->logout(new Request('POST', '/', [], $auth))->status);
        self::assertSame(401, $controller->current(new Request('GET', '/', [], $auth))->status);
    }
}
