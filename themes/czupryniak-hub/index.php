<?php
/**
 * Czupryniak Hub Theme — index.php (Fallback template for CMSbyPHP)
 */
global $clean_posts_iterator;

if (isset($clean_posts_iterator)) {
    require __DIR__ . '/archive.php';
} elseif (!empty(ThemeState::$currentPage)) {
    require __DIR__ . '/page.php';
} else {
    require __DIR__ . '/front-page.php';
}
