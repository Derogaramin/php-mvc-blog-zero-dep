<?php

declare(strict_types=1);

/**
 * Controller خانه — صفحه اصلی و صفحات ایستا
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Helpers\Helper;
use App\Models\Category;
use App\Models\Post;

final class HomeController extends Controller
{
    /**
     * GET / — صفحه اصلی با آخرین پست‌ها و دسته‌بندی‌ها.
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $latest = Post::latest(6, 0);
        $popular = Post::popular(5);
        $categories = Category::allWithCounts();

        // خلاصه آمار برای صفحه اصلی
        $stats = [
            'posts' => Post::publishedCount(),
            'categories' => Category::count(),
        ];

        $this->view('home/index', [
            'title' => Config::get('APP_NAME', 'وبلاگ'),
            'posts' => $latest,
            'popular' => $popular,
            'categories' => $categories,
            'stats' => $stats,
        ]);
    }

    /**
     * GET /about — صفحه درباره ما.
     *
     * @param array<string, mixed> $ctx
     */
    public function about(array $ctx): void
    {
        $this->view('home/about', [
            'title' => 'درباره ما',
        ]);
    }
}
