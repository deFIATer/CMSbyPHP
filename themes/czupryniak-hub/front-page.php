<?php
/**
 * Czupryniak Hub Theme — front-page.php (bigbajt.pl visual language)
 */
require __DIR__ . '/header.php';

$postsSlug = class_exists('\Core\Router') ? \Core\Router::getPostsPageSlug() : 'blog';
$recentPosts = get_recent_posts(3);

$heroTitle = (string) get_theme_mod('hub_hero_title', 'Cześć, jestem Mateusz Czupryniak.');
$heroLead = (string) get_theme_mod(
    'hub_hero_lead',
    'Projektuję i koduję własne produkty webowe oraz szybkie strony dla firm. Obecnie rozwijam głównie deweloperdane.pl — platformę automatyzującą raportowanie cen mieszkań do dane.gov.pl.'
);

$contactEmail = (string) get_theme_mod('hub_contact_email', \Core\Router::getOption('mail_from_email', 'kontakt@czupryniak.pl'));
if ($contactEmail === '') {
    $contactEmail = 'kontakt@czupryniak.pl';
}
?>

<section id="start" class="hero-section" tabindex="-1">
    <h1 class="hero-title"><?= htmlspecialchars($heroTitle, ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="hero-lead"><?= htmlspecialchars($heroLead, ENT_QUOTES, 'UTF-8') ?></p>

    <div class="cta-row cta-row--center">
        <a href="#projekty" class="btn btn-primary">Zobacz projekty</a>
        <a href="<?= htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Notatki z budowania</a>
    </div>
</section>

<section id="deweloper" class="section-block" tabindex="-1">
    <div class="clean-card split-feature">
        <div class="split-feature-body">
            <span class="eyebrow-orange">GŁÓWNY PROJEKT &bull; SAAS B2B</span>
            <h2 class="feature-title">Automatyczne raportowanie cen do dane.gov.pl</h2>
            <p class="feature-desc">
                Platforma dla deweloperów mieszkaniowych zgodna z ustawą deweloperską i Dz.U. 2026 poz. 1489. Zastępuje ręczne arkusze CSV/XML i zasila tabele cen na stronach inwestycji.
            </p>
            <div class="cta-row">
                <a href="https://deweloperdane.pl" target="_blank" rel="noopener" class="btn btn-primary">
                    deweloperdane.pl &#8599;
                </a>
                <a href="https://deweloperdane.pl/walidator" target="_blank" rel="noopener" class="btn btn-secondary">
                    Walidator &#8599;
                </a>
            </div>
        </div>

        <a href="https://deweloperdane.pl" target="_blank" rel="noopener" class="brand-showcase-panel" aria-label="Logo deweloperdane.pl — przejdź do serwisu">
            <div class="dd-panel-head">
                <div class="dd-logo-lockup">
                    <span class="dd-logo-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                            <path d="M3 5V19A9 3 0 0 0 21 19V5"></path>
                            <path d="M3 12A9 3 0 0 0 21 12"></path>
                        </svg>
                    </span>
                    <span class="dd-logo-wordmark">
                        <span class="dd-logo-main">deweloper</span><span class="dd-logo-accent">dane</span>
                    </span>
                </div>
                <span class="dd-live-chip">
                    <span class="dd-live-dot" aria-hidden="true"></span>
                    Dz.U. 2026
                </span>
            </div>

            <div class="dd-spec-list">
                <div class="dd-spec-row">
                    <span class="dd-spec-key">Eksport</span>
                    <span class="dd-spec-val">CSV (48 kol.) &bull; XML &bull; MD5</span>
                </div>
                <div class="dd-spec-row">
                    <span class="dd-spec-key">Integracje</span>
                    <span class="dd-spec-val">WordPress &bull; API &bull; MCP</span>
                </div>
                <div class="dd-spec-row">
                    <span class="dd-spec-key">Narzędzia</span>
                    <span class="dd-spec-val">Publiczny walidator 5s</span>
                </div>
            </div>
        </a>
    </div>
</section>

<section id="projekty" class="section-block" tabindex="-1">
    <header class="section-header-center">
        <h2 class="section-title">Co Buduję i Co Zbudowałem</h2>
        <p class="section-subtitle">Produkty, systemy i realizacje połączone w jednym miejscu.</p>
    </header>

    <div class="projects-grid">
        <article class="clean-card project-card">
            <div class="icon-box icon-box--orange" aria-hidden="true">
                <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <h3 class="card-title">deweloperstrony.pl</h3>
            <span class="pill-badge">System CMS dla deweloperów</span>
            <p class="card-desc">
                Szybkie strony inwestycji mieszkaniowych bez ciężkich baz danych (100/100 PageSpeed), zintegrowane na żywo z tabelami cen lokali i raportowaniem.
            </p>
            <div class="card-actions">
                <a href="https://deweloperstrony.pl" target="_blank" rel="noopener" class="card-link">Odwiedź deweloperstrony.pl &#8599;</a>
            </div>
        </article>

        <article class="clean-card project-card">
            <div class="icon-box icon-box--blue" aria-hidden="true">
                <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 20V10M12 20V4M6 20v-6"/>
                </svg>
            </div>
            <h3 class="card-title">godzinowe.pl</h3>
            <span class="pill-badge">Portal danych PSE</span>
            <p class="card-desc">
                Przejrzysty serwis prezentujący godzinowe dane i notowania z polskiego rynku energii (PSE) w czytelnej formie.
            </p>
            <div class="card-actions">
                <a href="https://godzinowe.pl" target="_blank" rel="noopener" class="card-link">Odwiedź godzinowe.pl &#8599;</a>
            </div>
        </article>

        <article class="clean-card project-card">
            <div class="icon-box icon-box--orange" aria-hidden="true">
                <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                </svg>
            </div>
            <h3 class="card-title">osadabliskosci.pl</h3>
            <span class="pill-badge">System dla dziennego opiekuna</span>
            <p class="card-desc">
                Dedykowany system wspierający organizację pracy dziennego opiekuna, obecności oraz komunikację z rodzicami.
            </p>
            <div class="card-actions">
                <a href="https://osadabliskosci.pl" target="_blank" rel="noopener" class="card-link">Odwiedź osadabliskosci.pl &#8599;</a>
            </div>
        </article>

        <article class="clean-card project-card">
            <div class="icon-box icon-box--green" aria-hidden="true">
                <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>
                </svg>
            </div>
            <h3 class="card-title">CMSbyPHP</h3>
            <span class="pill-badge">Własny silnik • PHP 8 + SQLite3</span>
            <p class="card-desc">
                Lekki silnik blogowy i CMS z kanałem RSS 2.0, polskimi slugami i czasem czytania — właśnie na nim działa czupryniak.pl.
            </p>
            <div class="card-actions">
                <a href="<?= htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8') ?>" class="card-link">Zobacz w akcji &rarr;</a>
            </div>
        </article>

        <article class="clean-card project-card--wide split-feature">
            <div class="split-feature-body">
                <div class="bigbajt-eyebrow-row">
                    <span class="dd-logo-icon bigbajt-badge-icon" aria-hidden="true">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="2" y="3" width="20" height="7" rx="2"/>
                            <rect x="2" y="14" width="20" height="7" rx="2"/>
                            <path stroke-linecap="round" d="M6 6.5h.01M6 17.5h.01"/>
                        </svg>
                    </span>
                    <span class="eyebrow-muted">STUDIO REALIZACYJNE &bull; BIGBAJT.PL</span>
                </div>
                <h3 class="feature-title bigbajt-title">Strony WWW, aplikacje i automatyzacje</h3>
                <p class="feature-desc">
                    Pod marką <strong>bigbajt.pl</strong> projektuję szybkie strony wizytówkowe, dedykowane systemy webowe oraz wdrożenia AI dla firm.
                </p>
                <div class="cta-row">
                    <a href="https://bigbajt.pl" target="_blank" rel="noopener" class="btn btn-primary">
                        Otwórz bigbajt.pl &#8599;
                    </a>
                    <a href="https://bigbajt.pl/#cennik" target="_blank" rel="noopener" class="btn btn-secondary">
                        Pakiety &#8599;
                    </a>
                </div>
            </div>

            <a href="https://bigbajt.pl/#oferta" target="_blank" rel="noopener" class="bigbajt-services-panel" aria-label="Oferta studia bigbajt.pl">
                <div class="bigbajt-service-tile">
                    <span class="service-dot service-dot--blue" aria-hidden="true"></span>
                    <div>
                        <strong>Strony WWW</strong>
                        <span>Szybkie wizytówki &bull; SEO</span>
                    </div>
                </div>
                <div class="bigbajt-service-tile">
                    <span class="service-dot service-dot--green" aria-hidden="true"></span>
                    <div>
                        <strong>Aplikacje Webowe</strong>
                        <span>Dedykowane systemy i API</span>
                    </div>
                </div>
                <div class="bigbajt-service-tile">
                    <span class="service-dot service-dot--orange" aria-hidden="true"></span>
                    <div>
                        <strong>Dla Deweloperów</strong>
                        <span>Strony inwestycji + CMS</span>
                    </div>
                </div>
                <div class="bigbajt-service-tile">
                    <span class="service-dot service-dot--dark" aria-hidden="true"></span>
                    <div>
                        <strong>Automatyzacje AI</strong>
                        <span>Integracje i procesy B2B</span>
                    </div>
                </div>
            </a>
        </article>
    </div>
</section>

<section id="notatki" class="section-block" tabindex="-1">
    <header class="section-header-row">
        <div>
            <h2 class="section-title" style="text-align: start;">Notatki z budowania</h2>
            <p class="section-subtitle" style="text-align: start; margin-inline: 0;">Krótkie wpisy z kulis projektów, bez presji na długie eseje.</p>
        </div>
        <a href="<?= htmlspecialchars(site_url($postsSlug, false), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">
            Wszystkie wpisy &rarr;
        </a>
    </header>

    <?php if (!empty($recentPosts)):
        $postCount = count($recentPosts);
        $isSingleHighlight = ($postCount === 1);
        $gridModifier = $postCount === 1 ? 'posts-grid--single' : ($postCount === 2 ? 'posts-grid--two' : '');
    ?>
        <div class="posts-grid <?= $gridModifier ?>">
            <?php foreach ($recentPosts as $post): ?>
                <?php require __DIR__ . '/partials/post-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="clean-card empty-state-box">
            <p class="card-desc" style="margin-inline: auto;">
                Pierwsze notatki z budowania <strong>deweloperdane.pl</strong> i <strong>CMSbyPHP</strong> wkrótce się tutaj pojawią.
            </p>
        </div>
    <?php endif; ?>
</section>

<section id="kontakt" class="section-block contact-section" tabindex="-1">
    <header class="section-header-center" style="margin-block-end: 2rem;">
        <h2 class="section-title">Porozmawiajmy.</h2>
        <p class="section-subtitle">Mateusz Czupryniak &bull; <?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?></p>
    </header>

    <div class="clean-card contact-box">
        <p class="card-desc">
            Masz pytanie o <strong>deweloperdane.pl</strong>, stronę pod inwestycję albo wspólny projekt? Napisz bezpośrednio — bez formularzy pośrednich.
        </p>
        <div class="cta-row cta-row--center">
            <a href="mailto:<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                Napisz: <?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
