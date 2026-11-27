<?php
/**
 * صفحه درباره ما
 *
 * @var array<string, mixed> $data
 */

use App\Helpers\Helper;

$view->start('content'); ?>
<section class="about-section">
    <h1>درباره ما</h1>
    <p>
        این وبلاگ با معماری <strong>MVC خالص</strong> و <strong>بدون هیچ وابستگی خارجی</strong>
        ساخته شده است. تمام کد فریمورک (روتر، دیتابیس، View، نشست، CSRF و...) به‌صورت دستی
        پیاده‌سازی شده تا کنترل کامل و شفافیت حداکثر باشد.
    </p>

    <h2>ویژگی‌های فنی</h2>
    <ul>
        <li>روتر دست‌نویس بدون regex خطرناک</li>
        <li>لایه View با escape خودکار (جلوگیری از XSS)</li>
        <li>پایگاه داده SQLite (قابل تعویض به MySQL)</li>
        <li>احراز هویت با password_hash (bcrypt)</li>
        <li>توکن CSRF امضاشده با HMAC</li>
        <li>مدیریت خطای سراسری با لاگ</li>
        <li>پنل مدیریت کامل برای پست، دسته و نظرات</li>
    </ul>

    <h2>معماری</h2>
    <p>
        پروژه از سه لایه تشکیل شده است: Model (دسترسی داده)، View (نمایش با escape)،
        و Controller (هماهنگی جریان). Controller نازک است؛ منطق در Model قرار دارد.
        View هرگز کوئری SQL نمی‌زند و Controller هرگز HTML خام تولید نمی‌کند.
    </p>
</section>
<?php $view->end();
