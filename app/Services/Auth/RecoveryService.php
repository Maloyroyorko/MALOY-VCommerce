<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Auth;

use PDO;

final class RecoveryService
{
    public function __construct(private readonly PDO $pdo, private readonly LocalMailbox $mailbox) {}

    private function table(string $purpose): string
    {
        return match ($purpose) {
            'reset' => 'password_reset_tokens',
            'verify' => 'email_verification_tokens',
            default => throw new \InvalidArgumentException('Unknown purpose.'),
        };
    }

    public function request(string $email, string $purpose): void
    {
        $table = $this->table($purpose);
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $this->pdo->beginTransaction();
        try {
            $q = $this->pdo->prepare('SELECT id, status, email_verified_at FROM users WHERE email = :email FOR UPDATE');
            $q->execute(['email' => $email]);
            $user = $q->fetch(PDO::FETCH_ASSOC);
            if (!$user || !$this->eligible($user, $purpose)) {
                $this->pdo->rollBack();
                return;
            }
            $id = (int) $user['id'];
            $q = $this->pdo->prepare("SELECT id FROM $table WHERE user_id = :id AND created_at > CURRENT_TIMESTAMP - INTERVAL 60 SECOND LIMIT 1");
            $q->execute(['id' => $id]);
            if ($q->fetchColumn() !== false) {
                $this->pdo->rollBack();
                return;
            }
            $this->invalidate($table, $id);
            $token = bin2hex(random_bytes(32));
            $expiry = $purpose === 'reset' ? 30 : 60;
            $q = $this->pdo->prepare("INSERT INTO $table (user_id, token_hash, expires_at)
                VALUES (:id, :hash, CURRENT_TIMESTAMP + INTERVAL $expiry MINUTE)");
            $q->execute(['id' => $id, 'hash' => hash('sha256', $token)]);
            // The delivery spool is private and never served over HTTP. Database stores only the digest.
            $this->mailbox->deliver($email, $purpose, $token);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function consume(string $token, string $purpose, ?string $password = null): bool
    {
        $table = $this->table($purpose);
        if ($purpose === 'reset' && ($password === null || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0"))) {
            throw new \InvalidArgumentException('Password must contain 12–72 bytes without NUL characters.');
        }
        if (preg_match('/\A[0-9a-f]{64}\z/', $token) !== 1) return false;
        $hash = hash('sha256', $token);
        $this->pdo->beginTransaction();
        try {
            $q = $this->pdo->prepare("SELECT user_id FROM $table WHERE token_hash = :hash");
            $q->execute(['hash' => $hash]);
            $id = $q->fetchColumn();
            if ($id === false) { $this->pdo->rollBack(); return false; }
            $q = $this->pdo->prepare('SELECT status, email_verified_at FROM users WHERE id = :id FOR UPDATE');
            $q->execute(['id' => $id]);
            $user = $q->fetch(PDO::FETCH_ASSOC);
            if (!$user || !$this->eligible($user, $purpose)) { $this->pdo->rollBack(); return false; }
            $q = $this->pdo->prepare("SELECT id FROM $table WHERE user_id = :id AND token_hash = :hash
                AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP FOR UPDATE");
            $q->execute(['id' => $id, 'hash' => $hash]);
            if ($q->fetchColumn() === false) { $this->pdo->rollBack(); return false; }
            $this->invalidate($table, (int) $id);
            if ($purpose === 'verify') {
                $this->pdo->prepare("UPDATE users SET status = 'active', email_verified_at = CURRENT_TIMESTAMP WHERE id = :id")->execute(['id' => $id]);
                $action = 'user.email_verified';
            } else {
                $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                    ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
                $this->pdo->prepare('UPDATE user_sessions SET revoked_at = CURRENT_TIMESTAMP WHERE user_id = :id AND revoked_at IS NULL')->execute(['id' => $id]);
                $action = 'user.password_reset';
            }
            $this->pdo->prepare("INSERT INTO audit_logs (actor_user_id, action, object_type, object_id)
                VALUES (:actor, :action, 'user', :object)")->execute(['actor' => $id, 'action' => $action, 'object' => (string) $id]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    private function eligible(array $user, string $purpose): bool
    {
        return $purpose === 'verify' ? $user['status'] === 'pending' && $user['email_verified_at'] === null
            : $user['status'] === 'active' && $user['email_verified_at'] !== null;
    }

    private function invalidate(string $table, int $id): void
    {
        $this->pdo->prepare("UPDATE $table SET used_at = CURRENT_TIMESTAMP WHERE user_id = :id AND used_at IS NULL")->execute(['id' => $id]);
    }
}
