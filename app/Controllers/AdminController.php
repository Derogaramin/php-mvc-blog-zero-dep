<?php

declare(strict_types=1);

/**
 * Controller مدیریت — داشبورد و آمار
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\Category;

final class AdminController extends Controller
{
    /**
     * GET /admin — داشبورد با آمار کلی.
     *
     * @param array<string, mixed> $ctx
     */
    public function dashboard(array $ctx): void
    {
        $stats = [
            'posts' => Post::count(),
            'published' => Post::publishedCount(),
            'drafts' => Post::countForAdmin('draft'),
            'comments' => Comment::countForAdmin(),
            'pending_comments' => Comment::countByStatus('pending'),
            'users' => User::count(),
            'categories' => Category::count(),
        ];

        // آخرین پست‌ها
        $recentPosts = Post::listForAdmin(5, 0);

        // آخرین نظرات
        $recentComments = Comment::listForAdmin(5, 0);

        $this->view('admin/dashboard', [
            'title' => 'داشبورد مدیریت',
            'stats' => $stats,
            'recentPosts' => $recentPosts,
            'recentComments' => $recentComments,
        ], 'layouts/admin');
    }
}
