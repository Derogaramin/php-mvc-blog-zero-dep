<?php

declare(strict_types=1);

/**
 * Model پایه — قابلیت‌های مشترک همه مدل‌ها
 *
 * هر Model یک ActiveRecord ساده است: نگاشت یک سطر جدول به یک شیء.
 * فقط با Database (PDO) حرف می‌زند؛ هیچ HTML تولید نمی‌کند.
 *
 * @package App\Models
 */

namespace App\Models;

use App\Core\App;
use App\Core\Database;

abstract class Model
{
    /**
     * نام جدول — در کلاس فرزند override می‌شود.
     */
    abstract protected static function table(): string;

    /**
     * نام ستون کلید اصلی.
     */
    protected static function primaryKey(): string
    {
        return 'id';
    }

    /**
     * ستون‌های قابل پر شدن (mass-assignable).
     *
     * @return array<int, string>
     */
    abstract protected static function fillable(): array;

    /**
     * Database instance.
     */
    protected static function db(): Database
    {
        return App::instance()->db();
    }

    /**
     * داده‌های سطر به‌صورت آرایه (کلید => مقدار).
     *
     * @var array<string, mixed>
     */
    protected array $attributes = [];

    /**
     * ستون‌های اصلی برای شناسایی state (برای update).
     *
     * @var array<string, mixed>
     */
    protected array $original = [];

    public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
        $this->original = $attributes;
    }

    /**
     * دسترسی به صفت با magic getter.
     */
    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    /**
     * تنظیم صفت با magic setter.
     */
    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    /**
     * بررسی وجود صفت.
     */
    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    /**
     * گرفتن همه صفات.
     *
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return $this->attributes;
    }

    /**
     * تنظیم دسته‌ای از صفات.
     *
     * @param array<string, mixed> $data
     */
    public function fill(array $data): self
    {
        $fillable = static::fillable();
        foreach ($fillable as $field) {
            if (array_key_exists($field, $data)) {
                $this->attributes[$field] = $data[$field];
            }
        }
        return $this;
    }

    /**
     * پیدا کردن با ID.
     */
    public static function find(int $id): ?static
    {
        $pk = static::primaryKey();
        $row = static::db()->queryOne(
            'SELECT * FROM ' . static::table() . ' WHERE ' . $pk . ' = ? LIMIT 1',
            [$id]
        );
        return $row === null ? null : new static($row);
    }

    /**
     * پیدا کردن با ستون دلخواه (مثلاً slug, email).
     */
    public static function findBy(string $column, mixed $value): ?static
    {
        $row = static::db()->queryOne(
            'SELECT * FROM ' . static::table() . ' WHERE ' . $column . ' = ? LIMIT 1',
            [$value]
        );
        return $row === null ? null : new static($row);
    }

    /**
     * همه سطرها (با limit/offset اختیاری).
     *
     * @return array<int, static>
     */
    public static function all(int $limit = 100, int $offset = 0, string $orderBy = ''): array
    {
        $sql = 'SELECT * FROM ' . static::table();
        if ($orderBy !== '') {
            $sql .= ' ORDER BY ' . $orderBy;
        }
        $sql .= ' LIMIT ? OFFSET ?';
        $rows = static::db()->query($sql, [$limit, $offset]);
        return array_map(static fn (array $r): static => new static($r), $rows);
    }

    /**
     * شمارش همه سطرها.
     */
    public static function count(): int
    {
        return (int) static::db()->queryScalar('SELECT COUNT(*) FROM ' . static::table());
    }

    /**
     * ذخیره (insert یا update).
     */
    public function save(): bool
    {
        $pk = static::primaryKey();
        if (!empty($this->attributes[$pk])) {
            return $this->performUpdate();
        }
        return $this->performInsert();
    }

    /**
     * حذف سطر.
     */
    public function delete(): bool
    {
        $pk = static::primaryKey();
        $id = $this->attributes[$pk] ?? null;
        if ($id === null) {
            return false;
        }
        $affected = static::db()->execute(
            'DELETE FROM ' . static::table() . ' WHERE ' . $pk . ' = ?',
            [$id]
        );
        return $affected > 0;
    }

    /**
     * تبدیل به آرایه (برای JSON یا view).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * INSERT.
     */
    protected function performInsert(): bool
    {
        $fillable = static::fillable();
        $data = [];
        foreach ($fillable as $field) {
            if (array_key_exists($field, $this->attributes)) {
                $data[$field] = $this->attributes[$field];
            }
        }
        if ($data === []) {
            return false;
        }
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = 'INSERT INTO ' . static::table() . ' (' . $columns . ') VALUES (' . $placeholders . ')';
        static::db()->execute($sql, array_values($data));
        $id = static::db()->lastInsertId();
        if ($id !== '' && $id !== '0') {
            $this->attributes[static::primaryKey()] = (int) $id;
        }
        $this->original = $this->attributes;
        return true;
    }

    /**
     * UPDATE (فقط صفات تغییر یافته).
     */
    protected function performUpdate(): bool
    {
        $pk = static::primaryKey();
        $fillable = static::fillable();
        $changes = [];
        foreach ($fillable as $field) {
            if (!array_key_exists($field, $this->attributes)) {
                continue;
            }
            if (($this->original[$field] ?? null) !== $this->attributes[$field]) {
                $changes[$field] = $this->attributes[$field];
            }
        }
        if ($changes === []) {
            return true; // هیچ تغییری نکرده
        }
        $set = implode(', ', array_map(
            static fn (string $c): string => $c . ' = ?',
            array_keys($changes)
        ));
        $sql = 'UPDATE ' . static::table() . ' SET ' . $set . ' WHERE ' . $pk . ' = ?';
        $params = array_values($changes);
        $params[] = $this->attributes[$pk];
        $affected = static::db()->execute($sql, $params);
        $this->original = $this->attributes;
        return $affected >= 0;
    }
}
