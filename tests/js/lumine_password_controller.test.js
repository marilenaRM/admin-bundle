import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import PasswordController from '../../assets/controllers/lumine_password_controller.js';

async function mountPassword({ showLabel = 'Afficher', hideLabel = 'Masquer' } = {}) {
    const app = Application.start();
    app.register('lumine-password', PasswordController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-password');
    div.setAttribute('data-lumine-password-show-label-value', showLabel);
    div.setAttribute('data-lumine-password-hide-label-value', hideLabel);

    const input = document.createElement('input');
    input.type = 'password';
    input.setAttribute('data-lumine-password-target', 'input');

    const button = document.createElement('button');
    button.setAttribute('data-lumine-password-target', 'toggle');
    button.setAttribute('data-action', 'click->lumine-password#toggle');

    div.appendChild(input);
    div.appendChild(button);
    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    return {
        app,
        input,
        button,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_password_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('uses translated labels when toggling password visibility', async () => {
        const { input, button, teardown } = await mountPassword();

        button.click();
        expect(input.type).toBe('text');
        expect(button.getAttribute('aria-label')).toBe('Masquer');

        button.click();
        expect(input.type).toBe('password');
        expect(button.getAttribute('aria-label')).toBe('Afficher');

        teardown();
    });
});
