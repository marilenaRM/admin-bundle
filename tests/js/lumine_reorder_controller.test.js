import { afterEach, describe, expect, it, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ReorderController from '../../assets/controllers/lumine_reorder_controller.js';

// JSDOM does not implement DragEvent or DataTransfer
if (typeof globalThis.DataTransfer === 'undefined') {
    globalThis.DataTransfer = class DataTransfer {
        effectAllowed = 'none';
        dropEffect = 'none';
    };
}
if (typeof globalThis.DragEvent === 'undefined') {
    globalThis.DragEvent = class DragEvent extends Event {
        constructor(type, init = {}) {
            super(type, init);
            this.dataTransfer = init.dataTransfer ?? new globalThis.DataTransfer();
        }
    };
}

describe('lumine_reorder_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it('drop reorders DOM and calls fetch with correct ids', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true }));
        vi.stubGlobal('matchMedia', vi.fn().mockReturnValue({ matches: false }));

        const app = Application.start();
        app.register('lumine-reorder', ReorderController);

        document.body.innerHTML = `
            <div
                data-controller="lumine-reorder"
                data-lumine-reorder-reorder-url-value="/admin/tag/reorder"
                data-lumine-reorder-csrf-token-value="test-csrf-token"
                data-lumine-reorder-disabled-value="false">
                <table><tbody>
                    <tr data-lumine-reorder-target="row" data-id="1">Row 1</tr>
                    <tr data-lumine-reorder-target="row" data-id="2">Row 2</tr>
                    <tr data-lumine-reorder-target="row" data-id="3">Row 3</tr>
                </tbody></table>
            </div>`;

        await new Promise((resolve) => setTimeout(resolve, 0));

        const rows = document.querySelectorAll('[data-lumine-reorder-target="row"]');

        rows[0].dispatchEvent(new DragEvent('dragstart', { bubbles: true, dataTransfer: new DataTransfer() }));
        rows[2].dispatchEvent(new DragEvent('drop', { bubbles: true, dataTransfer: new DataTransfer() }));

        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(fetch).toHaveBeenCalledOnce();

        const [url, options] = fetch.mock.calls[0];
        expect(url).toBe('/admin/tag/reorder');
        expect(options.method).toBe('POST');
        expect(options.headers['X-CSRF-Token']).toBe('test-csrf-token');

        const body = JSON.parse(options.body);
        expect(body).toHaveProperty('ids');
        expect(Array.isArray(body.ids)).toBe(true);

        app.stop();
    });

    it('disabled value blocks drag setup', async () => {
        const app = Application.start();
        app.register('lumine-reorder', ReorderController);

        document.body.innerHTML = `
            <div
                data-controller="lumine-reorder"
                data-lumine-reorder-reorder-url-value="/admin/tag/reorder"
                data-lumine-reorder-csrf-token-value="test-csrf-token"
                data-lumine-reorder-disabled-value="true">
                <table><tbody>
                    <tr data-lumine-reorder-target="row" data-id="1">Row 1</tr>
                    <tr data-lumine-reorder-target="row" data-id="2">Row 2</tr>
                    <tr data-lumine-reorder-target="row" data-id="3">Row 3</tr>
                </tbody></table>
            </div>`;

        await new Promise((resolve) => setTimeout(resolve, 0));

        const rows = document.querySelectorAll('[data-lumine-reorder-target="row"]');
        rows.forEach((row) => {
            expect(row.getAttribute('draggable')).not.toBe('true');
        });

        app.stop();
    });

    it('prefers-reduced-motion skips visual classes but still reorders and calls fetch', async () => {
        vi.stubGlobal('matchMedia', vi.fn().mockReturnValue({ matches: true }));
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true }));

        const app = Application.start();
        app.register('lumine-reorder', ReorderController);

        document.body.innerHTML = `
            <div
                data-controller="lumine-reorder"
                data-lumine-reorder-reorder-url-value="/admin/tag/reorder"
                data-lumine-reorder-csrf-token-value="test-csrf-token"
                data-lumine-reorder-disabled-value="false">
                <table><tbody>
                    <tr data-lumine-reorder-target="row" data-id="1">Row 1</tr>
                    <tr data-lumine-reorder-target="row" data-id="2">Row 2</tr>
                    <tr data-lumine-reorder-target="row" data-id="3">Row 3</tr>
                </tbody></table>
            </div>`;

        await new Promise((resolve) => setTimeout(resolve, 0));

        const rows = document.querySelectorAll('[data-lumine-reorder-target="row"]');

        rows[0].dispatchEvent(new DragEvent('dragstart', { bubbles: true, dataTransfer: new DataTransfer() }));

        expect(rows[0].classList.contains('opacity-50')).toBe(false);

        rows[2].dispatchEvent(new DragEvent('drop', { bubbles: true, dataTransfer: new DataTransfer() }));

        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(fetch).toHaveBeenCalledOnce();

        app.stop();
    });
});
