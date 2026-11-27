<?php
/**
 * پست‌های یک دسته
 *
 * @var array<string, mixed> $data
 */
use App\Helpers\Helper;

$category = $category ?? [];
$posts = $posts ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? 0;

$view->start('content'); ?>
<section class="category-section">
    <header class="page-header">
        <h1>دسته: <?= Helper::e($category['name'] ?? '') ?></h1>
        <?php if (!empty($category['description'])): ?>
            <p class="page-subtitle"><?= Helper::e($category['description']) ?></p>
        <?php endif; ?>
        <p class="page-meta"><?= number_format((int) $total) ?> پست</p>
    </header>

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <p>هیچ پستی در این دسته نیست.</p>
            <a href="<?= Helper::url('/posts') ?>" class="btn btn-ghost">→ همه پست‌ها</a>
        </div>
    <?php else: ?>
        <div class="posts-list">
            <?php foreach ($posts as $post): ?>
                <article class="post-card post-card-row">
                    <div class="post-body">
                        <h2 class="post-title">
                            <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>">
                                <?= Helper::e($post['title']) ?>
                            </a>
                        </h2>
                        <div class="post-meta">
                            <span class="meta-author">✍ <?= Helper::e($post['author_name']) ?></span>
                            <span class="meta-date">🕒 <?= Helper::timeAgo($post['published_at'] ?? $post['created_at']) ?></span>
                            <span class="meta-views">👁 <?= number_format((int) $post['views']) ?></span>
                        </div>
                        <?php if (!empty($post['excerpt'])): ?>
                            <p class="post-excerpt"><?= Helper::e($post['excerpt']) ?></p>
                        <?php else: ?>
                            <p class="post-excerpt"><?= Helper::summary((string) $post['content'], 200) ?></p>
                        <?php endif; ?>
                        <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">ادامه مطلب ←</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= Helper::url('/category/' . rawurlencode((string) $category['slug']) . '?page=' . ($page - 1)) ?>" class="page-link">→ قبلی</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="page-link page-current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= Helper::url('/category/' . rawurlencode((string) $category['slug']) . '?page=' . $i) ?>" class="page-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= Helper::url('/category/' . rawurlencode((string) $category['slug']) . '?page=' . ($page + 1)) ?>" class="page-link">بعدی ←</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php $view->end();
