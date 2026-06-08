import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['overlay', 'sidebar', 'moonIcon', 'sunIcon', 'openButton'];
    static values  = { transition: { type: Number, default: 200 } };
    static classes = [
        'hidden',
        'overlayEnter', 'overlayEnterFrom', 'overlayEnterTo',
        'overlayLeave', 'overlayLeaveFrom', 'overlayLeaveTo',
        'sidebarOpen', 'sidebarClosed',
        'sidebarTransition',
    ];

    #sidebarOpen    = false;
    #keydownHandler = null;

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    connect() {
        this.#applyStoredTheme();

        this.#keydownHandler = (e) => {
            if (e.key === 'Escape' && this.#sidebarOpen) this.closeSidebar();
        };
        window.addEventListener('keydown', this.#keydownHandler);
    }

    disconnect() {
        window.removeEventListener('keydown', this.#keydownHandler);
        this.#keydownHandler = null;
    }

    // -------------------------------------------------------------------------
    // Dark mode
    // -------------------------------------------------------------------------

    toggleDarkMode() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        this.#syncDarkIcons(isDark);
    }

    // -------------------------------------------------------------------------
    // Sidebar
    // -------------------------------------------------------------------------

    openSidebar() {
        if (this.#sidebarOpen) return;
        this.#sidebarOpen = true;

        this.#setSidebarTranslate(true);
        this.#setOpenTriggerExpanded(true);

        if (!this.hasOverlayTarget) return;
        const overlay = this.overlayTarget;
        overlay.removeAttribute('aria-hidden');

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            overlay.classList.remove(...this.hiddenClasses);
            return;
        }

        // Apply enterFrom BEFORE making element visible
        if (this.hasOverlayEnterFromClass) {
            overlay.classList.add(...this.overlayEnterFromClasses);
        }
        overlay.classList.remove(...this.hiddenClasses);

        requestAnimationFrame(() => {
            if (this.hasOverlayEnterClass)    overlay.classList.add(...this.overlayEnterClasses);
            if (this.hasOverlayEnterFromClass) overlay.classList.remove(...this.overlayEnterFromClasses);
            if (this.hasOverlayEnterToClass)  overlay.classList.add(...this.overlayEnterToClasses);

            const cleanup = setTimeout(
                () => this.#cleanOverlayEnterClasses(overlay),
                this.transitionValue + 50,
            );
            overlay.addEventListener('transitionend', () => {
                clearTimeout(cleanup);
                this.#cleanOverlayEnterClasses(overlay);
            }, { once: true });
        });
    }

    closeSidebar() {
        if (!this.#sidebarOpen) return;
        this.#sidebarOpen = false;

        this.#setSidebarTranslate(false);
        this.#setOpenTriggerExpanded(false);

        if (!this.hasOverlayTarget) return;
        const overlay = this.overlayTarget;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            overlay.classList.add(...this.hiddenClasses);
            overlay.setAttribute('aria-hidden', 'true');
            return;
        }

        if (this.hasOverlayLeaveClass)    overlay.classList.add(...this.overlayLeaveClasses);
        if (this.hasOverlayLeaveFromClass) overlay.classList.add(...this.overlayLeaveFromClasses);

        requestAnimationFrame(() => {
            if (this.hasOverlayLeaveFromClass) overlay.classList.remove(...this.overlayLeaveFromClasses);
            if (this.hasOverlayLeaveToClass)  overlay.classList.add(...this.overlayLeaveToClasses);

            const done = () => {
                this.#cleanOverlayLeaveClasses(overlay);
                overlay.classList.add(...this.hiddenClasses);
                overlay.setAttribute('aria-hidden', 'true');
            };

            const fallback = setTimeout(done, this.transitionValue + 50);
            overlay.addEventListener('transitionend', () => {
                clearTimeout(fallback);
                done();
            }, { once: true });
        });
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    #applyStoredTheme() {
        const stored = localStorage.getItem('theme');
        if (stored === 'dark') {
            document.documentElement.classList.add('dark');
        } else if (stored === 'light') {
            document.documentElement.classList.remove('dark');
        }
        this.#syncDarkIcons(document.documentElement.classList.contains('dark'));
    }

    #syncDarkIcons(isDark) {
        if (this.hasMoonIconTarget) {
            this.moonIconTarget.classList.toggle(this.hiddenClasses[0], isDark);
        }
        if (this.hasSunIconTarget) {
            this.sunIconTarget.classList.toggle(this.hiddenClasses[0], !isDark);
        }
    }

    #setSidebarTranslate(open) {
        if (!this.hasSidebarTarget) return;
        const sidebar = this.sidebarTarget;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduced && this.hasSidebarTransitionClass) {
            sidebar.classList.add(...this.sidebarTransitionClasses);
        } else {
            sidebar.classList.remove(...this.sidebarTransitionClasses);
        }
        if (open) {
            sidebar.removeAttribute('inert');
            sidebar.removeAttribute('aria-hidden');
            if (this.hasSidebarClosedClass) sidebar.classList.remove(...this.sidebarClosedClasses);
            if (this.hasSidebarOpenClass)   sidebar.classList.add(...this.sidebarOpenClasses);
        } else {
            if (this.hasSidebarOpenClass)   sidebar.classList.remove(...this.sidebarOpenClasses);
            if (this.hasSidebarClosedClass) sidebar.classList.add(...this.sidebarClosedClasses);
            sidebar.setAttribute('inert', '');
            sidebar.setAttribute('aria-hidden', 'true');
        }
    }

    #setOpenTriggerExpanded(expanded) {
        if (this.hasOpenButtonTarget) {
            this.openButtonTarget.setAttribute('aria-expanded', String(expanded));
        }
    }

    #cleanOverlayEnterClasses(overlay) {
        if (this.hasOverlayEnterClass)   overlay.classList.remove(...this.overlayEnterClasses);
        if (this.hasOverlayEnterToClass) overlay.classList.remove(...this.overlayEnterToClasses);
    }

    #cleanOverlayLeaveClasses(overlay) {
        if (this.hasOverlayLeaveClass)   overlay.classList.remove(...this.overlayLeaveClasses);
        if (this.hasOverlayLeaveToClass) overlay.classList.remove(...this.overlayLeaveToClasses);
    }
}
