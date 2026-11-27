<?php

declare(strict_types=1);

/**
 * Model برچسب — با رابطه چندبه‌چند با پست‌ها
 *
 * @package App\Models
 */

namespace App\Models;

final class Tag extends Model
{
    protected static function table(): string
    {
        return 'tags';
    }

    /**
     * @return array<int, string>
     */
    protected static function fillable(): array
    {
        return ['name', 'slug'];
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

    /**
     * پیدا کردن با slug.
     */
    public static function findBySlug(string $slug): ?self
    {
        return self::findBy('slug', $slug);
    }

    /**
     * پست‌های منتشرشده با این برچسب.
     *
     * @return array<int, array<string, mixed>>
     */
    public function publishedPosts(int $limit = 10, int $offset = 0): array
    {
        return self::db()->query(
            'SELECT p.*, u.name AS author_name, '
            . 'c.name AS category_name, c.slug AS category_slug '
            . 'FROM posts p '
            . 'JOIN post_tags pt ON pt.post_id = p.id '
            . 'JOIN users u ON p.user_id = u.id '
            . 'LEFT JOIN categories c ON p.category_id = c.id '
            . 'WHERE pt.tag_id = ? AND p.status = ? '
            . 'ORDER BY COALESCE(p.published_at, p.created_at) DESC '
            . 'LIMIT ? OFFSET ?',
            [$this->id(), 'published', $limit, $offset]
        );
    }

    public function publishedPostCount(): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM posts p '
            . 'JOIN post_tags pt ON pt.post_id = p.id '
            . 'WHERE pt.tag_id = ? AND p.status = ?',
            [$this->id(), 'published']
        );
    }

    /**
     * همه برچسب‌ها با شمارش پست.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allWithCounts(): array
    {
        return self::db()->query(
            'SELECT t.*, '
            . '(SELECT COUNT(*) FROM post_tags pt '
            . ' JOIN posts p ON pt.post_id = p.id '
            . ' WHERE pt.tag_id = t.id AND p.status = \'published\') AS posts_count '
            . 'FROM tags t '
            . 'WHERE EXISTS ('
            . ' SELECT 1 FROM post_tags pt'
            . ' JOIN posts p ON pt.post_id = p.id'
            . ' WHERE pt.tag_id = t.id AND p.status = \'published\''
            . ') '
            . 'ORDER BY posts_count DESC, t.name ASC'
        );
    }

    /**
     * برچسب‌های یک پست.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forPost(int $postId): array
    {
        return self::db()->query(
            'SELECT t.* FROM tags t '
            . 'JOIN post_tags pt ON pt.tag_id = t.id '
            . 'WHERE pt.post_id = ? ORDER BY t.name',
            [$postId]
        );
    }

    /**
     * sync کردن برچسب‌های یک پست — replace all.
     *
     * @param array<int, string> $tagNames
     */
    public static function syncForPost(int $postId, array $tagNames): void
    {
        // حذف همه روابط قدیمی
        self::db()->execute('DELETE FROM post_tags WHERE post_id = ?', [$postId]);

        $unique = array_unique(array_map('trim', $tagNames));
        foreach ($unique as $name) {
            if ($name === '') {
                continue;
            }
            $slug = \App\Helpers\Helper::slug($name);
            // پیدا یا ایجاد برچسب
            $existing = self::findBySlug($slug);
            $tagId = $existing?->id();
            if ($tagId === null) {
                $tag = new self(['name' => $name, 'slug' => $slug]);
                $tag->save();
                $tagId = $tag->id();
            }
            // درج رابطه (ignore در صورت تکرار)
            self::db()->execute(
                'INSERT OR IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)',
                [$postId, $tagId]
            );
        }
    }
}
