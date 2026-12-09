<?php
/**
 * Czupryniak Hub Theme — footer.php (with macOS floating dock)
 */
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
$footerNote = (string) get_theme_mod(
    'hub_footer_note',
    'Mateusz Czupryniak • bigbajt.pl • Zasilane własnym silnikiem CMSbyPHP'
);
$showBackToTop = (string) get_theme_mod('hub_show_back_to_top', '1') === '1';
$homePrefix = $isHome ? '' : htmlspecialchars(site_url('', false), ENT_QUOTES, 'UTF-8');
$notesHref = $isHome ? '#notatki' : htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8');
?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <p class="footer-meta">&copy; <?= date('Y') ?> <?= htmlspecialchars($footerNote, ENT_QUOTES, 'UTF-8') ?></p>
            <div class="footer-links">
                <a href="https://bigbajt.pl" target="_blank" rel="noopener">bigbajt.pl</a>
                <a href="https://deweloperdane.pl" target="_blank" rel="noopener">deweloperdane.pl</a>
                <a href="<?= htmlspecialchars(site_url('feed', false), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">RSS</a>
                <a href="<?= htmlspecialchars(site_url('admin/', false), ENT_QUOTES, 'UTF-8') ?>">Panel CMSbyPHP</a>
                <?php if ($showBackToTop): ?>
                    <a href="#main-content">Do góry &uarr;</a>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <nav class="dock-container" aria-label="Dock nawigacyjny">
        <div class="dock" id="floating-dock">
            <a href="<?= $homePrefix ?>#start"
               class="dock-item"
               title="Start"
               aria-label="Start"
               <?= $isHome ? 'aria-current="true"' : '' ?>>
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                </svg>
                <span class="dock-label">Start</span>
            </a>

            <a href="<?= $homePrefix ?>#projekty"
               class="dock-item"
               title="Projekty"
               aria-label="Projekty">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
                <span class="dock-label">Projekty</span>
            </a>

            <a href="<?= $notesHref ?>"
               class="dock-item"
               title="Notatki"
               aria-label="Notatki"
               <?= $isBlog ? 'aria-current="page"' : '' ?>>
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                </svg>
                <span class="dock-label">Notatki</span>
            </a>

            <a href="<?= $homePrefix ?>#kontakt"
               class="dock-item"
               title="Kontakt"
               aria-label="Kontakt">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 6l-10 7L2 6"/>
                </svg>
                <span class="dock-label">Kontakt</span>
            </a>
        </div>
    </nav>

    <script src="<?= $themeUrl ?>/assets/js/main.js?v=<?= (int)@filemtime(__DIR__ . '/assets/js/main.js') ?>"></script>
    <?php theme_footer(); ?>
</body>
</html>
