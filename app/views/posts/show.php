<?php
/**
 * نمایش یک پست + نظرات + فرم نظر
 *
 * @var array<string, mixed> $data
 */

use App\Core\Session;
use App\Helpers\Helper;

$post = $post ?? [];
$comments = $comments ?? [];
$tags = $tags ?? [];
$related = $related ?? [];
$allowComments = $allowComments ?? false;
$currentUser = $currentUser ?? null;
$commentErrors = Session::get('comment_errors');
$commentOld = Session::get('comment_old');
Session::forget('comment_errors');
Session::forget('comment_old');

$view->start('content'); ?>
<article class="post-single">
    <?php if (!empty($post['category_name'])): ?>
        <div class="post-breadcrumb">
            <a href="<?= Helper::url('/') ?>">خانه</a>
            <span>›</span>
            <a href="<?= Helper::url('/category/' . rawurlencode((string) $post['category_slug'])) ?>">
                <?= Helper::e($post['category_name']) ?>
            </a>
            <span>›</span>
            <span><?= Helper::e($post['title']) ?></span>
        </div>
    <?php endif; ?>

    <header class="post-header">
        <h1 class="post-title"><?= Helper::e($post['title']) ?></h1>
        <div class="post-meta">
            <a href="<?= Helper::url('/author/' . (int) $post['user_id']) ?>" class="meta-author">
                ✍ <?= Helper::e($post['author_name']) ?>
            </a>
            <span class="meta-date">🕒 <?= Helper::formatDate($post['published_at'] ?? $post['created_at']) ?></span>
            <span class="meta-views">👁 <?= Helper::faNumber($post['views']) ?> بازدید</span>
            <span class="meta-reading">📖 <?= Helper::faNumber(Helper::readingTime((string) $post['content'])) ?> دقیقه مطالعه</span>
        </div>
    </header>

    <?php if (!empty($post['featured_image'])): ?>
        <div class="post-featured-image">
            <img src="<?= Helper::e($post['featured_image']) ?>" alt="<?= Helper::e($post['title']) ?>">
        </div>
    <?php endif; ?>

    <?php if (!empty($post['excerpt'])): ?>
        <div class="post-excerpt">
            <p><?= Helper::e($post['excerpt']) ?></p>
        </div>
    <?php endif; ?>

    <?php
    // Table of Contents (اگر پست تیترهای سطح ۲+ داشته باشد)
    $headings = Helper::headings((string) $post['content']);
    if (count($headings) >= 3):
    ?>
    <details class="post-toc" open>
        <summary>📚 فهرست مطالب</summary>
        <ol class="toc-list">
            <?php foreach ($headings as $h): ?>
                <li class="toc-level-<?= (int) $h['level'] ?>">
                    <a href="#<?= Helper::e($h['id']) ?>"><?= Helper::e($h['text']) ?></a>
                </li>
            <?php endforeach; ?>
        </ol>
    </details>
    <?php endif; ?>

    <div class="post-content">
        <?= Helper::markdown((string) $post['content']) ?>
    </div>

    <?php if (!empty($tags)): ?>
        <div class="post-tags">
            <span class="tags-label">برچسب‌ها:</span>
            <?php foreach ($tags as $tag): ?>
                <a href="<?= Helper::url('/tag/' . rawurlencode((string) $tag['slug'])) ?>" class="tag-link">
                    #<?= Helper::e($tag['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <footer class="post-footer">
        <div class="share-buttons">
            <span>اشتراک‌گذاری:</span>
            <a href="https://twitter.com/intent/tweet?text=<?= rawurlencode((string) $post['title']) ?>"
               target="_blank" rel="noopener" class="share-btn">Twitter</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode((string) ($_SERVER['HTTP_HOST'] ?? '') . '/post/' . $post['slug']) ?>"
               target="_blank" rel="noopener" class="share-btn">Facebook</a>
        </div>
    </footer>
</article>

