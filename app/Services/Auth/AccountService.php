<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Auth;

use PDO;

final class AccountService
{
    public function __construct(private readonly PDO $pdo) {}

    public function profile(int $id): array
    {
        $q = $this->pdo->prepare('SELECT display_name, phone, date_of_birth FROM user_profiles WHERE user_id = :id');
        $q->execute(['id' => $id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function updateProfile(int $id, array $data): void
    {
        $name = self::field($data, 'display_name', 120);
        $phone = self::field($data, 'phone', 32);
        $birth = self::field($data, 'date_of_birth', 10);
        if ($birth !== null) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birth);
            if (!$date || $date->format('Y-m-d') !== $birth || $birth < '1900-01-01' || $birth > gmdate('Y-m-d'))
                throw new \InvalidArgumentException('Invalid birth date.');
        }
        $q = $this->pdo->prepare('UPDATE user_profiles SET display_name = :name, phone = :phone, date_of_birth = :birth WHERE user_id = :id');
        $q->execute(['name' => $name, 'phone' => $phone, 'birth' => $birth, 'id' => $id]);
    }

    public function addresses(int $id): array
    {
        $q = $this->pdo->prepare('SELECT id, label, recipient_name, phone, address_line_1, address_line_2, city, region, postal_code, country_code, is_default
            FROM user_addresses WHERE user_id = :id ORDER BY id LIMIT 100');
        $q->execute(['id' => $id]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveAddress(int $user, ?int $id, array $data): ?int
    {
        $values = [];
        foreach (['label'=>40, 'recipient_name'=>120, 'phone'=>32, 'address_line_1'=>190,
            'address_line_2'=>190, 'city'=>100, 'region'=>100, 'postal_code'=>24, 'country_code'=>2] as $key => $max) {
            $values[$key] = self::field($data, $key, $max, in_array($key, ['label','recipient_name','phone','address_line_1','city','country_code'], true));
        }
        $values['country_code'] = strtoupper($values['country_code']);
        if (preg_match('/\A[A-Z]{2}\z/', $values['country_code']) !== 1 || !is_bool($data['is_default'] ?? false))
            throw new \InvalidArgumentException('Invalid country code or default flag.');
        $values['is_default'] = ($data['is_default'] ?? false) ? 1 : 0;
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM users WHERE id = :user FOR UPDATE');
            $lock->execute(['user' => $user]);
            if ($id !== null) {
                $q = $this->pdo->prepare('SELECT id FROM user_addresses WHERE id = :id AND user_id = :user');
                $q->execute(['id' => $id, 'user' => $user]);
                if ($q->fetchColumn() === false) { $this->pdo->rollBack(); return null; }
            } else {
                $q = $this->pdo->prepare('SELECT COUNT(*) FROM user_addresses WHERE user_id = :user');
                $q->execute(['user' => $user]);
                if ((int) $q->fetchColumn() >= 100) throw new \InvalidArgumentException('Address limit reached.');
            }
            if ($values['is_default']) {
                $this->pdo->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = :user')->execute(['user' => $user]);
            }
            $values['user'] = $user;
            if ($id === null) {
                $q = $this->pdo->prepare('INSERT INTO user_addresses (user_id,label,recipient_name,phone,address_line_1,address_line_2,city,region,postal_code,country_code,is_default)
                    VALUES (:user,:label,:recipient_name,:phone,:address_line_1,:address_line_2,:city,:region,:postal_code,:country_code,:is_default)');
                $q->execute($values);
                $id = (int) $this->pdo->lastInsertId();
            } else {
                $values['id'] = $id;
                $q = $this->pdo->prepare('UPDATE user_addresses SET label=:label,recipient_name=:recipient_name,phone=:phone,address_line_1=:address_line_1,
                    address_line_2=:address_line_2,city=:city,region=:region,postal_code=:postal_code,country_code=:country_code,is_default=:is_default
                    WHERE id=:id AND user_id=:user');
                $q->execute($values);
            }
            $this->pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function deleteAddress(int $user, int $id): bool
    {
        $q = $this->pdo->prepare('DELETE FROM user_addresses WHERE id = :id AND user_id = :user');
        $q->execute(['id' => $id, 'user' => $user]);
        return $q->rowCount() === 1;
    }

    public function sessions(int $user): array
    {
        $q = $this->pdo->prepare('SELECT id, created_at, last_activity_at, expires_at, revoked_at FROM user_sessions
            WHERE user_id = :id ORDER BY id DESC LIMIT 100');
        $q->execute(['id' => $user]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function revokeSession(int $user, int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            $lock=$this->pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$lock->execute([$user]);
            if($lock->fetchColumn()===false){$this->pdo->rollBack();return false;}
            $q = $this->pdo->prepare('UPDATE user_sessions SET revoked_at = CURRENT_TIMESTAMP WHERE user_id = :user AND id = :id AND revoked_at IS NULL');
            $q->execute(['user' => $user, 'id' => $id]);
            $changed = $q->rowCount() === 1;
            if ($changed) {
                $this->pdo->prepare("INSERT INTO audit_logs (actor_user_id,action,object_type,object_id)
                    VALUES (:user,'session.revoked','session',:id)")->execute(['user' => $user, 'id' => (string) $id]);
            }
            $this->pdo->commit();
            return $changed;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function audit(int $user): array
    {
        $q = $this->pdo->prepare('SELECT action, object_type, object_id, created_at FROM audit_logs WHERE actor_user_id = :id ORDER BY id DESC LIMIT 100');
        $q->execute(['id' => $user]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function summary(): array
    {
        return ['users' => (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()];
    }

    private static function field(array $data, string $key, int $max, bool $required = false): ?string
    {
        $value = $data[$key] ?? null;
        if ($value === null && !$required) return null;
        if (!is_string($value) || strlen($value) > $max || preg_match('/[\x00-\x1f\x7f]/', $value) || ($required && trim($value) === ''))
            throw new \InvalidArgumentException('Invalid ' . $key . '.');
        return trim($value);
    }
}
