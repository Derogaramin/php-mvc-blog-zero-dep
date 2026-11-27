<?php
/**
 * فرم ورود
 */
use App\Helpers\Helper;

$errors = $errors ?? [];
$old = $old ?? [];

$view->start('content'); ?>
<section class="auth-section">
    <div class="auth-card">
        <h1>ورود به سیستم</h1>
        <p class="auth-subtitle">برای ادامه وارد حساب خود شوید.</p>

        <form action="<?= Helper::url('/login') ?>" method="post" class="auth-form">
            <?= Helper::csrfField() ?>

            <div class="form-group">
                <label for="email">ایمیل</label>
                <input type="email" id="email" name="email" required autofocus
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
                        placeholder="••••••••"
                        autocomplete="current-password">
                    <button type="button" class="password-toggle" aria-label="نمایش رمز">👁</button>
                </div>
                <?php if (!empty($errors['password'])): ?>
                    <span class="form-error"><?= Helper::e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block">ورود</button>
        </form>

        <p class="auth-footer">
            حساب ندارید؟
            <a href="<?= Helper::url('/register') ?>">ثبت‌نام کنید</a>
        </p>
    </div>
</section>
<?php $view->end();
