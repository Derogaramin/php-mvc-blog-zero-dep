<?php
/**
 * لیست همه پست‌های منتشرشده با صفحه‌بندی
 *
 * @var array<string, mixed> $data
 */

use App\Helpers\Helper;

$posts = $posts ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;

$view->start('content'); ?>
<section class="posts-list-section">
    <header class="page-header">
        <h1>همه پست‌ها</h1>
        <p class="page-subtitle"><?= number_format((int) $total) ?> پست منتشرشده</p>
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
                            <span class="meta-author">✍ <?= Helper::e($post['author_name']) ?></span>
                            <span class="meta-date">🕒 <?= Helper::timeAgo($post['published_at'] ?? $post['created_at']) ?></span>
                            <span class="meta-comments">💬 <?= (int) ($post['comments_count'] ?? 0) ?></span>
                            <span class="meta-views">👁 <?= number_format((int) $post['views']) ?></span>
                        </div>
                        <?php if (!empty($post['excerpt'])): ?>
                            <p class="post-excerpt"><?= Helper::e($post['excerpt']) ?></p>
                        <?php else: ?>
                            <p class="post-excerpt"><?= Helper::summary((string) $post['content'], 200) ?></p>
                        <?php endif; ?>
                        <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">
                            ادامه مطلب ←
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="صفحه‌بندی">
                <?php if ($page > 1): ?>
                    <a href="<?= Helper::url('/posts?page=' . ($page - 1)) ?>" class="page-link">→ قبلی</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="page-link page-current"><?= $i ?></span>
                    <?php elseif (abs($i - $page) <= 2 || $i === 1 || $i === $totalPages): ?>
                        <a href="<?= Helper::url('/posts?page=' . $i) ?>" class="page-link"><?= $i ?></a>
                    <?php elseif ($i === $page - 3 || $i === $page + 3): ?>
                        <span class="page-ellipsis">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= Helper::url('/posts?page=' . ($page + 1)) ?>" class="page-link">بعدی ←</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php $view->end();
