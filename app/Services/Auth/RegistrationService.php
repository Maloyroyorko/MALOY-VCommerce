<?php
declare(strict_types=1);

namespace MaloyVCommerce\Services\Auth;

use PDO;
use MaloyVCommerce\Core\Logging\AuditWriter;
use PDOException;
use RuntimeException;

final class RegistrationService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Creates a pending customer account.
     *
     * Returns false for an existing normalized email so the HTTP layer can
     * return the same response for new and existing addresses.
     */
    public function register(string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new \InvalidArgumentException('Enter a valid email address.');
        }

        $passwordLength = strlen($password);
        if ($passwordLength < 12 || $passwordLength > 72 || str_contains($password, "\0")) {
            throw new \InvalidArgumentException('Password must contain between 12 and 72 bytes.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Password hashing is unavailable.');
        }

        $roleQuery = $this->pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $roleQuery->execute(['name' => 'customer']);
        $customerRoleId = $roleQuery->fetchColumn();
        if ($customerRoleId === false) {
            throw new RuntimeException('Required customer role is not seeded.');
        }

        $existing = $this->pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $existing->execute(['email' => $email]);
        if ($existing->fetchColumn() !== false) {
            return false;
        }

        $this->pdo->beginTransaction();
        try {
            $insertUser = $this->pdo->prepare(
                "INSERT INTO users (email, password_hash, status)
                 VALUES (:email, :password_hash, 'pending')"
            );
            $insertUser->execute(['email' => $email, 'password_hash' => $passwordHash]);
            $userId = (int) $this->pdo->lastInsertId();

            $assignRole = $this->pdo->prepare(
                'INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)'
            );
            $assignRole->execute(['user_id' => $userId, 'role_id' => (int) $customerRoleId]);

            $profile = $this->pdo->prepare('INSERT INTO user_profiles (user_id) VALUES (:user_id)');
            $profile->execute(['user_id' => $userId]);

            AuditWriter::record($this->pdo,null,'user.registered','user',(string)$userId,['role'=>'customer']);

            $this->pdo->commit();
            return true;
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // A concurrent registration may win after the duplicate pre-check.
            if ($exception->getCode() === '23000') {
                $existing->execute(['email' => $email]);
                if ($existing->fetchColumn() !== false) {
                    return false;
                }
            }
            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
