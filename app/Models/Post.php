<?php

declare(strict_types=1);

/**
 * Model پست — شامل منطق وبلاگ (پست منتشرشده، جستجو، افزایش بازدید)
 *
 * @package App\Models
 */

namespace App\Models;

final class Post extends Model
{
    protected static function table(): string
    {
        return 'posts';
    }

    /**
     * @return array<int, string>
     */
    protected static function fillable(): array
    {
        return [
            'user_id', 'category_id', 'title', 'slug', 'excerpt',
            'content', 'status', 'featured_image', 'views',
            'allow_comments', 'published_at', 'updated_at',
        ];
    }

    public function id(): int
    {
        return (int) ($this->attributes['id'] ?? 0);
    }

    public function title(): string
    {
        return (string) ($this->attributes['title'] ?? '');
    }

    public function slug(): string
    {
        return (string) ($this->attributes['slug'] ?? '');
    }

    public function excerpt(): ?string
    {
        $value = $this->attributes['excerpt'] ?? null;
        return $value === null || $value === '' ? null : (string) $value;
    }

    public function content(): string
    {
        return (string) ($this->attributes['content'] ?? '');
    }

    public function status(): string
    {
        return (string) ($this->attributes['status'] ?? 'draft');
    }

    public function userId(): int
    {
        return (int) ($this->attributes['user_id'] ?? 0);
    }

    public function categoryId(): ?int
    {
        $value = $this->attributes['category_id'] ?? null;
        return $value === null ? null : (int) $value;
    }

    public function featuredImage(): ?string
    {
        $value = $this->attributes['featured_image'] ?? null;
        return $value === null || $value === '' ? null : (string) $value;
    }

    public function views(): int
    {
        return (int) ($this->attributes['views'] ?? 0);
    }

    public function allowComments(): bool
    {
        return (int) ($this->attributes['allow_comments'] ?? 0) === 1;
    }

    public function publishedAt(): ?string
    {
        $value = $this->attributes['published_at'] ?? null;
        return $value === null || $value === '' ? null : (string) $value;
    }

    public function createdAt(): string
    {
        return (string) ($this->attributes['created_at'] ?? '');
    }

    public function updatedAt(): string
    {
        return (string) ($this->attributes['updated_at'] ?? '');
    }

    public function isPublished(): bool
    {
        return $this->status() === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status() === 'draft';
    }

    /**
     * پیدا کردن با slug.
     */
    public static function findBySlug(string $slug): ?self
    {
        return self::findBy('slug', $slug);
    }

