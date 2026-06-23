import { describe, it, expect, afterEach, beforeEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ToggleController from '../../assets/controllers/lumine_toggle_controller.js';

// Polyfill requestAnimationFrame for JSDOM
if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

// Stub matchMedia for JSDOM
Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn((query) => ({
        matches: false,
        media: query,
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    })),
});

async function mountToggle({ checked = false } = {}) {
    const app = Application.start();
    app.register('lumine-toggle', ToggleController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-toggle');
    div.setAttribute('data-action', 'click->lumine-toggle#toggle keydown->lumine-toggle#onKeydown');
    div.setAttribute('role', 'switch');

    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.checked = checked;
    checkbox.setAttribute('data-lumine-toggle-target', 'input');

    div.appendChild(checkbox);
    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    return {
        app,
        div,
        checkbox,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_toggle_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('connect initializes aria-checked from checkbox state when checked', async () => {
        const { div, teardown } = await mountToggle({ checked: true });

        expect(div.getAttribute('aria-checked')).toBe('true');

        teardown();
    });

    it('connect initializes aria-checked false when unchecked', async () => {
        const { div, teardown } = await mountToggle({ checked: false });

        expect(div.getAttribute('aria-checked')).toBe('false');

        teardown();
    });

    it('toggle inverts checkbox checked and updates aria-checked', async () => {
        const { div, checkbox, teardown } = await mountToggle({ checked: false });

        div.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(checkbox.checked).toBe(true);
        expect(div.getAttribute('aria-checked')).toBe('true');

        div.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(checkbox.checked).toBe(false);
        expect(div.getAttribute('aria-checked')).toBe('false');

        teardown();
    });

    it('onKeydown Enter triggers toggle', async () => {
        const { div, checkbox, teardown } = await mountToggle({ checked: false });

        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(checkbox.checked).toBe(true);
        expect(div.getAttribute('aria-checked')).toBe('true');

        teardown();
    });

    it('onKeydown Space triggers toggle', async () => {
        const { div, checkbox, teardown } = await mountToggle({ checked: false });

        div.dispatchEvent(new KeyboardEvent('keydown', { key: ' ', bubbles: true }));
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(checkbox.checked).toBe(true);
        expect(div.getAttribute('aria-checked')).toBe('true');

        teardown();
    });

    it('onKeydown other key does nothing', async () => {
        const { div, checkbox, teardown } = await mountToggle({ checked: false });

        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }));
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(checkbox.checked).toBe(false);
        expect(div.getAttribute('aria-checked')).toBe('false');

        teardown();
    });
});
