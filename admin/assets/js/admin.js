document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('admin-sidebar');
    const collapseTrigger = document.getElementById('collapse-trigger');
    const isMobile = () => window.matchMedia('(max-width: 900px)').matches;

    if (!sidebar || !collapseTrigger) return;

    const STORAGE_KEY = 'cmsbyphp_sidebar_collapsed';
    const LEGACY_KEY = 'clean_cms_sidebar_collapsed';

    const applyCollapsedState = (collapsed) => {
        sidebar.classList.toggle('collapsed', collapsed);
        document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
        collapseTrigger.setAttribute('aria-expanded', String(!collapsed));
    };

    let initialCollapsed = false;
    try {
        const currentVal = localStorage.getItem(STORAGE_KEY);
        const legacyVal = localStorage.getItem(LEGACY_KEY);
        if (currentVal !== null) {
            initialCollapsed = currentVal === 'true';
        } else if (legacyVal !== null) {
            initialCollapsed = legacyVal === 'true';
            localStorage.setItem(STORAGE_KEY, String(initialCollapsed));
            localStorage.removeItem(LEGACY_KEY);
        }
    } catch (e) {}

    applyCollapsedState(initialCollapsed);

    // Floating flyout submenu for collapsed desktop sidebar (avoids clipping inside overflow-y: auto)
    const flyout = document.createElement('div');
    flyout.id = 'sidebar-flyout';
    document.body.appendChild(flyout);
    let hideTimer = null;

    const hideFlyout = () => {
        clearTimeout(hideTimer);
        flyout.classList.remove('visible');
        flyout.innerHTML = '';
    };

    const scheduleHideFlyout = () => {
        clearTimeout(hideTimer);
        hideTimer = setTimeout(hideFlyout, 120);
    };

    flyout.addEventListener('mouseenter', () => clearTimeout(hideTimer));
    flyout.addEventListener('mouseleave', scheduleHideFlyout);

    collapseTrigger.addEventListener('click', () => {
        const nextCollapsed = !sidebar.classList.contains('collapsed');
        applyCollapsedState(nextCollapsed);
        hideFlyout();
        try {
            localStorage.setItem(STORAGE_KEY, String(nextCollapsed));
        } catch (e) {}
    });

    document.querySelectorAll('#admin-sidebar .nav-group').forEach((group) => {
        group.addEventListener('mouseenter', () => {
            if (isMobile() || !sidebar.classList.contains('collapsed')) return;
            clearTimeout(hideTimer);

            const link = group.querySelector('a.nav-link');
            const labelEl = group.querySelector('.nav-text');
            const sublinks = group.querySelectorAll('.nav-submenu a.nav-sublink');
            if (!link) return;

            const title = labelEl ? labelEl.textContent.trim() : link.textContent.trim();
            flyout.innerHTML = '';

            if (sublinks.length > 0) {
                const header = document.createElement('div');
                header.className = 'sidebar-flyout-title';
                header.textContent = title;
                flyout.appendChild(header);

                sublinks.forEach((sub) => {
                    const a = document.createElement('a');
                    a.href = sub.getAttribute('href') || '#';
                    a.className = 'sidebar-flyout-link' + (sub.classList.contains('active') ? ' active' : '');
                    a.textContent = sub.textContent.trim();
                    flyout.appendChild(a);
                });
            } else {
                const a = document.createElement('a');
                a.href = link.getAttribute('href') || '#';
                a.className = 'sidebar-flyout-link' + (link.classList.contains('active') ? ' active' : '');
                a.textContent = title;
                flyout.appendChild(a);
            }

            flyout.classList.add('visible');
            const rect = group.getBoundingClientRect();
            const flyHeight = flyout.offsetHeight || 80;
            const maxTop = Math.max(8, window.innerHeight - flyHeight - 8);
            const top = Math.min(Math.max(8, rect.top), maxTop);
            flyout.style.left = (rect.right + 8) + 'px';
            flyout.style.top = top + 'px';
        });

        group.addEventListener('mouseleave', scheduleHideFlyout);
    });

    const sidebarNav = sidebar.querySelector('.sidebar-nav');
    if (sidebarNav) {
        sidebarNav.addEventListener('scroll', hideFlyout, { passive: true });
    }
});

