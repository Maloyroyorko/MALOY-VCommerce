<?php
declare(strict_types=1);

namespace MaloyVCommerce\Services\Auth;

use PDO;

final class SessionService
{
    public const LIFETIME_SECONDS = 28800;

    // Non-account hash used to avoid a substantially faster unknown-email path.
    private const DUMMY_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function __construct(private readonly PDO $pdo) {}

    public function login(string $email, string $password, ?string $previousToken = null): ?string
    {
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            return null;
        }

        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare('SELECT id, password_hash, status, email_verified_at
                FROM users WHERE email = :email FOR UPDATE');
            $query->execute(['email' => $email]);
            $user = $query->fetch(PDO::FETCH_ASSOC);
            $valid = password_verify($password, $user ? $user['password_hash'] : self::DUMMY_HASH);
            if (!$user || !$valid || $user['status'] !== 'active' || $user['email_verified_at'] === null) {
                $this->pdo->rollBack();
                return null;
            }

            $userId = (int) $user['id'];
            if ($previousToken !== null && self::validToken($previousToken)) {
                $rotate = $this->pdo->prepare('UPDATE user_sessions SET revoked_at = CURRENT_TIMESTAMP
                    WHERE session_token_hash = :digest AND user_id = :user AND revoked_at IS NULL');
                $rotate->execute(['digest' => hash('sha256', $previousToken), 'user' => $userId]);
            }

            $token = bin2hex(random_bytes(32));
            $insert = $this->pdo->prepare('INSERT INTO user_sessions (user_id, session_token_hash, expires_at)
                VALUES (:user, :digest, CURRENT_TIMESTAMP + INTERVAL 8 HOUR)');
            $insert->execute(['user' => $userId, 'digest' => hash('sha256', $token)]);
            $this->audit($userId, 'session.login');
            $this->pdo->commit();
            return $token;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function authenticate(string $token): ?int
    {
        if (!self::validToken($token)) {
            return null;
        }
        $query = $this->pdo->prepare("SELECT s.user_id FROM user_sessions s
            JOIN users u ON u.id = s.user_id
            WHERE s.session_token_hash = :digest AND s.revoked_at IS NULL
            AND s.expires_at > CURRENT_TIMESTAMP AND u.status = 'active'
            AND u.email_verified_at IS NOT NULL");
        $query->execute(['digest' => hash('sha256', $token)]);
        $id = $query->fetchColumn();
        if ($id === false) {
            return null;
        }
        $touch = $this->pdo->prepare('UPDATE user_sessions SET last_activity_at = CURRENT_TIMESTAMP
            WHERE session_token_hash = :digest AND revoked_at IS NULL');
        $touch->execute(['digest' => hash('sha256', $token)]);
        return (int) $id;
    }

    public function logout(string $token): bool
    {
        if (!self::validToken($token)) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare('SELECT user_id FROM user_sessions
                WHERE session_token_hash = :digest AND revoked_at IS NULL
                AND expires_at > CURRENT_TIMESTAMP FOR UPDATE');
            $query->execute(['digest' => hash('sha256', $token)]);
            $id = $query->fetchColumn();
            if ($id === false) {
                $this->pdo->rollBack();
                return false;
            }
            $revoke = $this->pdo->prepare('UPDATE user_sessions SET revoked_at = CURRENT_TIMESTAMP
                WHERE session_token_hash = :digest');
            $revoke->execute(['digest' => hash('sha256', $token)]);
            $this->audit((int) $id, 'session.logout');
            $this->pdo->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private static function validToken(string $token): bool
    {
        return preg_match('/\A[0-9a-f]{64}\z/', $token) === 1;
    }

    private function audit(int $id, string $action): void
    {
        $statement = $this->pdo->prepare("INSERT INTO audit_logs (actor_user_id, action, object_type)
            VALUES (:user, :action, 'session')");
        $statement->execute(['user' => $id, 'action' => $action]);
    }
}
