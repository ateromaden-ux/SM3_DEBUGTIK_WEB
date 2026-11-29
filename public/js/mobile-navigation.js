(() => {
    const sidebar = document.querySelector('[data-mobile-sidebar]');
    const toggle = document.querySelector('[data-mobile-nav-toggle]');
    const backdrop = document.querySelector('[data-mobile-nav-close]');
    const shell = document.querySelector('[data-mobile-shell]');

    if (!sidebar || !toggle || !backdrop) return;

    const root = document.documentElement;
    const mobileViewport = window.matchMedia('(max-width: 767.98px)');
    const icon = toggle.querySelector('[data-mobile-nav-icon]');

    function setOpen(open, restoreFocus = false) {
        const wasOpen = root.dataset.mobileNavOpen === 'true';
        root.dataset.mobileNavOpen = open ? 'true' : 'false';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute(
            'aria-label',
            open ? 'Tutup menu navigasi' : 'Buka menu navigasi',
        );
        if (icon) icon.textContent = open ? 'close' : 'menu';
        document.body.classList.toggle(
            'mobile-nav-open',
            open && mobileViewport.matches,
        );

        if (mobileViewport.matches) {
            sidebar.setAttribute('aria-hidden', open ? 'false' : 'true');
            sidebar.inert = !open;
            if (shell) shell.inert = open;
        } else {
            sidebar.removeAttribute('aria-hidden');
            sidebar.inert = false;
            if (shell) shell.inert = false;
        }

        if (open && mobileViewport.matches) {
            sidebar.querySelector('a[href], button:not([disabled])')?.focus();
        } else if (wasOpen && restoreFocus) {
            toggle.focus();
        }
    }

    root.dataset.mobileNavReady = 'true';
    setOpen(false);

    toggle.addEventListener('click', () => {
        setOpen(root.dataset.mobileNavOpen !== 'true');
    });

    backdrop.addEventListener('click', () => setOpen(false, true));

    sidebar.addEventListener('click', (event) => {
        const link = event.target instanceof Element
            ? event.target.closest('a[href]')
            : null;
        if (link) setOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || root.dataset.mobileNavOpen !== 'true') {
            if (event.key === 'Tab' && root.dataset.mobileNavOpen === 'true') {
                const focusable = Array.from(
                    sidebar.querySelectorAll('a[href], button:not([disabled])'),
                ).filter((element) => element.getClientRects().length > 0);
                const first = focusable[0];
                const last = focusable[focusable.length - 1];

                if (!first || !last) {
                    event.preventDefault();
                } else if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
            return;
        }

        setOpen(false, true);
    });

    const resetForViewport = () => setOpen(false);

    if (typeof mobileViewport.addEventListener === 'function') {
        mobileViewport.addEventListener('change', resetForViewport);
    } else {
        mobileViewport.addListener(resetForViewport);
    }
})();
