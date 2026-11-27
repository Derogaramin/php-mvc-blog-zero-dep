<?php
/**
 * صفحه تماس با ما
 */
use App\Helpers\Helper;

$errors = $errors ?? [];
$old = $old ?? [];

$view->start('content'); ?>
<nav class="breadcrumb" aria-label="مسیر">
    <a href="<?= Helper::url('/') ?>">خانه</a>
    <span class="breadcrumb-separator">›</span>
    <span class="breadcrumb-current">تماس با ما</span>
</nav>

<div class="contact-section">
    <header class="page-header">
        <h1>تماس با ما</h1>
        <p class="page-subtitle">پیشنهاد، انتقاد یا سوال دارید؟ با ما در میان بگذارید.</p>
    </header>

    <div class="contact-grid">
        <div class="card">
            <div class="card-header"><h2>ارسال پیام</h2></div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="form-errors">
                        <?php foreach ($errors as $field => $msg): ?>
                            <span class="form-error">• <?= Helper::e($msg) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="<?= Helper::url('/contact') ?>" method="post">
                    <?= Helper::csrfField() ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">نام *</label>
                            <input type="text" id="name" name="name" required maxlength="100"
                                value="<?= Helper::e($old['name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">ایمیل *</label>
                            <input type="email" id="email" name="email" required maxlength="255"
                                value="<?= Helper::e($old['email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="subject">موضوع *</label>
                        <input type="text" id="subject" name="subject" required maxlength="200"
                            value="<?= Helper::e($old['subject'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="message">پیام *</label>
                        <textarea id="message" name="message" rows="8" required maxlength="5000"
                            data-autoresize><?= Helper::e($old['message'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">ارسال پیام</button>
                </form>
            </div>
        </div>

        <aside class="contact-info">
            <div class="card">
                <div class="card-header"><h2>اطلاعات تماس</h2></div>
                <div class="card-body">
                    <div class="info-item">
                        <span class="info-icon">📧</span>
                        <div>
                            <strong>ایمیل</strong>
                            <p>info@example.com</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <span class="info-icon">🕒</span>
                        <div>
                            <strong>ساعات پاسخگویی</strong>
                            <p>شنبه تا چهارشنبه، ۹ تا ۱۷</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <span class="info-icon">📝</span>
                        <div>
                            <strong>راهنمایی سریع</strong>
                            <p>برای پاسخ سریع‌تر، در موضوع پست مرتبط کامنت بگذارید.</p>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
<?php $view->end();
