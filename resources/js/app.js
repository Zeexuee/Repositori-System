import Alpine from 'alpinejs';

// Pastikan tampilan zoom otomatis 90% untuk seluruh browser & proses sistem
const applySystemZoom = () => {
    if (typeof document === 'undefined') return;

    if (document.documentElement) {
        // Terapkan native zoom 90% / 0.9
        document.documentElement.style.zoom = '90%';

        // Fallback jika browser lawas tidak mendukung CSS zoom
        if (!('zoom' in document.documentElement.style) && (!window.CSS || !CSS.supports || !CSS.supports('zoom', '0.9'))) {
            document.documentElement.style.transform = 'scale(0.9)';
            document.documentElement.style.transformOrigin = 'top center';
            document.documentElement.style.width = '111.1111%';
        }
    }
};

applySystemZoom();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', applySystemZoom);
}

window.Alpine = Alpine;

Alpine.start();

// Fallback transisi halaman halus untuk browser yang belum mendukung Cross-Document View Transitions
(() => {
    if (typeof window === 'undefined' || 'onpagereveal' in window) return;

    const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) return;

    const getMain = () => document.getElementById('app-page-main');

    const playEnter = () => {
        const main = getMain();
        if (main) {
            main.classList.remove('page-leave-fallback');
            main.classList.add('page-enter-fallback');
        }

        const sideDock = document.querySelector('.vt-dock-left');
        if (sideDock && window.matchMedia?.('(min-width: 1024px)').matches) {
            sideDock.classList.remove('dock-enter-left-fallback');
            void sideDock.offsetWidth;
            sideDock.classList.add('dock-enter-left-fallback');
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', playEnter);
    } else {
        playEnter();
    }

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            playEnter();
        }
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const link = event.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

        const rawHref = link.getAttribute('href') || '';
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:')) return;

        let url;
        try {
            url = new URL(link.href, window.location.href);
        } catch {
            return;
        }

        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

        const main = getMain();
        if (!main) return;

        event.preventDefault();
        main.classList.remove('page-enter-fallback');
        main.classList.add('page-leave-fallback');

        window.setTimeout(() => {
            window.location.assign(url.href);
        }, 140);
    });
})();
