import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import NavGroupController from '../../assets/controllers/lumine_nav_group_controller.js';

// Force requestAnimationFrame to use setTimeout(0) so it runs in test flushes.
// Vitest/JSDOM provides a native rAF that never fires (no rendering loop),
// so we override it unconditionally.
globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);

// Default matchMedia stub: no reduced motion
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

function mountNavGroup({
    open = true,
    storageKey = '',
    active = false,
} = {}) {
    const app = Application.start();
    app.register('lumine-nav-group', NavGroupController);

    const root = document.createElement('div');
    root.setAttribute('data-controller', 'lumine-nav-group');
    root.setAttribute('data-lumine-nav-group-open-value', String(open));
    root.setAttribute('data-lumine-nav-group-storage-key-value', storageKey);
    root.setAttribute('data-lumine-nav-group-active-value', String(active));

    const button = document.createElement('button');
    button.setAttribute('data-action', 'click->lumine-nav-group#toggle');
    root.appendChild(button);

    const chevron = document.createElement('svg');
    chevron.setAttribute('data-lumine-nav-group-target', 'chevron');
    root.appendChild(chevron);

    const content = document.createElement('div');
    content.setAttribute('data-lumine-nav-group-target', 'content');
    content.style.overflow = 'hidden';
    // Provide a measurable scrollHeight for animation calculations
    Object.defineProperty(content, 'scrollHeight', { get: () => 120, configurable: true });
    root.appendChild(content);

    document.body.appendChild(root);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    const getController = () => app.getControllerForElementAndIdentifier(root, 'lumine-nav-group');

    return { app, root, button, chevron, content, flush, getController };
}

describe('lumine-nav-group controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        document.body.innerHTML = '';
        localStorage.clear();
    });

    describe('initial state', () => {
        it('does not force height when openValue is true', async () => {
            const { content, flush, app } = mountNavGroup({ open: true });
            await flush();

            expect(content.style.height).not.toBe('0px');
            app.stop();
        });

        it('collapses content on connect when openValue is false', async () => {
            const { content, flush, app } = mountNavGroup({ open: false });
            await flush();

            expect(content.style.height).toBe('0px');
            app.stop();
        });

        it('restores open=false state from localStorage (overrides openValue=true)', async () => {
            localStorage.setItem('my_key', 'false');
            const { content, flush, app } = mountNavGroup({ open: true, storageKey: 'my_key' });
            await flush();

            expect(content.style.height).toBe('0px');
            app.stop();
        });

        it('auto-expands when active=true, ignoring localStorage closed state', async () => {
            localStorage.setItem('my_key', 'false');
            const { content, flush, app } = mountNavGroup({ open: false, storageKey: 'my_key', active: true });
            await flush();

            expect(content.style.height).not.toBe('0px');
            app.stop();
        });
    });

    describe('toggle()', () => {
        it('closes an open group', async () => {
            const { content, flush, getController, app } = mountNavGroup({ open: true });
            await flush();
            await flush(); // extra tick to ensure connect is fully settled

            const controller = getController();
            controller.toggle();
            await flush(); // flush rAF polyfill (setTimeout 0)
            await flush(); // second flush in case of queued microtasks

            expect(content.style.height).toBe('0px');
            app.stop();
        });

        it('persists closed state to localStorage', async () => {
            const storageKey = 'test_group_persist';
            const { flush, getController, app } = mountNavGroup({ open: true, storageKey });
            await flush();

            const controller = getController();
            controller.toggle();

            expect(localStorage.getItem(storageKey)).toBe('false');
            app.stop();
        });

        it('opens a closed group', async () => {
            const { content, flush, getController, app } = mountNavGroup({ open: false });
            await flush();
            await flush(); // extra tick
            expect(content.style.height).toBe('0px');

            const controller = getController();
            controller.toggle();
            await flush(); // flush rAF polyfill
            await flush(); // second flush

            // After toggling open: animation starts (height set to scrollHeight in rAF)
            expect(content.style.height).not.toBe('0px');
            app.stop();
        });

        it('persists open state to localStorage when toggled from closed', async () => {
            const storageKey = 'test_group_open';
            const { flush, getController, app } = mountNavGroup({ open: false, storageKey });
            await flush();

            const controller = getController();
            controller.toggle();

            expect(localStorage.getItem(storageKey)).toBe('true');
            app.stop();
        });
    });

    describe('prefers-reduced-motion', () => {
        it('sets height immediately without transition when motion is reduced', async () => {
            window.matchMedia = (query) => ({
                matches: query.includes('reduce'),
                media: query,
                onchange: null,
                addListener: () => {},
                removeListener: () => {},
                addEventListener: () => {},
                removeEventListener: () => {},
                dispatchEvent: () => false,
            });

            const { content, flush, app } = mountNavGroup({ open: false });
            await flush();

            expect(content.style.height).toBe('0px');
            expect(content.style.transition).toBeFalsy();

            window.matchMedia = (query) => ({
                matches: false,
                media: query,
                onchange: null,
                addListener: () => {},
                removeListener: () => {},
                addEventListener: () => {},
                removeEventListener: () => {},
                dispatchEvent: () => false,
            });
            app.stop();
        });
    });

    describe('chevron rotation', () => {
        it('rotates chevron to 90deg when open', async () => {
            const { chevron, flush, app } = mountNavGroup({ open: true });
            await flush();

            expect(chevron.style.transform).toBe('rotate(90deg)');
            app.stop();
        });

        it('removes chevron rotation when closed', async () => {
            const { chevron, flush, app } = mountNavGroup({ open: false });
            await flush();

            expect(chevron.style.transform).toBe('');
            app.stop();
        });

        it('rotates chevron when toggled from closed to open', async () => {
            const { chevron, flush, getController, app } = mountNavGroup({ open: false });
            await flush();
            expect(chevron.style.transform).toBe('');

            const controller = getController();
            controller.toggle();

            expect(chevron.style.transform).toBe('rotate(90deg)');
            app.stop();
        });
    });

    describe('localStorage', () => {
        it('does not write to localStorage when storageKey is empty', async () => {
            const { flush, getController, app } = mountNavGroup({ open: true, storageKey: '' });
            await flush();

            const controller = getController();
            controller.toggle();

            expect(localStorage.length).toBe(0);
            app.stop();
        });

        it('does not restore from localStorage when storageKey is empty', async () => {
            const { content, flush, app } = mountNavGroup({ open: true, storageKey: '' });
            await flush();

            expect(content.style.height).not.toBe('0px');
            app.stop();
        });
    });
});
