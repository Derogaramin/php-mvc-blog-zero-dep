<?php
/**
 * لیست همه پست‌های منتشرشده با صفحه‌بندی
 */
use App\Helpers\Helper;

$posts = $posts ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;

$view->start('content'); ?>
<nav class="breadcrumb" aria-label="مسیر">
    <a href="<?= Helper::url('/') ?>">خانه</a>
    <span class="breadcrumb-separator">›</span>
    <span class="breadcrumb-current">همه پست‌ها</span>
</nav>

<section class="posts-list-section">
    <header class="page-header">
        <h1>همه پست‌ها</h1>
        <p class="page-meta"><?= Helper::faNumber($total) ?> پست منتشرشده</p>
    </header>

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <p>هیچ پستی منتشر نشده است.</p>
            <a href="<?= Helper::url('/') ?>" class="btn btn-ghost">→ بازگشت به خانه</a>
        </div>
    <?php else: ?>
        <div class="posts-list">
            <?php foreach ($posts as $post): ?>
                <article class="post-card post-card-row">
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
                        <h2 class="post-title">
                            <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>">
                                <?= Helper::e($post['title']) ?>
                            </a>
                        </h2>
                        <div class="post-meta">
                            <span>✍ <?= Helper::e($post['author_name']) ?></span>
                            <span>🕒 <?= Helper::timeAgo($post['published_at'] ?? $post['created_at']) ?></span>
                            <span>💬 <?= Helper::faNumber($post['comments_count'] ?? 0) ?></span>
                            <span>👁 <?= Helper::faNumber($post['views']) ?></span>
                        </div>
                        <?php if (!empty($post['excerpt'])): ?>
                            <p class="post-excerpt"><?= Helper::e($post['excerpt']) ?></p>
                        <?php else: ?>
                            <p class="post-excerpt"><?= Helper::summary((string) $post['content'], 200) ?></p>
                        <?php endif; ?>
                        <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">
                            ادامه مطلب
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="صفحه‌بندی">
                <?php if ($page > 1): ?>
                    <a href="<?= Helper::url('/posts?page=' . ($page - 1)) ?>" class="page-link" aria-label="صفحه قبلی">→</a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                if ($startPage > 1) {
                    echo '<a href="' . Helper::url('/posts?page=1') . '" class="page-link">1</a>';
                    if ($startPage > 2) echo '<span class="page-ellipsis">…</span>';
                }
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <?php if ($i === $page): ?>
                        <span class="page-link page-current" aria-current="page"><?= Helper::faNumber($i) ?></span>
                    <?php else: ?>
                        <a href="<?= Helper::url('/posts?page=' . $i) ?>" class="page-link"><?= Helper::faNumber($i) ?></a>
                    <?php endif; ?>
                <?php endfor;
                if ($endPage < $totalPages) {
                    if ($endPage < $totalPages - 1) echo '<span class="page-ellipsis">…</span>';
                    echo '<a href="' . Helper::url('/posts?page=' . $totalPages) . '" class="page-link">' . Helper::faNumber($totalPages) . '</a>';
                }
                ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= Helper::url('/posts?page=' . ($page + 1)) ?>" class="page-link" aria-label="صفحه بعدی">←</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php $view->end();
