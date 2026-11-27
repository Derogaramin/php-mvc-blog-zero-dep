<?php
/**
 * فرم ثبت‌نام
 */
use App\Helpers\Helper;

$errors = $errors ?? [];
$old = $old ?? [];

$view->start('content'); ?>
<section class="auth-section">
    <div class="auth-card">
        <h1>ثبت‌نام</h1>
        <p class="auth-subtitle">یک حساب جدید بسازید.</p>

        <form action="<?= Helper::url('/register') ?>" method="post" class="auth-form">
            <?= Helper::csrfField() ?>

            <div class="form-group">
                <label for="name">نام</label>
                <input type="text" id="name" name="name" required autofocus maxlength="100"
                    value="<?= Helper::e($old['name'] ?? '') ?>"
                    autocomplete="name">
                <?php if (!empty($errors['name'])): ?>
                    <span class="form-error"><?= Helper::e($errors['name']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">ایمیل</label>
                <input type="email" id="email" name="email" required maxlength="255"
                    value="<?= Helper::e($old['email'] ?? '') ?>"
                    placeholder="you@example.com"
                    autocomplete="email">
                <?php if (!empty($errors['email'])): ?>
                    <span class="form-error"><?= Helper::e($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">رمز عبور</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" required
                        autocomplete="new-password">
                    <button type="button" class="password-toggle" aria-label="نمایش رمز">👁</button>
                </div>
                <small class="form-hint">حداقل ۸ کاراکتر، شامل حرف بزرگ، حرف کوچک و عدد.</small>
                <?php if (!empty($errors['password'])): ?>
                    <span class="form-error"><?= Helper::e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password_confirm">تکرار رمز عبور</label>
                <div class="password-field">
                    <input type="password" id="password_confirm" name="password_confirm" required
                        autocomplete="new-password">
                    <button type="button" class="password-toggle" aria-label="نمایش رمز">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">ثبت‌نام</button>
        </form>

        <p class="auth-footer">
            حساب دارید؟
            <a href="<?= Helper::url('/login') ?>">ورود</a>
        </p>
    </div>
</section>
<?php $view->end();
