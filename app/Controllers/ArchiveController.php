<?php

declare(strict_types=1);

/**
 * Controller آرشیو — پست‌ها بر اساس ماه و سال
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Helpers\Helper;
use App\Models\Post;
use App\Models\Category;

final class ArchiveController extends Controller
{
    /**
     * GET /archive — نمایش آرشیو با گروه‌بندی بر اساس ماه.
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        // گرفتن همه پست‌های منتشرشده
        $posts = Post::latest(1000, 0);

        // گروه‌بندی بر اساس YYYY-MM
        $grouped = [];
        foreach ($posts as $p) {
            $date = $p['published_at'] ?? $p['created_at'];
            $monthKey = substr((string) $date, 0, 7); // YYYY-MM
            if (!isset($grouped[$monthKey])) {
                $grouped[$monthKey] = [
                    'date' => $monthKey,
                    'label' => $this->monthLabel($monthKey),
                    'posts' => [],
                ];
            }
            $grouped[$monthKey]['posts'][] = $p;
        }

        // مرتب‌سازی بر اساس تاریخ نزولی
        krsort($grouped);

        $categories = Category::allWithCounts();

        $this->view('archive/index', [
            'title' => 'آرشیو وبلاگ',
            'groups' => array_values($grouped),
            'total' => count($posts),
            'categories' => $categories,
        ]);
    }

    /**
     * تبدیل YYYY-MM به برچسب فارسی (مثلاً «آذر ۱۴۰۵»).
     */
    private function monthLabel(string $monthKey): string
    {
        [$year, $month] = explode('-', $monthKey);
        $ts = mktime(0, 0, 0, (int) $month, 1, (int) $year);
        return Helper::formatDate($ts, 'Y F');
    }
}
