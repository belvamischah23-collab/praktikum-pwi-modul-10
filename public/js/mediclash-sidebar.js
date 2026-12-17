(() => {
    'use strict';

    const shell = document.querySelector('.shell');
    const sidebar = document.getElementById('admin-sidebar');
    const main = document.getElementById('admin-main');
    const toggle = document.getElementById('sidebar-toggle');
    const close = document.getElementById('sidebar-close');
    const backdrop = document.getElementById('sidebar-backdrop');

    if (!shell || !sidebar || !main || !toggle || !close || !backdrop) {
        return;
    }

    const mobile = window.matchMedia('(max-width: 650px)');
    const preferenceKey = 'mediclash.admin.sidebar';
    let desktopOpen = true;
    let mobileOpen = false;

    try {
        desktopOpen = localStorage.getItem(preferenceKey) !== 'closed';
    } catch {
        // Navigation still works when storage is blocked.
    }

    function render({ focusDrawer = false, returnFocus = false, animate = false } = {}) {
        const isMobile = mobile.matches;
        const open = isMobile ? mobileOpen : desktopOpen;
        const drawerOpen = isMobile && open;
        const sidebarHadFocus = sidebar.contains(document.activeElement);

        shell.classList.toggle('sidebar-animated', animate);
        shell.dataset.sidebar = open ? 'open' : 'closed';

        // Keep the rail rendered so its closing animation can finish.
        // Inert prevents closed navigation from receiving keyboard focus.
        sidebar.inert = !open;
        close.hidden = !isMobile;
        backdrop.inert = !drawerOpen;
        main.inert = drawerOpen;

        if (drawerOpen) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
        }
        document.body.classList.toggle('sidebar-drawer-open', drawerOpen);

        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');

        if (drawerOpen && focusDrawer) {
            close.focus();
        } else if (!drawerOpen && (returnFocus || (!open && sidebarHadFocus))) {
            toggle.focus();
        }
    }

    function setDesktopOpen(open) {
        desktopOpen = open;

        try {
            localStorage.setItem(preferenceKey, open ? 'open' : 'closed');
        } catch {
            // The current page stays usable without persistence.
        }
    }

    function dismissDrawer() {
        if (!mobile.matches || !mobileOpen) {
            return;
        }

        mobileOpen = false;
        render({ returnFocus: true, animate: true });
    }

    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            mobileOpen = !mobileOpen;
            render({ focusDrawer: mobileOpen, returnFocus: !mobileOpen, animate: true });
            return;
        }

        setDesktopOpen(!desktopOpen);
        render({ animate: true });
    });

    close.addEventListener('click', dismissDrawer);
    backdrop.addEventListener('click', dismissDrawer);

    document.addEventListener('keydown', (event) => {
        if (!mobile.matches || !mobileOpen) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            dismissDrawer();
        } else if (event.key === 'Tab') {
            const focusable = Array.from(sidebar.querySelectorAll('a[href], button:not([disabled])'))
                .filter((element) => !element.hidden);
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (!first || !last) {
                return;
            }

            if (event.shiftKey && (document.activeElement === first || !sidebar.contains(document.activeElement))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (document.activeElement === last || !sidebar.contains(document.activeElement))) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    mobile.addEventListener('change', () => {
        const closeHadFocus = document.activeElement === close;
        mobileOpen = false;
        render({ returnFocus: closeHadFocus });
    });

    shell.classList.add('sidebar-enhanced');
    toggle.hidden = false;
    backdrop.hidden = false;
    render();
})();
