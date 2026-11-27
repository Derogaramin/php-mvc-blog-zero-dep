<?php

declare(strict_types=1);

/**
 * اجراکننده Migration — قابل اجرا از CLI و از مرورگر (هاست اشتراکی)
 *
 * هر migration یک فایل .sql با نام مرتب (001_create_users.sql و ...).
 * نام فایل‌های اعمال‌شده در جدول migrations ثبت می‌شود.
 *
 * @package App\Core
 */

namespace App\Core;

use PDO;

final class Migrator
{
    public function __construct(
        private Database $db,
        private string $dir,
    ) {
    }

    /**
     * ساخت جدول migrations اگر وجود ندارد.
     */
    public function ensureTable(): void
    {
        $this->db->execute(
            'CREATE TABLE IF NOT EXISTS migrations ('
            . 'name VARCHAR(255) PRIMARY KEY, '
            . 'applied_at TEXT NOT NULL)'
        );
    }

    /**
     * @return array<int, string> نام فایل‌های .sql اعمال‌نشده به ترتیب
     */
    public function pending(): array
    {
        $rows = $this->db->query('SELECT name FROM migrations');
        $applied = array_map('strval', array_column($rows, 'name'));
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files);
        return array_values(array_filter(
            $files,
            static fn (string $f): bool => !in_array(basename($f), $applied, true)
        ));
    }

    /**
     * @return array<int, string> نام migrationهای اعمال‌شده در این اجرا
     */
    public function migrate(): array
    {
        $this->ensureTable();
        $appliedNow = [];
        foreach ($this->pending() as $file) {
            $sql = (string) file_get_contents($file);
            if ($sql === '') {
                continue;
            }
            // SQLite/MySQL پشتیبانی از چند statement در یک exec
            $this->db->pdo()->exec($sql);
            $this->db->execute(
                'INSERT INTO migrations (name, applied_at) VALUES (?, ?)',
                [basename($file), date('c')]
            );
            $appliedNow[] = basename($file);
        }
        return $appliedNow;
    }

    /**
     * وضعیت: تعداد کل migrationها، اعمال‌شده، در انتظار.
     *
     * @return array{total: int, applied: int, pending: int, list: array<int, string>}
     */
    public function status(): array
    {
        $this->ensureTable();
        $applied = array_map('strval', array_column(
            $this->db->query('SELECT name FROM migrations ORDER BY name'),
            'name'
        ));
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files);
        $all = array_map('basename', $files);
        $pendingList = array_values(array_diff($all, $applied));
        return [
            'total' => count($all),
            'applied' => count($applied),
            'pending' => count($pendingList),
            'list' => $pendingList,
        ];
    }
}
