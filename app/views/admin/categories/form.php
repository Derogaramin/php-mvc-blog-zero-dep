<?php
/**
 * فرم ویرایش دسته
 */
use App\Helpers\Helper;

$category = $category ?? [];
$categories = $categories ?? [];

$view->start('content'); ?>
<header class="content-header">
    <h1>ویرایش دسته</h1>
</header>

<form action="<?= Helper::url('/admin/categories/' . (int) $category['id'] . '/edit') ?>" method="post" class="category-form">
    <?= Helper::csrfField() ?>

    <div class="card">
        <div class="card-body">
            <div class="form-group">
                <label for="name">نام *</label>
                <input type="text" id="name" name="name" required maxlength="100"
                    value="<?= Helper::e($category['name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="slug">اسلاگ *</label>
                <input type="text" id="slug" name="slug" required maxlength="100"
                    value="<?= Helper::e($category['slug'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="description">توضیحات</label>
                <textarea id="description" name="description" rows="4" maxlength="500"><?= Helper::e($category['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="parent_id">دسته والد</label>
                <select id="parent_id" name="parent_id">
                    <option value="">— بدون والد —</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php if ((int) $cat['id'] === (int) $category['id']) continue; ?>
                        <option value="<?= (int) $cat['id'] ?>"
                            <?= (int) ($category['parent_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= Helper::e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                <a href="<?= Helper::url('/admin/categories') ?>" class="btn btn-ghost">انصراف</a>
            </div>
        </div>
    </div>
</form>
<?php $view->end();
