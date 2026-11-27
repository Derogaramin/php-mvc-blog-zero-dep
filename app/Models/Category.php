<?php

declare(strict_types=1);

/**
 * Model دسته‌بندی — نام، اسلاگ، توضیحات
 *
 * @package App\Models
 */

namespace App\Models;

final class Category extends Model
{
    protected static function table(): string
    {
        return 'categories';
    }

    /**
     * @return array<int, string>
     */
    protected static function fillable(): array
    {
        return ['name', 'slug', 'description', 'parent_id', 'updated_at'];
    }

    public function id(): int
    {
        return (int) ($this->attributes['id'] ?? 0);
    }

    public function name(): string
    {
        return (string) ($this->attributes['name'] ?? '');
    }

    public function slug(): string
    {
        return (string) ($this->attributes['slug'] ?? '');
    }

    public function description(): ?string
    {
        $value = $this->attributes['description'] ?? null;
        return $value === null || $value === '' ? null : (string) $value;
    }

    public function parentId(): ?int
    {
        $value = $this->attributes['parent_id'] ?? null;
        return $value === null ? null : (int) $value;
    }

    /**
     * تعداد پست‌های منتشرشده در این دسته.
     */
    public function postCount(): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM posts WHERE category_id = ? AND status = ?',
            [$this->id(), 'published']
        );
    }

    /**
     * همه دسته‌ها با شمارش پست‌ها.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allWithCounts(): array
    {
        return self::db()->query(
            'SELECT c.*, '
            . '(SELECT COUNT(*) FROM posts WHERE category_id = c.id AND status = \'published\') AS posts_count '
            . 'FROM categories c ORDER BY c.name ASC'
        );
    }

    /**
     * دسته با slug.
     */
    public static function findBySlug(string $slug): ?self
    {
        return self::findBy('slug', $slug);
    }

    /**
     * پست‌های منتشرشده در این دسته (با pagination).
     *
     * @return array<int, array<string, mixed>>
     */
    public function publishedPosts(int $limit = 10, int $offset = 0): array
    {
        return self::db()->query(
            'SELECT p.*, u.name AS author_name, c.name AS category_name, c.slug AS category_slug '
            . 'FROM posts p '
            . 'JOIN users u ON p.user_id = u.id '
            . 'LEFT JOIN categories c ON p.category_id = c.id '
            . 'WHERE p.category_id = ? AND p.status = ? '
            . 'ORDER BY p.published_at DESC, p.created_at DESC '
            . 'LIMIT ? OFFSET ?',
            [$this->id(), 'published', $limit, $offset]
        );
    }

    /**
     * شمارش پست‌های منتشرشده در این دسته.
     */
    public function publishedPostCount(): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM posts WHERE category_id = ? AND status = ?',
            [$this->id(), 'published']
        );
    }
}
