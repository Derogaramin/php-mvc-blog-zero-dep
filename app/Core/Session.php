<?php

declare(strict_types=1);

/**
 * نشست امن — کوکی با HttpOnly + Secure + SameSite=Strict
 *
 * پشتیبانی از flash messages (پیام یک‌بارمصرف بین دو request).
 *
 * @package App\Core
 */

namespace App\Core;

final class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $name = Config::get('SESSION_NAME', 'blog_mvc_session');
        session_name($name);

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['SERVER_PORT'] ?? '') === '443';

        session_set_cookie_params([
            'lifetime' => Config::getInt('SESSION_LIFETIME', 120) * 60,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        // تنظیم تنظیمات نشست برای امنیت بیشتر
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_start();
        self::$started = true;
    }

    /**
     * پس از login اجباری — جلوگیری از Session Fixation.
     */
    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    /**
     * ذخیره مقدار در نشست.
     */
    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * خواندن مقدار از نشست با default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * حذف کلید از نشست.
     */
    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * آیا کلید در نشست وجود دارد؟
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * پیام یک‌بارمصرف flash.
     * - با یک آرگومان: ذخیره پیام
     * - بدون آرگومان دوم: خواندن و حذف
     */
    public static function flash(string $key, ?string $message = null): ?string
    {
        self::start();
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * پیام flash با نوع (success/error/warning/info).
     */
    public static function flashType(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flash_typed'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * خواندن و پاک کردن همه پیام‌های flash تایپ‌شده.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function flashTyped(): array
    {
        self::start();
        $messages = $_SESSION['_flash_typed'] ?? [];
        unset($_SESSION['_flash_typed']);
        return $messages;
    }

    /**
     * نابودی کامل نشست (logout).
     */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        self::$started = false;
    }

    /**
     * ID نشست فعلی.
     */
    public static function id(): string
    {
        self::start();
        return (string) session_id();
    }
}
