import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import AutocompleteController from '../../assets/controllers/lumine_autocomplete_controller.js';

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

function mockFetchWith(results) {
    return vi.fn().mockResolvedValue({
        ok: true,
        json: () => Promise.resolve({ results }),
    });
}

function mountAutocomplete({ multiple = false, initial = '', debounce = 0 } = {}) {
    const app = Application.start();
    app.register('lumine-autocomplete', AutocompleteController);

    const root = document.createElement('div');
    root.setAttribute('data-controller', 'lumine-autocomplete');
    root.setAttribute('data-lumine-autocomplete-url-value', '/autocomplete');
    root.setAttribute('data-lumine-autocomplete-multiple-value', multiple ? 'true' : 'false');
    root.setAttribute('data-lumine-autocomplete-min-chars-value', '1');
    root.setAttribute('data-lumine-autocomplete-debounce-value', String(debounce));
    if (initial) root.setAttribute('data-lumine-autocomplete-initial-value', initial);
    root.setAttribute('data-lumine-autocomplete-no-results-label', 'No results');
    root.setAttribute('data-lumine-autocomplete-remove-label', 'Remove __item__');

    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.setAttribute('data-lumine-autocomplete-target', 'hidden');
    root.appendChild(hidden);

    const input = document.createElement('input');
    input.type = 'text';
    input.setAttribute('data-lumine-autocomplete-target', 'input');
    input.setAttribute('data-action', 'input->lumine-autocomplete#onInput keydown->lumine-autocomplete#onKeydown focusout->lumine-autocomplete#onFocusOut');
    root.appendChild(input);

    const dropdown = document.createElement('ul');
    dropdown.setAttribute('data-lumine-autocomplete-target', 'dropdown');
    dropdown.classList.add('hidden');
    root.appendChild(dropdown);

    const pills = document.createElement('div');
    pills.setAttribute('data-lumine-autocomplete-target', 'pills');
    root.appendChild(pills);

    document.body.appendChild(root);

    // Wait for Stimulus to initialize
    const flush = () => new Promise((r) => setTimeout(r, 0));

    return {
        app,
        root,
        hidden,
        input,
        dropdown,
        pills,
        flush,
        controller: () => app.getControllerForElementAndIdentifier(root, 'lumine-autocomplete'),
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
            delete globalThis.fetch;
        },
    };
}

