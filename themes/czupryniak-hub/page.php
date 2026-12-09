<?php
/**
 * Czupryniak Hub Theme — page.php
 */
require __DIR__ . '/header.php';
?>

<section class="prose-shell">
    <nav class="breadcrumbs" aria-label="Ścieżka powrotna">
        <a href="<?= htmlspecialchars(site_url('', false), ENT_QUOTES, 'UTF-8') ?>">Start</a>
        <span aria-hidden="true">/</span>
        <span><?php page_title(); ?></span>
    </nav>

    <div class="clean-card prose-card">
        <header class="post-header">
            <h1 class="page-title"><?php page_title(); ?></h1>
        </header>

        <?php if (has_image()): ?>
            <figure class="post-featured-banner">
                <img src="<?php page_image(); ?>" alt="<?php page_title(); ?>">
            </figure>
        <?php endif; ?>

        <div class="post-prose">
            <?php page_content(); ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
