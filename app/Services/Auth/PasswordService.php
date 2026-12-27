<?php
declare(strict_types=1);

namespace MaloyVCommerce\Services\Auth;

use PDO;

final class PasswordService
{
    public function __construct(private readonly PDO $pdo) {}

    public function change(string $token, string $current, string $replacement): bool
    {
        if (!self::validPassword($replacement) || $replacement === $current) {
            throw new \InvalidArgumentException('Choose a different password of 12–72 bytes without NUL characters.');
        }
        if (!self::validPassword($current) || preg_match('/\A[0-9a-f]{64}\z/', $token) !== 1) {
            return false;
        }

        $digest = hash('sha256', $token);
        $this->pdo->beginTransaction();
        try {
            // Find the owner, then lock the account before the session, matching login's lock order.
            $owner = $this->pdo->prepare('SELECT user_id FROM user_sessions WHERE session_token_hash = :digest');
            $owner->execute(['digest' => $digest]);
            $id = $owner->fetchColumn();
            if ($id === false) {
                $this->pdo->rollBack();
                return false;
            }

            $account = $this->pdo->prepare('SELECT password_hash, status, email_verified_at FROM users
                WHERE id = :id FOR UPDATE');
            $account->execute(['id' => $id]);
            $user = $account->fetch(PDO::FETCH_ASSOC);
            if (!$user || $user['status'] !== 'active' || $user['email_verified_at'] === null) {
                $this->pdo->rollBack();
                return false;
            }

            $session = $this->pdo->prepare('SELECT id FROM user_sessions
                WHERE session_token_hash = :digest AND user_id = :id
                AND revoked_at IS NULL AND expires_at > CURRENT_TIMESTAMP FOR UPDATE');
            $session->execute(['digest' => $digest, 'id' => $id]);
            if ($session->fetchColumn() === false || !password_verify($current, $user['password_hash'])) {
                $this->pdo->rollBack();
                return false;
            }

            $hash = password_hash($replacement, PASSWORD_DEFAULT);
            $update = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $update->execute(['hash' => $hash, 'id' => $id]);
            $revoke = $this->pdo->prepare('UPDATE user_sessions SET revoked_at = CURRENT_TIMESTAMP
                WHERE user_id = :id AND revoked_at IS NULL');
            $revoke->execute(['id' => $id]);
            $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP WHERE user_id = :id AND used_at IS NULL')->execute(['id' => $id]);
            $audit = $this->pdo->prepare("INSERT INTO audit_logs (actor_user_id, action, object_type, object_id)
                VALUES (:actor, 'user.password_changed', 'user', :object)");
            $audit->execute(['actor' => $id, 'object' => (string) $id]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private static function validPassword(string $password): bool
    {
        return strlen($password) >= 12 && strlen($password) <= 72 && !str_contains($password, "\0");
    }
}
