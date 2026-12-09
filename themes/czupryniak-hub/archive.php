<?php
/**
 * Czupryniak Hub Theme — archive.php
 */
require __DIR__ . '/header.php';
global $clean_posts_iterator;

$title = !empty($archiveTitle) ? $archiveTitle : 'Notatki z budowania';
$basePrefix = class_exists('\Core\Router') ? \Core\Router::getBaseSubdirectory() : '';
$postsSlug = class_exists('\Core\Router') ? \Core\Router::getPostsPageSlug() : 'blog';
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($basePrefix !== '' && str_starts_with($rawPath, $basePrefix)) {
    $rawPath = substr($rawPath, strlen($basePrefix)) ?: '/';
}
$currentUrl = '/' . ltrim($rawPath, '/');
$categories = function_exists('get_categories_with_counts') ? get_categories_with_counts() : [];
?>

<section class="section-block archive-hero">
    <header class="section-header-center">
        <span class="pill-badge">Archiwum wpisów</span>
        <h1 class="page-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="section-subtitle">
            Krótkie notatki techniczne i produktowe z budowania <strong>deweloperdane.pl</strong>, <strong>CMSbyPHP</strong> oraz stron w <strong>bigbajt.pl</strong>.
        </p>
    </header>

    <div class="clean-card filter-card">
        <div class="search-wrapper">
            <svg class="search-icon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <label for="blog-search-input" class="sr-only">Szukaj notatki</label>
            <input type="search"
                   id="blog-search-input"
                   class="search-input"
                   placeholder="Szukaj po tytule, treści lub kategorii..."
                   autocomplete="off">
        </div>

        <?php if (!empty($categories)): ?>
            <div class="category-pills" role="navigation" aria-label="Filtruj według kategorii">
                <a href="<?= htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8') ?>"
                   class="cat-pill <?= ($currentUrl === '/' . $postsSlug || $currentUrl === '/' . $postsSlug . '/' || $currentUrl === '/blog' || $currentUrl === '/blog/') ? 'active' : '' ?>">
                    Wszystkie
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php if ((int)($cat['post_count'] ?? 0) === 0 && !str_contains($currentUrl, '/category/' . $cat['slug'])) continue; ?>
                    <a href="<?= htmlspecialchars(site_url($postsSlug . '/category/' . $cat['slug'], false), ENT_QUOTES, 'UTF-8') ?>"
                       class="cat-pill <?= str_contains($currentUrl, '/category/' . $cat['slug']) ? 'active' : '' ?>">
                        <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="no-search-results" class="clean-card empty-state-box" hidden>
        <p class="card-desc" style="margin-inline: auto;">Brak notatek pasujących do wpisanego hasła.</p>
    </div>

    <?php if ($clean_posts_iterator && $clean_posts_iterator->count() > 0):
        $archiveCount = $clean_posts_iterator->count();
        $isSingleHighlight = ($archiveCount === 1);
        $gridModifier = $archiveCount === 1 ? 'posts-grid--single' : ($archiveCount === 2 ? 'posts-grid--two' : '');
    ?>
        <div class="posts-grid <?= $gridModifier ?>" id="posts-grid-container">
            <?php foreach ($clean_posts_iterator as $post): ?>
                <?php require __DIR__ . '/partials/post-card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if (isset($totalPages) && $totalPages > 1): ?>
            <nav class="pagination-row" aria-label="Stronicowanie wpisów">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>"
                       class="btn <?= $i === $currentPage ? 'btn-primary' : 'btn-secondary' ?> btn-sm"
                       <?= $i === $currentPage ? 'aria-current="page"' : '' ?>>
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="clean-card empty-state-box">
            <p class="card-desc" style="margin-inline: auto;">Brak opublikowanych wpisów w tym widoku.</p>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
