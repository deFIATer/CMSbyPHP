<?php
/**
 * Czupryniak Hub Theme — single.php
 */
require __DIR__ . '/header.php';

$postsSlug = class_exists('\Core\Router') ? \Core\Router::getPostsPageSlug() : 'blog';
$cats = get_post_categories();
$primaryCat = !empty($cats) ? $cats[0] : null;
$adjacent = get_adjacent_posts();
$scheme = \Core\Config::requestIsHttps() ? 'https' : 'http';
$currentUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '');
?>

<article class="prose-shell">
    <nav class="breadcrumbs" aria-label="Ścieżka powrotna">
        <a href="<?= htmlspecialchars(site_url('', false), ENT_QUOTES, 'UTF-8') ?>">Start</a>
        <span aria-hidden="true">/</span>
        <a href="<?= htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8') ?>">Notatki</a>
        <?php if ($primaryCat): ?>
            <span aria-hidden="true">/</span>
            <a href="<?= htmlspecialchars(site_url($postsSlug . '/category/' . $primaryCat['slug'], false), ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($primaryCat['name'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endif; ?>
    </nav>

    <div class="clean-card prose-card">
        <header class="post-header">
            <?php if ($primaryCat): ?>
                <a href="<?= htmlspecialchars(site_url($postsSlug . '/category/' . $primaryCat['slug'], false), ENT_QUOTES, 'UTF-8') ?>" class="pill-badge pill-badge--accent">
                    <?= htmlspecialchars($primaryCat['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>

            <h1 class="post-hero-title"><?php page_title(); ?></h1>

            <div class="post-meta-details">
                <span><?php page_date('d.m.Y'); ?></span>
                <span aria-hidden="true">&bull;</span>
                <span><?php page_author(); ?></span>
                <span aria-hidden="true">&bull;</span>
                <span><?= htmlspecialchars(reading_time(null, false), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </header>

        <?php if (has_image()): ?>
            <figure class="post-featured-banner">
                <img src="<?php page_image(); ?>" alt="<?php page_title(); ?>">
            </figure>
        <?php endif; ?>

        <div class="post-prose">
            <?php page_content(); ?>
        </div>

        <footer class="post-footer-meta">
            <?php if (has_tags()): ?>
                <div class="tag-cloud">
                    <span class="pill-badge">Tagi</span>
                    <?php post_tags(null, 'tag-list'); ?>
                </div>
            <?php endif; ?>

            <div class="share-bar">
                <span class="share-label">Udostępnij lub skopiuj link</span>
                <div class="share-links">
                    <button type="button"
                            class="btn btn-secondary btn-sm"
                            data-copy-text="<?= htmlspecialchars($currentUrl, ENT_QUOTES, 'UTF-8') ?>"
                            data-copy-message="Link do notatki skopiowany!">
                        Kopiuj link
                    </button>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($currentUrl) ?>"
                       target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                        LinkedIn
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?= urlencode($currentUrl) ?>&text=<?= urlencode(ThemeState::$currentPage['title'] ?? '') ?>"
                       target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                        X
                    </a>
                </div>
            </div>
        </footer>
    </div>

    <aside class="clean-card author-box">
        <div class="icon-box icon-box--dark" aria-hidden="true">MC</div>
        <div class="author-box-body">
            <h2 class="author-box-title">Mateusz Czupryniak</h2>
            <p class="card-desc">
                Twórca <strong>deweloperdane.pl</strong>, <strong>CMSbyPHP</strong> oraz założyciel <strong>bigbajt.pl</strong>. Buduję lekkie produkty webowe i automatyzacje w Polsce.
            </p>
            <div class="cta-row" style="margin-top: 0.9rem;">
                <a href="https://deweloperdane.pl" target="_blank" rel="noopener" class="btn btn-primary btn-sm">deweloperdane.pl &#8599;</a>
                <a href="https://bigbajt.pl" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">bigbajt.pl &#8599;</a>
            </div>
        </div>
    </aside>

    <?php if (!empty($adjacent['prev']) || !empty($adjacent['next'])): ?>
        <nav class="adjacent-nav" aria-label="Poprzednia i następna notatka">
            <?php if (!empty($adjacent['prev'])): ?>
                <a href="<?= htmlspecialchars(page_url($adjacent['prev'], false), ENT_QUOTES, 'UTF-8') ?>" class="clean-card adjacent-card">
                    <span class="adjacent-label">&larr; Poprzednia</span>
                    <span class="adjacent-title"><?= htmlspecialchars($adjacent['prev']['title'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php else: ?>
                <div></div>
            <?php endif; ?>

            <?php if (!empty($adjacent['next'])): ?>
                <a href="<?= htmlspecialchars(page_url($adjacent['next'], false), ENT_QUOTES, 'UTF-8') ?>" class="clean-card adjacent-card adjacent-card--next">
                    <span class="adjacent-label">Następna &rarr;</span>
                    <span class="adjacent-title"><?= htmlspecialchars($adjacent['next']['title'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</article>

<?php require __DIR__ . '/footer.php'; ?>
