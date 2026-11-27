<?php
/**
 * صفحه آرشیو — پست‌ها بر اساس ماه
 */
use App\Helpers\Helper;

$groups = $groups ?? [];
$total = $total ?? 0;
$categories = $categories ?? [];

$view->start('content'); ?>
<nav class="breadcrumb" aria-label="مسیر">
    <a href="<?= Helper::url('/') ?>">خانه</a>
    <span class="breadcrumb-separator">›</span>
    <span class="breadcrumb-current">آرشیو</span>
</nav>

<header class="page-header">
    <h1>آرشیو وبلاگ</h1>
    <p class="page-meta"><?= Helper::faNumber($total) ?> پست در <?= Helper::faNumber(count($groups)) ?> ماه</p>
</header>

<div class="home-grid">
    <div class="home-main">
        <?php if (empty($groups)): ?>
            <div class="empty-state">
                <p>هنوز پستی منتشر نشده است.</p>
            </div>
        <?php else: ?>
            <?php foreach ($groups as $group): ?>
                <section class="archive-group">
                    <h2 class="archive-month"><?= Helper::e($group['label']) ?>
                        <span class="archive-count">(<?= Helper::faNumber(count($group['posts'])) ?>)</span>
                    </h2>
                    <ul class="archive-list">
                        <?php foreach ($group['posts'] as $post): ?>
                            <li class="archive-item">
                                <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>">
                                    <?= Helper::e($post['title']) ?>
                                </a>
                                <span class="archive-date"><?= Helper::formatDate($post['published_at'] ?? $post['created_at'], 'j F') ?></span>
                                <?php if (!empty($post['category_name'])): ?>
                                    <a href="<?= Helper::url('/category/' . rawurlencode((string) $post['category_slug'])) ?>" class="post-category">
                                        <?= Helper::e($post['category_name']) ?>
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <aside class="home-sidebar">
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
    </aside>
</div>
<?php $view->end();
