import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ModalCrudController from '../../assets/controllers/lumine_modal_crud_controller.js';

globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn(() => ({ matches: true })),
});

async function mount() {
    const app = Application.start();
    app.register('lumine-modal-crud', ModalCrudController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-modal-crud');

    const dialog = document.createElement('dialog');
    dialog.setAttribute('data-lumine-modal-crud-target', 'dialog');
    dialog.showModal = vi.fn(() => { dialog.setAttribute('open', ''); dialog.open = true; });
    dialog.close = vi.fn(() => {
        dialog.removeAttribute('open');
        dialog.open = false;
        dialog.dispatchEvent(new Event('close'));
    });

    const frame = document.createElement('div');
    frame.setAttribute('data-lumine-modal-crud-target', 'frame');
    frame.innerHTML = '<p>content</p>';

    div.appendChild(dialog);
    dialog.appendChild(frame);
    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    const controller = app.getControllerForElementAndIdentifier(div, 'lumine-modal-crud');

    return { app, div, dialog, frame, controller, teardown: () => { app.stop(); document.body.innerHTML = ''; } };
}

describe('lumine_modal_crud_controller', () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('open() calls showModal and sets frame src from params.url', async () => {
        const { dialog, frame, controller, teardown } = await mount();

        controller.open({ params: { url: '/admin/articles/new' } });

        expect(dialog.showModal).toHaveBeenCalledOnce();
        expect(frame.src).toBe('/admin/articles/new');

        teardown();
    });

    it('close() triggers leave transition and calls dialog.close()', async () => {
        const { dialog, controller, teardown } = await mount();

        controller.open({ params: { url: '/admin/articles/new' } });
        controller.close();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(dialog.close).toHaveBeenCalled();

        teardown();
    });

    it('backdropClick() closes when event target is the dialog', async () => {
        const { dialog, controller, teardown } = await mount();

        controller.open({ params: { url: '/admin/articles/new' } });
        dialog.close.mockClear();

        controller.backdropClick({ target: dialog });
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(dialog.close).toHaveBeenCalled();

        teardown();
    });

    it('backdropClick() does not close when event target is a child element', async () => {
        const { dialog, frame, controller, teardown } = await mount();

        controller.open({ params: { url: '/admin/articles/new' } });
        dialog.close.mockClear();

        controller.backdropClick({ target: frame });
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(dialog.close).not.toHaveBeenCalled();

        teardown();
    });

    it('onDialogClose() resets frame src and innerHTML', async () => {
        const { frame, controller, teardown } = await mount();

        frame.src = '/admin/articles/new';
        frame.innerHTML = '<form>...</form>';

        controller.onDialogClose();

        expect(frame.src).toBe('');
        expect(frame.innerHTML).toBe('');

        teardown();
    });

    it('open() stores frame src correctly for a second open call', async () => {
        const { frame, controller, teardown } = await mount();

        controller.open({ params: { url: '/admin/articles/1/edit' } });
        expect(frame.src).toBe('/admin/articles/1/edit');

        controller.open({ params: { url: '/admin/articles/2/edit' } });
        expect(frame.src).toBe('/admin/articles/2/edit');

        teardown();
    });
});
