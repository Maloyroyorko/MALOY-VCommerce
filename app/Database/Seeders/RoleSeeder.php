<?php
declare(strict_types=1);

namespace MaloyVCommerce\Database\Seeders;

use PDO;

final class RoleSeeder
{
    private const ROLES = [
        ['customer', 'Registered customer account'],
        ['seller', 'Approved seller account'],
        ['administrator', 'Platform administrator'],
        ['researcher', 'Authorized security lab researcher'],
    ];

    public function run(PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO roles (name, description) VALUES (:name, :description)
             ON DUPLICATE KEY UPDATE description = VALUES(description)'
        );

        $pdo->beginTransaction();
        try {
            foreach (self::ROLES as [$name, $description]) {
                $statement->execute(['name' => $name, 'description' => $description]);
            }
            $grants = [
                'customer' => ['profile.own', 'address.own', 'session.own', 'audit.own', 'documents.own', 'shopping.own', 'checkout.own'],
                'seller' => ['profile.own', 'address.own', 'session.own', 'audit.own', 'documents.own', 'catalogue.manage.own', 'seller.manage'],
                'researcher' => ['profile.own', 'address.own', 'session.own', 'audit.own', 'documents.own'],
                'administrator' => ['profile.own', 'address.own', 'session.own', 'audit.own', 'documents.own', 'admin.summary', 'catalogue.taxonomy.manage', 'shopping.coupons.manage', 'admin.manage'],
            ];
            $permission = $pdo->prepare('INSERT INTO permissions (permission_key) VALUES (:key)
                ON DUPLICATE KEY UPDATE permission_key = VALUES(permission_key)');
            $grant = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id)
                SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
                WHERE r.name = :role AND p.permission_key = :key
                ON DUPLICATE KEY UPDATE role_id = VALUES(role_id)');
            foreach ($grants as $role => $keys) {
                foreach ($keys as $key) {
                    $permission->execute(['key' => $key]);
                    $grant->execute(['role' => $role, 'key' => $key]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