<?php if (!empty($related)): ?>
<section class="related-posts">
    <h2>پست‌های مرتبط</h2>
    <div class="related-grid">
        <?php foreach ($related as $r): ?>
            <a href="<?= Helper::url('/post/' . rawurlencode((string) $r['slug'])) ?>" class="related-card">
                <h3><?= Helper::e($r['title']) ?></h3>
                <span class="related-date"><?= Helper::timeAgo($r['published_at'] ?? $r['created_at']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php
// Recursive comment rendering function
$renderComments = function (array $comments) use (&$renderComments, $post, $currentUser, $allowComments): void {
    if (empty($comments)) return;
    echo '<ul class="comments-list' . ($comments[0]['parent_id'] ?? null ? ' comment-children' : '') . '">';
    foreach ($comments as $comment):
        $avatar = mb_substr((string) $comment['author_name'], 0, 1);
?>
        <li class="comment-item" id="comment-<?= (int) $comment['id'] ?>">
            <div class="comment-avatar"><?= Helper::e($avatar) ?></div>
            <div class="comment-body">
                <div class="comment-meta">
                    <strong class="comment-author"><?= Helper::e($comment['author_name']) ?></strong>
                    <span class="comment-date"><?= Helper::timeAgo($comment['created_at']) ?></span>
                    <?php if ($allowComments): ?>
                        <a href="#" class="comment-reply-link"
                           onclick="document.getElementById('parent_id').value='<?= (int) $comment['id'] ?>';
                                    document.getElementById('comment-form').scrollIntoView({behavior:'smooth'});
                                    document.getElementById('content').focus();
                                    return false;">پاسخ</a>
                    <?php endif; ?>
                </div>
                <div class="comment-content">
                    <?= nl2br(Helper::e($comment['content'])) ?>
                </div>
            </div>
            <?php if (!empty($comment['children'])): ?>
                <?php $renderComments($comment['children']); ?>
            <?php endif; ?>
        </li>
    <?php
    endforeach;
    echo '</ul>';
};
?>

<section class="comments-section" id="comments">
    <h2 class="comments-title">
        نظرات
        <?php if (!empty($comments)): ?>
            <span class="comments-count">(<?= Helper::faNumber(count($comments)) ?>)</span>
        <?php endif; ?>
    </h2>

    <?php if (empty($comments)): ?>
        <p class="no-comments">هنوز نظری ثبت نشده است. اولین نفر باشید!</p>
    <?php else: ?>
        <?php $renderComments($comments); ?>
    <?php endif; ?>

    <?php if ($allowComments): ?>
        <div class="comment-form-wrapper" id="comment-form">
            <h3>ثبت نظر</h3>
            <form action="<?= Helper::url('/post/' . rawurlencode((string) $post['slug']) . '/comment') ?>" method="post" class="comment-form">
                <?= Helper::csrfField() ?>
                <input type="hidden" name="parent_id" id="parent_id" value="">
                <?php if ($currentUser === null): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="author_name">نام *</label>
                            <input type="text" id="author_name" name="author_name" required maxlength="100"
                                value="<?= Helper::e($commentOld['author_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="author_email">ایمیل *</label>
                            <input type="email" id="author_email" name="author_email" required maxlength="255"
                                value="<?= Helper::e($commentOld['author_email'] ?? '') ?>">
                        </div>
                    </div>
                <?php else: ?>
                    <p class="comment-as">
                        نظر به‌نام <?= Helper::e($currentUser->name()) ?> ثبت خواهد شد.
                    </p>
                <?php endif; ?>

                <div class="form-group">
                    <label for="content">متن نظر *</label>
                    <textarea id="content" name="content" rows="5" required maxlength="5000"><?= Helper::e($commentOld['content'] ?? '') ?></textarea>
                </div>

                <?php if (!empty($commentErrors)): ?>
                    <div class="form-errors">
                        <?php foreach ($commentErrors as $field => $msg): ?>
                            <span class="form-error"><?= Helper::e($msg) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary">ارسال نظر</button>
                <?php if ($currentUser === null): ?>
                    <p class="form-hint">نظر شما پس از تأیید مدیر نمایش داده خواهد شد.</p>
                <?php endif; ?>
            </form>
        </div>
    <?php else: ?>
        <p class="comments-disabled">نظرات برای این پست بسته شده است.</p>
    <?php endif; ?>
</section>
<?php $view->end();
