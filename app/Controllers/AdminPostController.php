<?php

declare(strict_types=1);

/**
 * Controller مدیریت پست‌ها — CRUD کامل
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;

final class AdminPostController extends Controller
{
    /**
     * GET /admin/posts — لیست پست‌ها (شامل پیش‌نویس).
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;
        $statusFilter = (string) ($this->query('status', '') ?? '');

        $posts = Post::listForAdmin($perPage, $offset, $statusFilter);
        $total = Post::countForAdmin($statusFilter);
        $totalPages = (int) ceil($total / $perPage);

        $this->view('admin/posts/index', [
            'title' => 'مدیریت پست‌ها',
            'posts' => $posts,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'statusFilter' => $statusFilter,
        ], 'layouts/admin');
    }

    /**
     * GET /admin/posts/create — فرم ایجاد پست.
     *
     * @param array<string, mixed> $ctx
     */
    public function create(array $ctx): void
    {
        $categories = Category::allWithCounts();

        $this->view('admin/posts/form', [
            'title' => 'ایجاد پست جدید',
            'post' => null,
            'categories' => $categories,
            'tags' => '',
            'isEdit' => false,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/posts/create — ذخیره پست جدید.
     *
     * @param array<string, mixed> $ctx
     */
    public function store(array $ctx): void
    {
        $this->verifyCsrf();

        $title = $this->input('title', '');
        $slugInput = $this->input('slug', '');
        $excerpt = $this->input('excerpt', '');
        $content = $this->input('content', '');
        $categoryId = $this->input('category_id', '');
        $status = $this->input('status', 'draft');
        $allowComments = $this->input('allow_comments', '0') === '1' || $this->input('allow_comments') === 'on';
        $tagsInput = $this->input('tags', '');

        // اگر slug خالی است، از title تولید می‌کنیم
        $slug = $slugInput !== '' ? $slugInput : Helper::slug($title);
        $slug = Helper::slug($slug); // نرمال‌سازی

        $validator = new Validator([
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'status' => $status,
        ]);
        $validator->required('title')->length('title', 3, 200);
        $validator->required('slug')->slug('slug')->length('slug', 3, 200);
        $validator->required('content')->length('content', 10, 100000);
        $validator->in('status', ['draft', 'published', 'archived']);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->view('admin/posts/form', [
                'title' => 'ایجاد پست جدید',
                'post' => [
                    'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt,
                    'content' => $content, 'category_id' => $categoryId,
                    'status' => $status, 'allow_comments' => $allowComments ? 1 : 0,
                ],
                'categories' => Category::allWithCounts(),
                'tags' => $tagsInput,
                'isEdit' => false,
                'errors' => $validator->errors(),
            ], 'layouts/admin');
            return;
        }

        // اطمینان از یکت بودن slug
        $uniqueSlug = Post::uniqueSlug($slug);

        $currentUser = Helper::user();
        if ($currentUser === null) {
            $this->redirect('/login');
            return;
        }

        $post = Post::create([
            'user_id' => $currentUser->id(),
            'category_id' => $categoryId === '' ? null : (int) $categoryId,
            'title' => $title,
            'slug' => $uniqueSlug,
            'excerpt' => $excerpt !== '' ? $excerpt : null,
            'content' => $content,
            'status' => $status,
            'allow_comments' => $allowComments ? 1 : 0,
        ]);

        // ثبت برچسب‌ها
        $tagNames = $tagsInput !== '' ? array_filter(array_map('trim', explode(',', $tagsInput))) : [];
        if ($tagNames !== []) {
            Tag::syncForPost($post->id(), $tagNames);
        }

        $this->app->logger()->info('Post created', [
            'post_id' => $post->id(),
            'user_id' => $currentUser->id(),
            'status' => $post->status(),
        ]);

        Session::flashType('success', 'پست با موفقیت ایجاد شد.');
        $this->redirect('/admin/posts/' . $post->id() . '/edit');
    }

    /**
     * GET /admin/posts/{id}/edit — فرم ویرایش.
     *
     * @param array<string, mixed> $ctx
     */
    public function edit(array $ctx): void
    {
        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound('پست یافت نشد.');
            return;
        }

        $post = Post::find($id);
        if ($post === null) {
            $this->notFound('پست یافت نشد.');
            return;
        }

        $categories = Category::allWithCounts();
        $tags = Tag::forPost($post->id());
        $tagsStr = implode(', ', array_map(static fn (array $t): string => $t['name'], $tags));

        $this->view('admin/posts/form', [
            'title' => 'ویرایش: ' . $post->title(),
            'post' => $post->toArray(),
            'categories' => $categories,
            'tags' => $tagsStr,
            'isEdit' => true,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/posts/{id}/edit — ذخیره تغییرات.
     *
     * @param array<string, mixed> $ctx
     */
    public function update(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound('پست یافت نشد.');
            return;
        }

        $post = Post::find($id);
        if ($post === null) {
            $this->notFound('پست یافت نشد.');
            return;
        }

        $title = $this->input('title', '');
        $slugInput = $this->input('slug', '');
        $excerpt = $this->input('excerpt', '');
        $content = $this->input('content', '');
        $categoryId = $this->input('category_id', '');
        $status = $this->input('status', 'draft');
        $allowComments = $this->input('allow_comments', '0') === '1';
        $tagsInput = $this->input('tags', '');
        $featuredImage = $this->input('featured_image', $post->featuredImage() ?? '');

        $slug = $slugInput !== '' ? $slugInput : Helper::slug($title);
        $slug = Helper::slug($slug);

        $validator = new Validator([
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'status' => $status,
        ]);
        $validator->required('title')->length('title', 3, 200);
        $validator->required('slug')->slug('slug')->length('slug', 3, 200);
        $validator->required('content')->length('content', 10, 100000);
        $validator->in('status', ['draft', 'published', 'archived']);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->view('admin/posts/form', [
                'title' => 'ویرایش: ' . $title,
                'post' => array_merge($post->toArray(), [
                    'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt,
                    'content' => $content, 'category_id' => $categoryId,
                    'status' => $status, 'allow_comments' => $allowComments ? 1 : 0,
                    'featured_image' => $featuredImage,
                ]),
                'categories' => Category::allWithCounts(),
                'tags' => $tagsInput,
                'isEdit' => true,
                'errors' => $validator->errors(),
            ], 'layouts/admin');
            return;
        }

        // اگر slug تغییر کرده، مطمئن شو یکت است
        if ($slug !== $post->slug()) {
            $slug = Post::uniqueSlug($slug, $post->id());
        }

        $post->updateFromData([
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt !== '' ? $excerpt : null,
            'content' => $content,
            'category_id' => $categoryId === '' ? null : (int) $categoryId,
            'status' => $status,
            'allow_comments' => $allowComments ? 1 : 0,
            'featured_image' => $featuredImage !== '' ? $featuredImage : null,
        ]);

        // sync برچسب‌ها
        $tagNames = $tagsInput !== '' ? array_filter(array_map('trim', explode(',', $tagsInput))) : [];
        Tag::syncForPost($post->id(), $tagNames);

        $this->app->logger()->info('Post updated', ['post_id' => $post->id(), 'status' => $status]);

        Session::flashType('success', 'پست با موفقیت به‌روزرسانی شد.');
        $this->redirect('/admin/posts/' . $post->id() . '/edit');
    }

    /**
     * POST /admin/posts/{id}/delete — حذف پست.
     *
     * @param array<string, mixed> $ctx
     */
    public function delete(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->json(['error' => 'invalid id'], 400);
            return;
        }

        $post = Post::find($id);
        if ($post === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $title = $post->title();
        $post->delete();

        $this->app->logger()->info('Post deleted', ['post_id' => $id, 'title' => $title]);

        Session::flashType('success', "پست «{$title}» حذف شد.");
        $this->redirect('/admin/posts');
    }
}
