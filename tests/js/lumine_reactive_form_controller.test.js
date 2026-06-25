import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ReactiveFormController from '../../assets/controllers/lumine_reactive_form_controller.js';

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

function mountReactiveForm(innerHTML) {
    const app = Application.start();
    app.register('lumine-reactive-form', ReactiveFormController);

    const form = document.createElement('form');
    form.setAttribute('data-controller', 'lumine-reactive-form');
    form.innerHTML = innerHTML;
    document.body.appendChild(form);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        form,
        flush,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_reactive_form_controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        document.body.innerHTML = '';
    });

    it('hides dependent field when condition is not met on connect', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[type]"><option value="post" selected>Post</option><option value="event">Event</option></select>
            </div>
            <div data-reactive-wrapper>
                <input name="article[date]"
                    data-reactive-visible-when='{"field":"type","op":"eq","value":"event"}' />
            </div>
        `);
        await flush();

        const wrapper = form.querySelector('[data-reactive-wrapper]');
        expect(wrapper.hidden).toBe(true);

        teardown();
    });

    it('shows dependent field when condition is met on connect', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[type]"><option value="post">Post</option><option value="event" selected>Event</option></select>
            </div>
            <div data-reactive-wrapper>
                <input name="article[date]"
                    data-reactive-visible-when='{"field":"type","op":"eq","value":"event"}' />
            </div>
        `);
        await flush();

        const wrapper = form.querySelector('[data-reactive-wrapper]');
        expect(wrapper.hidden).toBe(false);

        teardown();
    });

    it('shows field when condition becomes met after input change', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[type]"><option value="post" selected>Post</option><option value="event">Event</option></select>
            </div>
            <div data-reactive-wrapper>
                <input name="article[date]"
                    data-reactive-visible-when='{"field":"type","op":"eq","value":"event"}' />
            </div>
        `);
        await flush();

        const select = form.querySelector('select');
        const wrapper = form.querySelector('[data-reactive-wrapper]');

        expect(wrapper.hidden).toBe(true);

        select.value = 'event';
        select.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();

        expect(wrapper.hidden).toBe(false);

        teardown();
    });

    it('clears hidden field value when it becomes hidden', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[type]"><option value="event" selected>Event</option><option value="post">Post</option></select>
            </div>
            <div data-reactive-wrapper>
                <input name="article[date]" value="2025-12-31"
                    data-reactive-visible-when='{"field":"type","op":"eq","value":"event"}' />
            </div>
        `);
        await flush();

        const select = form.querySelector('select');
        const input = form.querySelector('[name$="[date]"]');
        expect(input.value).toBe('2025-12-31');

        select.value = 'post';
        select.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();

        expect(input.value).toBe('');

        teardown();
    });

    it('disables field when reactiveDisabledWhen condition is met', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <input type="checkbox" name="article[archived]" checked />
            </div>
            <div>
                <input name="article[title]"
                    data-reactive-disabled-when='{"field":"archived","op":"eq","value":"1"}' />
            </div>
        `);
        await flush();

        const titleInput = form.querySelector('[name$="[title]"]');
        expect(titleInput.disabled).toBe(true);
        expect(titleInput.getAttribute('aria-disabled')).toBe('true');

        teardown();
    });

    it('enables field when reactiveDisabledWhen condition stops being met', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <input type="checkbox" name="article[archived]" checked />
            </div>
            <div>
                <input name="article[title]"
                    data-reactive-disabled-when='{"field":"archived","op":"eq","value":"1"}' />
            </div>
        `);
        await flush();

        const checkbox = form.querySelector('[name$="[archived]"]');
        const titleInput = form.querySelector('[name$="[title]"]');

        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
        await flush();

        expect(titleInput.disabled).toBe(false);
        expect(titleInput.getAttribute('aria-disabled')).toBe('false');

        teardown();
    });

    it('makes field required when reactiveRequiredWhen condition is met', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[type]"><option value="premium" selected>Premium</option></select>
            </div>
            <div>
                <input name="article[price]"
                    data-reactive-required-when='{"field":"type","op":"eq","value":"premium"}' />
            </div>
        `);
        await flush();

        const priceInput = form.querySelector('[name$="[price]"]');
        expect(priceInput.required).toBe(true);
        expect(priceInput.getAttribute('aria-required')).toBe('true');

        teardown();
    });

    it('supports neq operator', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[status]"><option value="draft" selected>Draft</option><option value="published">Published</option></select>
            </div>
            <div data-reactive-wrapper>
                <input name="article[extra]"
                    data-reactive-visible-when='{"field":"status","op":"neq","value":"published"}' />
            </div>
        `);
        await flush();

        // status=draft which is neq published => visible
        const wrapper = form.querySelector('[data-reactive-wrapper]');
        expect(wrapper.hidden).toBe(false);

        teardown();
    });

    it('supports in operator', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <select name="article[category]"><option value="news" selected>News</option><option value="sports">Sports</option></select>
            </div>
            <div data-reactive-wrapper>
                <input name="article[region]"
                    data-reactive-visible-when='{"field":"category","op":"in","value":["news","sports"]}' />
            </div>
        `);
        await flush();

        const wrapper = form.querySelector('[data-reactive-wrapper]');
        expect(wrapper.hidden).toBe(false);

        teardown();
    });

    it('supports not_empty operator', async () => {
        const { form, flush, teardown } = mountReactiveForm(`
            <div>
                <input name="article[slug]" value="my-slug" />
            </div>
            <div data-reactive-wrapper>
                <input name="article[override]"
                    data-reactive-visible-when='{"field":"slug","op":"not_empty","value":""}' />
            </div>
        `);
        await flush();

        const wrapper = form.querySelector('[data-reactive-wrapper]');
        expect(wrapper.hidden).toBe(false);

        teardown();
    });

    it('schedules a fetch for computed fields when watched field changes', async () => {
        vi.useFakeTimers();
        const fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ results: { total: '42.00' } }),
        });
        globalThis.fetch = fetchMock;

        const app = Application.start();
        app.register('lumine-reactive-form', ReactiveFormController);

        const form = document.createElement('form');
        form.setAttribute('data-controller', 'lumine-reactive-form');
        form.setAttribute('data-lumine-reactive-form-compute-url-value', '/compute');
        form.setAttribute('data-lumine-reactive-form-debounce-value', '300');
        form.innerHTML = `
            <input name="article[qty]" value="5" />
            <input name="article[total]"
                data-reactive-computed="true"
                data-reactive-watch='["qty"]' />
        `;
        document.body.appendChild(form);

        await vi.advanceTimersByTimeAsync(0);

        const qtyInput = form.querySelector('[name$="[qty]"]');
        qtyInput.value = '10';
        qtyInput.dispatchEvent(new Event('input', { bubbles: true }));

        await vi.advanceTimersByTimeAsync(300);

        expect(fetchMock).toHaveBeenCalled();

        app.stop();
        document.body.innerHTML = '';
        vi.useRealTimers();
    });
});
