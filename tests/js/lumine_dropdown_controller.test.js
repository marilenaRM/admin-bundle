import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import DropdownController from '../../assets/controllers/lumine_dropdown_controller.js';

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

async function mountDropdown({ items = ['Item 1', 'Item 2', 'Item 3'] } = {}) {
    const app = Application.start();
    app.register('lumine-dropdown', DropdownController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-dropdown');
    div.setAttribute('data-action', 'keydown->lumine-dropdown#onKeydown');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.setAttribute('data-lumine-dropdown-target', 'trigger');
    trigger.setAttribute('data-action', 'click->lumine-dropdown#toggle');

    const menu = document.createElement('div');
    menu.setAttribute('data-lumine-dropdown-target', 'menu');
    menu.setAttribute('role', 'menu');

    items.forEach((label) => {
        const item = document.createElement('a');
        item.href = '#';
        item.setAttribute('role', 'menuitem');
        item.tabIndex = -1;
        item.textContent = label;
        menu.appendChild(item);
    });

    div.appendChild(trigger);
    div.appendChild(menu);
    document.body.appendChild(div);

    await new Promise((r) => setTimeout(r, 0));

    const menuItems = Array.from(menu.querySelectorAll('[role="menuitem"]'));

    return {
        app,
        div,
        trigger,
        menu,
        menuItems,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_dropdown_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('connect hides menu and sets aria-expanded false', async () => {
        const { trigger, menu, teardown } = await mountDropdown();

        expect(menu.hasAttribute('hidden')).toBe(true);
        expect(menu.hasAttribute('inert')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');

        teardown();
    });

    it('toggle opens the menu', async () => {
        const { trigger, menu, teardown } = await mountDropdown();

        const event = new MouseEvent('click', { bubbles: true });
        trigger.dispatchEvent(event);
        await new Promise((r) => setTimeout(r, 0));

        expect(menu.hasAttribute('hidden')).toBe(false);
        expect(menu.hasAttribute('inert')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');

        teardown();
    });

    it('toggle closes the menu when already open', async () => {
        const { trigger, menu, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(menu.hasAttribute('hidden')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');

        teardown();
    });

    it('Escape key closes the menu', async () => {
        const { div, trigger, menu, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));
        expect(menu.hasAttribute('hidden')).toBe(false);

        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(menu.hasAttribute('hidden')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');

        teardown();
    });

    it('ArrowDown opens closed menu', async () => {
        const { div, menu, teardown } = await mountDropdown();

        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(menu.hasAttribute('hidden')).toBe(false);

        teardown();
    });

    it('ArrowDown moves focus to next item', async () => {
        const { div, trigger, menuItems, teardown } = await mountDropdown();

        // Open first
        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        // Focus first item (open() sets focus to first item automatically)
        // Simulate ArrowDown while first item is focused
        menuItems[0].focus();
        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(document.activeElement).toBe(menuItems[1]);

        teardown();
    });

    it('ArrowDown wraps from last item to first', async () => {
        const { div, trigger, menuItems, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        menuItems[menuItems.length - 1].focus();
        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(document.activeElement).toBe(menuItems[0]);

        teardown();
    });

    it('ArrowUp moves focus to previous item', async () => {
        const { div, trigger, menuItems, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        menuItems[1].focus();
        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowUp', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(document.activeElement).toBe(menuItems[0]);

        teardown();
    });

    it('ArrowUp wraps from first item to last', async () => {
        const { div, trigger, menuItems, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        menuItems[0].focus();
        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowUp', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(document.activeElement).toBe(menuItems[menuItems.length - 1]);

        teardown();
    });

    it('Home key moves focus to first item', async () => {
        const { div, trigger, menuItems, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        menuItems[2].focus();
        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'Home', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(document.activeElement).toBe(menuItems[0]);

        teardown();
    });

    it('End key moves focus to last item', async () => {
        const { div, trigger, menuItems, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        menuItems[0].focus();
        div.dispatchEvent(new KeyboardEvent('keydown', { key: 'End', bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(document.activeElement).toBe(menuItems[menuItems.length - 1]);

        teardown();
    });

    it('click outside closes the menu', async () => {
        const { trigger, menu, teardown } = await mountDropdown();

        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));
        expect(menu.hasAttribute('hidden')).toBe(false);

        document.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(menu.hasAttribute('hidden')).toBe(true);

        teardown();
    });
});
