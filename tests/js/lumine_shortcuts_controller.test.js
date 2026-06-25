import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ShortcutsController from '../../assets/controllers/lumine_shortcuts_controller.js';

async function mount() {
    const app = Application.start();
    app.register('lumine-shortcuts', ShortcutsController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-shortcuts');

    const trigger1 = document.createElement('button');
    trigger1.setAttribute('data-lumine-shortcuts-target', 'trigger');
    trigger1.setAttribute('data-lumine-shortcuts-key', 'n');

    const trigger2 = document.createElement('button');
    trigger2.setAttribute('data-lumine-shortcuts-target', 'trigger');
    trigger2.setAttribute('data-lumine-shortcuts-key', 'ctrl+k');

    const trigger3 = document.createElement('button');
    trigger3.setAttribute('data-lumine-shortcuts-target', 'trigger');
    trigger3.setAttribute('data-lumine-shortcuts-key', 'shift+?');

    div.appendChild(trigger1);
    div.appendChild(trigger2);
    div.appendChild(trigger3);
    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    return {
        app,
        div,
        trigger1,
        trigger2,
        trigger3,
        teardown: () => { app.stop(); document.body.innerHTML = ''; },
    };
}

function keydown(key, modifiers = {}) {
    return new KeyboardEvent('keydown', {
        key,
        ctrlKey: modifiers.ctrlKey ?? false,
        metaKey: modifiers.metaKey ?? false,
        altKey: modifiers.altKey ?? false,
        shiftKey: modifiers.shiftKey ?? false,
        bubbles: true,
    });
}

describe('lumine_shortcuts_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('single-key shortcut triggers click on matching trigger', async () => {
        const { trigger1, teardown } = await mount();

        const clicked = vi.fn();
        trigger1.addEventListener('click', clicked);

        document.dispatchEvent(keydown('n'));

        expect(clicked).toHaveBeenCalledOnce();

        teardown();
    });

    it('ctrl+key shortcut triggers the matching trigger', async () => {
        const { trigger2, teardown } = await mount();

        const clicked = vi.fn();
        trigger2.addEventListener('click', clicked);

        document.dispatchEvent(keydown('k', { ctrlKey: true }));

        expect(clicked).toHaveBeenCalledOnce();

        teardown();
    });

    it('shift+key shortcut triggers the matching trigger', async () => {
        const { trigger3, teardown } = await mount();

        const clicked = vi.fn();
        trigger3.addEventListener('click', clicked);

        document.dispatchEvent(keydown('?', { shiftKey: true }));

        expect(clicked).toHaveBeenCalledOnce();

        teardown();
    });

    it('unregistered key does not trigger any click', async () => {
        const { trigger1, trigger2, teardown } = await mount();

        const clicked1 = vi.fn();
        const clicked2 = vi.fn();
        trigger1.addEventListener('click', clicked1);
        trigger2.addEventListener('click', clicked2);

        document.dispatchEvent(keydown('z'));

        expect(clicked1).not.toHaveBeenCalled();
        expect(clicked2).not.toHaveBeenCalled();

        teardown();
    });

    it('ignores shortcuts when focus is in an INPUT', async () => {
        const { trigger1, teardown } = await mount();

        const clicked = vi.fn();
        trigger1.addEventListener('click', clicked);

        const input = document.createElement('input');
        document.body.appendChild(input);
        input.focus();

        document.dispatchEvent(keydown('n'));

        expect(clicked).not.toHaveBeenCalled();

        teardown();
    });

    it('ignores shortcuts when focus is in a TEXTAREA', async () => {
        const { trigger1, teardown } = await mount();

        const clicked = vi.fn();
        trigger1.addEventListener('click', clicked);

        const textarea = document.createElement('textarea');
        document.body.appendChild(textarea);
        textarea.focus();

        document.dispatchEvent(keydown('n'));

        expect(clicked).not.toHaveBeenCalled();

        teardown();
    });

    it('ignores shortcuts when focus is in a SELECT', async () => {
        const { trigger1, teardown } = await mount();

        const clicked = vi.fn();
        trigger1.addEventListener('click', clicked);

        const select = document.createElement('select');
        document.body.appendChild(select);
        select.focus();

        document.dispatchEvent(keydown('n'));

        expect(clicked).not.toHaveBeenCalled();

        teardown();
    });

    it('removes keydown listener on disconnect', async () => {
        const { trigger1, app, div } = await mount();

        const clicked = vi.fn();
        trigger1.addEventListener('click', clicked);

        // Disconnect the controller by removing the element from DOM
        document.body.removeChild(div);
        await new Promise((resolve) => setTimeout(resolve, 0));

        document.dispatchEvent(keydown('n'));

        expect(clicked).not.toHaveBeenCalled();

        app.stop();
        document.body.innerHTML = '';
    });
});
