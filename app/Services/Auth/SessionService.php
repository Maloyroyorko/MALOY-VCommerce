<?php
declare(strict_types=1);

namespace MaloyVCommerce\Services\Auth;

use PDO;

final class SessionService
{
    public const LIFETIME_SECONDS = 28800;
    public const MAX_ACTIVE_SESSIONS = 10;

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

            // The account row is locked; preserve at most nine recent active sessions.
            $keep=$this->pdo->prepare('SELECT id FROM user_sessions WHERE user_id=? AND revoked_at IS NULL AND expires_at>CURRENT_TIMESTAMP ORDER BY created_at DESC,id DESC LIMIT 9 FOR UPDATE');
            $keep->execute([$userId]);$ids=$keep->fetchAll(PDO::FETCH_COLUMN);
            if(count($ids)===self::MAX_ACTIVE_SESSIONS-1){
                $placeholders=implode(',',array_fill(0,count($ids),'?'));
                $this->pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL AND expires_at>CURRENT_TIMESTAMP AND id NOT IN ('.$placeholders.')')->execute([$userId,...$ids]);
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
        return $this->withSession($token,false);
    }

    public function logout(string $token): bool
    {
        if(!self::validToken($token))return false;
        return $this->withSession($token,true)!==null;
    }

    /** Serialize session validation, touch and revocation in account-then-session order. */
    private function withSession(string $token,bool $revoke):?int
    {
        $digest=hash('sha256',$token);
        $this->pdo->beginTransaction();
        try{
            $q=$this->pdo->prepare('SELECT user_id FROM user_sessions WHERE session_token_hash=?');
            $q->execute([$digest]);$id=$q->fetchColumn();
            if($id===false){$this->pdo->rollBack();return null;}
            $q=$this->pdo->prepare("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE");
            $q->execute([$id]);if($q->fetchColumn()===false){$this->pdo->rollBack();return null;}
            $q=$this->pdo->prepare('SELECT id FROM user_sessions WHERE session_token_hash=? AND user_id=? AND revoked_at IS NULL AND expires_at>CURRENT_TIMESTAMP FOR UPDATE');
            $q->execute([$digest,$id]);$session=$q->fetchColumn();
            if($session===false){$this->pdo->rollBack();return null;}
            if($revoke){
                $this->pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$session]);
                $this->audit((int)$id,'session.logout');
            }else{
                $this->pdo->prepare('UPDATE user_sessions SET last_activity_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$session]);
            }
            $this->pdo->commit();return (int)$id;
        }catch(\Throwable $e){
            if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;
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
