<?php
/**
 * صفحه خطای 404
 */
use App\Helpers\Helper;

$message = $message ?? 'صفحه موردنظر یافت نشد.';

$view->start('content'); ?>
<section class="error-section">
    <div class="error-card">
        <h1 class="error-code">404</h1>
        <p class="error-message"><?= Helper::e($message) ?></p>
        <a href="<?= Helper::url('/') ?>" class="btn btn-primary">→ بازگشت به خانه</a>
    </div>
</section>
<?php $view->end();
