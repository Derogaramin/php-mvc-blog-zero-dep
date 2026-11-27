<?php
/**
 * صفحه جستجو
 */
use App\Helpers\Helper;

$q = $q ?? '';
$posts = $posts ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;

$view->start('content'); ?>
<section class="search-section">
    <header class="page-header">
        <h1>جستجو</h1>
    </header>

    <form action="<?= Helper::url('/search') ?>" method="get" class="search-form-large">
        <input type="search" name="q" value="<?= Helper::e($q) ?>" placeholder="عبارت موردنظر..." autofocus>
        <button type="submit" class="btn btn-primary">جستجو</button>
    </form>

    <?php if ($q !== ''): ?>
        <div class="search-results">
            <p class="results-meta">
                <?= number_format((int) $total) ?> نتیجه برای «<?= Helper::e($q) ?>»
            </p>

            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <p>نتیجه‌ای یافت نشد.</p>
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
                                </div>
                                <p class="post-excerpt"><?= Helper::summary((string) $post['content'], 200) ?></p>
                                <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">ادامه مطلب ←</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= Helper::url('/search?q=' . rawurlencode($q) . '&page=' . ($page - 1)) ?>" class="page-link">→ قبلی</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="page-link page-current"><?= $i ?></span>
                            <?php else: ?>
                                <a href="<?= Helper::url('/search?q=' . rawurlencode($q) . '&page=' . $i) ?>" class="page-link"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= Helper::url('/search?q=' . rawurlencode($q) . '&page=' . ($page + 1)) ?>" class="page-link">بعدی ←</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php $view->end();
