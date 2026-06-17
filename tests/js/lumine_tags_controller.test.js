import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import TagsController from '../../assets/controllers/lumine_tags_controller.js';

async function mountTags({ removeLabel = 'Remove __tag__', value = '["Alpha"]' } = {}) {
    const app = Application.start();
    app.register('lumine-tags', TagsController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-tags');
    div.setAttribute('data-lumine-tags-remove-label-value', removeLabel);
    div.setAttribute('data-lumine-tags-pill-class', 'pill');
    div.setAttribute('data-lumine-tags-remove-btn-class', 'remove');

    const hidden = document.createElement('input');
    hidden.setAttribute('data-lumine-tags-target', 'hidden');
    hidden.value = value;

    const pills = document.createElement('div');
    pills.setAttribute('data-lumine-tags-target', 'pills');

    const input = document.createElement('input');
    input.setAttribute('data-lumine-tags-target', 'input');

    div.appendChild(hidden);
    div.appendChild(pills);
    div.appendChild(input);
    document.body.appendChild(div);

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

describe('lumine_tags_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('uses the translated remove label value for generated tag buttons', async () => {
        const { div, teardown } = await mountTags({ removeLabel: 'Supprimer __tag__' });

        const button = div.querySelector('button[data-action="click->lumine-tags#removeTag"]');

        expect(button.getAttribute('aria-label')).toBe('Supprimer Alpha');

        teardown();
    });

    it('keeps replacement-pattern characters from tag names literal', async () => {
        const { div, teardown } = await mountTags({
            removeLabel: 'Remove __tag__',
            value: '["A $& B"]',
        });

        const button = div.querySelector('button[data-action="click->lumine-tags#removeTag"]');

        expect(button.getAttribute('aria-label')).toBe('Remove A $& B');

        teardown();
    });
});
