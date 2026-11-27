<?php
/**
 * صفحه لیست بکاپ‌ها
 */
use App\Helpers\Helper;

$backups = $backups ?? [];

$view->start('content'); ?>
<header class="content-header">
    <h1>بکاپ دیتابیس</h1>
    <form action="<?= Helper::url('/admin/backup/create') ?>" method="post">
        <?= Helper::csrfField() ?>
        <button type="submit" class="btn btn-primary">+ بکاپ جدید</button>
    </form>
</header>

<div class="card">
    <div class="card-header">
        <h2>بکاپ‌های موجود</h2>
    </div>
    <div class="card-body">
        <?php if (empty($backups)): ?>
            <p class="empty">هنوز بکاپی ایجاد نشده. برای ساخت بکاپ روی دکمه بالا کلیک کنید.</p>
        <?php else: ?>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>نام فایل</th>
                            <th>اندازه</th>
                            <th>تاریخ</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $b): ?>
                            <tr>
                                <td><code><?= Helper::e($b['name']) ?></code></td>
                                <td><?= Helper::faNumber(round((int) $b['size'] / 1024)) ?> KB</td>
                                <td><?= Helper::formatDate($b['date'], 'datetime') ?></td>
                                <td class="actions-cell">
                                    <a href="<?= Helper::url('/admin/backup/' . rawurlencode($b['name']) . '/download') ?>" class="btn btn-small btn-ghost">دانلود</a>
                                    <form action="<?= Helper::url('/admin/backup/' . rawurlencode($b['name']) . '/delete') ?>" method="post"
                                          onsubmit="return confirm('حذف این بکاپ؟');">
                                        <?= Helper::csrfField() ?>
                                        <button type="submit" class="btn btn-small btn-danger">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>راهنما</h2></div>
    <div class="card-body">
        <p style="font-size: var(--text-sm); color: var(--color-text-muted); line-height: 1.7;">
            بکاپ‌ها به‌صورت فایل فشرده gz در پوشه <code>storage/backups/</code> ذخیره می‌شوند.
            برای بکاپ خودکار روزانه، می‌توانید از cron job استفاده کنید:
        </p>
        <pre style="background: var(--color-bg-mute); padding: var(--space-3); border-radius: var(--radius); font-size: var(--text-xs); overflow-x: auto; direction: ltr; text-align: left;">0 3 * * * curl -X POST -d "_csrf=..." http://localhost/admin/backup/create</pre>
        <p style="font-size: var(--text-sm); color: var(--color-text-muted); margin-top: var(--space-3);">
            یا با اجرای مستقیم PHP:
        </p>
        <pre style="background: var(--color-bg-mute); padding: var(--space-3); border-radius: var(--radius); font-size: var(--text-xs); overflow-x: auto; direction: ltr; text-align: left;">php scripts/backup.php</pre>
    </div>
</div>
<?php $view->end();
