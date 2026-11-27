<?php

declare(strict_types=1);

/**
 * Model نظر — شامل نظرات کاربران و مهمان
 *
 * @package App\Models
 */

namespace App\Models;

final class Comment extends Model
{
    protected static function table(): string
    {
        return 'comments';
    }

    /**
     * @return array<int, string>
     */
    protected static function fillable(): array
    {
        return ['post_id', 'user_id', 'author_name', 'author_email', 'content', 'status', 'ip_address', 'user_agent', 'parent_id'];
    }

    public function id(): int
    {
        return (int) ($this->attributes['id'] ?? 0);
    }

    public function postId(): int
    {
        return (int) ($this->attributes['post_id'] ?? 0);
    }

    public function parentId(): ?int
    {
        $value = $this->attributes['parent_id'] ?? null;
        return $value === null ? null : (int) $value;
    }

    public function userId(): ?int
    {
        $value = $this->attributes['user_id'] ?? null;
        return $value === null ? null : (int) $value;
    }

    public function authorName(): string
    {
        return (string) ($this->attributes['author_name'] ?? '');
    }

    public function authorEmail(): string
    {
        return (string) ($this->attributes['author_email'] ?? '');
    }

    public function content(): string
    {
        return (string) ($this->attributes['content'] ?? '');
    }

    public function status(): string
    {
        return (string) ($this->attributes['status'] ?? 'pending');
    }

    public function createdAt(): string
    {
        return (string) ($this->attributes['created_at'] ?? '');
    }

    public function isApproved(): bool
    {
        return $this->status() === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status() === 'pending';
    }

    public function isSpam(): bool
    {
        return $this->status() === 'spam';
    }

    /**
     * ساخت نظر جدید (همیشه در وضعیت pending، مگر کاربر admin باشد).
     *
     * @param array<string, mixed> $data
     */
    public static function createForPost(int $postId, array $data, bool $autoApprove = false): self
    {
        $comment = new self([
            'post_id' => $postId,
            'user_id' => $data['user_id'] ?? null,
            'author_name' => $data['author_name'] ?? '',
            'author_email' => $data['author_email'] ?? '',
            'content' => $data['content'] ?? '',
            'status' => $autoApprove ? 'approved' : 'pending',
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
        ]);
        $comment->save();
        return $comment;
    }

    /**
     * نظرات تأییدشده یک پست به‌صورت درخت (nested).
     *
     * @return array<int, array<string, mixed>> نظرات ریشه
     */
    public static function approvedTree(int $postId): array
    {
        $rows = self::db()->query(
            'SELECT * FROM comments WHERE post_id = ? AND status = ? ORDER BY created_at ASC',
            [$postId, 'approved']
        );
        return self::buildTree($rows, null);
    }

    /**
     * ساخت درخت از لیست مسطح.
     *
     * @param array<int, array<string, mixed>> $comments
     * @return array<int, array<string, mixed>>
     */
    private static function buildTree(array $comments, ?int $parentId): array
    {
        $tree = [];
        foreach ($comments as $c) {
            $cParent = $c['parent_id'] !== null ? (int) $c['parent_id'] : null;
            if ($cParent === $parentId) {
                $c['children'] = self::buildTree($comments, (int) $c['id']);
                $tree[] = $c;
            }
        }
        return $tree;
    }

    /**
     * نظرات برای یک پست (در پنل مدیریت، شامل همه وضعیت‌ها).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forPost(int $postId): array
    {
        return self::db()->query(
            'SELECT c.*, u.name AS user_name, u.email AS user_email '
            . 'FROM comments c '
            . 'LEFT JOIN users u ON c.user_id = u.id '
            . 'WHERE c.post_id = ? '
            . 'ORDER BY c.created_at DESC',
            [$postId]
        );
    }

    /**
     * همه نظرات برای پنل مدیریت (با pagination و فیلتر).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(int $limit = 25, int $offset = 0, string $statusFilter = ''): array
    {
        $sql = 'SELECT c.*, p.title AS post_title, p.slug AS post_slug, '
            . 'u.name AS user_name '
            . 'FROM comments c '
            . 'JOIN posts p ON c.post_id = p.id '
            . 'LEFT JOIN users u ON c.user_id = u.id';
        $params = [];
        if ($statusFilter !== '') {
            $sql .= ' WHERE c.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY c.created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;
        return self::db()->query($sql, $params);
    }

    public static function countForAdmin(string $statusFilter = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM comments c';
        $params = [];
        if ($statusFilter !== '') {
            $sql .= ' WHERE c.status = ?';
            $params[] = $statusFilter;
        }
        return (int) self::db()->queryScalar($sql, $params);
    }

    /**
     * شمارش بر اساس وضعیت.
     */
    public static function countByStatus(string $status): int
    {
        return (int) self::db()->queryScalar(
            'SELECT COUNT(*) FROM comments WHERE status = ?',
            [$status]
        );
    }

    /**
     * تغییر وضعیت نظر.
     */
    public function updateStatus(string $status): void
    {
        $this->attributes['status'] = $status;
        $this->save();
    }

    /**
     * تأیید نظر.
     */
    public function approve(): void
    {
        $this->updateStatus('approved');
    }

    /**
     * علامت‌گذاری به‌عنوان هرزنامه.
     */
    public function markSpam(): void
    {
        $this->updateStatus('spam');
    }
}
