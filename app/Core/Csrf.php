<?php

declare(strict_types=1);

/**
 * توکن CSRF امضاشده با HMAC — بدون ذخیره‌سازی سمت سرور
 *
 * token = HMAC-SHA256(session_id, APP_KEY)
 * مقایسه زمان-ثابت با hash_equals.
 *
 * @package App\Core
 */

namespace App\Core;

final class Csrf
{
    /**
     * تولید توکن CSRF فعلی.
     */
    public static function token(): string
    {
        Session::start();
        return hash_hmac('sha256', session_id(), Config::appKey());
    }

    /**
     * فیلد hidden آماده برای درج در فرم (خودش escape می‌شود).
     */
    public static function field(): string
    {
        $token = self::token();
        return '<input type="hidden" name="_csrf" value="'
            . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * متاتگ برای استفاده در JS.
     */
    public static function meta(): string
    {
        $token = self::token();
        return '<meta name="csrf-token" content="'
            . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * اعتبارسنجی توکن ارسالی از فرم یا هدر.
     */
    public static function verify(?string $submitted): bool
    {
        if ($submitted === null || $submitted === '') {
            return false;
        }
        return hash_equals(self::token(), $submitted);
    }

    /**
     * اعتبارسنجی توکن از POST یا هدر X-CSRF-Token.
     * اگر نامعتبر باشد، خطای 419 می‌اندازد.
     */
    public static function checkOrFail(): void
    {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!self::verify((string) $token)) {
            http_response_code(419);
            exit('419 CSRF Token Mismatch');
        }
    }
}
