<?php
/**
 * پست‌های یک نویسنده
 */
use App\Helpers\Helper;

$author = $author ?? [];
$posts = $posts ?? [];

$view->start('content'); ?>
<section class="author-section">
    <header class="page-header">
        <h1>نوشته‌های <?= Helper::e($author['name'] ?? '') ?></h1>
        <?php if (!empty($author['bio'])): ?>
            <p class="page-subtitle"><?= Helper::e($author['bio']) ?></p>
        <?php endif; ?>
    </header>

    <?php if (empty($posts)): ?>
        <div class="empty-state"><p>این نویسنده هنوز پستی منتشر نکرده است.</p></div>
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
                            <span class="meta-date">🕒 <?= Helper::timeAgo($post['published_at'] ?? $post['created_at']) ?></span>
                            <span class="meta-views">👁 <?= number_format((int) $post['views']) ?></span>
                        </div>
                        <?php if (!empty($post['excerpt'])): ?>
                            <p class="post-excerpt"><?= Helper::e($post['excerpt']) ?></p>
                        <?php endif; ?>
                        <a href="<?= Helper::url('/post/' . rawurlencode((string) $post['slug'])) ?>" class="read-more">ادامه مطلب ←</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php $view->end();
