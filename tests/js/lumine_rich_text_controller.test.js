import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import RichTextController from '../../assets/controllers/lumine_rich_text_controller.js';

async function mountRichText({ labels = { bold: 'Gras', italic: 'Italique' } } = {}) {
    const app = Application.start();
    app.register('lumine-rich-text', RichTextController);

    const form = document.createElement('form');
    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-rich-text');
    div.setAttribute('data-lumine-rich-text-toolbar-value', JSON.stringify(['bold', 'italic']));
    div.setAttribute('data-lumine-rich-text-labels-value', JSON.stringify(labels));
    div.setAttribute('data-lumine-rich-text-toolbar-class', 'toolbar');
    div.setAttribute('data-lumine-rich-text-editor-class', 'editor');
    div.setAttribute('data-lumine-rich-text-button-class', 'button');

    const textarea = document.createElement('textarea');
    textarea.value = '<p>Hello</p>';

    div.appendChild(textarea);
    form.appendChild(div);
    document.body.appendChild(form);

    await new Promise((resolve) => setTimeout(resolve, 0));

    return {
        app,
        div,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_rich_text_controller', () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('uses translated labels for generated toolbar button titles', async () => {
        const { div, teardown } = await mountRichText();

        const buttons = div.querySelectorAll('button');

        expect(buttons[0].title).toBe('Gras');
        expect(buttons[1].title).toBe('Italique');

        teardown();
    });
});
