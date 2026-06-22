import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ClipboardController from '../../assets/controllers/lumine_clipboard_controller.js';
import ToastController from '../../assets/controllers/lumine_toast_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}
Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn((query) => ({
        matches: false, media: query, onchange: null,
        addListener: vi.fn(), removeListener: vi.fn(),
        addEventListener: vi.fn(), removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    })),
});

async function mount({ text = 'hello@example.com', successLabel = 'Copied!', errorLabel = 'Failed' } = {}) {
    const toastDiv = document.createElement('div');
    toastDiv.setAttribute('data-controller', 'lumine-toast');
    toastDiv.setAttribute('data-lumine-toast-delay-value', '5000');
    toastDiv.setAttribute('data-lumine-toast-hiding-classes', 'opacity-0');

    const wrapper = document.createElement('div');
    wrapper.setAttribute('data-controller', 'lumine-clipboard');
    wrapper.setAttribute('data-lumine-clipboard-text-value', text);
    wrapper.setAttribute('data-lumine-clipboard-success-label-value', successLabel);
    wrapper.setAttribute('data-lumine-clipboard-error-label-value', errorLabel);
    wrapper.setAttribute('data-lumine-clipboard-lumine-toast-outlet', '[data-controller~="lumine-toast"]');

    const button = document.createElement('button');
    button.setAttribute('data-action', 'click->lumine-clipboard#copy');
    button.setAttribute('data-lumine-clipboard-target', 'button');
    wrapper.appendChild(button);

    document.body.appendChild(toastDiv);
    document.body.appendChild(wrapper);

    const app = Application.start();
    app.register('lumine-clipboard', ClipboardController);
    app.register('lumine-toast', ToastController);
    await new Promise(r => setTimeout(r, 0));

    return { app, wrapper, button, toastDiv, teardown: () => { app.stop(); document.body.innerHTML = ''; } };
}

describe('lumine_clipboard_controller', () => {
    afterEach(() => { vi.useRealTimers(); document.body.innerHTML = ''; });

    it('appends a success toast item after successful copy', async () => {
        vi.stubGlobal('navigator', { clipboard: { writeText: vi.fn().mockResolvedValue(undefined) } });
        const { button, toastDiv, teardown } = await mount();
        button.click();
        await new Promise(r => setTimeout(r, 0));
        expect(toastDiv.querySelectorAll('[data-lumine-toast-target="item"]').length).toBe(1);
        expect(toastDiv.querySelector('[role="alert"] span').textContent).toBe('Copied!');
        teardown();
    });

    it('appends an error toast item when clipboard write fails', async () => {
        vi.stubGlobal('navigator', { clipboard: { writeText: vi.fn().mockRejectedValue(new Error('denied')) } });
        const { button, toastDiv, teardown } = await mount();
        button.click();
        await new Promise(r => setTimeout(r, 0));
        expect(toastDiv.querySelectorAll('[data-lumine-toast-target="item"]').length).toBe(1);
        expect(toastDiv.querySelector('[role="alert"] span').textContent).toBe('Failed');
        teardown();
    });

    it('does not use innerHTML for the message (XSS guard)', async () => {
        vi.stubGlobal('navigator', { clipboard: { writeText: vi.fn().mockResolvedValue(undefined) } });
        const xssLabel = '<img src=x onerror=alert(1)>';
        const { button, toastDiv, teardown } = await mount({ successLabel: xssLabel });
        button.click();
        await new Promise(r => setTimeout(r, 0));
        const item = toastDiv.querySelector('[data-lumine-toast-target="item"]');
        expect(item.querySelector('img')).toBeNull();
        expect(item.querySelector('span').textContent).toBe(xssLabel);
        teardown();
    });
});
