<?php
/**
 * فرم ایجاد/ویرایش پست
 */
use App\Helpers\Helper;

$post = $post ?? null;
$categories = $categories ?? [];
$tags = $tags ?? '';
$isEdit = $isEdit ?? false;
$errors = $errors ?? [];

$view->start('content'); ?>
<header class="content-header">
    <h1><?= $isEdit ? 'ویرایش پست' : 'پست جدید' ?></h1>
    <?php if ($isEdit && !empty($post['slug'])): ?>
        <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" target="_blank" class="btn btn-ghost btn-small">مشاهده ↗</a>
    <?php endif; ?>
</header>

<?php if (!empty($errors)): ?>
    <div class="flash flash-error">
        <strong>خطا در فرم:</strong>
        <ul>
            <?php foreach ($errors as $field => $msg): ?>
                <li><?= Helper::e($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= $isEdit ? Helper::url('/admin/posts/' . (int) $post['id'] . '/edit') : Helper::url('/admin/posts/create') ?>" method="post" class="post-form">
    <?= Helper::csrfField() ?>

    <div class="form-grid">
        <div class="form-main">
            <div class="form-group">
                <label for="title">عنوان *</label>
                <input type="text" id="title" name="title" required maxlength="200"
                    value="<?= Helper::e($post['title'] ?? '') ?>"
                    placeholder="عنوان جذاب پست">
            </div>

            <div class="form-group">
                <label for="slug">اسلاگ (URL)</label>
                <input type="text" id="slug" name="slug" maxlength="200"
                    value="<?= Helper::e($post['slug'] ?? '') ?>"
                    placeholder="به‌صورت خودکار از عنوان ساخته می‌شود">
                <small class="form-hint">اگر خالی بگذارید، از عنوان تولید می‌شود.</small>
            </div>

            <div class="form-group">
                <label for="excerpt">خلاصه</label>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="500"
                    placeholder="خلاصه کوتاه پست برای نمایش در لیست و موتورهای جستجو"><?= Helper::e($post['excerpt'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="content">محتوای پست *</label>
                <textarea id="content" name="content" rows="20" required maxlength="100000"
                    placeholder="محتوای پست را اینجا بنویسید..."><?= Helper::e($post['content'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="tags">برچسب‌ها (با کاما جدا کنید)</label>
                <input type="text" id="tags" name="tags" maxlength="500"
                    value="<?= Helper::e($tags) ?>"
                    placeholder="php, mvc, tutorial">
            </div>
        </div>

        <div class="form-sidebar">
            <div class="card">
                <div class="card-header"><h3>انتشار</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="status">وضعیت</label>
                        <select id="status" name="status">
                            <option value="draft" <?= ($post['status'] ?? '') === 'draft' ? 'selected' : '' ?>>پیش‌نویس</option>
                            <option value="published" <?= ($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>منتشرشده</option>
                            <option value="archived" <?= ($post['status'] ?? '') === 'archived' ? 'selected' : '' ?>>بایگانی‌شده</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="allow_comments" value="1"
                                <?= (int) ($post['allow_comments'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <span>اجازه ثبت نظر</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-block">
                            <?= $isEdit ? 'ذخیره تغییرات' : 'ایجاد پست' ?>
                        </button>
                        <a href="<?= Helper::url('/admin/posts') ?>" class="btn btn-ghost btn-block">انصراف</a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>دسته‌بندی</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <select id="category_id" name="category_id">
                            <option value="">— بدون دسته —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"
                                    <?= (int) ($post['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= Helper::e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($categories)): ?>
                            <small class="form-hint">
                                <a href="<?= Helper::url('/admin/categories') ?>">یک دسته بسازید</a>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>تصویر شاخص</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="featured_image">URL تصویر</label>
                        <input type="text" id="featured_image" name="featured_image" maxlength="500"
                            value="<?= Helper::e($post['featured_image'] ?? '') ?>"
                            placeholder="/uploads/featured.jpg">
                    </div>

                    <div class="form-group">
                        <label>یا تصویر جدید آپلود کنید</label>
                        <div class="upload-zone" id="upload-zone">
                            <input type="file" id="image-upload" accept="image/jpeg,image/png,image/webp" hidden>
                            <button type="button" class="btn btn-secondary btn-small" onclick="document.getElementById('image-upload').click()">
                                📁 انتخاب فایل
                            </button>
                            <p class="form-hint" style="text-align: center; margin-top: 8px;">
                                JPG، PNG یا WebP — حداکثر ۲ مگابایت
                            </p>
                        </div>
                        <div id="upload-status" style="margin-top: 8px;"></div>
                    </div>

                    <?php if (!empty($post['featured_image'])): ?>
                        <img src="<?= Helper::e($post['featured_image']) ?>" alt="" class="featured-preview">
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>
<?php $view->end();
