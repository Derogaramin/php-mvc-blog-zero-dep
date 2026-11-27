<?php
/**
 * داشبورد مدیریت
 */
use App\Helpers\Helper;

$stats = $stats ?? [];
$recentPosts = $recentPosts ?? [];
$recentComments = $recentComments ?? [];

$view->start('content'); ?>
<div class="dashboard-grid">
    <div class="stat-card">
        <div class="stat-icon">📝</div>
        <div class="stat-body">
            <div class="stat-value"><?= Helper::faNumber($stats['posts'] ?? 0) ?></div>
            <div class="stat-label">کل پست‌ها</div>
            <div class="stat-sub"><?= Helper::faNumber($stats['published'] ?? 0) ?> منتشرشده، <?= Helper::faNumber($stats['drafts'] ?? 0) ?> پیش‌نویس</div>
        </div>
    </div>

    <div class="stat-card stat-warning">
        <div class="stat-icon">💬</div>
        <div class="stat-body">
            <div class="stat-value"><?= Helper::faNumber($stats['comments'] ?? 0) ?></div>
            <div class="stat-label">کل نظرات</div>
            <div class="stat-sub"><?= Helper::faNumber($stats['pending_comments'] ?? 0) ?> در انتظار تأیید</div>
        </div>
    </div>

    <div class="stat-card stat-info">
        <div class="stat-icon">👥</div>
        <div class="stat-body">
            <div class="stat-value"><?= Helper::faNumber($stats['users'] ?? 0) ?></div>
            <div class="stat-label">کاربران</div>
        </div>
    </div>

    <div class="stat-card stat-success">
        <div class="stat-icon">🏷️</div>
        <div class="stat-body">
            <div class="stat-value"><?= Helper::faNumber($stats['categories'] ?? 0) ?></div>
            <div class="stat-label">دسته‌ها</div>
        </div>
    </div>
</div>

<div class="dashboard-actions">
    <a href="<?= Helper::url('/admin/posts/create') ?>" class="btn btn-primary">+ پست جدید</a>
    <a href="<?= Helper::url('/admin/categories') ?>" class="btn btn-secondary">+ دسته جدید</a>
    <?php if (($stats['pending_comments'] ?? 0) > 0): ?>
        <a href="<?= Helper::url('/admin/comments?status=pending') ?>" class="btn btn-warning">
            <?= Helper::faNumber($stats['pending_comments']) ?> نظر در انتظار
        </a>
    <?php endif; ?>
    <a href="<?= Helper::url('/admin/backup') ?>" class="btn btn-ghost">📦 بکاپ دیتابیس</a>
</div>

<div class="dashboard-row">
    <div class="dashboard-col">
        <div class="card">
            <div class="card-header">
                <h2>آخرین پست‌ها</h2>
                <a href="<?= Helper::url('/admin/posts') ?>" class="card-action">همه ←</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentPosts)): ?>
                    <p class="empty">هنوز پستی ایجاد نشده.</p>
                <?php else: ?>
                    <ul class="recent-list">
                        <?php foreach ($recentPosts as $post): ?>
                            <li>
                                <a href="<?= Helper::url('/admin/posts/' . (int) $post['id'] . '/edit') ?>">
                                    <?= Helper::e($post['title']) ?>
                                </a>
                                <div class="recent-meta">
                                    <span class="status-badge status-<?= Helper::e($post['status']) ?>">
                                        <?= Helper::postStatusLabel((string) $post['status']) ?>
                                    </span>
                                    <span><?= Helper::timeAgo($post['created_at']) ?></span>
                                    <?php if ((int) ($post['comments_count'] ?? 0) > 0): ?>
                                        <span>💬 <?= Helper::faNumber($post['comments_count']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dashboard-col">
        <div class="card">
            <div class="card-header">
                <h2>آخرین نظرات</h2>
                <a href="<?= Helper::url('/admin/comments') ?>" class="card-action">همه ←</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentComments)): ?>
                    <p class="empty">هنوز نظری ثبت نشده.</p>
                <?php else: ?>
                    <ul class="recent-list">
                        <?php foreach ($recentComments as $comment): ?>
                            <li>
                                <div class="comment-preview">
                                    <strong><?= Helper::e($comment['author_name']) ?></strong>
                                    <span class="status-badge status-<?= Helper::e($comment['status']) ?>">
                                        <?= Helper::commentStatusLabel((string) $comment['status']) ?>
                                    </span>
                                </div>
                                <a href="<?= Helper::url('/admin/comments?status=' . $comment['status']) ?>">
                                    روی «<?= Helper::e($comment['post_title']) ?>»
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $view->end();
