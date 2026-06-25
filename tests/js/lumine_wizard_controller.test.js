import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import WizardController from '../../assets/controllers/lumine_wizard_controller.js';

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

function mountWizard({ stepCount = 3, currentStep = 0, storageKey = '' } = {}) {
    const app = Application.start();
    app.register('lumine-wizard', WizardController);

    const root = document.createElement('div');
    root.setAttribute('data-controller', 'lumine-wizard');
    root.setAttribute('data-lumine-wizard-step-count-value', String(stepCount));
    root.setAttribute('data-lumine-wizard-current-step-value', String(currentStep));
    if (storageKey) root.setAttribute('data-lumine-wizard-storage-key-value', storageKey);
    root.setAttribute('data-lumine-wizard-active-button-class', 'active');
    root.setAttribute('data-lumine-wizard-inactive-button-class', 'inactive');
    root.setAttribute('data-lumine-wizard-active-badge-class', 'badge-active');
    root.setAttribute('data-lumine-wizard-inactive-badge-class', 'badge-inactive');

    // nav buttons
    for (let i = 0; i < stepCount; i++) {
        const btn = document.createElement('button');
        btn.setAttribute('data-lumine-wizard-target', 'button');
        btn.setAttribute('data-action', 'click->lumine-wizard#goTo');
        root.appendChild(btn);
    }

    // panels
    for (let i = 0; i < stepCount; i++) {
        const panel = document.createElement('div');
        panel.setAttribute('data-lumine-wizard-target', 'panel');
        root.appendChild(panel);
    }

    const prevBtn = document.createElement('button');
    prevBtn.setAttribute('data-lumine-wizard-target', 'prevBtn');
    prevBtn.setAttribute('data-action', 'click->lumine-wizard#goPrev');
    root.appendChild(prevBtn);

    const nextBtn = document.createElement('button');
    nextBtn.setAttribute('data-lumine-wizard-target', 'nextBtn');
    nextBtn.setAttribute('data-action', 'click->lumine-wizard#goNext');
    root.appendChild(nextBtn);

    document.body.appendChild(root);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        root,
        flush,
        panels: () => root.querySelectorAll('[data-lumine-wizard-target="panel"]'),
        buttons: () => root.querySelectorAll('[data-lumine-wizard-target="button"]'),
        prevBtn,
        nextBtn,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_wizard_controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        document.body.innerHTML = '';
        // Reset hash
        history.replaceState(null, '', window.location.pathname);
    });

    it('shows only the first panel on connect', async () => {
        const { panels, flush, teardown } = mountWizard();
        await flush();

        const ps = panels();
        expect(ps[0].hidden).toBe(false);
        expect(ps[1].hidden).toBe(true);
        expect(ps[2].hidden).toBe(true);

        teardown();
    });

    it('marks first button as aria-current="step" and disables future buttons', async () => {
        const { buttons, flush, teardown } = mountWizard();
        await flush();

        const btns = buttons();
        expect(btns[0].getAttribute('aria-current')).toBe('step');
        expect(btns[1].disabled).toBe(true);
        expect(btns[2].disabled).toBe(true);

        teardown();
    });

    it('hides prevBtn on first step and nextBtn on last step', async () => {
        const { prevBtn, nextBtn, flush, teardown } = mountWizard({ stepCount: 2 });
        await flush();

        expect(prevBtn.hidden).toBe(true);
        expect(nextBtn.hidden).toBe(false);

        teardown();
    });

    it('goNext advances to the next step', async () => {
        const { panels, buttons, nextBtn, flush, teardown } = mountWizard();
        await flush();

        nextBtn.click();
        await flush();

        const ps = panels();
        expect(ps[0].hidden).toBe(true);
        expect(ps[1].hidden).toBe(false);
        expect(ps[2].hidden).toBe(true);

        const btns = buttons();
        expect(btns[1].getAttribute('aria-current')).toBe('step');

        teardown();
    });

    it('goPrev goes back to the previous step', async () => {
        const { panels, nextBtn, prevBtn, flush, teardown } = mountWizard();
        await flush();

        nextBtn.click();
        await flush();
        prevBtn.click();
        await flush();

        const ps = panels();
        expect(ps[0].hidden).toBe(false);
        expect(ps[1].hidden).toBe(true);

        teardown();
    });

    it('goNext does not advance past the last step', async () => {
        const { panels, nextBtn, flush, teardown } = mountWizard({ stepCount: 2 });
        await flush();

        nextBtn.click();
        await flush();
        nextBtn.click();
        await flush();

        const ps = panels();
        expect(ps[0].hidden).toBe(true);
        expect(ps[1].hidden).toBe(false);

        teardown();
    });

    it('goTo navigates to a visited step', async () => {
        const { panels, buttons, nextBtn, flush, teardown } = mountWizard();
        await flush();

        nextBtn.click();
        await flush();

        // Click first button to go back
        buttons()[0].click();
        await flush();

        const ps = panels();
        expect(ps[0].hidden).toBe(false);
        expect(ps[1].hidden).toBe(true);

        teardown();
    });

    it('goTo ignores clicks on future (disabled) buttons', async () => {
        const { panels, buttons, flush, teardown } = mountWizard();
        await flush();

        // Future button — should have no effect
        buttons()[2].click();
        await flush();

        const ps = panels();
        expect(ps[0].hidden).toBe(false);
        expect(ps[1].hidden).toBe(true);

        teardown();
    });

    it('jumps to first error step on connect', async () => {
        // We must mount manually because error detection happens during connect
        const app = Application.start();
        app.register('lumine-wizard', WizardController);

        const root = document.createElement('div');
        root.setAttribute('data-controller', 'lumine-wizard');
        root.setAttribute('data-lumine-wizard-step-count-value', '3');
        root.setAttribute('data-lumine-wizard-current-step-value', '0');
        root.setAttribute('data-lumine-wizard-active-button-class', 'active');
        root.setAttribute('data-lumine-wizard-inactive-button-class', 'inactive');
        root.setAttribute('data-lumine-wizard-active-badge-class', 'badge-active');
        root.setAttribute('data-lumine-wizard-inactive-badge-class', 'badge-inactive');

        for (let i = 0; i < 3; i++) {
            const btn = document.createElement('button');
            btn.setAttribute('data-lumine-wizard-target', 'button');
            root.appendChild(btn);
        }

        for (let i = 0; i < 3; i++) {
            const panel = document.createElement('div');
            panel.setAttribute('data-lumine-wizard-target', 'panel');
            if (i === 1) {
                // Second panel has an error
                const err = document.createElement('span');
                err.setAttribute('data-form-error', '');
                panel.appendChild(err);
            }
            root.appendChild(panel);
        }

        document.body.appendChild(root);
        await new Promise((r) => setTimeout(r, 0));

        const panels = root.querySelectorAll('[data-lumine-wizard-target="panel"]');
        expect(panels[0].hidden).toBe(true);
        expect(panels[1].hidden).toBe(false);

        app.stop();
        document.body.innerHTML = '';
    });
});
