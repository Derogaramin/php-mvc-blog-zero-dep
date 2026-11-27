<?php
/**
 * صفحه اصلی — آخرین پست‌ها، پست‌های محبوب، دسته‌بندی‌ها، تگ کلود
 *
 * @var array<string, mixed> $data
 */

use App\Helpers\Helper;
use App\Models\Tag;

$posts = $posts ?? [];
$popular = $popular ?? [];
$categories = $categories ?? [];
$stats = $stats ?? ['posts' => 0, 'categories' => 0];
$tags = Tag::allWithCounts();
?>

<?php $view->start('content'); ?>

<?php if (!empty($posts)): ?>
<section class="hero-section">
    <div class="hero-content">
        <h1>به وبلاگ ما خوش آمدید</h1>
        <p class="hero-subtitle">
            <?= Helper::faNumber($stats['posts']) ?> پست منتشرشده در
            <?= Helper::faNumber($stats['categories']) ?> دسته‌بندی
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
            <h2 class="section-title">
                <span>آخرین پست‌ها</span>
                <a href="<?= Helper::url('/posts') ?>" class="btn btn-small btn-ghost">همه ←</a>
            </h2>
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
                                <span>✍ <?= Helper::e($post['author_name']) ?></span>
                                <span>🕒 <?= Helper::timeAgo($post['published_at'] ?? $post['created_at']) ?></span>
                                <span>💬 <?= Helper::faNumber($post['comments_count'] ?? 0) ?></span>
                            </div>
                            <?php if (!empty($post['excerpt'])): ?>
                                <p class="post-excerpt"><?= Helper::e($post['excerpt']) ?></p>
                            <?php else: ?>
                                <p class="post-excerpt"><?= Helper::summary((string) $post['content'], 150) ?></p>
                            <?php endif; ?>
                            <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">
                                ادامه مطلب
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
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
                        <span class="popular-views"><?= Helper::faNumber($p['views']) ?> بازدید</span>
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
                            <span><?= Helper::e($cat['name']) ?></span>
                            <span class="count"><?= Helper::faNumber($cat['posts_count']) ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <?php if (!empty($tags)): ?>
        <section class="sidebar-section">
            <h3 class="sidebar-title">برچسب‌های پرتکرار</h3>
            <div class="tag-cloud">
                <?php
                $maxCount = 0;
                foreach ($tags as $t) {
                    $maxCount = max($maxCount, (int) $t['posts_count']);
                }
                foreach ($tags as $t):
                    $size = $maxCount > 0 ? (int) ceil((int) $t['posts_count'] / $maxCount * 3) : 1;
                ?>
                <a href="<?= Helper::url('/tag/' . rawurlencode((string) $t['slug'])) ?>"
                   class="tag-size-<?= $size ?>">#<?= Helper::e($t['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="sidebar-section newsletter-widget">
            <h3 class="sidebar-title">📬 خبرنامه</h3>
            <p>برای دریافت آخرین پست‌ها در ایمیل خود، عضو شوید.</p>
            <form action="<?= Helper::url('/newsletter/subscribe') ?>" method="post">
                <?= Helper::csrfField() ?>
                <div class="form-group" style="margin-bottom: var(--space-2)">
                    <input type="email" name="email" placeholder="ایمیل شما" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-small">عضویت</button>
            </form>
        </section>
    </aside>
</div>

<?php $view->end(); ?>
