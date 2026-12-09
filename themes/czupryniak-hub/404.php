<?php
/**
 * Czupryniak Hub Theme — 404.php
 */
require __DIR__ . '/header.php';
$postsSlug = class_exists('\Core\Router') ? \Core\Router::getPostsPageSlug() : 'blog';
?>

<section class="prose-shell">
    <div class="clean-card empty-state-box">
        <span class="pill-badge">Błąd 404</span>
        <h1 class="page-title" style="margin-top: 1rem;">Nie znaleziono strony</h1>
        <p class="card-desc" style="margin-inline: auto; margin-bottom: 1.5rem;">
            Ten adres nie istnieje lub został przeniesiony.
        </p>
        <div class="cta-row cta-row--center">
            <a href="<?= htmlspecialchars(site_url('', false), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">Wróć na start</a>
            <a href="<?= htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Notatki</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
