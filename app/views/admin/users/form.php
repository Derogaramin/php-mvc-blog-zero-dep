<?php
/**
 * فرم ویرایش کاربر (در پنل admin)
 */
use App\Helpers\Helper;

$user = $user ?? [];

$view->start('content'); ?>
<header class="content-header">
    <h1>ویرایش کاربر</h1>
    <a href="<?= Helper::url('/admin/users') ?>" class="btn btn-ghost btn-small">← بازگشت</a>
</header>

<form action="<?= Helper::url('/admin/users/' . (int) $user['id'] . '/edit') ?>" method="post">
    <?= Helper::csrfField() ?>

    <div class="card">
        <div class="card-header"><h2>اطلاعات کاربر</h2></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">نام *</label>
                    <input type="text" id="name" name="name" required maxlength="100"
                        value="<?= Helper::e($user['name']) ?>">
                </div>
                <div class="form-group">
                    <label for="email">ایمیل (غیرقابل تغییر)</label>
                    <input type="email" value="<?= Helper::e($user['email']) ?>" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="role">نقش</label>
                    <select id="role" name="role">
                        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>کاربر</option>
                        <option value="author" <?= $user['role'] === 'author' ? 'selected' : '' ?>>نویسنده</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>مدیر</option>
                    </select>
                    <small class="form-hint">نقش‌ها: کاربر (فقط کامنت)، نویسنده (نمی‌تواند وارد پنل شود)، مدیر (دسترسی کامل).</small>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" value="1"
                            <?= (int) ($user['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                        <span>حساب فعال</span>
                    </label>
                    <small class="form-hint">اگر غیرفعال باشد، کاربر نمی‌تواند وارد شود.</small>
                </div>
            </div>

            <div class="form-group">
                <label for="bio">بیوگرافی</label>
                <textarea id="bio" name="bio" rows="4" maxlength="500"><?= Helper::e($user['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                <a href="<?= Helper::url('/admin/users') ?>" class="btn btn-ghost">انصراف</a>
            </div>
        </div>
    </div>
</form>
<?php $view->end();
