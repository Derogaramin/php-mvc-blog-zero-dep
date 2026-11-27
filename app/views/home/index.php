<?php
/**
 * صفحه اصلی — آخرین پست‌ها، پست‌های محبوب، دسته‌بندی‌ها
 *
 * @var array<string, mixed> $data
 * @var \App\Core\View $view
 */

use App\Helpers\Helper;

$posts = $posts ?? [];
$popular = $popular ?? [];
$categories = $categories ?? [];
$stats = $stats ?? ['posts' => 0, 'categories' => 0];
?>

<?php $view->start('content'); ?>

<?php if (!empty($posts)): ?>
<section class="hero-section">
    <div class="hero-content">
        <h1>به وبلاگ ما خوش آمدید</h1>
        <p class="hero-subtitle">
            <?= number_format((int) $stats['posts']) ?> پست منتشرشده در
            <?= number_format((int) $stats['categories']) ?> دسته‌بندی
        </p>
        <div class="hero-actions">
            <a href="<?= Helper::url('/posts') ?>" class="btn btn-primary">مشاهده همه پست‌ها</a>
            <a href="<?= Helper::url('/about') ?>" class="btn btn-ghost">درباره ما</a>
        </div>
    </div>
</section>
<?php else: ?>
<section class="empty-hero">
    <h1>وبلاگ هنوز خالی است</h1>
    <p>اولین پست را اضافه کنید تا اینجا نمایش داده شود.</p>
    <?php if (Helper::isAdmin()): ?>
        <a href="<?= Helper::url('/admin/posts/create') ?>" class="btn btn-primary">ایجاد پست اول</a>
    <?php elseif (!Helper::isLoggedIn()): ?>
        <a href="<?= Helper::url('/register') ?>" class="btn btn-primary">ثبت‌نام کنید</a>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="home-grid">
    <div class="home-main">
        <?php if (!empty($posts)): ?>
        <section class="latest-posts">
            <h2 class="section-title">آخرین پست‌ها</h2>
            <div class="posts-grid">
                <?php foreach ($posts as $post): ?>
                    <article class="post-card">
                        <?php if (!empty($post['featured_image'])): ?>
                            <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="post-thumb">
                                <img src="<?= Helper::e($post['featured_image']) ?>" alt="" loading="lazy">
                            </a>
                        <?php endif; ?>
                        <div class="post-body">
                            <?php if (!empty($post['category_name'])): ?>
                                <a href="<?= Helper::url('/category/' . rawurlencode((string) $post['category_slug'])) ?>" class="post-category">
                                    <?= Helper::e($post['category_name']) ?>
                                </a>
                            <?php endif; ?>
                            <h3 class="post-title">
                                <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>">
                                    <?= Helper::e($post['title']) ?>
                                </a>
                            </h3>
                            <div class="post-meta">
                                <span class="meta-author">✍ <?= Helper::e($post['author_name']) ?></span>
                                <span class="meta-date">🕒 <?= Helper::timeAgo($post['published_at'] ?? $post['created_at']) ?></span>
                                <span class="meta-comments">💬 <?= (int) ($post['comments_count'] ?? 0) ?></span>
                            </div>
                            <?php if (!empty($post['excerpt'])): ?>
                                <p class="post-excerpt"><?= Helper::e($post['excerpt']) ?></p>
                            <?php else: ?>
                                <p class="post-excerpt"><?= Helper::summary((string) $post['content'], 150) ?></p>
                            <?php endif; ?>
                            <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">
                                ادامه مطلب ←
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="section-actions">
                <a href="<?= Helper::url('/posts') ?>" class="btn btn-ghost">مشاهده همه ←</a>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <aside class="home-sidebar">
        <?php if (!empty($popular)): ?>
        <section class="sidebar-section">
            <h3 class="sidebar-title">محبوب‌ترین پست‌ها</h3>
            <ul class="popular-list">
                <?php foreach ($popular as $p): ?>
                    <li>
                        <a href="<?= Helper::url('/post/' . rawurlencode((string) $p['slug'])) ?>">
                            <?= Helper::e($p['title']) ?>
                        </a>
                        <span class="popular-views"><?= number_format((int) $p['views']) ?> بازدید</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <?php if (!empty($categories)): ?>
        <section class="sidebar-section">
            <h3 class="sidebar-title">دسته‌بندی‌ها</h3>
            <ul class="category-list">
                <?php foreach ($categories as $cat): ?>
                    <?php if ((int) $cat['posts_count'] > 0): ?>
                    <li>
                        <a href="<?= Helper::url('/category/' . rawurlencode((string) $cat['slug'])) ?>">
                            <?= Helper::e($cat['name']) ?>
                            <span class="count"><?= (int) $cat['posts_count'] ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
    </aside>
</div>

<?php $view->end(); ?>
