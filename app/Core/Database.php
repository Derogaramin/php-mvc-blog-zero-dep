<?php

declare(strict_types=1);

/**
 * Wrapper دیتابیس با PDO + تشخیص گویش
 *
 * پشتیبانی از SQLite و MySQL. همیشه Prepared Statement.
 * تراکنش با rollback خودکار روی هر Throwable.
 *
 * @package App\Core
 */

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Database
{
    private PDO $pdo;
    private string $driver;

    /**
     * ساخت PDO با DSN کامل یا از Config.
     *
     * @param array<string, mixed> $options گزینه‌های اضافی PDO
     */
    public function __construct(string $dsn, string $user = '', string $pass = '', array $options = [])
    {
        $defaults = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options + $defaults);
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }
        $this->driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        // SQLite: فعال‌سازی foreign keys و WAL
        if ($this->isSqlite()) {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA journal_mode = WAL');
        }
    }

    /**
     * ساخت Database از Config — خواندن DB_DRIVER و DB_PATH/DB_HOST.
     */
    public static function fromConfig(string $projectRoot): self
    {
        $driver = Config::get('DB_DRIVER', 'sqlite');
        if ($driver === 'sqlite') {
            $path = $projectRoot . '/' . Config::get('DB_PATH', 'database/blog.sqlite');
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            return new self('sqlite:' . $path);
        }
        if ($driver === 'mysql') {
            $host = Config::get('DB_HOST', '127.0.0.1');
            $port = Config::get('DB_PORT', '3306');
            $name = Config::get('DB_NAME', 'blog');
            $user = Config::get('DB_USER', 'root');
            $pass = Config::get('DB_PASS', '');
            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
            return new self($dsn, $user, $pass);
        }
        throw new \RuntimeException("Unsupported DB_DRIVER: {$driver}");
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function isSqlite(): bool
    {
        return $this->driver === 'sqlite';
    }

    public function isMysql(): bool
    {
        return str_contains($this->driver, 'mysql');
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * SELECT از پیش‌آماده — همیشه آرایه پارامتر، هرگز الحاق رشته.
     *
     * @param array<string|int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * SELECT یک سطر.
     *
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>|null
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * SELECT یک مقدار (مثلاً COUNT).
     *
     * @param array<string|int, mixed> $params
     */
    public function queryScalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * INSERT/UPDATE/DELETE از پیش‌آماده.
     *
     * @param array<string|int, mixed> $params
     * @return int تعداد سطرهای تغییر یافته
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * آخرین ID ایجادشده (پس از INSERT).
     */
    public function lastInsertId(): string
    {
        return (string) $this->pdo->lastInsertId();
    }

    /**
     * تراکنش با rollback خودکار روی هر Throwable.
     *
     * @template T
     * @param callable(self):T $fn
     * @return T
     */
    public function transaction(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Quote identifier با احترام به گویش (برای نام ستون‌های رزرو‌شده).
     */
    public function quoteIdentifier(string $name): string
    {
        if ($this->isSqlite()) {
            return '"' . str_replace('"', '""', $name) . '"';
        }
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