    /**
     * گرفتن پست منتشرشده با slug + داده‌های مرتبط (نویسنده، دسته).
     *
     * @return array<string, mixed>|null
     */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return self::db()->queryOne(
            'SELECT p.*, u.name AS author_name, u.id AS author_id, '
            . 'c.name AS category_name, c.slug AS category_slug '
            . 'FROM posts p '
            . 'JOIN users u ON p.user_id = u.id '
            . 'LEFT JOIN categories c ON p.category_id = c.id '
            . 'WHERE p.slug = ? AND p.status = ? '
            . 'LIMIT 1',
            [$slug, 'published']
        );
    }

    /**
     * گرفتن پست با id برای ویرایش (شامل داده‌های مرتبط).
     *
     * @return array<string, mixed>|null
     */
    public static function findForAdmin(int $id): ?array
    {
        return self::db()->queryOne(
            'SELECT p.*, u.name AS author_name '
            . 'FROM posts p '
            . 'JOIN users u ON p.user_id = u.id '
            . 'WHERE p.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * آخرین پست‌های منتشرشده (برای صفحه اصلی).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function latest(int $limit = 10, int $offset = 0): array
    {
        return self::db()->query(
            'SELECT p.*, u.name AS author_name, '
            . 'c.name AS category_name, c.slug AS category_slug, '
            . '(SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = \'approved\') AS comments_count '
            . 'FROM posts p '
            . 'JOIN users u ON p.user_id = u.id '
            . 'LEFT JOIN categories c ON p.category_id = c.id '
            . 'WHERE p.status = ? '
            . 'ORDER BY COALESCE(p.published_at, p.created_at) DESC '
            . 'LIMIT ? OFFSET ?',
            ['published', $limit, $offset]
        );
    }

    /**
     * همه پست‌های منتشرشده با pagination.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function published(int $limit = 10, int $offset = 0): array
    {
        return self::latest($limit, $offset);
    }

    /**
     * شمارش پست‌های منتشرشده.
     */
    public static function publishedCount(): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM posts WHERE status = ?',
            ['published']
        );
    }

    /**
     * جستجو در پست‌های منتشرشده.
     *
     * @return array{results: array<int, array<string, mixed>>, total: int}
     */
    public static function search(string $q, int $limit = 10, int $offset = 0): array
    {
        $like = '%' . $q . '%';
        $results = self::db()->query(
            'SELECT p.*, u.name AS author_name, '
            . 'c.name AS category_name, c.slug AS category_slug '
            . 'FROM posts p '
            . 'JOIN users u ON p.user_id = u.id '
            . 'LEFT JOIN categories c ON p.category_id = c.id '
            . 'WHERE p.status = ? AND (p.title LIKE ? OR p.content LIKE ? OR p.excerpt LIKE ?) '
            . 'ORDER BY COALESCE(p.published_at, p.created_at) DESC '
            . 'LIMIT ? OFFSET ?',
            ['published', $like, $like, $like, $limit, $offset]
        );
        $total = (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM posts p '
            . 'WHERE p.status = ? AND (p.title LIKE ? OR p.content LIKE ? OR p.excerpt LIKE ?)',
            ['published', $like, $like, $like]
        );
        return ['results' => $results, 'total' => $total];
    }

    /**
     * پست‌های منتشرشده توسط کاربر خاص.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publishedByUser(int $userId, int $limit = 10, int $offset = 0): array
    {
        return self::db()->query(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug '
            . 'FROM posts p '
            . 'LEFT JOIN categories c ON p.category_id = c.id '
            . 'WHERE p.user_id = ? AND p.status = ? '
            . 'ORDER BY COALESCE(p.published_at, p.created_at) DESC '
            . 'LIMIT ? OFFSET ?',
            [$userId, 'published', $limit, $offset]
        );
    }

    /**
     * همه پست‌ها برای پنل مدیریت (شامل پیش‌نویس‌ها).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(int $limit = 25, int $offset = 0, string $statusFilter = ''): array
    {
        $sql = 'SELECT p.*, u.name AS author_name, '
            . 'c.name AS category_name, '
            . '(SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comments_count '
            . 'FROM posts p '
            . 'JOIN users u ON p.user_id = u.id '
            . 'LEFT JOIN categories c ON p.category_id = c.id';
        $params = [];
        if ($statusFilter !== '') {
            $sql .= ' WHERE p.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY p.created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;
        return self::db()->query($sql, $params);
    }

    /**
     * شمارش همه پست‌ها برای پنل مدیریت.
     */
    public static function countForAdmin(string $statusFilter = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM posts p';
        $params = [];
        if ($statusFilter !== '') {
            $sql .= ' WHERE p.status = ?';
            $params[] = $statusFilter;
        }
        return (int) self::db()->queryScalar($sql, $params);
    }

    /**
     * پست‌های محبوب (پربازدید).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function popular(int $limit = 5): array
    {
        return self::db()->query(
            'SELECT p.id, p.title, p.slug, p.views '
            . 'FROM posts p '
            . 'WHERE p.status = ? AND p.views > 0 '
            . 'ORDER BY p.views DESC '
            . 'LIMIT ?',
            ['published', $limit]
        );
    }

    /**
     * افزایش شمارنده بازدید (atomic).
     */
    public function incrementViews(): void
    {
        self::db()->execute(
            'UPDATE posts SET views = views + 1 WHERE id = ?',
            [$this->id()]
        );
        $this->attributes['views'] = $this->views() + 1;
    }

    /**
     * نظرات تأییدشده برای این پست.
     *
     * @return array<int, array<string, mixed>>
     */
    public function approvedComments(): array
    {
        return self::db()->query(
            'SELECT * FROM comments WHERE post_id = ? AND status = ? ORDER BY created_at ASC',
            [$this->id(), 'approved']
        );
    }

    /**
     * شمارش نظرات تأییدشده.
     */
    public function approvedCommentCount(): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM comments WHERE post_id = ? AND status = ?',
            [$this->id(), 'approved']
        );
    }

    /**
     * ایجاد پست جدید با داده.
     *
     * @param array<string, mixed> $data
     */
    public static function create(array $data): self
    {
        $post = new self([
            'user_id' => $data['user_id'] ?? 0,
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'] ?? '',
            'slug' => $data['slug'] ?? '',
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'] ?? '',
            'status' => $data['status'] ?? 'draft',
            'featured_image' => $data['featured_image'] ?? null,
            'allow_comments' => $data['allow_comments'] ?? 1,
            'published_at' => ($data['status'] ?? '') === 'published'
                ? ($data['published_at'] ?? date('c'))
                : null,
        ]);
        $post->save();
        return $post;
    }

    /**
     * به‌روزرسانی پست با داده.
     *
     * @param array<string, mixed> $data
     */
    public function updateFromData(array $data): void
    {
        if (isset($data['title'])) {
            $this->attributes['title'] = $data['title'];
        }
        if (isset($data['slug'])) {
            $this->attributes['slug'] = $data['slug'];
        }
        if (array_key_exists('category_id', $data)) {
            $this->attributes['category_id'] = $data['category_id'] === '' ? null : (int) $data['category_id'];
        }
        if (isset($data['excerpt'])) {
            $this->attributes['excerpt'] = $data['excerpt'];
        }
        if (isset($data['content'])) {
            $this->attributes['content'] = $data['content'];
        }
        if (isset($data['status'])) {
            $this->attributes['status'] = $data['status'];
        }
        if (array_key_exists('featured_image', $data)) {
            $this->attributes['featured_image'] = $data['featured_image'];
        }
        if (isset($data['allow_comments'])) {
            $this->attributes['allow_comments'] = $data['allow_comments'] ? 1 : 0;
        }
        // اگر status به published تغییر کرد و published_at خالی است، حالا تنظیم کن
        if ($this->attributes['status'] === 'published' && empty($this->attributes['published_at'])) {
            $this->attributes['published_at'] = date('c');
        }
        $this->attributes['updated_at'] = date('c');
        $this->save();
    }

    /**
     * اطمینان از یکت بودن slug.
     */
    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug;
        $i = 1;
        while (true) {
            $sql = 'SELECT id FROM posts WHERE slug = ?';
            $params = [$slug];
            if ($ignoreId !== null) {
                $sql .= ' AND id != ?';
                $params[] = $ignoreId;
            }
            $exists = self::db()->queryOne($sql, $params);
            if ($exists === null) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }
}
