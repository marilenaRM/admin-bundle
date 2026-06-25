import { describe, it, expect, afterEach, beforeEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ToastController from '../../assets/controllers/lumine_toast_controller.js';

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn(() => ({ matches: true })),
});

async function mount({ delay = 0, transition = 300 } = {}) {
    const app = Application.start();
    app.register('lumine-toast', ToastController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-toast');
    div.setAttribute('data-lumine-toast-delay-value', String(delay));
    div.setAttribute('data-lumine-toast-transition-value', String(transition));
    div.setAttribute('data-lumine-toast-hiding-class', 'opacity-0');

    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    const controller = app.getControllerForElementAndIdentifier(div, 'lumine-toast');

    return { app, div, controller, teardown: () => { app.stop(); document.body.innerHTML = ''; } };
}

describe('lumine_toast_controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('addItem() appends a toast item with role=alert', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('Hello world', 'info');

        const item = div.querySelector('[role="alert"]');
        expect(item).not.toBeNull();
        expect(item.querySelector('span').textContent).toBe('Hello world');

        teardown();
    });

    it('addItem() applies success styles for type=success', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('Saved', 'success');

        const item = div.querySelector('[role="alert"]');
        expect(item.className).toContain('bg-green-50');

        teardown();
    });

    it('addItem() applies error styles for type=error', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('Something went wrong', 'error');

        const item = div.querySelector('[role="alert"]');
        expect(item.className).toContain('bg-red-50');

        teardown();
    });

    it('addItem() applies info styles for unknown type', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('FYI', 'unknown-type');

        const item = div.querySelector('[role="alert"]');
        expect(item.className).toContain('bg-blue-50');

        teardown();
    });

    it('addItem() creates data-lumine-toast-target=item attribute on the new element', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('Toast', 'info');

        const item = div.querySelector('[data-lumine-toast-target="item"]');
        expect(item).not.toBeNull();

        teardown();
    });

    it('dismiss() removes item immediately when prefers-reduced-motion is true', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('Toast', 'info');
        const item = div.querySelector('[role="alert"]');
        expect(item).not.toBeNull();

        const btn = document.createElement('button');
        item.appendChild(btn);
        // currentTarget must return the button, and closest must find the item
        const event = { currentTarget: btn };
        btn.closest = vi.fn(() => item);

        controller.dismiss(event);

        expect(item.isConnected).toBe(false);

        teardown();
    });

    it('auto-schedules removal when delay > 0 using real timers', async () => {
        // Mount with short delay to test scheduling
        const { div, controller, teardown } = await mount({ delay: 50 });

        controller.addItem('Auto-dismiss', 'info');
        const item = div.querySelector('[role="alert"]');
        expect(item).not.toBeNull();

        // Wait longer than the delay — prefers-reduced-motion=true so item removed immediately on schedule trigger
        await new Promise((resolve) => setTimeout(resolve, 100));

        expect(item.isConnected).toBe(false);

        teardown();
    });

    it('no auto-schedule when delay=0 — item stays until explicitly dismissed', async () => {
        const { div, controller, teardown } = await mount({ delay: 0 });

        controller.addItem('Persistent', 'info');
        const item = div.querySelector('[role="alert"]');
        expect(item).not.toBeNull();

        // Wait to confirm no auto-removal
        await new Promise((resolve) => setTimeout(resolve, 100));

        expect(item.isConnected).toBe(true);

        teardown();
    });
});
