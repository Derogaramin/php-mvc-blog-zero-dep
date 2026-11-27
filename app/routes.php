<?php

declare(strict_types=1);

/**
 * تعریف مسیرهای برنامه
 *
 * همه مسیرها در این فایل ثبت می‌شوند. ترتیب مهم نیست چون روتر
 * تطبیق دقیق سگمنت انجام می‌دهد.
 *
 * @package App
 */

use App\Controllers\AdminCategoryController;
use App\Controllers\AdminCommentController;
use App\Controllers\AdminController;
use App\Controllers\AdminPostController;
use App\Controllers\AdminUserController;
use App\Controllers\ArchiveController;
use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\ContactController;
use App\Controllers\FeedController;
use App\Controllers\HomeController;
use App\Controllers\NewsletterController;
use App\Controllers\PostController;
use App\Controllers\ProfileController;
use App\Controllers\UploadController;
use App\Core\Router;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\CsrfMiddleware;

/** @var Router $router */
$router = $router ?? null;
if ($router === null) {
    return;
}

// میان‌افزار سراسری CSRF برای همه درخواست‌های POST/PUT/DELETE
$router->use([CsrfMiddleware::class, 'verify']);

// ===== RSS / Sitemap / Robots (عمومی، بدون CSRF) =====
$router->get('/rss.xml', [FeedController::class, 'rss'], 'rss');
$router->get('/sitemap.xml', [FeedController::class, 'sitemap'], 'sitemap');
$router->get('/robots.txt', [FeedController::class, 'robots'], 'robots');

// ===== Newsletter =====
$router->post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'], 'newsletter.subscribe');
$router->get('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'], 'newsletter.unsubscribe');

// ===== مسیرهای عمومی =====
$router->get('/', [HomeController::class, 'index'], 'home');
$router->get('/about', [HomeController::class, 'about'], 'about');
$router->get('/posts', [PostController::class, 'index'], 'posts.index');
$router->get('/post/{slug}', [PostController::class, 'show'], 'posts.show');
$router->post('/post/{slug}/comment', [PostController::class, 'comment'], 'posts.comment');
$router->get('/category/{slug}', [PostController::class, 'byCategory'], 'category.show');
$router->get('/tag/{slug}', [PostController::class, 'byTag'], 'tag.show');
$router->get('/author/{id}', [PostController::class, 'byAuthor'], 'author.show');
$router->get('/search', [PostController::class, 'search'], 'search');
$router->get('/archive', [ArchiveController::class, 'index'], 'archive.index');
$router->get('/contact', [ContactController::class, 'show'], 'contact.show');
$router->post('/contact', [ContactController::class, 'submit'], 'contact.submit');

// ===== مسیرهای احراز هویت =====
$router->get('/login', [AuthController::class, 'showLogin'], 'login');
$router->post('/login', [AuthController::class, 'login'], 'login.post');
$router->get('/register', [AuthController::class, 'showRegister'], 'register');
$router->post('/register', [AuthController::class, 'register'], 'register.post');
$router->post('/logout', [AuthController::class, 'logout'], 'logout');

// ===== مسیرهای پروفایل (لاگین‌شده) =====
$router->group(['prefix' => '/profile', 'middleware' => [[AuthMiddleware::class, 'requireLogin']]], function (Router $router): void {
    $router->get('/', [ProfileController::class, 'show'], 'profile.show');
    $router->get('', [ProfileController::class, 'show'], 'profile.show.alt');
    $router->post('/', [ProfileController::class, 'update'], 'profile.update');
    $router->post('/password', [ProfileController::class, 'changePassword'], 'profile.password');
});

// ===== مسیرهای مدیریت (با میان‌افزار admin) =====
$router->group(['prefix' => '/admin', 'middleware' => [[AuthMiddleware::class, 'requireAdmin']]], function (Router $router): void {
    // داشبورد
    $router->get('/', [AdminController::class, 'dashboard'], 'admin.dashboard');
    $router->get('', [AdminController::class, 'dashboard'], 'admin.dashboard.alt');

    // پست‌ها
    $router->get('/posts', [AdminPostController::class, 'index'], 'admin.posts.index');
    $router->get('/posts/create', [AdminPostController::class, 'create'], 'admin.posts.create');
    $router->post('/posts/create', [AdminPostController::class, 'store'], 'admin.posts.store');
    $router->get('/posts/{id}/edit', [AdminPostController::class, 'edit'], 'admin.posts.edit');
    $router->post('/posts/{id}/edit', [AdminPostController::class, 'update'], 'admin.posts.update');
    $router->post('/posts/{id}/delete', [AdminPostController::class, 'delete'], 'admin.posts.delete');

    // دسته‌ها
    $router->get('/categories', [AdminCategoryController::class, 'index'], 'admin.categories.index');
    $router->post('/categories/create', [AdminCategoryController::class, 'store'], 'admin.categories.store');
    $router->get('/categories/{id}/edit', [AdminCategoryController::class, 'edit'], 'admin.categories.edit');
    $router->post('/categories/{id}/edit', [AdminCategoryController::class, 'update'], 'admin.categories.update');
    $router->post('/categories/{id}/delete', [AdminCategoryController::class, 'delete'], 'admin.categories.delete');

    // نظرات
    $router->get('/comments', [AdminCommentController::class, 'index'], 'admin.comments.index');
    $router->post('/comments/{id}/approve', [AdminCommentController::class, 'approve'], 'admin.comments.approve');
    $router->post('/comments/{id}/spam', [AdminCommentController::class, 'spam'], 'admin.comments.spam');
    $router->post('/comments/{id}/pending', [AdminCommentController::class, 'pending'], 'admin.comments.pending');
    $router->post('/comments/{id}/delete', [AdminCommentController::class, 'delete'], 'admin.comments.delete');

    // کاربران
    $router->get('/users', [AdminUserController::class, 'index'], 'admin.users.index');
    $router->get('/users/{id}/edit', [AdminUserController::class, 'edit'], 'admin.users.edit');
    $router->post('/users/{id}/edit', [AdminUserController::class, 'update'], 'admin.users.update');
    $router->post('/users/{id}/delete', [AdminUserController::class, 'delete'], 'admin.users.delete');

    // بکاپ
    $router->get('/backup', [BackupController::class, 'index'], 'admin.backup.index');
    $router->post('/backup/create', [BackupController::class, 'create'], 'admin.backup.create');
    $router->get('/backup/{name}/download', [BackupController::class, 'download'], 'admin.backup.download');
    $router->post('/backup/{name}/delete', [BackupController::class, 'delete'], 'admin.backup.delete');

    // آپلود تصویر
    $router->post('/upload/image', [UploadController::class, 'image'], 'admin.upload.image');
});

