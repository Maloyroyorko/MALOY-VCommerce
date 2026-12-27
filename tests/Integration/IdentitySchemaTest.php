<?php
declare(strict_types=1);

namespace MaloyVCommerce\Tests\Integration;

use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Database\MigrationRunner;
use MaloyVCommerce\Core\Logging\Logger;
use MaloyVCommerce\Database\Seeders\RoleSeeder;
use PHPUnit\Framework\TestCase;

final class IdentitySchemaTest extends TestCase
{
    private function database(): \PDO
    {
        if (getenv('DB_INTEGRATION_TESTS') !== '1') {
            self::markTestSkipped('Set DB_INTEGRATION_TESTS=1 and provide a disposable MySQL 8.4 database.');
        }
        $config = Config::load(BASE_PATH . '/.env');
        return (new Database($config, new Logger(BASE_PATH . '/storage/logs/test.log', 'error')))->connection();
    }

    public function testIdentityMigrationsCreateRequiredTables(): void
    {
        $pdo = $this->database();
        (new MigrationRunner($pdo, BASE_PATH . '/database/migrations'))->migrate();

        $tables = ['users', 'roles', 'permissions', 'user_roles', 'role_permissions',
            'user_profiles', 'user_addresses', 'user_sessions', 'password_reset_tokens', 'email_verification_tokens'];

        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = :table_name'
        );
        foreach ($tables as $table) {
            $statement->execute(['table_name' => $table]);
            self::assertSame(1, (int) $statement->fetchColumn(), "Missing table: {$table}");
        }
    }

    public function testRoleSeederIsIdempotent(): void
    {
        $pdo = $this->database();
        (new MigrationRunner($pdo, BASE_PATH . '/database/migrations'))->migrate();
        $seeder = new RoleSeeder();
        $seeder->run($pdo);
        $seeder->run($pdo);

        $count = (int) $pdo->query(
            "SELECT COUNT(*) FROM roles WHERE name IN ('customer','seller','administrator','researcher')"
        )->fetchColumn();
        self::assertSame(4, $count);
    }
}
