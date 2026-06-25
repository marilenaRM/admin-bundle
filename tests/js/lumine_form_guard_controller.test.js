import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import FormGuardController from '../../assets/controllers/lumine_form_guard_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

function mountForm({ withRequired = true } = {}) {
    const app = Application.start();
    app.register('lumine-form-guard', FormGuardController);

    const form = document.createElement('form');
    form.setAttribute('data-controller', 'lumine-form-guard');

    const input = document.createElement('input');
    input.type = 'text';
    input.name = 'firstName';
    if (withRequired) input.required = true;
    form.appendChild(input);

    const submit = document.createElement('button');
    submit.type = 'submit';
    submit.setAttribute('data-lumine-form-guard-target', 'submit');
    form.appendChild(submit);

    const cancel = document.createElement('a');
    cancel.href = '/admin/employee';
    form.appendChild(cancel);

    document.body.appendChild(form);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        form,
        input,
        submit,
        cancel,
        flush,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_form_guard_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('disables submit on connect when required field is empty', async () => {
        const { submit, flush, teardown } = mountForm();
        await flush();
        expect(submit.disabled).toBe(true);
        expect(submit.getAttribute('aria-disabled')).toBe('true');
        teardown();
    });

    it('enables submit on connect when required field has value', async () => {
        const { input, submit, flush, teardown } = mountForm();
        input.value = 'Jean';
        await flush();
        // controller connects after flush — re-check after value was set
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();
        expect(submit.disabled).toBe(false);
        expect(submit.getAttribute('aria-disabled')).toBe('false');
        teardown();
    });

    it('enables submit when required field is filled', async () => {
        const { input, submit, flush, teardown } = mountForm();
        await flush();
        expect(submit.disabled).toBe(true);

        input.value = 'Jean';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();

        expect(submit.disabled).toBe(false);
        teardown();
    });

    it('disables submit again when required field is cleared', async () => {
        const { input, submit, flush, teardown } = mountForm();
        await flush();

        input.value = 'Jean';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();
        expect(submit.disabled).toBe(false);

        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();
        expect(submit.disabled).toBe(true);
        teardown();
    });

    it('does not disable submit when no field is required', async () => {
        const { submit, flush, teardown } = mountForm({ withRequired: false });
        await flush();
        expect(submit.disabled).toBe(false);
        teardown();
    });

    it('cancel link is never disabled', async () => {
        const { cancel, flush, teardown } = mountForm();
        await flush();
        expect(cancel.hasAttribute('disabled')).toBe(false);
        teardown();
    });

    it('reacts to change event (for select elements)', async () => {
        const { app, form, submit, flush, teardown } = mountForm({ withRequired: false });

        const select = document.createElement('select');
        select.required = true;
        select.name = 'department';
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        const realOpt = document.createElement('option');
        realOpt.value = '1';
        realOpt.text = 'Engineering';
        select.appendChild(emptyOpt);
        select.appendChild(realOpt);
        form.insertBefore(select, submit);

        await flush();
        expect(submit.disabled).toBe(true);

        select.value = '1';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        await flush();
        expect(submit.disabled).toBe(false);

        teardown();
    });
});
