<?php

declare(strict_types=1);

/**
 * PHP built-in server router — فقط برای توسعه
 *
 * این فایل به `php -S` می‌گوید که همه درخواست‌ها (به‌جز assetهای استاتیک)
 * را به index.php بفرستد.
 *
 * استفاده:
 *   php -S 127.0.0.1:8000 -t public public/router.php
 *
 * @package App
 */

// اگر فایل درخواست‌شده واقعاً وجود دارد (مثل CSS/JS)، مستقیم سرو کن
$requested = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($requested !== __DIR__ . '/' && is_file($requested)) {
    return false; // اجازه بده PHP درخواست را مستقیم سرو کند
}

// در غیر این صورت، front controller را اجرا کن
require __DIR__ . '/index.php';
