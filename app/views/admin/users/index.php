<?php
/**
 * لیست کاربران در پنل مدیریت
 */
use App\Helpers\Helper;

$users = $users ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;
$roleFilter = $roleFilter ?? '';
$counts = $counts ?? ['all' => 0, 'admin' => 0, 'author' => 0, 'user' => 0];

$view->start('content'); ?>
<header class="content-header">
    <div class="content-title">
        <h1>کاربران</h1>
        <span class="count-badge"><?= Helper::faNumber($total) ?></span>
    </div>
</header>

<div class="filter-tabs">
    <a href="<?= Helper::url('/admin/users') ?>" class="filter-tab<?= $roleFilter === '' ? ' active' : '' ?>">
        همه (<?= Helper::faNumber($counts['all']) ?>)
    </a>
    <a href="<?= Helper::url('/admin/users?role=admin') ?>" class="filter-tab<?= $roleFilter === 'admin' ? ' active' : '' ?>">
        مدیران (<?= Helper::faNumber($counts['admin']) ?>)
    </a>
    <a href="<?= Helper::url('/admin/users?role=author') ?>" class="filter-tab<?= $roleFilter === 'author' ? ' active' : '' ?>">
        نویسندگان (<?= Helper::faNumber($counts['author']) ?>)
    </a>
    <a href="<?= Helper::url('/admin/users?role=user') ?>" class="filter-tab<?= $roleFilter === 'user' ? ' active' : '' ?>">
        کاربران (<?= Helper::faNumber($counts['user']) ?>)
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($users)): ?>
            <p class="empty">هیچ کاربری یافت نشد.</p>
        <?php else: ?>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>نام</th>
                            <th>ایمیل</th>
                            <th>نقش</th>
                            <th>وضعیت</th>
                            <th>پست‌ها</th>
                            <th>تاریخ عضویت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <a href="<?= Helper::url('/admin/users/' . (int) $u['id'] . '/edit') ?>" class="row-title">
                                        <?= Helper::e($u['name']) ?>
                                    </a>
                                </td>
                                <td><code><?= Helper::e($u['email']) ?></code></td>
                                <td>
                                    <span class="status-badge status-<?= Helper::e($u['role']) ?>">
                                        <?= Helper::roleLabel((string) $u['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int) $u['is_active'] === 1): ?>
                                        <span class="status-badge status-approved">فعال</span>
                                    <?php else: ?>
                                        <span class="status-badge status-spam">غیرفعال</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= Helper::faNumber($u['posts_count'] ?? 0) ?></td>
                                <td><?= Helper::formatDate($u['created_at'], 'Y/m/d') ?></td>
                                <td class="actions-cell">
                                    <a href="<?= Helper::url('/admin/users/' . (int) $u['id'] . '/edit') ?>" class="btn btn-small btn-ghost">ویرایش</a>
                                    <?php if ((int) $u['id'] !== (int) ($currentUser?->id() ?? 0)): ?>
                                        <form action="<?= Helper::url('/admin/users/' . (int) $u['id'] . '/delete') ?>" method="post"
                                              onsubmit="return confirm('حذف این کاربر؟ همه پست‌ها و نظرات او نیز حذف خواهند شد.');">
                                            <?= Helper::csrfField() ?>
                                            <button type="submit" class="btn btn-small btn-danger">حذف</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= Helper::url('/admin/users?page=' . ($page - 1)) ?>" class="page-link">→ قبلی</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="page-link page-current"><?= Helper::faNumber($i) ?></span>
            <?php else: ?>
                <a href="<?= Helper::url('/admin/users?page=' . $i) ?>" class="page-link"><?= Helper::faNumber($i) ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= Helper::url('/admin/users?page=' . ($page + 1)) ?>" class="page-link">بعدی ←</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php $view->end();
