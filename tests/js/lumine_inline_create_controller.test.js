import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import InlineCreateController from '../../assets/controllers/lumine_inline_create_controller.js';

globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn(() => ({ matches: true })),
});

async function mount({ baseUrl = 'https://example.com/create/PLACEHOLDER' } = {}) {
    const app = Application.start();
    app.register('lumine-inline-create', InlineCreateController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-inline-create');
    div.setAttribute('data-lumine-inline-create-base-url-value', baseUrl);

    const dialog = document.createElement('dialog');
    dialog.setAttribute('data-lumine-inline-create-target', 'dialog');
    dialog.showModal = vi.fn(() => { dialog.setAttribute('open', ''); dialog.open = true; });
    dialog.close = vi.fn(() => {
        dialog.removeAttribute('open');
        dialog.open = false;
        dialog.dispatchEvent(new Event('close'));
    });

    const frame = document.createElement('div');
    frame.setAttribute('data-lumine-inline-create-target', 'frame');

    const title = document.createElement('span');
    title.setAttribute('data-lumine-inline-create-target', 'title');

    div.appendChild(dialog);
    dialog.appendChild(frame);
    dialog.appendChild(title);
    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    const controller = app.getControllerForElementAndIdentifier(div, 'lumine-inline-create');

    return { app, div, dialog, frame, title, controller, teardown: () => { app.stop(); document.body.innerHTML = ''; } };
}

describe('lumine_inline_create_controller', () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('open() sets title text and calls showModal', async () => {
        const { dialog, title, controller, teardown } = await mount();

        controller.open({ params: { resourceSlug: 'tag', label: 'New Tag' } });

        expect(title.textContent).toBe('New Tag');
        expect(dialog.showModal).toHaveBeenCalledOnce();

        teardown();
    });

    it('open() sets frame src with encoded slug replacing PLACEHOLDER', async () => {
        const { frame, controller, teardown } = await mount({
            baseUrl: 'https://example.com/create/PLACEHOLDER',
        });

        controller.open({ params: { resourceSlug: 'my tag', label: 'My Tag' } });

        expect(frame.src).toBe('https://example.com/create/my%20tag');

        teardown();
    });

    it('close() calls dialog.close() when dialog is open', async () => {
        const { dialog, controller, teardown } = await mount();

        // Open first
        controller.open({ params: { resourceSlug: 'tag', label: 'Tag' } });
        expect(dialog.open).toBe(true);

        controller.close();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(dialog.close).toHaveBeenCalled();

        teardown();
    });

    it('close() does nothing when dialog is already closed', async () => {
        const { dialog, controller, teardown } = await mount();

        // dialog is not open
        dialog.open = false;
        controller.close();

        expect(dialog.close).not.toHaveBeenCalled();

        teardown();
    });

    it('backdropClick() closes when click target is the dialog itself', async () => {
        const { dialog, controller, teardown } = await mount();

        controller.open({ params: { resourceSlug: 'tag', label: 'Tag' } });

        const event = { target: dialog };
        controller.backdropClick(event);
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(dialog.close).toHaveBeenCalled();

        teardown();
    });

    it('backdropClick() does not close when click target is a child element', async () => {
        const { dialog, controller, teardown } = await mount();

        controller.open({ params: { resourceSlug: 'tag', label: 'Tag' } });
        dialog.close.mockClear();

        const child = document.createElement('button');
        const event = { target: child };
        controller.backdropClick(event);
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(dialog.close).not.toHaveBeenCalled();

        teardown();
    });

    it('onDialogClose() resets frame src to empty string', async () => {
        const { frame, controller, teardown } = await mount();

        frame.src = 'https://example.com/create/tag';
        controller.onDialogClose();

        expect(frame.src).toBe('');

        teardown();
    });

    it('onSubmitEnd() ignores non-201 responses', async () => {
        const { dialog, controller, teardown } = await mount();

        controller.open({ params: { resourceSlug: 'tag', label: 'Tag' } });
        dialog.close.mockClear();

        const response = new Response('', { status: 200 });
        await controller.onSubmitEnd({ detail: { fetchResponse: { response } } });

        expect(dialog.close).not.toHaveBeenCalled();

        teardown();
    });

    it('onSubmitEnd() dispatches success event and closes on 201 with id', async () => {
        const { div, dialog, controller, teardown } = await mount();

        controller.open({ params: { resourceSlug: 'tag', label: 'Tag' } });

        const successEvents = [];
        div.addEventListener('lumine-inline-create:success', (e) => successEvents.push(e.detail));

        const responseData = { id: 7, label: 'Tag A' };
        const response = new Response(JSON.stringify(responseData), {
            status: 201,
            headers: { 'Content-Type': 'application/json' },
        });

        await controller.onSubmitEnd({ detail: { fetchResponse: { response } } });
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(successEvents).toHaveLength(1);
        expect(successEvents[0].id).toBe('7');
        expect(successEvents[0].label).toBe('Tag A');
        expect(dialog.close).toHaveBeenCalled();

        teardown();
    });
});
