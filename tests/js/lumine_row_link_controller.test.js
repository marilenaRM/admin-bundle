import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import RowLinkController from '../../assets/controllers/lumine_row_link_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

const TEST_URL = '/admin/article/1';

function mountRow({ url = TEST_URL } = {}) {
    const app = Application.start();
    app.register('lumine-row-link', RowLinkController);

    const tr = document.createElement('tr');
    tr.setAttribute('data-controller', 'lumine-row-link');
    tr.setAttribute('data-lumine-row-link-url-value', url);
    tr.setAttribute('data-action', 'click->lumine-row-link#navigate keydown->lumine-row-link#handleKeydown');
    tr.setAttribute('tabindex', '0');
    tr.setAttribute('role', 'link');

    const td = document.createElement('td');
    td.textContent = 'Article title';
    tr.appendChild(td);

    const buttonTd = document.createElement('td');
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = 'Edit';
    buttonTd.appendChild(button);
    tr.appendChild(buttonTd);

    const linkTd = document.createElement('td');
    const link = document.createElement('a');
    link.href = '/admin/article/1/edit';
    link.textContent = 'Show';
    linkTd.appendChild(link);
    tr.appendChild(linkTd);

    const checkboxTd = document.createElement('td');
    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkboxTd.appendChild(checkbox);
    tr.appendChild(checkboxTd);

    document.body.appendChild(tr);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        tr,
        td,
        button,
        link,
        checkbox,
        flush,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_row_link_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
        vi.restoreAllMocks();
    });

    it('navigates to url when clicking on a data cell', async () => {
        const { tr, td, flush, teardown } = mountRow();
        await flush();

        const locationSpy = vi.spyOn(window, 'location', 'get').mockReturnValue({
            href: '',
        });
        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        td.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await flush();

        expect(navigatedTo).toBe(TEST_URL);
        teardown();
    });

    it('does not navigate when clicking a button inside the row', async () => {
        const { button, flush, teardown } = mountRow();
        await flush();

        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        button.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await flush();

        expect(navigatedTo).toBeNull();
        teardown();
    });

    it('does not navigate when clicking a link inside the row', async () => {
        const { link, flush, teardown } = mountRow();
        await flush();

        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        link.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await flush();

        expect(navigatedTo).toBeNull();
        teardown();
    });

    it('does not navigate when clicking a checkbox inside the row', async () => {
        const { checkbox, flush, teardown } = mountRow();
        await flush();

        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        checkbox.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await flush();

        expect(navigatedTo).toBeNull();
        teardown();
    });

    it('navigates on Enter keydown on the row', async () => {
        const { tr, flush, teardown } = mountRow();
        await flush();

        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        tr.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
        await flush();

        expect(navigatedTo).toBe(TEST_URL);
        teardown();
    });

    it('does not navigate on Enter when focused element is a button', async () => {
        const { button, flush, teardown } = mountRow();
        await flush();

        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        button.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
        await flush();

        expect(navigatedTo).toBeNull();
        teardown();
    });

    it('does not navigate on other keys', async () => {
        const { tr, flush, teardown } = mountRow();
        await flush();

        let navigatedTo = null;
        Object.defineProperty(window, 'location', {
            writable: true,
            value: {
                get href() { return navigatedTo ?? ''; },
                set href(v) { navigatedTo = v; },
            },
        });

        tr.dispatchEvent(new KeyboardEvent('keydown', { key: 'Space', bubbles: true }));
        await flush();

        expect(navigatedTo).toBeNull();
        teardown();
    });
});
