import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import CollapsibleController from '../../assets/controllers/lumine_collapsible_controller.js';

// JSDOM does not implement requestAnimationFrame; polyfill before Stimulus loads.
globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);

// JSDOM does not implement window.matchMedia; stub it to return reduced=false by default.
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

function mountCollapsible({ open = 'true' } = {}) {
    const app = Application.start();
    app.register('lumine-collapsible', CollapsibleController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-collapsible');
    div.setAttribute('data-lumine-collapsible-open-value', open);
    // CSS class names passed from outside (simulating Twig data-*-class attributes — no Tailwind names).
    div.setAttribute('data-lumine-collapsible-body-hidden-class', 'hidden');
    div.setAttribute('data-lumine-collapsible-icon-rotated-class', 'rotated');
    div.setAttribute('data-lumine-collapsible-icon-transition-class', 'transitioning');
    div.setAttribute('data-lumine-collapsible-label-collapse-value', 'Collapse');
    div.setAttribute('data-lumine-collapsible-label-expand-value', 'Expand');

    const button = document.createElement('button');
    button.setAttribute('data-lumine-collapsible-target', 'button');
    button.setAttribute('data-action', 'click->lumine-collapsible#toggle');

    const body = document.createElement('div');
    body.setAttribute('data-lumine-collapsible-target', 'body');

    const icon = document.createElement('span');
    icon.setAttribute('data-lumine-collapsible-target', 'icon');

    div.appendChild(button);
    div.appendChild(body);
    div.appendChild(icon);
    document.body.appendChild(div);

    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        div,
        button,
        body,
        icon,
        flush,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_collapsible_controller', () => {
    afterEach(() => {
        vi.useRealTimers();
        document.body.innerHTML = '';
    });

    it('has a default transition value of 200ms', () => {
        expect(CollapsibleController.values.transition.default).toBe(200);
    });

    it('onTransitionEnd ignores events whose target is not the icon element', async () => {
        vi.useFakeTimers();

        const { app, div, icon, teardown } = mountCollapsible();
        // Advance by 0 ms to flush setTimeout(0) calls (Stimulus connect + rAF polyfill)
        // without triggering the cleanup timeout (transitionValue + 50 = 250 ms).
        await vi.advanceTimersByTimeAsync(0);

        // Trigger a toggle to enter the animated path.
        // #initialized is true after connect(); next toggle calls #syncDOM(true).
        const button = div.querySelector('[data-lumine-collapsible-target="button"]');
        button.click();

        // Advance by 0 ms again so the rAF polyfill callback (setTimeout 0) fires.
        await vi.advanceTimersByTimeAsync(0);

        // Icon should now have 'transitioning' class (added in animated path).
        // We do NOT advance the cleanup timeout (transitionValue + 50 ms) yet.
        expect(icon.classList.contains('transitioning')).toBe(true);

        // Dispatch a bubbled transitionend from a CHILD of icon (target !== icon).
        const child = document.createElement('span');
        icon.appendChild(child);
        const bubbledEvent = new Event('transitionend', { bubbles: true });
        Object.defineProperty(bubbledEvent, 'target', { value: child, writable: false });
        icon.dispatchEvent(bubbledEvent);

        // The guard must fire: 'transitioning' class must still be present.
        expect(icon.classList.contains('transitioning')).toBe(true);

        teardown();
    });
});
