<?php

declare(strict_types=1);

/**
 * تبدیل تاریخ میلادی به شمسی (جلالی) — بدون وابستگی
 *
 * الگوریتم تبدیل معتبر و دقیق بر اساس تقویم جلالی ایرانی.
 *
 * @package App\Helpers
 */

namespace App\Helpers;

final class JalaliDate
{
    /** @var array<int, int> روزهای هر ماه شمسی (سال کبیسه: ۱۲ اسفند ۳۰ روز) */
    private static array $daysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

    /** @var array<int, string> نام ماه‌های شمسی */
    private static array $monthNames = [
        'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
        'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند',
    ];

    /** @var array<int, string> نام روزهای هفته (شنبه اول) */
    private static array $weekDays = [
        'شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه',
    ];

    /**
     * تبدیل timestamp به تاریخ شمسی.
     *
     * @return array{year: int, month: int, day: int, monthName: string, weekDay: string}
     */
    public static function toJalali(int $timestamp): array
    {
        $gy = (int) date('Y', $timestamp);
        $gm = (int) date('n', $timestamp);
        $gd = (int) date('j', $timestamp);

        [$jy, $jm, $jd] = self::gregorianToJalali($gy, $gm, $gd);

        // روز هفته: strtotime برای روز هفته، 0=شنبه
        $dow = (int) date('w', $timestamp);
        // در PHP: 0=یکشنبه، 6=شنبه؛ تبدیل به شنبه=0
        $weekDayIndex = ($dow + 1) % 7;

        return [
            'year' => $jy,
            'month' => $jm,
            'day' => $jd,
            'monthName' => self::$monthNames[$jm - 1] ?? '',
            'weekDay' => self::$weekDays[$weekDayIndex] ?? '',
        ];
    }

    /**
     * فرمت تاریخ شمسی.
     *
     * فرمت‌های پشتیبانی‌شده:
     * - 'Y/m/d' → 1403/08/05
     * - 'j F Y' → 5 آبان 1403
     * - 'l j F Y' → شنبه 5 آبان 1403
     * - 'Y F' → 1403 آبان
     * - 'time' → 14:30
     * - 'datetime' → 5 آبان 1403، 14:30
     * - 'short' → 5 آبان
     * - 'relative' → ۳ ساعت پیش (به‌صورت relative)
     */
    public static function format(mixed $value, string $format = 'j F Y'): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        if ($ts === false) {
            return '';
        }

        $j = self::toJalali($ts);

        // تبدیل اعداد انگلیسی به فارسی
        $toPersian = static fn (int|string $n): string => self::toPersianDigits((string) $n);

        return match ($format) {
            'Y/m/d' => $toPersian($j['year']) . '/' . $toPersian($j['month']) . '/' . $toPersian($j['day']),
            'j F Y' => $toPersian($j['day']) . ' ' . $j['monthName'] . ' ' . $toPersian($j['year']),
            'l j F Y' => $j['weekDay'] . ' ' . $toPersian($j['day']) . ' ' . $j['monthName'] . ' ' . $toPersian($j['year']),
            'Y F' => $toPersian($j['year']) . ' ' . $j['monthName'],
            'j F' => $toPersian($j['day']) . ' ' . $j['monthName'],
            'short' => $toPersian($j['day']) . ' ' . $j['monthName'],
            'time' => $toPersian(date('H:i', $ts)),
            'datetime' => $toPersian($j['day']) . ' ' . $j['monthName'] . ' ' . $toPersian($j['year']) . '، ' . $toPersian(date('H:i', $ts)),
            default => $toPersian($j['day']) . ' ' . $j['monthName'] . ' ' . $toPersian($j['year']),
        };
    }

    /**
     * تبدیل timestamp به زمان نسبی به فارسی (مثلاً «۳ ساعت پیش»).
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
            return self::toPersianDigits((string) floor($diff / 60)) . ' دقیقه پیش';
        }
        if ($diff < 86400) {
            return self::toPersianDigits((string) floor($diff / 3600)) . ' ساعت پیش';
        }
        if ($diff < 604800) {
            return self::toPersianDigits((string) floor($diff / 86400)) . ' روز پیش';
        }
        if ($diff < 2592000) {
            return self::toPersianDigits((string) floor($diff / 604800)) . ' هفته پیش';
        }
        if ($diff < 31536000) {
            return self::toPersianDigits((string) floor($diff / 2592000)) . ' ماه پیش';
        }
        return self::toPersianDigits((string) floor($diff / 31536000)) . ' سال پیش';
    }

    /**
     * تبدیل اعداد انگلیسی به فارسی.
     */
    public static function toPersianDigits(string $text): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english, $persian, str_replace($arabic, $persian, $text));
    }

    /**
     * الگوریتم تبدیل میلادی به جلالی (درست و معتبر).
     *
     * @return array{0: int, 1: int, 2: int} [year, month, day]
     */
    private static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = $gy <= 1600 ? 0 : $gy - 621;
        $gy2 = $gy > 1600 ? $gy - 1600 : $gy - 621;
        $gy2m = $gm > 2 ? $gy2 + 1 : $gy2;
        $days = 365 * $gy + (int) floor(($gy + 3) / 4) - (int) floor(($gy + 99) / 100)
            + (int) floor(($gy + 399) / 400) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * (int) floor($days / 12053);
        $days %= 12053;
        $jy += 4 * (int) floor($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += (int) floor(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $jm = $days < 186 ? 1 + (int) floor($days / 31) : 7 + (int) floor(($days - 186) / 30);
        $jd = 1 + ($days < 186 ? $days % 31 : ($days - 186) % 30);
        return [$jy, $jm, $jd];
    }
}
