<?php

declare(strict_types=1);

/**
 * Model کاربر — اعتبارسنجی احراز هویت و نقش‌ها
 *
 * @package App\Models
 */

namespace App\Models;

final class User extends Model
{
    protected static function table(): string
    {
        return 'users';
    }

    /**
     * @return array<int, string>
     */
    protected static function fillable(): array
    {
        return ['name', 'email', 'password_hash', 'role', 'bio', 'avatar', 'is_active', 'updated_at'];
    }

    /**
     * تلاش برای احراز هویت با email + password.
     * در صورت موفقیت، User برمی‌گردد؛ در غیر این صورت null.
     */
    public static function attemptLogin(string $email, string $password): ?self
    {
        $user = self::findBy('email', $email);
        if ($user === null) {
            // حتی اگر کاربر نبود، یک hash الکی verify کنیم تا timing attack سخت شود
            password_verify($password, '$2y$10$dummyHashToPreventTimingAttackXXXXXXXXXXXXXXXXXXXX');
            return null;
        }
        if (!$user->isActive()) {
            return null;
        }
        if (!password_verify($password, $user->password_hash)) {
            return null;
        }
        return $user;
    }

    /**
     * ساخت کاربر جدید با پسورد هش‌شده.
     *
     * @param array<string, mixed> $data باید شامل name, email, password
     */
    public static function register(array $data): self
    {
        $user = new self([
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? '',
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'] ?? 'user',
            'bio' => $data['bio'] ?? null,
            'avatar' => $data['avatar'] ?? null,
            'is_active' => 1,
        ]);
        $user->save();
        return $user;
    }

    /**
     * آیا این کاربر admin است؟
     */
    public function isAdmin(): bool
    {
        return $this->attributes['role'] === 'admin';
    }

    /**
     * آیا این کاربر author است؟
     */
    public function isAuthor(): bool
    {
        return in_array($this->attributes['role'], ['admin', 'author'], true);
    }

    public function isActive(): bool
    {
        return (int) ($this->attributes['is_active'] ?? 0) === 1;
    }

    public function id(): int
    {
        return (int) ($this->attributes['id'] ?? 0);
    }

    public function name(): string
    {
        return (string) ($this->attributes['name'] ?? '');
    }

    public function email(): string
    {
        return (string) ($this->attributes['email'] ?? '');
    }

    public function role(): string
    {
        return (string) ($this->attributes['role'] ?? 'user');
    }

    public function bio(): ?string
    {
        $value = $this->attributes['bio'] ?? null;
        return $value === null || $value === '' ? null : (string) $value;
    }

    public function avatar(): ?string
    {
        $value = $this->attributes['avatar'] ?? null;
        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * آیا پسورد فعلی با مقدار داده‌شده مطابقت دارد؟
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, (string) $this->attributes['password_hash']);
    }

    /**
     * تغییر پسورد.
     */
    public function changePassword(string $newPassword): void
    {
        $this->attributes['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->save();
    }

    /**
     * تعداد پست‌های این کاربر.
     */
    public function postCount(): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM posts WHERE user_id = ?',
            [$this->id()]
        );
    }

    /**
     * همه کاربرها برای پنل مدیریت (با pagination).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(int $limit = 50, int $offset = 0): array
    {
        return self::db()->query(
            'SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at, '
            . '(SELECT COUNT(*) FROM posts WHERE user_id = u.id) AS posts_count '
            . 'FROM users u ORDER BY u.id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    /**
     * شمارش کاربرها با نقش خاص.
     */
    public static function countByRole(string $role): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM users WHERE role = ?',
            [$role]
        );
    }
}
