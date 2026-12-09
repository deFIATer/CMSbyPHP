/**
 * Czupryniak Hub Theme — Vanilla JS (bigbajt.pl-inspired UX & Web Audio)
 */

document.addEventListener('DOMContentLoaded', function () {
    // Web Audio API Sound Engine (matching bigbajt.pl)
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    let audioCtx = null;

    function getAudioContext() {
        if (!AudioContextClass) {
            return null;
        }
        if (!audioCtx) {
            audioCtx = new AudioContextClass();
        }
        return audioCtx;
    }

    function playSound(type) {
        const ctx = getAudioContext();
        if (!ctx) {
            return;
        }
        try {
            if (ctx.state === 'suspended') {
                const resumePromise = ctx.resume();
                if (resumePromise && typeof resumePromise.catch === 'function') {
                    resumePromise.catch(function () {});
                }
            }
            if (ctx.state !== 'running' && type === 'hover') {
                return;
            }

            const now = ctx.currentTime;
            const osc = ctx.createOscillator();
            const gainNode = ctx.createGain();

            osc.connect(gainNode);
            gainNode.connect(ctx.destination);

            if (type === 'hover') {
                osc.type = 'sine';
                osc.frequency.setValueAtTime(800, now);
                osc.frequency.exponentialRampToValueAtTime(1200, now + 0.05);
                gainNode.gain.setValueAtTime(0.05, now);
                gainNode.gain.exponentialRampToValueAtTime(0.001, now + 0.05);
                osc.start(now);
                osc.stop(now + 0.05);
            } else if (type === 'click') {
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(300, now);
                osc.frequency.exponentialRampToValueAtTime(50, now + 0.1);
                gainNode.gain.setValueAtTime(0.15, now);
                gainNode.gain.exponentialRampToValueAtTime(0.001, now + 0.1);
                osc.start(now);
                osc.stop(now + 0.1);
            }
        } catch (e) {}
    }

    const hoverTargets = new Set(document.querySelectorAll('.sound-hover, .dock-item, .btn, .icon-btn, .cat-pill, .brand-showcase-panel'));
    hoverTargets.forEach(function (el) {
        el.addEventListener('mouseenter', function () {
            playSound('hover');
        });
    });

    const clickTargets = new Set(document.querySelectorAll('.sound-click, .dock-item, .btn, .icon-btn, .cat-pill, a'));
    clickTargets.forEach(function (el) {
        el.addEventListener('mousedown', function () {
            playSound('click');
        });
    });

    const schemeMeta = document.querySelector('meta[name="color-scheme"]');
    const themeToggleBtn = document.getElementById('theme-toggle');
    const systemDarkQuery = window.matchMedia('(prefers-color-scheme: dark)');

    function getSystemScheme() {
        return systemDarkQuery.matches ? 'dark' : 'light';
    }

    function getCurrentScheme() {
        const content = schemeMeta ? schemeMeta.content : 'light dark';
        if (content === 'light' || content === 'dark') {
            return content;
        }
        return getSystemScheme();
    }

    function applyMetaScheme(value) {
        if (schemeMeta) {
            schemeMeta.content = value;
        }
        const resolved = (value === 'light' || value === 'dark') ? value : getSystemScheme();
        document.documentElement.setAttribute('data-theme', resolved);
    }

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            const targetScheme = getCurrentScheme() === 'dark' ? 'light' : 'dark';
            const systemScheme = getSystemScheme();

            try {
                localStorage.setItem('cmsbyphp_theme', targetScheme);
                if (targetScheme === systemScheme) {
                    localStorage.removeItem('color-scheme');
                    applyMetaScheme('light dark');
                } else {
                    localStorage.setItem('color-scheme', targetScheme);
                    applyMetaScheme(targetScheme);
                }
            } catch (e) {
                applyMetaScheme(targetScheme);
            }
        });
    }

    systemDarkQuery.addEventListener('change', function () {
        if (!schemeMeta || schemeMeta.content === 'light dark') {
            document.documentElement.setAttribute('data-theme', getSystemScheme());
        }
    });

    window.addEventListener('storage', function (event) {
        if (event.key === 'color-scheme') {
            const next = event.newValue;
            applyMetaScheme(next === 'light' || next === 'dark' ? next : 'light dark');
        }
    });

    // Live HH:MM Clock in Top Bar (signature bigbajt.pl touch)
    const clockEl = document.getElementById('live-clock');
    if (clockEl) {
        function updateClock() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            clockEl.textContent = hh + ':' + mm;
        }
        updateClock();
        setInterval(updateClock, 15000);
    }

    // Floating Dock Scrollspy (CSS scroll-target-group + IntersectionObserver fallback)
    const dock = document.getElementById('floating-dock');
    const isHomePage = Boolean(document.getElementById('start'));

    if (dock && isHomePage) {
        const dockLinks = Array.from(dock.querySelectorAll('a[href^="#"]'));
        const sections = dockLinks
            .map(function (link) {
                return document.getElementById(link.getAttribute('href').slice(1));
            })
            .filter(Boolean);

        if (CSS.supports('scroll-target-group: auto')) {
            const syncAriaCurrent = function () {
                const currentLink = dock.querySelector('a:target-current');
                dockLinks.forEach(function (link) {
                    const isCurrent = link === currentLink;
                    link.setAttribute('aria-current', isCurrent ? 'true' : 'false');
                });
            };
            syncAriaCurrent();
            document.addEventListener('scrollend', syncAriaCurrent, { passive: true });
        } else if (sections.length > 0 && 'IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        const targetHref = '#' + entry.target.id;
                        dockLinks.forEach(function (link) {
                            const isActive = link.getAttribute('href') === targetHref;
                            link.classList.toggle('target-current', isActive);
                            link.setAttribute('aria-current', isActive ? 'true' : 'false');
                        });
                    }
                });
            }, { rootMargin: '-45% 0px -45% 0px', threshold: 0 });

            sections.forEach(function (section) {
                observer.observe(section);
            });
        }
    }

    // Scroll Progress Fallback (when CSS Scroll-Driven Animations are unsupported)
    const progressBar = document.getElementById('reading-progress');
    const article = document.querySelector('.post-prose');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (progressBar && article && !prefersReducedMotion && !CSS.supports('animation-timeline', 'scroll()')) {
        window.addEventListener('scroll', function () {
            const scrollable = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
            progressBar.style.transform = 'scaleX(' + ratio + ')';
        }, { passive: true });
    }

    // Archive Live Search Filter
    const searchInput = document.getElementById('blog-search-input');
    const postCards = document.querySelectorAll('#posts-grid-container .post-card');
    const noResultsMsg = document.getElementById('no-search-results');

    if (searchInput && postCards.length > 0) {
        searchInput.addEventListener('input', function (e) {
            const query = e.target.value.toLowerCase().trim();
            let visibleCount = 0;

            postCards.forEach(function (card) {
                const title = (card.querySelector('.post-card-title')?.textContent || '').toLowerCase();
                const excerpt = (card.querySelector('.post-card-excerpt')?.textContent || '').toLowerCase();
                const category = (card.querySelector('.pill-badge')?.textContent || '').toLowerCase();
                const matches = title.includes(query) || excerpt.includes(query) || category.includes(query);
                card.hidden = !matches;
                if (matches) {
                    visibleCount++;
                }
            });

            if (noResultsMsg) {
                noResultsMsg.hidden = visibleCount > 0;
            }
        });
    }

    // Toast Helper
    function showToast(message) {
        let toast = document.getElementById('toast-notice');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'toast-notice';
            toast.className = 'toast-notice';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toast._hideTimer);
        toast._hideTimer = setTimeout(function () {
            toast.classList.remove('show');
        }, 2500);
    }

    // Copy text (email or share link)
    document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.getAttribute('data-copy-text') || window.location.href;
            const message = btn.getAttribute('data-copy-message') || 'Skopiowano do schowka!';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    showToast(message);
                }).catch(function () {});
            }
        });
    });

    // Copy button inside code blocks
    document.querySelectorAll('.post-prose pre').forEach(function (block) {
        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.className = 'btn btn-secondary btn-sm';
        copyBtn.style.cssText = 'position:absolute; inset-block-start:0.5rem; inset-inline-end:0.5rem; font-size:0.75rem; min-block-size:1.75rem; padding:0.2rem 0.65rem;';
        copyBtn.textContent = 'Kopiuj';
        copyBtn.addEventListener('click', function () {
            const code = block.querySelector('code')?.innerText || block.innerText;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(function () {
                    copyBtn.textContent = 'Skopiowano';
                    setTimeout(function () {
                        copyBtn.textContent = 'Kopiuj';
                    }, 1800);
                });
            }
        });
        block.appendChild(copyBtn);
    });
});
