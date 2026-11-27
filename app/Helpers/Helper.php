<?php

declare(strict_types=1);

/**
 * توابع کمکی سراسری — فقط توابع خالص (no state)
 *
 * این فایل توسط front controller بارگذاری می‌شود تا توابع
 * در همه قالب‌ها در دسترس باشند.
 *
 * @package App\Helpers
 */

namespace App\Helpers;

use App\Core\App;
use App\Core\Config;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

final class Helper
{
    /**
     * تولید URL از مسیر نسبی. اگر مسیر با / شروع شود، نسبی در نظر گرفته می‌شود.
     */
    public static function url(string $path = ''): string
    {
        if ($path === '') {
            return '/';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return '/' . ltrim($path, '/');
    }

    /**
     * URL برای asset (CSS/JS/تصویر).
     */
    public static function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/');
    }

    /**
     * URL برای آپلود (تصاویر آپلودشده توسط کاربر).
     */
    public static function upload(string $path): string
    {
        return '/uploads/' . ltrim($path, '/');
    }

    /**
     * تولید slug از یک رشته فارسی/انگلیسی.
     */
    public static function slug(string $text): string
    {
        // نرمال‌سازی کاراکترهای خاص
        $text = trim($text);
        // تبدیل فاصله‌ها به خط‌تیره
        $text = preg_replace('/\s+/u', '-', $text) ?? $text;
        // حذف کاراکترهای غیر مجاز
        $text = preg_replace('/[^A-Za-z0-9\-_پچجحخیهغعضقفبلتنم_rsکگوذ‌،؟]+/u', '', $text) ?? $text;
        $text = strtolower($text);
        // حذف خط‌تیره‌های متوالی
        $text = preg_replace('/-+/', '-', $text) ?? $text;
        $text = trim($text, '-');
        // اگر خالی شد، از timestamp استفاده می‌کنیم
        if ($text === '') {
            $text = 'post-' . time();
        }
        return $text;
    }

    /**
     * کاربر فعلی (لاگین‌شده) یا null.
     */
    public static function user(): ?User
    {
        $userId = Session::get('user_id');
        if ($userId === null) {
            return null;
        }
        $user = User::find((int) $userId);
        if ($user === null) {
            // نشست قدیمی — پاک می‌کنیم
            Session::forget('user_id');
            return null;
        }
        return $user;
    }

    /**
     * آیا کاربر فعلی لاگین کرده؟
     */
    public static function isLoggedIn(): bool
    {
        return self::user() !== null;
    }

    /**
     * آیا کاربر فعلی admin است؟
     */
    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && $user->isAdmin();
    }

    /**
     * escape میان‌بر برای استفاده در قالب‌ها.
     */
    public static function e(mixed $value): string
    {
        return View::e($value);
    }

    /**
     * خلاصه متن.
     */
    public static function excerpt(mixed $value, int $length = 200): string
    {
        return View::excerpt($value, $length);
    }

    /**
     * تاریخ خوانا.
     */
    public static function formatDate(mixed $value, string $format = 'Y-m-d H:i'): string
    {
        return View::date($value, $format);
    }

    /**
     * تبدیل ثانیه به زمان نسبی (مثلاً "۳ ساعت پیش").
     */
    public static function timeAgo(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        if ($ts === false) {
            return '';
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'لحظاتی پیش';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' دقیقه پیش';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' ساعت پیش';
        }
        if ($diff < 2592000) {
            return floor($diff / 86400) . ' روز پیش';
        }
        if ($diff < 31536000) {
            return floor($diff / 2592000) . ' ماه پیش';
        }
        return floor($diff / 31536000) . ' سال پیش';
    }

    /**
     * فیلد CSRF به‌صورت hidden input.
     */
    public static function csrfField(): string
    {
        return \App\Core\Csrf::field();
    }

    /**
     * نمایش نشان نقش کاربر.
     */
    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'مدیر',
            'author' => 'نویسنده',
            'user' => 'کاربر',
            default => $role,
        };
    }

    /**
     * نمایش نشان وضعیت پست.
     */
    public static function postStatusLabel(string $status): string
    {
        return match ($status) {
            'published' => 'منتشرشده',
            'draft' => 'پیش‌نویس',
            'archived' => 'بایگانی‌شده',
            default => $status,
        };
    }

    /**
     * نمایش نشان وضعیت نظر.
     */
    public static function commentStatusLabel(string $status): string
    {
        return match ($status) {
            'approved' => 'تأییدشده',
            'pending' => 'در انتظار',
            'spam' => 'هرزنامه',
            default => $status,
        };
    }

    /**
     * شمارش کلمه متن.
     */
    public static function wordCount(string $text): int
    {
        $clean = strip_tags($text);
        $count = str_word_count($clean);
        // برای متن فارسی، شمارش کلمه با فاصله
        if ($count < 2 && $clean !== '') {
            $count = count(preg_split('/\s+/u', trim($clean)) ?: []);
        }
        return $count;
    }

    /**
     * زمان تخمینی مطالعه (دقیقه).
     */
    public static function readingTime(string $text): int
    {
        $words = self::wordCount($text);
        return max(1, (int) ceil($words / 200));
    }

    /**
     * برش امن متن برای کارت‌های خلاصه.
     */
    public static function summary(string $html, int $length = 200): string
    {
        $text = strip_tags($html);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        $text = trim($text);
        if (mb_strlen($text) <= $length) {
            return self::e($text);
        }
        return self::e(mb_substr($text, 0, $length) . '…');
    }
}
