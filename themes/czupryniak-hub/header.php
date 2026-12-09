<?php
/**
 * Czupryniak Hub Theme — header.php (bigbajt.pl glassmorphic aesthetic)
 */
if (!function_exists('site_title')) {
    die('CMSbyPHP theme');
}

$themeUrl = htmlspecialchars(get_theme_url(), ENT_QUOTES, 'UTF-8');
$basePrefix = class_exists('\Core\Router') ? \Core\Router::getBaseSubdirectory() : '';
$postsSlug = class_exists('\Core\Router') ? \Core\Router::getPostsPageSlug() : 'blog';
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($basePrefix !== '' && str_starts_with($rawPath, $basePrefix)) {
    $rawPath = substr($rawPath, strlen($basePrefix)) ?: '/';
}
$currentPath = '/' . ltrim($rawPath, '/');
$isHome = ($currentPath === '/' || $currentPath === '/index.php');
$isBlog = ($currentPath === '/' . $postsSlug || str_starts_with($currentPath, '/' . $postsSlug . '/') || $currentPath === '/blog' || str_starts_with($currentPath, '/blog/'));
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Core\I18n::getLocale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('color-scheme') || localStorage.getItem('cmsbyphp_theme');
                var meta = document.querySelector('meta[name="color-scheme"]');
                if (saved === 'light' || saved === 'dark') {
                    if (meta) meta.content = saved;
                    document.documentElement.setAttribute('data-theme', saved);
                } else {
                    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.setAttribute('data-theme', prefersDark ? 'dark' : 'light');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="icon" type="image/svg+xml" href="<?= $themeUrl ?>/assets/img/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= $themeUrl ?>/assets/img/favicon-32.png">
    <link rel="alternate icon" href="<?= $themeUrl ?>/assets/img/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $themeUrl ?>/assets/img/apple-touch-icon.png">

    <?php theme_head(); ?>

    <link rel="stylesheet" href="<?= $themeUrl ?>/assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="hub-body">
    <a class="skip-link" href="#main-content">Przejdź do treści</a>
    <div id="reading-progress" aria-hidden="true"></div>

    <header class="top-bar site-header" id="site-header" data-sticky>
        <a href="<?= htmlspecialchars(site_url('', false), ENT_QUOTES, 'UTF-8') ?>" class="brand">
            <svg class="brand-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <rect x="0" y="0" width="24" height="24" rx="6.5" fill="currentColor"/>
                <path d="M6.5 16V8l3.2 4.4L12.9 8v8M17.8 9.8a2.7 2.7 0 0 0-2.7 2.2 2.7 2.7 0 0 0 2.7 2.2c.9 0 1.6-.4 2.1-1" stroke="var(--bg-body)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span class="brand-name">czupryniak.pl</span>
        </a>

        <div class="top-actions">
            <span class="top-clock" id="live-clock" aria-hidden="true"><?= date('H:i') ?></span>

            <a href="<?= htmlspecialchars(site_url('feed', false), ENT_QUOTES, 'UTF-8') ?>"
               class="icon-btn"
               title="Kanał RSS 2.0"
               aria-label="Kanał RSS 2.0"
               target="_blank"
               rel="noopener">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 5c7.18 0 13 5.82 13 13M6 11a7 7 0 017 7m-6 0a1 1 0 11-2 0 1 1 0 012 0z"/>
                </svg>
            </a>

            <button
                type="button"
                id="theme-toggle"
                class="icon-btn theme-toggle-btn"
                aria-label="Przełącz motyw kolorystyczny"
                title="Przełącz motyw jasny/ciemny"
            >
                <svg class="icon-moon" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
                <svg class="icon-sun" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </button>
        </div>
    </header>

    <main id="main-content" class="main-content">
