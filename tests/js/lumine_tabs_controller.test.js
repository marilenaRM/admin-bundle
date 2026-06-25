import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import TabsController from '../../assets/controllers/lumine_tabs_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: (query) => ({
        matches: false,
        media: query,
        onchange: null,
        addListener: () => {},
        removeListener: () => {},
        addEventListener: () => {},
        removeEventListener: () => {},
        dispatchEvent: () => false,
    }),
});

function mountTabs({ tabCount = 3, storageKey = 'mytabs' } = {}) {
    const app = Application.start();
    app.register('lumine-tabs', TabsController);

    const root = document.createElement('div');
    root.setAttribute('data-controller', 'lumine-tabs');
    root.setAttribute('data-lumine-tabs-storage-key-value', storageKey);
    root.setAttribute('data-lumine-tabs-tab-count-value', String(tabCount));
    root.setAttribute('data-lumine-tabs-active-tab-class', 'tab-active');
    root.setAttribute('data-lumine-tabs-inactive-tab-class', 'tab-inactive');

    for (let i = 0; i < tabCount; i++) {
        const tab = document.createElement('button');
        tab.setAttribute('data-lumine-tabs-target', 'tab');
        tab.setAttribute('data-action', 'click->lumine-tabs#setTab');
        root.appendChild(tab);
    }

    for (let i = 0; i < tabCount; i++) {
        const panel = document.createElement('div');
        panel.setAttribute('data-lumine-tabs-target', 'panel');
        root.appendChild(panel);
    }

    document.body.appendChild(root);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        root,
        flush,
        tabs: () => root.querySelectorAll('[data-lumine-tabs-target="tab"]'),
        panels: () => root.querySelectorAll('[data-lumine-tabs-target="panel"]'),
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
            history.replaceState(null, '', window.location.pathname);
        },
    };
}

describe('lumine_tabs_controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        document.body.innerHTML = '';
        history.replaceState(null, '', window.location.pathname);
    });

    it('activates the first tab and hides other panels on connect', async () => {
        const { tabs, panels, flush, teardown } = mountTabs();
        await flush();

        const ts = tabs();
        const ps = panels();

        expect(ts[0].getAttribute('aria-selected')).toBe('true');
        expect(ts[1].getAttribute('aria-selected')).toBe('false');
        expect(ts[2].getAttribute('aria-selected')).toBe('false');
        expect(ps[0].hidden).toBe(false);
        expect(ps[1].hidden).toBe(true);
        expect(ps[2].hidden).toBe(true);

        teardown();
    });

    it('applies activeTab class to active tab and inactiveTab to others', async () => {
        const { tabs, flush, teardown } = mountTabs();
        await flush();

        const ts = tabs();
        expect(ts[0].classList.contains('tab-active')).toBe(true);
        expect(ts[0].classList.contains('tab-inactive')).toBe(false);
        expect(ts[1].classList.contains('tab-inactive')).toBe(true);
        expect(ts[1].classList.contains('tab-active')).toBe(false);

        teardown();
    });

    it('setTab switches to clicked tab', async () => {
        const { tabs, panels, flush, teardown } = mountTabs();
        await flush();

        tabs()[1].click();
        await flush();

        const ts = tabs();
        const ps = panels();
        expect(ts[1].getAttribute('aria-selected')).toBe('true');
        expect(ts[0].getAttribute('aria-selected')).toBe('false');
        expect(ps[1].hidden).toBe(false);
        expect(ps[0].hidden).toBe(true);

        teardown();
    });

    it('setTab writes hash to window.location', async () => {
        const { tabs, flush, teardown } = mountTabs({ storageKey: 'test-tabs' });
        await flush();

        tabs()[2].click();
        await flush();

        expect(window.location.hash).toBe('#test-tabs-2');

        teardown();
    });

    it('reads initial tab from hash on connect', async () => {
        history.replaceState(null, '', '#mytabs-2');

        const { tabs, panels, flush, teardown } = mountTabs({ storageKey: 'mytabs', tabCount: 3 });
        await flush();

        const ts = tabs();
        const ps = panels();
        expect(ts[2].getAttribute('aria-selected')).toBe('true');
        expect(ps[2].hidden).toBe(false);
        expect(ps[0].hidden).toBe(true);

        teardown();
    });

    it('shows error badge when panel contains data-form-error', async () => {
        const app = Application.start();
        app.register('lumine-tabs', TabsController);

        const root = document.createElement('div');
        root.setAttribute('data-controller', 'lumine-tabs');
        root.setAttribute('data-lumine-tabs-storage-key-value', 'err-tabs');
        root.setAttribute('data-lumine-tabs-tab-count-value', '2');
        root.setAttribute('data-lumine-tabs-active-tab-class', 'tab-active');
        root.setAttribute('data-lumine-tabs-inactive-tab-class', 'tab-inactive');

        // Tab 0 - has error badge
        const tab0 = document.createElement('button');
        tab0.setAttribute('data-lumine-tabs-target', 'tab');
        const badge0 = document.createElement('span');
        badge0.setAttribute('data-error-badge', '');
        badge0.hidden = true;
        tab0.appendChild(badge0);
        root.appendChild(tab0);

        // Tab 1 - no badge
        const tab1 = document.createElement('button');
        tab1.setAttribute('data-lumine-tabs-target', 'tab');
        root.appendChild(tab1);

        // Panel 0 - has form error
        const panel0 = document.createElement('div');
        panel0.setAttribute('data-lumine-tabs-target', 'panel');
        const err = document.createElement('span');
        err.setAttribute('data-form-error', '');
        panel0.appendChild(err);
        root.appendChild(panel0);

        // Panel 1 - no error
        const panel1 = document.createElement('div');
        panel1.setAttribute('data-lumine-tabs-target', 'panel');
        root.appendChild(panel1);

        document.body.appendChild(root);
        await new Promise((r) => setTimeout(r, 0));

        expect(badge0.hidden).toBe(false);

        app.stop();
        document.body.innerHTML = '';
    });
});
