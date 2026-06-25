import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import DirtyFormController from '../../assets/controllers/lumine_dirty_form_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

/**
 * Mount a form with the lumine-dirty-form controller.
 * Initial field value is pre-set so the snapshot captures it.
 */
function mountForm({ initialValue = 'Jean', withFile = false } = {}) {
    const app = Application.start();
    app.register('lumine-dirty-form', DirtyFormController);

    const form = document.createElement('form');
    form.setAttribute('data-controller', 'lumine-dirty-form');

    // Text input with a pre-existing value (simulates edit form)
    const input = document.createElement('input');
    input.type = 'text';
    input.name = 'firstName';
    input.value = initialValue;
    form.appendChild(input);

    // CSRF token — must be ignored in comparison
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = 'abc123';
    form.appendChild(csrf);

    if (withFile) {
        const file = document.createElement('input');
        file.type = 'file';
        file.name = 'avatar';
        form.appendChild(file);
    }

    const submit = document.createElement('button');
    submit.type = 'submit';
    submit.setAttribute('data-lumine-dirty-form-target', 'submit');
    form.appendChild(submit);

    const cancel = document.createElement('a');
    cancel.href = '/admin/user';
    form.appendChild(cancel);

    document.body.appendChild(form);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        form,
        input,
        csrf,
        submit,
        cancel,
        flush,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_dirty_form_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('disables submit on connect (form not yet dirty)', async () => {
        const { submit, flush, teardown } = mountForm();
        await flush();
        expect(submit.disabled).toBe(true);
        expect(submit.getAttribute('aria-disabled')).toBe('true');
        teardown();
    });

    it('enables submit when a field value changes', async () => {
        const { input, submit, flush, teardown } = mountForm();
        await flush();
        expect(submit.disabled).toBe(true);

        input.value = 'Marie';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();

        expect(submit.disabled).toBe(false);
        expect(submit.getAttribute('aria-disabled')).toBe('false');
        teardown();
    });

    it('disables submit again when value is restored to initial', async () => {
        const { input, submit, flush, teardown } = mountForm({ initialValue: 'Jean' });
        await flush();

        input.value = 'Marie';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();
        expect(submit.disabled).toBe(false);

        // Restore original value
        input.value = 'Jean';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();
        expect(submit.disabled).toBe(true);
        teardown();
    });

    it('cancel link is never disabled', async () => {
        const { cancel, flush, teardown } = mountForm();
        await flush();
        expect(cancel.hasAttribute('disabled')).toBe(false);
        teardown();
    });

    it('reacts to change event (e.g. select)', async () => {
        const { app, form, submit, flush, teardown } = mountForm();

        const select = document.createElement('select');
        select.name = 'status';
        const opt1 = document.createElement('option');
        opt1.value = 'active';
        opt1.text = 'Active';
        opt1.selected = true;
        const opt2 = document.createElement('option');
        opt2.value = 'inactive';
        opt2.text = 'Inactive';
        select.appendChild(opt1);
        select.appendChild(opt2);
        form.insertBefore(select, submit);

        // Re-register after DOM mutation
        await flush();
        expect(submit.disabled).toBe(true);

        select.value = 'inactive';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        await flush();

        expect(submit.disabled).toBe(false);
        teardown();
    });

    it('ignores _token field in dirty check', async () => {
        const { csrf, submit, flush, teardown } = mountForm();
        await flush();
        expect(submit.disabled).toBe(true);

        // Changing the CSRF token value should not mark the form dirty
        csrf.value = 'different-token';
        csrf.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();

        // Still disabled — _token is excluded from snapshot
        expect(submit.disabled).toBe(true);
        teardown();
    });

    it('enables submit when a checkbox is toggled (change event)', async () => {
        const { app, form, submit, flush, teardown } = mountForm();

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'active';
        checkbox.checked = false;
        form.insertBefore(checkbox, submit);

        await flush();
        // Initial snapshot captured with checkbox unchecked
        expect(submit.disabled).toBe(true);

        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
        await flush();

        expect(submit.disabled).toBe(false);
        teardown();
    });

    it('handles multiple submit targets', async () => {
        const { app, form, input, flush, teardown } = mountForm();

        const extraSubmit = document.createElement('button');
        extraSubmit.type = 'submit';
        extraSubmit.setAttribute('data-lumine-dirty-form-target', 'submit');
        form.appendChild(extraSubmit);

        await flush();
        // Both buttons disabled initially
        const allSubmits = form.querySelectorAll('[data-lumine-dirty-form-target="submit"]');
        for (const btn of allSubmits) {
            expect(btn.disabled).toBe(true);
        }

        input.value = 'Changed';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await flush();

        for (const btn of allSubmits) {
            expect(btn.disabled).toBe(false);
        }
        teardown();
    });
});
