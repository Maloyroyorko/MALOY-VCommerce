<?php
declare(strict_types=1);

namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Database\MigrationRunner;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use MaloyVCommerce\Services\Auth\RegistrationService;
use PHPUnit\Framework\TestCase;

final class RegistrationServiceTest extends TestCase
{
    private \PDO $pdo;
    private string $email;

    protected function setUp(): void
    {
        if (getenv('DB_INTEGRATION_TESTS') !== '1') {
            self::markTestSkipped('Set DB_INTEGRATION_TESTS=1 and configure a disposable MySQL 8.4 database.');
        }

        $config = Config::load(BASE_PATH . '/.env');
        $this->pdo = (new Database($config, new Logger(BASE_PATH . '/storage/logs/test.log', 'error')))->connection();
        (new MigrationRunner($this->pdo, BASE_PATH . '/database/migrations'))->migrate();
        (new RoleSeeder())->run($this->pdo);
        $this->email = 'registration-' . bin2hex(random_bytes(8)) . '@example.test';
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo, $this->email)) {
            $delete = $this->pdo->prepare('DELETE FROM users WHERE email = :email');
            $delete->execute(['email' => $this->email]);
        }
    }

    public function testRegistrationCreatesPendingCustomerWithPasswordHashAndProfile(): void
    {
        $service = new RegistrationService($this->pdo);
        self::assertTrue($service->register(strtoupper($this->email), 'a-strong-test-password'));

        $query = $this->pdo->prepare(
            'SELECT u.id, u.email, u.password_hash, u.status, p.user_id,
                    r.name AS role_name
             FROM users u
             JOIN user_profiles p ON p.user_id = u.id
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE u.email = :email'
        );
        $query->execute(['email' => $this->email]);
        $user = $query->fetch(\PDO::FETCH_ASSOC);

        self::assertIsArray($user);
        self::assertSame($this->email, $user['email']);
        self::assertSame('pending', $user['status']);
        self::assertSame('customer', $user['role_name']);
        self::assertSame((int) $user['id'], (int) $user['user_id']);
        self::assertNotSame('a-strong-test-password', $user['password_hash']);
        self::assertTrue(password_verify('a-strong-test-password', $user['password_hash']));
    }

    public function testDuplicateRegistrationDoesNotCreateAnotherAccount(): void
    {
        $service = new RegistrationService($this->pdo);
        self::assertTrue($service->register($this->email, 'a-strong-test-password'));
        self::assertFalse($service->register(strtoupper($this->email), 'another-strong-password'));

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $count->execute(['email' => $this->email]);
        self::assertSame(1, (int) $count->fetchColumn());
    }

    public function testWeakPasswordIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RegistrationService($this->pdo))->register($this->email, 'short');
    }
}
