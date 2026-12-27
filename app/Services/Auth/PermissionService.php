<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Auth;

use PDO;

final class PermissionService
{
    public function __construct(private readonly PDO $pdo) {}

    public function allows(int $user, string $permission): bool
    {
        $q = $this->pdo->prepare("SELECT 1 FROM user_roles ur
            JOIN role_permissions rp ON rp.role_id = ur.role_id
            JOIN permissions p ON p.id = rp.permission_id
            JOIN users u ON u.id = ur.user_id
            WHERE ur.user_id = :id AND p.permission_key = :permission
            AND u.status = 'active' AND u.email_verified_at IS NOT NULL LIMIT 1");
        $q->execute(['id' => $user, 'permission' => $permission]);
        return $q->fetchColumn() !== false;
    }
}
