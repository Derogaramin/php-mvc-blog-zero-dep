<?php
/**
 * لیست پست‌ها در پنل مدیریت
 */
use App\Helpers\Helper;

$posts = $posts ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$statusFilter = $statusFilter ?? '';

$view->start('content'); ?>
<header class="content-header">
    <div class="content-title">
        <h1>پست‌ها</h1>
        <span class="count-badge"><?= number_format((int) $total) ?></span>
    </div>
    <a href="<?= Helper::url('/admin/posts/create') ?>" class="btn btn-primary">+ پست جدید</a>
</header>

<div class="filter-tabs">
    <a href="<?= Helper::url('/admin/posts') ?>" class="filter-tab<?= $statusFilter === '' ? ' active' : '' ?>">
        همه
    </a>
    <a href="<?= Helper::url('/admin/posts?status=published') ?>" class="filter-tab<?= $statusFilter === 'published' ? ' active' : '' ?>">
        منتشرشده
    </a>
    <a href="<?= Helper::url('/admin/posts?status=draft') ?>" class="filter-tab<?= $statusFilter === 'draft' ? ' active' : '' ?>">
        پیش‌نویس
    </a>
    <a href="<?= Helper::url('/admin/posts?status=archived') ?>" class="filter-tab<?= $statusFilter === 'archived' ? ' active' : '' ?>">
        بایگانی‌شده
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($posts)): ?>
            <p class="empty">هیچ پستی یافت نشد.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>نویسنده</th>
                        <th>دسته</th>
                        <th>وضعیت</th>
                        <th>نظرات</th>
                        <th>تاریخ</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td>
                                <a href="<?= Helper::url('/admin/posts/' . (int) $post['id'] . '/edit') ?>" class="row-title">
                                    <?= Helper::e($post['title']) ?>
                                </a>
                                <?php if (!empty($post['slug'])): ?>
                                    <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="row-action" target="_blank">مشاهده ↗</a>
                                <?php endif; ?>
                            </td>
                            <td><?= Helper::e($post['author_name']) ?></td>
                            <td><?= Helper::e($post['category_name'] ?? '—') ?></td>
                            <td>
                                <span class="status-badge status-<?= Helper::e($post['status']) ?>">
                                    <?= Helper::postStatusLabel((string) $post['status']) ?>
                                </span>
                            </td>
                            <td><?= (int) ($post['comments_count'] ?? 0) ?></td>
                            <td><?= Helper::formatDate($post['created_at'], 'Y-m-d') ?></td>
                            <td class="actions-cell">
                                <a href="<?= Helper::url('/admin/posts/' . (int) $post['id'] . '/edit') ?>" class="btn btn-small btn-ghost">ویرایش</a>
                                <form action="<?= Helper::url('/admin/posts/' . (int) $post['id'] . '/delete') ?>" method="post"
                                      onsubmit="return confirm('آیا مطمئن هستید که می‌خواهید این پست را حذف کنید؟');">
                                    <?= Helper::csrfField() ?>
                                    <button type="submit" class="btn btn-small btn-danger">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= Helper::url('/admin/posts?page=' . $page - 1 . ($statusFilter !== '' ? '&status=' . $statusFilter : '')) ?>" class="page-link">→ قبلی</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="page-link page-current"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= Helper::url('/admin/posts?page=' . $i . ($statusFilter !== '' ? '&status=' . $statusFilter : '')) ?>" class="page-link"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= Helper::url('/admin/posts?page=' . $page + 1 . ($statusFilter !== '' ? '&status=' . $statusFilter : '')) ?>" class="page-link">بعدی ←</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php $view->end();
