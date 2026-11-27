<?php

declare(strict_types=1);

/**
 * Controller پست (نمایش عمومی) — لیست، نمایش تکی، جستجو، دسته، تگ
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;

final class PostController extends Controller
{
    /**
     * GET /posts — همه پست‌های منتشرشده با صفحه‌بندی.
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = Config::getInt('POSTS_PER_PAGE', 10);
        $offset = ($page - 1) * $perPage;

        $posts = Post::published($perPage, $offset);
        $total = Post::publishedCount();
        $totalPages = (int) ceil($total / $perPage);

        $this->view('posts/index', [
            'title' => 'همه پست‌ها',
            'posts' => $posts,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    /**
     * GET /post/{slug} — نمایش یک پست.
     *
     * @param array<string, mixed> $ctx
     */
    public function show(array $ctx): void
    {
        $slug = $this->param($ctx, 'slug', '');
        if ($slug === '') {
            $this->notFound();
            return;
        }

        $post = Post::findPublishedBySlug($slug);
        if ($post === null) {
            $this->notFound('پست موردنظر یافت نشد.');
            return;
        }

        // افزایش بازدید (atomic، فقط برای پست واقعی)
        $postModel = Post::find((int) $post['id']);
        if ($postModel !== null) {
            $postModel->incrementViews();
            $post['views'] = $postModel->views();
        }

        // نظرات تأییدشده (به‌صورت درخت nested)
        $comments = $postModel !== null ? Comment::approvedTree((int) $post['id']) : [];

        // برچسب‌های این پست
        $tags = Tag::forPost((int) $post['id']);

        // پست‌های مرتبط (همان دسته)
        $related = [];
        if (!empty($post['category_id'])) {
            $cat = Category::find((int) $post['category_id']);
            if ($cat !== null) {
                $related = $cat->publishedPosts(5, 0);
                // حذف خود پست فعلی از لیست
                $related = array_values(array_filter(
                    $related,
                    static fn (array $p): bool => (int) $p['id'] !== (int) $post['id']
                ));
                $related = array_slice($related, 0, 4);
            }
        }

        $this->view('posts/show', [
            'title' => $post['title'],
            'post' => $post,
            'comments' => $comments,
            'tags' => $tags,
            'related' => $related,
            'allowComments' => (int) ($post['allow_comments'] ?? 0) === 1,
        ]);
    }

    /**
     * POST /post/{slug}/comment — ثبت نظر برای یک پست.
     *
     * @param array<string, mixed> $ctx
     */
    public function comment(array $ctx): void
    {
        $this->verifyCsrf();

        $slug = $this->param($ctx, 'slug', '');
        if ($slug === '') {
            $this->notFound();
            return;
        }

        $post = Post::findBySlug($slug);
        if ($post === null || !$post->isPublished()) {
            $this->notFound('پست موردنظر یافت نشد.');
            return;
        }

        if (!$post->allowComments()) {
            Session::flashType('error', 'نظرات برای این پست بسته شده است.');
            $this->redirect('/post/' . $post->slug());
            return;
        }

        $authorName = $this->input('author_name', '');
        $authorEmail = $this->input('author_email', '');
        $content = $this->input('content', '');
        $parentId = $this->input('parent_id', '');
        $parentIdInt = ($parentId !== '' && ctype_digit($parentId)) ? (int) $parentId : null;

        // اگر کاربر لاگین کرده، از نام و ایمیل خودش استفاده می‌کنیم
        $currentUser = Helper::user();
        if ($currentUser !== null) {
            $authorName = $currentUser->name();
            $authorEmail = $currentUser->email();
        }

        // اگر parent_id داده شده، اعتبارسنجی کن که متعلق به همین پست است
        if ($parentIdInt !== null) {
            $parentComment = Comment::find($parentIdInt);
            if ($parentComment === null || $parentComment->postId() !== $post->id() || !$parentComment->isApproved()) {
                Session::flashType('error', 'نظر والد نامعتبر است.');
                $this->redirect('/post/' . $post->slug());
                return;
            }
        }

        $validator = new Validator([
            'author_name' => $authorName,
            'author_email' => $authorEmail,
            'content' => $content,
        ]);
        $validator->required('author_name')->length('author_name', 2, 100);
        $validator->required('author_email')->email('author_email');
        $validator->required('content')->length('content', 3, 5000);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            // ذخیره ورودی‌ها برای نمایش مجدد
            Session::set('comment_errors', $validator->errors());
            Session::set('comment_old', [
                'author_name' => $authorName,
                'author_email' => $authorEmail,
                'content' => $content,
            ]);
            $this->redirect('/post/' . $post->slug() . '#comment-form');
            return;
        }

        // فیلتر ساده هرزنامه: اگر محتوا شامل لینک زیاد است یا الگوی مشکوک دارد
        $isSpam = $this->looksLikeSpam($content);

        $comment = Comment::createForPost($post->id(), [
            'user_id' => $currentUser?->id(),
            'author_name' => $authorName,
            'author_email' => $authorEmail,
            'content' => $content,
            'ip_address' => $this->app->request()->ip(),
            'user_agent' => $this->app->request()->userAgent(),
            'parent_id' => $parentIdInt,
        ], $autoApprove = $currentUser?->isAdmin() ?? false);

        if ($isSpam) {
            $comment->markSpam();
            Session::flashType('warning', 'نظر شما به‌عنوان هرزنامه علامت‌گذاری شد.');
        } elseif ($currentUser?->isAdmin()) {
            Session::flashType('success', 'نظر شما با موفقیت ثبت و تأیید شد.');
        } else {
            Session::flashType('success', 'نظر شما ثبت شد و پس از تأیید مدیر نمایش داده خواهد شد.');
        }

        $this->app->logger()->info('Comment created', [
            'comment_id' => $comment->id(),
            'post_id' => $post->id(),
            'status' => $comment->status(),
        ]);

        $this->redirect('/post/' . $post->slug() . '#comment-' . $comment->id());
    }

    /**
     * GET /category/{slug} — پست‌های یک دسته.
     *
     * @param array<string, mixed> $ctx
     */
    public function byCategory(array $ctx): void
    {
        $slug = $this->param($ctx, 'slug', '');
        if ($slug === '') {
            $this->notFound();
            return;
        }

        $category = Category::findBySlug($slug);
        if ($category === null) {
            $this->notFound('دسته‌بندی یافت نشد.');
            return;
        }

        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = Config::getInt('POSTS_PER_PAGE', 10);
        $offset = ($page - 1) * $perPage;

        $posts = $category->publishedPosts($perPage, $offset);
        $total = $category->publishedPostCount();
        $totalPages = (int) ceil($total / $perPage);

        $this->view('posts/category', [
            'title' => $category->name(),
            'category' => $category->toArray(),
            'posts' => $posts,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    /**
     * GET /tag/{slug} — پست‌های یک برچسب.
     *
     * @param array<string, mixed> $ctx
     */
    public function byTag(array $ctx): void
    {
        $slug = $this->param($ctx, 'slug', '');
        if ($slug === '') {
            $this->notFound();
            return;
        }

        $tag = Tag::findBySlug($slug);
        if ($tag === null) {
            $this->notFound('برچسب یافت نشد.');
            return;
        }

        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = Config::getInt('POSTS_PER_PAGE', 10);
        $offset = ($page - 1) * $perPage;

        $posts = $tag->publishedPosts($perPage, $offset);
        $total = $tag->publishedPostCount();
        $totalPages = (int) ceil($total / $perPage);

        $this->view('posts/tag', [
            'title' => 'برچسب: ' . $tag->name(),
            'tag' => $tag->toArray(),
            'posts' => $posts,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    /**
     * GET /search?q=...
     *
     * @param array<string, mixed> $ctx
     */
    public function search(array $ctx): void
    {
        $q = trim((string) $this->query('q', ''));
        if ($q === '') {
            $this->view('posts/search', [
                'title' => 'جستجو',
                'q' => '',
                'posts' => [],
                'total' => 0,
            ]);
            return;
        }

        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = Config::getInt('POSTS_PER_PAGE', 10);
        $offset = ($page - 1) * $perPage;

        $result = Post::search($q, $perPage, $offset);
        $totalPages = (int) ceil($result['total'] / $perPage);

        $this->view('posts/search', [
            'title' => 'جستجو: ' . $q,
            'q' => $q,
            'posts' => $result['results'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    /**
     * GET /author/{id} — پست‌های یک نویسنده.
     *
     * @param array<string, mixed> $ctx
     */
    public function byAuthor(array $ctx): void
    {
        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound();
            return;
        }

        $author = \App\Models\User::find($id);
        if ($author === null) {
            $this->notFound('نویسنده یافت نشد.');
            return;
        }

        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = Config::getInt('POSTS_PER_PAGE', 10);
        $offset = ($page - 1) * $perPage;

        $posts = Post::publishedByUser($author->id(), $perPage, $offset);
        $total = count($posts); // برای سادگی؛ در حالت واقعی queryScalar بهتر
        $totalPages = 1;

        $this->view('posts/author', [
            'title' => 'نوشته‌های ' . $author->name(),
            'author' => $author->toArray(),
            'posts' => $posts,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    /**
     * آیا متن نظر شبیه هرزنامه است؟
     * (فیلتر بسیار ساده — برای production واقعی از Akismet یا مشابه استفاده کنید.)
     */
    private function looksLikeSpam(string $content): bool
    {
        // اگر بیش از ۳ لینک دارد
        $linkCount = preg_match_all('#https?://#i', $content) ?: 0;
        if ($linkCount > 3) {
            return true;
        }
        // الگوهای مشکوک
        $suspicious = ['viagra', 'casino', 'porn', 'free money', 'click here to win'];
        $lower = strtolower($content);
        foreach ($suspicious as $word) {
            if (str_contains($lower, $word)) {
                return true;
            }
        }
        return false;
    }
}
