<?php
/**
 * لیست دسته‌ها در پنل مدیریت + فرم ایجاد سریع
 */
use App\Helpers\Helper;

$categories = $categories ?? [];

$view->start('content'); ?>
<header class="content-header">
    <div class="content-title">
        <h1>دسته‌ها</h1>
        <span class="count-badge"><?= count($categories) ?></span>
    </div>
</header>

<div class="grid-two-col">
    <div class="card">
        <div class="card-header"><h2>ایجاد دسته جدید</h2></div>
        <div class="card-body">
            <form action="<?= Helper::url('/admin/categories/create') ?>" method="post">
                <?= Helper::csrfField() ?>

                <div class="form-group">
                    <label for="name">نام *</label>
                    <input type="text" id="name" name="name" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="slug">اسلاگ</label>
                    <input type="text" id="slug" name="slug" maxlength="100" placeholder="اختیاری — خودکار تولید می‌شود">
                </div>

                <div class="form-group">
                    <label for="description">توضیحات</label>
                    <textarea id="description" name="description" rows="3" maxlength="500"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">ایجاد دسته</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>لیست دسته‌ها</h2></div>
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <p class="empty">هنوز دسته‌ای ایجاد نشده.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>نام</th>
                            <th>اسلاگ</th>
                            <th>پست‌ها</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <a href="<?= Helper::url('/category/' . rawurlencode((string) $cat['slug'])) ?>" target="_blank">
                                        <?= Helper::e($cat['name']) ?>
                                    </a>
                                </td>
                                <td><code><?= Helper::e($cat['slug']) ?></code></td>
                                <td><?= (int) $cat['posts_count'] ?></td>
                                <td class="actions-cell">
                                    <a href="<?= Helper::url('/admin/categories/' . (int) $cat['id'] . '/edit') ?>" class="btn btn-small btn-ghost">ویرایش</a>
                                    <form action="<?= Helper::url('/admin/categories/' . (int) $cat['id'] . '/delete') ?>" method="post"
                                          onsubmit="return confirm('حذف این دسته؟ پست‌های آن بدون دسته می‌شوند.');">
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
</div>
<?php $view->end();
