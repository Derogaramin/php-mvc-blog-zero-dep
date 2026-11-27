<?php
/**
 * صفحه پروفایل کاربری
 */
use App\Helpers\Helper;

$user = $user ?? [];
$postCount = $postCount ?? 0;
$errors = $errors ?? [];

$view->start('content'); ?>
<nav class="breadcrumb" aria-label="مسیر">
    <a href="<?= Helper::url('/') ?>">خانه</a>
    <span class="breadcrumb-separator">›</span>
    <span class="breadcrumb-current">پروفایل</span>
</nav>

<div class="profile-section">
    <div class="profile-header">
        <div class="profile-avatar">
            <?= Helper::e(mb_substr((string) $user['name'], 0, 1)) ?>
        </div>
        <div class="profile-info">
            <h1><?= Helper::e($user['name']) ?></h1>
            <p class="profile-email"><?= Helper::e($user['email']) ?></p>
            <div class="profile-meta">
                <span class="status-badge status-<?= Helper::e($user['role']) ?>">
                    <?= Helper::roleLabel((string) $user['role']) ?>
                </span>
                <span>📝 <?= Helper::faNumber($postCount) ?> پست</span>
                <span>🕒 عضو از <?= Helper::formatDate($user['created_at']) ?></span>
            </div>
        </div>
    </div>

    <div class="profile-grid">
        <div class="card">
            <div class="card-header">
                <h2>ویرایش اطلاعات</h2>
            </div>
            <div class="card-body">
                <form action="<?= Helper::url('/profile') ?>" method="post">
                    <?= Helper::csrfField() ?>

                    <div class="form-group">
                        <label for="name">نام</label>
                        <input type="text" id="name" name="name" required maxlength="100"
                            value="<?= Helper::e($user['name']) ?>">
                        <?php if (!empty($errors['name'])): ?>
                            <span class="form-error"><?= Helper::e($errors['name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="email">ایمیل (غیرقابل تغییر)</label>
                        <input type="email" id="email" value="<?= Helper::e($user['email']) ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="bio">بیوگرافی</label>
                        <textarea id="bio" name="bio" rows="4" maxlength="500"
                            placeholder="چند خط درباره خودتان..."><?= Helper::e($user['bio'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                </form>
            </div>
        </div>

        <div class="card" id="password-section">
            <div class="card-header">
                <h2>تغییر رمز عبور</h2>
            </div>
            <div class="card-body">
                <form action="<?= Helper::url('/profile/password') ?>" method="post">
                    <?= Helper::csrfField() ?>

                    <div class="form-group">
                        <label for="current_password">رمز فعلی</label>
                        <div class="password-field">
                            <input type="password" id="current_password" name="current_password" required
                                autocomplete="current-password">
                            <button type="button" class="password-toggle" aria-label="نمایش رمز">👁</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="new_password">رمز جدید</label>
                        <div class="password-field">
                            <input type="password" id="new_password" name="new_password" required
                                autocomplete="new-password">
                            <button type="button" class="password-toggle" aria-label="نمایش رمز">👁</button>
                        </div>
                        <small class="form-hint">حداقل ۸ کاراکتر، شامل حرف بزرگ، حرف کوچک و عدد.</small>
                    </div>

                    <div class="form-group">
                        <label for="new_password_confirm">تکرار رمز جدید</label>
                        <div class="password-field">
                            <input type="password" id="new_password_confirm" name="new_password_confirm" required
                                autocomplete="new-password">
                            <button type="button" class="password-toggle" aria-label="نمایش رمز">👁</button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">تغییر رمز</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $view->end();
