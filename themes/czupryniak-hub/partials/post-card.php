<?php
/**
 * Czupryniak Hub Theme — partials/post-card.php
 * Expects $post (array) and optional $isSingleHighlight (bool) in scope.
 */
if (empty($post) || !is_array($post)) {
    return;
}

$isSingleHighlight = !empty($isSingleHighlight);
$postsSlug = class_exists('\Core\Router') ? \Core\Router::getPostsPageSlug() : 'blog';
$postUrl = htmlspecialchars(page_url($post, false), ENT_QUOTES, 'UTF-8');
$imgUrl = !empty($post['featured_image']) ? resolve_media_url($post['featured_image']) : '';
$cats = get_post_categories($post['id']);
$cat = !empty($cats) ? $cats[0] : null;
$excerpt = content_to_text($post['content'] ?? '', $isSingleHighlight ? 220 : 125);
$dateStr = date('d.m.Y', strtotime($post['created_at'] ?? 'now'));
$readStr = reading_time($post['content'] ?? '', false);
?>
<article class="clean-card post-card <?= $isSingleHighlight ? 'post-card--horizontal' : '' ?>">
    <?php if ($imgUrl !== ''): ?>
        <a href="<?= $postUrl ?>" class="post-card-thumb-link">
            <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"
                 class="post-card-thumb" loading="lazy">
        </a>
    <?php endif; ?>
    <div class="post-card-body">
        <div class="post-card-meta">
            <?php if ($cat): ?>
                <a href="<?= htmlspecialchars(site_url($postsSlug . '/category/' . $cat['slug'], false), ENT_QUOTES, 'UTF-8') ?>" class="pill-badge pill-badge--accent">
                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
            <span class="post-card-meta-info">
                <time datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($post['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>"><?= $dateStr ?></time>
                <span aria-hidden="true">&middot;</span>
                <span><?= htmlspecialchars($readStr, ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </div>

        <h3 class="post-card-title">
            <a href="<?= $postUrl ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a>
        </h3>

        <?php if ($excerpt !== ''): ?>
            <p class="post-card-excerpt"><?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="post-card-footer">
            <a href="<?= $postUrl ?>" class="<?= $isSingleHighlight ? 'btn btn-primary btn-sm' : 'card-link' ?>">
                Czytaj notatkę &rarr;
            </a>
        </div>
    </div>
</article>