describe('lumine_autocomplete_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
        delete globalThis.fetch;
        vi.restoreAllMocks();
    });

    it('initializes text input from initial single value on connect', async () => {
        const { input, flush, teardown } = mountAutocomplete({
            initial: JSON.stringify([{ id: '5', label: 'Alice' }]),
        });
        await flush();

        expect(input.value).toBe('Alice');

        teardown();
    });

    it('initializes pills from initial multiple values on connect', async () => {
        const { pills, flush, teardown } = mountAutocomplete({
            multiple: true,
            initial: JSON.stringify([{ id: '1', label: 'Alpha' }, { id: '2', label: 'Beta' }]),
        });
        await flush();

        expect(pills.querySelectorAll('span').length).toBe(2);
        expect(pills.textContent).toContain('Alpha');
        expect(pills.textContent).toContain('Beta');

        teardown();
    });

    it('shows dropdown with results after search', async () => {
        globalThis.fetch = mockFetchWith([
            { id: '1', label: 'Apple' },
            { id: '2', label: 'Apricot' },
        ]);

        const { controller, input, dropdown, flush, teardown } = mountAutocomplete();
        await flush();

        // Call #search directly via onInput simulation (debounce=0)
        input.value = 'ap';
        // Trigger the search directly on the controller to avoid debounce timing
        await controller()['#search']?.('ap') ?? (input.dispatchEvent(new Event('input', { bubbles: true })), await flush());

        // Give fetch time to resolve
        await new Promise((r) => setTimeout(r, 10));

        expect(dropdown.classList.contains('hidden')).toBe(false);
        expect(dropdown.querySelectorAll('[role="option"]').length).toBe(2);
        expect(dropdown.textContent).toContain('Apple');
        expect(dropdown.textContent).toContain('Apricot');
        expect(input.getAttribute('aria-expanded')).toBe('true');

        teardown();
    });

    it('shows "No results" when fetch returns empty array', async () => {
        globalThis.fetch = mockFetchWith([]);

        const { controller, input, dropdown, flush, teardown } = mountAutocomplete();
        await flush();

        input.value = 'xyz';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        expect(dropdown.textContent).toContain('No results');

        teardown();
    });

    it('select via controller method sets hidden and input values in single mode', async () => {
        globalThis.fetch = mockFetchWith([{ id: '7', label: 'Cherry' }]);

        const { app, input, hidden, dropdown, flush, teardown } = mountAutocomplete();
        await flush();

        input.value = 'che';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        const option = dropdown.querySelector('[role="option"]');
        ctrl.select({ currentTarget: option });
        await flush();

        expect(input.value).toBe('Cherry');
        expect(hidden.value).toBe('7');
        expect(dropdown.classList.contains('hidden')).toBe(true);

        teardown();
    });

    it('select in multiple mode adds a pill and sets hidden as JSON array', async () => {
        globalThis.fetch = mockFetchWith([{ id: '10', label: 'Mango' }]);

        const { app, input, hidden, dropdown, pills, flush, teardown } = mountAutocomplete({ multiple: true });
        await flush();

        input.value = 'ma';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        const option = dropdown.querySelector('[role="option"]');
        ctrl.select({ currentTarget: option });
        await flush();

        expect(hidden.value).toBe('["10"]');
        expect(pills.textContent).toContain('Mango');

        teardown();
    });

    it('select in multiple mode clears input text after selection', async () => {
        globalThis.fetch = mockFetchWith([{ id: '11', label: 'Papaya' }]);

        const { app, input, dropdown, flush, teardown } = mountAutocomplete({ multiple: true });
        await flush();

        input.value = 'pap';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        const option = dropdown.querySelector('[role="option"]');
        ctrl.select({ currentTarget: option });
        await flush();

        expect(input.value).toBe('');

        teardown();
    });

    it('removeSelected removes pill and updates hidden value', async () => {
        const { app, hidden, pills, flush, teardown } = mountAutocomplete({
            multiple: true,
            initial: JSON.stringify([{ id: '1', label: 'Alpha' }, { id: '2', label: 'Beta' }]),
        });
        await flush();

        expect(pills.querySelectorAll('span').length).toBe(2);

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        const firstRemoveBtn = pills.querySelector('[data-id="1"]');
        ctrl.removeSelected({ currentTarget: firstRemoveBtn });
        await flush();

        expect(JSON.parse(hidden.value)).toEqual(['2']);
        expect(pills.querySelectorAll('span').length).toBe(1);
        expect(pills.textContent).toContain('Beta');
        expect(pills.textContent).not.toContain('Alpha');

        teardown();
    });

    it('removeSelected aria-label uses localized pattern', async () => {
        const { pills, flush, teardown } = mountAutocomplete({
            multiple: true,
            initial: JSON.stringify([{ id: '3', label: 'Gamma' }]),
        });
        await flush();

        const removeBtn = pills.querySelector('[data-id="3"]');
        expect(removeBtn.getAttribute('aria-label')).toBe('Remove Gamma');

        teardown();
    });

    it('Escape key closes the dropdown', async () => {
        globalThis.fetch = mockFetchWith([{ id: '1', label: 'Dog' }]);

        const { app, input, dropdown, flush, teardown } = mountAutocomplete();
        await flush();

        input.value = 'do';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        expect(dropdown.classList.contains('hidden')).toBe(false);

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        ctrl.onKeydown(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await flush();

        expect(dropdown.classList.contains('hidden')).toBe(true);
        expect(input.getAttribute('aria-expanded')).toBe('false');

        teardown();
    });

    it('ArrowDown focuses first option when dropdown is open', async () => {
        globalThis.fetch = mockFetchWith([{ id: '1', label: 'Cat' }, { id: '2', label: 'Dog' }]);

        const { app, input, dropdown, flush, teardown } = mountAutocomplete();
        await flush();

        input.value = 'c';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        const firstOption = dropdown.querySelectorAll('[role="option"]')[0];
        firstOption.focus = vi.fn();

        const event = new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true });
        const preventDefaultSpy = vi.spyOn(event, 'preventDefault');
        ctrl.onKeydown(event);

        expect(preventDefaultSpy).toHaveBeenCalled();
        expect(firstOption.focus).toHaveBeenCalled();

        teardown();
    });

    it('ArrowUp focuses last option when dropdown is open', async () => {
        globalThis.fetch = mockFetchWith([{ id: '1', label: 'Cat' }, { id: '2', label: 'Dog' }]);

        const { app, input, dropdown, flush, teardown } = mountAutocomplete();
        await flush();

        input.value = 'c';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        const options = dropdown.querySelectorAll('[role="option"]');
        const lastOption = options[options.length - 1];
        lastOption.focus = vi.fn();

        const event = new KeyboardEvent('keydown', { key: 'ArrowUp', bubbles: true });
        ctrl.onKeydown(event);

        expect(lastOption.focus).toHaveBeenCalled();

        teardown();
    });

    it('does not trigger fetch when query length is below minChars (and > 0)', async () => {
        // minChars = 2 for this test
        const app = Application.start();
        app.register('lumine-autocomplete', AutocompleteController);

        const root = document.createElement('div');
        root.setAttribute('data-controller', 'lumine-autocomplete');
        root.setAttribute('data-lumine-autocomplete-url-value', '/ac');
        root.setAttribute('data-lumine-autocomplete-min-chars-value', '2');
        root.setAttribute('data-lumine-autocomplete-debounce-value', '0');
        root.setAttribute('data-lumine-autocomplete-multiple-value', 'false');

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.setAttribute('data-lumine-autocomplete-target', 'hidden');
        root.appendChild(hidden);

        const input = document.createElement('input');
        input.type = 'text';
        input.setAttribute('data-lumine-autocomplete-target', 'input');
        root.appendChild(input);

        const dropdown = document.createElement('ul');
        dropdown.setAttribute('data-lumine-autocomplete-target', 'dropdown');
        dropdown.classList.add('hidden');
        root.appendChild(dropdown);

        document.body.appendChild(root);

        const fetchMock = vi.fn();
        globalThis.fetch = fetchMock;

        await new Promise((r) => setTimeout(r, 0));

        const ctrl = app.getControllerForElementAndIdentifier(root, 'lumine-autocomplete');

        // Query 'a' has length 1, which is < minChars (2) and > 0 → should NOT fetch
        input.value = 'a';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 20));

        expect(fetchMock).not.toHaveBeenCalled();
        expect(dropdown.classList.contains('hidden')).toBe(true);

        app.stop();
        document.body.innerHTML = '';
        delete globalThis.fetch;
    });

    it('selectFromInlineCreate adds item in multiple mode', async () => {
        const { app, hidden, pills, flush, teardown } = mountAutocomplete({ multiple: true });
        await flush();

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        ctrl.selectFromInlineCreate({ id: 99, label: 'New Tag' });
        await flush();

        expect(hidden.value).toBe('["99"]');
        expect(pills.textContent).toContain('New Tag');

        teardown();
    });

    it('selectFromInlineCreate sets single value in single mode', async () => {
        const { app, hidden, input, flush, teardown } = mountAutocomplete({ multiple: false });
        await flush();

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        ctrl.selectFromInlineCreate({ id: 42, label: 'Fresh Item' });
        await flush();

        expect(hidden.value).toBe('42');
        expect(input.value).toBe('Fresh Item');

        teardown();
    });

    it('selectFromInlineCreate does not add duplicate in multiple mode', async () => {
        const { app, hidden, flush, teardown } = mountAutocomplete({
            multiple: true,
            initial: JSON.stringify([{ id: '5', label: 'Existing' }]),
        });
        await flush();

        const ctrl = app.getControllerForElementAndIdentifier(
            document.querySelector('[data-controller="lumine-autocomplete"]'),
            'lumine-autocomplete'
        );

        ctrl.selectFromInlineCreate({ id: 5, label: 'Existing' });
        await flush();

        // Should still be only one item
        expect(JSON.parse(hidden.value)).toEqual(['5']);

        teardown();
    });
});
