<?php
/**
 * لیست نظرات در پنل مدیریت (moderation)
 */
use App\Helpers\Helper;

$comments = $comments ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$statusFilter = $statusFilter ?? '';
$counts = $counts ?? ['all' => 0, 'pending' => 0, 'approved' => 0, 'spam' => 0];

$view->start('content'); ?>
<header class="content-header">
    <div class="content-title">
        <h1>نظرات</h1>
        <span class="count-badge"><?= number_format((int) $total) ?></span>
    </div>
</header>

<div class="filter-tabs">
    <a href="<?= Helper::url('/admin/comments') ?>" class="filter-tab<?= $statusFilter === '' ? ' active' : '' ?>">
        همه (<?= (int) $counts['all'] ?>)
    </a>
    <a href="<?= Helper::url('/admin/comments?status=pending') ?>" class="filter-tab<?= $statusFilter === 'pending' ? ' active' : '' ?>">
        در انتظار (<?= (int) $counts['pending'] ?>)
    </a>
    <a href="<?= Helper::url('/admin/comments?status=approved') ?>" class="filter-tab<?= $statusFilter === 'approved' ? ' active' : '' ?>">
        تأییدشده (<?= (int) $counts['approved'] ?>)
    </a>
    <a href="<?= Helper::url('/admin/comments?status=spam') ?>" class="filter-tab<?= $statusFilter === 'spam' ? ' active' : '' ?>">
        هرزنامه (<?= (int) $counts['spam'] ?>)
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($comments)): ?>
            <p class="empty">هیچ نظری یافت نشد.</p>
        <?php else: ?>
            <ul class="comments-admin-list">
                <?php foreach ($comments as $comment): ?>
                    <li class="comment-admin-item">
                        <div class="comment-admin-avatar">
                            <?= Helper::e(mb_substr((string) $comment['author_name'], 0, 1)) ?>
                        </div>
                        <div class="comment-admin-body">
                            <div class="comment-admin-meta">
                                <strong><?= Helper::e($comment['author_name']) ?></strong>
                                <span class="comment-email"><?= Helper::e($comment['author_email']) ?></span>
                                <span class="status-badge status-<?= Helper::e($comment['status']) ?>">
                                    <?= Helper::commentStatusLabel((string) $comment['status']) ?>
                                </span>
                            </div>
                            <div class="comment-admin-content">
                                <?= nl2br(Helper::e($comment['content'])) ?>
                            </div>
                            <div class="comment-admin-footer">
                                <a href="<?= Helper::url('/post/' . rawurlencode((string) $comment['post_slug'])) ?>#comment-<?= (int) $comment['id'] ?>" target="_blank">
                                    روی «<?= Helper::e($comment['post_title']) ?>»
                                </a>
                                <span><?= Helper::formatDate($comment['created_at']) ?></span>
                                <span class="comment-ip">IP: <?= Helper::e($comment['ip_address'] ?? '—') ?></span>
                            </div>
                            <div class="comment-admin-actions">
                                <?php if ($comment['status'] !== 'approved'): ?>
                                    <form action="<?= Helper::url('/admin/comments/' . (int) $comment['id'] . '/approve') ?>" method="post" style="display:inline">
                                        <?= Helper::csrfField() ?>
                                        <button type="submit" class="btn btn-small btn-success">✓ تأیید</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($comment['status'] !== 'pending'): ?>
                                    <form action="<?= Helper::url('/admin/comments/' . (int) $comment['id'] . '/pending') ?>" method="post" style="display:inline">
                                        <?= Helper::csrfField() ?>
                                        <button type="submit" class="btn btn-small btn-warning">↺ در انتظار</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($comment['status'] !== 'spam'): ?>
                                    <form action="<?= Helper::url('/admin/comments/' . (int) $comment['id'] . '/spam') ?>" method="post" style="display:inline">
                                        <?= Helper::csrfField() ?>
                                        <button type="submit" class="btn btn-small btn-secondary">⚠ هرزنامه</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= Helper::url('/admin/comments/' . (int) $comment['id'] . '/delete') ?>" method="post" style="display:inline"
                                      onsubmit="return confirm('حذف این نظر؟');">
                                    <?= Helper::csrfField() ?>
                                    <button type="submit" class="btn btn-small btn-danger">✕ حذف</button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= Helper::url('/admin/comments?page=' . $page - 1 . ($statusFilter !== '' ? '&status=' . $statusFilter : '')) ?>" class="page-link">→ قبلی</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="page-link page-current"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= Helper::url('/admin/comments?page=' . $i . ($statusFilter !== '' ? '&status=' . $statusFilter : '')) ?>" class="page-link"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= Helper::url('/admin/comments?page=' . $page + 1 . ($statusFilter !== '' ? '&status=' . $statusFilter : '')) ?>" class="page-link">بعدی ←</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php $view->end();
