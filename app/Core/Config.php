<?php

declare(strict_types=1);

/**
 * پیکربندی برنامه — بارگذاری از فایل .env با fallback امن
 *
 * فقط مقادیر اسکالر را می‌خواند. APP_KEY هرگز هاردکد نمی‌شود.
 *
 * @package App\Core
 */

namespace App\Core;

final class Config
{
    /** @var array<string, mixed> */
    private static array $cache = [];

    private static bool $loaded = false;

    /**
     * بارگذاری فایل .env یک‌بار در طول عمر اجرا.
     * فقط کلیدهایی که در $_ENV یا getenv() نیستند را اضافه می‌کند.
     */
    public static function load(string $envFile): void
    {
        if (self::$loaded) {
            return;
        }
        if (is_file($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (!str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                // حذف کوتیشن‌های اطراف مقدار
                if (
                    (str_starts_with($value, '"') && str_ends_with($value, '"'))
                    || (str_starts_with($value, "'") && str_ends_with($value, "'"))
                ) {
                    $value = substr($value, 1, -1);
                }
                // فقط اگر قبلاً از محیط واقعی تنظیم نشده، قرار بده
                if (!array_key_exists($key, $_ENV) && getenv($key) === false) {
                    $_ENV[$key] = $value;
                    putenv($key . '=' . $value);
                }
            }
        }
        self::$loaded = true;
    }

    /**
     * خواندن مقدار پیکربندی با کلید. نوع مقدار به‌صورت رشته برمی‌گردد.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        return self::$cache[$key] = (string) $value;
    }

    /**
     * مقدار به‌صورت int با fallback.
     */
    public static function getInt(string $key, int $default = 0): int
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }
        $filtered = filter_var($value, FILTER_VALIDATE_INT);
        return $filtered === false ? $default : (int) $filtered;
    }

    /**
     * مقدار به‌صورت bool. مقادیر مجاز true: '1', 'true', 'yes', 'on'.
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $value = strtolower((string) self::get($key));
        if ($value === '') {
            return $default;
        }
        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * کلید برنامه — برای امضای CSRF و توکن‌ها.
     * اگر تنظیم نشده باشد، استثنا می‌اندازد.
     */
    public static function appKey(): string
    {
        $key = self::get('APP_KEY');
        if ($key === null || $key === '' || str_starts_with($key, 'please-change')) {
            throw new \RuntimeException(
                'APP_KEY is not configured. Set a random 32+ char string in .env'
            );
        }
        return $key;
    }
}
