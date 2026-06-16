import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import LayoutController from '../../assets/controllers/lumine_layout_controller.js';

globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);

function createMediaQueryList(media, matches = false) {
    const listeners = new Set();

    return {
        media,
        matches,
        onchange: null,
        addListener: (listener) => listeners.add(listener),
        removeListener: (listener) => listeners.delete(listener),
        addEventListener: (event, listener) => {
            if (event === 'change') listeners.add(listener);
        },
        removeEventListener: (event, listener) => {
            if (event === 'change') listeners.delete(listener);
        },
        dispatchEvent: (event) => {
            listeners.forEach((listener) => listener(event));
            return true;
        },
        setMatches(nextMatches) {
            this.matches = nextMatches;
            this.dispatchEvent({ matches: nextMatches, media });
        },
    };
}

function mountLayout({ desktop = false } = {}) {
    const desktopQuery = createMediaQueryList('(min-width: 1024px)', desktop);
    const reducedMotionQuery = createMediaQueryList('(prefers-reduced-motion: reduce)', true);

    window.matchMedia = vi.fn((query) => {
        if (query === '(min-width: 1024px)') {
            return desktopQuery;
        }

        if (query === '(prefers-reduced-motion: reduce)') {
            return reducedMotionQuery;
        }

        return createMediaQueryList(query);
    });

    const app = Application.start();
    app.register('lumine-layout', LayoutController);

    const body = document.createElement('div');
    body.setAttribute('data-controller', 'lumine-layout');
    body.setAttribute('data-lumine-layout-hidden-class', 'hidden');
    body.setAttribute('data-lumine-layout-sidebar-open-class', 'translate-x-0');
    body.setAttribute('data-lumine-layout-sidebar-closed-class', '-translate-x-full');
    body.setAttribute('data-lumine-layout-sidebar-transition-class', 'transition-transform');

    const overlay = document.createElement('div');
    overlay.className = 'hidden';
    overlay.setAttribute('data-lumine-layout-target', 'overlay');
    overlay.setAttribute('data-action', 'click->lumine-layout#closeSidebar');
    overlay.setAttribute('aria-hidden', 'true');

    const sidebar = document.createElement('aside');
    sidebar.setAttribute('data-lumine-layout-target', 'sidebar');

    const openButton = document.createElement('button');
    openButton.setAttribute('data-lumine-layout-target', 'openButton');
    openButton.setAttribute('data-action', 'click->lumine-layout#openSidebar');
    openButton.setAttribute('aria-expanded', 'false');

    const closeButton = document.createElement('button');
    closeButton.setAttribute('data-action', 'click->lumine-layout#closeSidebar');

    sidebar.appendChild(closeButton);
    body.appendChild(overlay);
    body.appendChild(sidebar);
    body.appendChild(openButton);
    document.body.appendChild(body);

    return {
        app,
        desktopQuery,
        sidebar,
        overlay,
        openButton,
        closeButton,
        flush: () => new Promise((resolve) => setTimeout(resolve, 0)),
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_layout_controller', () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('marks the closed mobile sidebar as inert on connect', async () => {
        const { sidebar, flush, teardown } = mountLayout({ desktop: false });

        await flush();

        expect(sidebar.hasAttribute('inert')).toBe(true);
        expect(sidebar.getAttribute('aria-hidden')).toBe('true');

        teardown();
    });

    it('removes inert from the sidebar when the viewport becomes desktop', async () => {
        const { desktopQuery, sidebar, openButton, closeButton, flush, teardown } = mountLayout({ desktop: false });

        await flush();
        openButton.click();
        closeButton.click();

        expect(sidebar.hasAttribute('inert')).toBe(true);

        desktopQuery.setMatches(true);

        expect(sidebar.hasAttribute('inert')).toBe(false);
        expect(sidebar.hasAttribute('aria-hidden')).toBe(false);

        teardown();
    });
});