/**
 * Responsive mobile navigation drawer.
 * On viewports <= 900px the sidebar becomes an off-canvas drawer
 * toggled by the hamburger button, with a click-to-close overlay.
 */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('admin-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const menuBtn = document.getElementById('mobile-menu-btn');
    const closeBtn = document.getElementById('mobile-sidebar-close');

    if (!sidebar || !menuBtn) return;

    const isMobile = () => window.matchMedia('(max-width: 900px)').matches;

    const openDrawer = () => {
        sidebar.classList.add('mobile-open');
        if (overlay) overlay.classList.add('active');
        menuBtn.setAttribute('aria-expanded', 'true');
        document.documentElement.classList.add('ui-modal-open');
    };

    const closeDrawer = () => {
        sidebar.classList.remove('mobile-open');
        if (overlay) overlay.classList.remove('active');
        menuBtn.setAttribute('aria-expanded', 'false');
        document.documentElement.classList.remove('ui-modal-open');
    };

    menuBtn.addEventListener('click', () => {
        if (sidebar.classList.contains('mobile-open')) {
            closeDrawer();
        } else {
            openDrawer();
        }
    });

    if (overlay) {
        overlay.addEventListener('click', closeDrawer);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeDrawer);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
            closeDrawer();
        }
    });

    // Close the drawer after tapping a navigation link on mobile (unless toggling submenu arrow).
    sidebar.addEventListener('click', (e) => {
        if (isMobile() && !e.target.closest('.nav-arrow') && e.target.closest('a.nav-link, a.nav-sublink')) {
            closeDrawer();
        }
    });

    // Reset the drawer state when leaving the mobile breakpoint.
    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeDrawer();
        }
    });
});

/**
 * Keep the hamburger button visibility in sync with the mobile breakpoint.
 * This is a safety net so the toggle never shows (and never lingers) on
 * desktop even if a stylesheet is stale or fails to load.
 */
document.addEventListener('DOMContentLoaded', () => {
    const menuBtn = document.getElementById('mobile-menu-btn');
    if (!menuBtn) return;

    const sync = () => {
        const isMobile = window.matchMedia('(max-width: 900px)').matches;
        menuBtn.style.display = isMobile ? 'inline-flex' : 'none';
    };

    sync();
    window.addEventListener('resize', sync);

    // Interactive submenu accordion in admin sidebar
    document.querySelectorAll('.nav-group').forEach((group) => {
        const arrow = group.querySelector('.nav-arrow');
        if (arrow) {
            arrow.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                group.classList.toggle('open');
            });
        }
    });
});

/**
 * Shared client-side slugifier for title/name inputs. Mirrors Core\Slug:
 * Polish diacritics and other common Latin characters are transliterated
 * before the ASCII slug is built.
 */
window.CmsSlugify = function (value, fallback) {
    var map = {
        'ą': 'a', 'ć': 'c', 'ę': 'e', 'ł': 'l', 'ń': 'n', 'ó': 'o', 'ś': 's', 'ź': 'z', 'ż': 'z',
        'á': 'a', 'à': 'a', 'ä': 'a', 'â': 'a', 'ã': 'a', 'å': 'a', 'ç': 'c', 'č': 'c',
        'ď': 'd', 'đ': 'd', 'é': 'e', 'è': 'e', 'ê': 'e', 'ë': 'e', 'ě': 'e',
        'í': 'i', 'ì': 'i', 'î': 'i', 'ï': 'i', 'ı': 'i', 'ñ': 'n', 'ň': 'n',
        'ö': 'o', 'ô': 'o', 'õ': 'o', 'ø': 'o', 'ő': 'o', 'ř': 'r', 'š': 's', 'ť': 't',
        'ú': 'u', 'ù': 'u', 'û': 'u', 'ü': 'u', 'ů': 'u', 'ű': 'u', 'ý': 'y', 'ÿ': 'y', 'ž': 'z',
        'ß': 'ss', 'æ': 'ae', 'œ': 'oe', 'þ': 'th', 'ð': 'd', '&': ' and ', '@': ' at '
    };
    var text = String(value || '').toLowerCase();
    text = text.replace(/&/g, ' and ').replace(/@/g, ' at ');
    text = text.replace(/[^\u0000-\u007f]/g, function (char) {
        if (map[char]) return map[char];
        var normalized = char.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        return normalized;
    });
    text = text.replace(/[^a-z0-9]+/g, '-').replace(/-+/g, '-').replace(/^-+|-+$/g, '');
    return text || fallback || '';
};
