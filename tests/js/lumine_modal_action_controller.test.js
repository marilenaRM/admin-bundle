import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ModalActionController from '../../assets/controllers/lumine_modal_action_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

// Stub matchMedia — reduced motion OFF by default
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

function mountModalAction({ reduced = false } = {}) {
    window.matchMedia = vi.fn((query) => ({
        matches: reduced && query.includes('reduce'),
        media: query,
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    }));

    const app = Application.start();
    app.register('lumine-modal-action', ModalActionController);

    const root = document.createElement('div');
    root.setAttribute('data-controller', 'lumine-modal-action');
    root.setAttribute('data-lumine-modal-action-transition-value', '0');
    root.setAttribute('data-lumine-modal-action-enter-class', 'ease-out');
    root.setAttribute('data-lumine-modal-action-enter-from-class', 'opacity-0');
    root.setAttribute('data-lumine-modal-action-enter-to-class', 'opacity-100');
    root.setAttribute('data-lumine-modal-action-leave-class', 'ease-in');
    root.setAttribute('data-lumine-modal-action-leave-from-class', 'opacity-100');
    root.setAttribute('data-lumine-modal-action-leave-to-class', 'opacity-0');
    root.setAttribute('data-lumine-modal-action-slide-over-class', 'slide-over');
    root.setAttribute('data-lumine-modal-action-centered-class', 'centered');

    const dialog = document.createElement('dialog');
    dialog.setAttribute('data-lumine-modal-action-target', 'dialog');
    dialog.showModal = vi.fn();
    dialog.close = vi.fn(() => {
        dialog.dispatchEvent(new Event('close'));
    });
    root.appendChild(dialog);

    const frame = document.createElement('div');
    frame.setAttribute('data-lumine-modal-action-target', 'frame');
    frame.src = '';
    root.appendChild(frame);

    const titleEl = document.createElement('span');
    titleEl.setAttribute('data-lumine-modal-action-target', 'modalTitle');
    root.appendChild(titleEl);

    const iconEl = document.createElement('span');
    iconEl.setAttribute('data-lumine-modal-action-target', 'modalIcon');
    root.appendChild(iconEl);

    const headingEl = document.createElement('p');
    headingEl.setAttribute('data-lumine-modal-action-target', 'modalHeading');
    root.appendChild(headingEl);

    const descEl = document.createElement('p');
    descEl.setAttribute('data-lumine-modal-action-target', 'modalDescription');
    root.appendChild(descEl);

    const colorBadge = document.createElement('span');
    colorBadge.setAttribute('data-lumine-modal-action-target', 'modalColorBadge');
    root.appendChild(colorBadge);

    const secondaryInput = document.createElement('input');
    secondaryInput.setAttribute('data-lumine-modal-action-target', 'secondaryActionInput');
    secondaryInput.type = 'hidden';
    root.appendChild(secondaryInput);

    document.body.appendChild(root);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        root,
        dialog,
        frame,
        titleEl,
        iconEl,
        headingEl,
        descEl,
        colorBadge,
        secondaryInput,
        flush,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_modal_action_controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('open calls showModal and sets the frame src', async () => {
        const { app, dialog, frame, flush, teardown } = mountModalAction();
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/modal/action/1', label: 'Delete' } });
        await flush();

        expect(dialog.showModal).toHaveBeenCalledOnce();
        expect(frame.src).toBe('/modal/action/1');

        teardown();
    });

    it('open sets modalTitle content', async () => {
        const { app, titleEl, flush, teardown } = mountModalAction();
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x', label: 'Archive record' } });
        await flush();

        expect(titleEl.textContent).toBe('Archive record');

        teardown();
    });

    it('open sets modalHeading and modalDescription and hides empty ones', async () => {
        const { app, headingEl, descEl, flush, teardown } = mountModalAction();
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x', heading: 'Are you sure?', description: 'This cannot be undone.' } });
        await flush();

        expect(headingEl.textContent).toBe('Are you sure?');
        expect(descEl.textContent).toBe('This cannot be undone.');
        expect(headingEl.classList.contains('hidden')).toBe(false);
        expect(descEl.classList.contains('hidden')).toBe(false);

        // Call again with empty heading to confirm it's hidden
        controller.open({ params: { url: '/x', heading: '' } });
        await flush();
        expect(headingEl.classList.contains('hidden')).toBe(true);

        teardown();
    });

    it('close calls dialog.close via leave transition', async () => {
        const { app, dialog, flush, teardown } = mountModalAction({ reduced: true });
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x' } });
        await flush();
        controller.close();
        await flush();

        expect(dialog.close).toHaveBeenCalledOnce();

        teardown();
    });

    it('onDialogClose resets frame src and innerHTML', async () => {
        const { app, frame, flush, teardown } = mountModalAction({ reduced: true });
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        frame.src = '/something';
        frame.innerHTML = '<p>content</p>';

        controller.onDialogClose();
        await flush();

        expect(frame.src).toBe('');
        expect(frame.innerHTML).toBe('');

        teardown();
    });

    it('setSecondaryAction updates secondaryActionInput value', async () => {
        const { app, secondaryInput, flush, teardown } = mountModalAction();
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.setSecondaryAction({ params: { secondaryActionName: 'publish' } });
        expect(secondaryInput.value).toBe('publish');

        controller.clearSecondaryAction();
        expect(secondaryInput.value).toBe('');

        teardown();
    });

    it('open adds centered classes and removes slideOver classes when not slide-over', async () => {
        const { app, dialog, flush, teardown } = mountModalAction();
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x', slideOver: false } });
        await flush();

        expect(dialog.classList.contains('centered')).toBe(true);
        expect(dialog.classList.contains('slide-over')).toBe(false);

        teardown();
    });

    it('open adds slideOver classes when slideOver param is truthy', async () => {
        const { app, dialog, flush, teardown } = mountModalAction();
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x', slideOver: true } });
        await flush();

        expect(dialog.classList.contains('slide-over')).toBe(true);
        expect(dialog.classList.contains('centered')).toBe(false);

        teardown();
    });

    it('backdropClick closes the modal when target is the dialog itself', async () => {
        const { app, dialog, flush, teardown } = mountModalAction({ reduced: true });
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x' } });
        await flush();

        const event = new MouseEvent('click', { bubbles: true });
        Object.defineProperty(event, 'target', { value: dialog, writable: false });
        controller.backdropClick(event);
        await flush();

        expect(dialog.close).toHaveBeenCalledOnce();

        teardown();
    });

    it('backdropClick does NOT close when clicking inside content', async () => {
        const { app, dialog, flush, teardown } = mountModalAction({ reduced: true });
        await flush();

        const controller = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-modal-action"]'),
            'lumine-modal-action'
        );

        controller.open({ params: { url: '/x' } });
        await flush();

        const inner = document.createElement('button');
        dialog.appendChild(inner);

        const event = new MouseEvent('click', { bubbles: true });
        Object.defineProperty(event, 'target', { value: inner, writable: false });
        controller.backdropClick(event);
        await flush();

        expect(dialog.close).not.toHaveBeenCalled();

        teardown();
    });
});
