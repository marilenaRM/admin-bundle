import { describe, it, expect, afterEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import NotificationsController from '../../assets/controllers/lumine_notifications_controller.js';

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn(() => ({ matches: false })),
});

async function mount({ unreadCount = 0, emptyLabel = 'No notifications' } = {}) {
    const app = Application.start();
    app.register('lumine-notifications', NotificationsController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-notifications');
    div.setAttribute('data-lumine-notifications-mark-read-url-value', '/notifications/mark-read');
    div.setAttribute('data-lumine-notifications-clear-url-value', '/notifications/clear');
    div.setAttribute('data-lumine-notifications-csrf-token-value', 'test-csrf-token');
    div.setAttribute('data-lumine-notifications-unread-count-value', String(unreadCount));
    div.setAttribute('data-empty-label', emptyLabel);

    const trigger = document.createElement('button');
    trigger.setAttribute('data-lumine-notifications-target', 'trigger');
    trigger.setAttribute('aria-expanded', 'false');

    const badge = document.createElement('span');
    badge.setAttribute('data-lumine-notifications-target', 'badge');

    const panel = document.createElement('div');
    panel.setAttribute('data-lumine-notifications-target', 'panel');

    const list = document.createElement('ul');
    list.setAttribute('data-lumine-notifications-target', 'list');

    const item1 = document.createElement('li');
    item1.setAttribute('data-lumine-notifications-target', 'item');
    item1.innerHTML = '<span class="rounded-full" aria-hidden="true"></span><span>Notification 1</span>';
    list.appendChild(item1);

    panel.appendChild(list);
    div.appendChild(trigger);
    div.appendChild(badge);
    div.appendChild(panel);
    document.body.appendChild(div);

    await new Promise((resolve) => setTimeout(resolve, 0));

    const controller = app.getControllerForElementAndIdentifier(div, 'lumine-notifications');

    return { app, div, trigger, badge, panel, list, item1, controller, teardown: () => { app.stop(); document.body.innerHTML = ''; } };
}

describe('lumine_notifications_controller', () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('connect() hides and inerts the panel and sets aria-expanded=false on trigger', async () => {
        const { trigger, panel, teardown } = await mount();

        expect(panel.hasAttribute('hidden')).toBe(true);
        expect(panel.hasAttribute('inert')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');

        teardown();
    });

    it('connect() shows badge when unreadCount > 0', async () => {
        const { badge, teardown } = await mount({ unreadCount: 3 });

        expect(badge.hasAttribute('hidden')).toBe(false);
        expect(badge.textContent).toBe('3');

        teardown();
    });

    it('connect() hides badge when unreadCount is 0', async () => {
        const { badge, teardown } = await mount({ unreadCount: 0 });

        expect(badge.hasAttribute('hidden')).toBe(true);

        teardown();
    });

    it('toggle() opens the panel and sets aria-expanded=true', async () => {
        const { trigger, panel, controller, teardown } = await mount();

        const event = { stopPropagation: vi.fn() };
        controller.toggle(event);

        expect(event.stopPropagation).toHaveBeenCalled();
        expect(panel.hasAttribute('hidden')).toBe(false);
        expect(panel.hasAttribute('inert')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');

        teardown();
    });

    it('toggle() closes the panel when already open', async () => {
        const { trigger, panel, controller, teardown } = await mount();

        const event = { stopPropagation: vi.fn() };
        controller.toggle(event);
        controller.toggle(event);

        expect(panel.hasAttribute('hidden')).toBe(true);
        expect(panel.hasAttribute('inert')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');

        teardown();
    });

    it('click outside closes open panel', async () => {
        const { trigger, panel, controller, teardown } = await mount();

        const event = { stopPropagation: vi.fn() };
        controller.toggle(event);
        expect(panel.hasAttribute('hidden')).toBe(false);

        // Click outside the component
        const outside = document.createElement('button');
        document.body.appendChild(outside);
        document.dispatchEvent(new MouseEvent('click', { bubbles: true, target: outside }));

        // The click listener checks target outside #srcElement
        const outsideEvent = new MouseEvent('click', { bubbles: true });
        Object.defineProperty(outsideEvent, 'target', { value: outside, configurable: true });
        document.dispatchEvent(outsideEvent);

        expect(panel.hasAttribute('hidden')).toBe(true);

        teardown();
    });

    it('click inside does not close open panel', async () => {
        const { div, panel, controller, teardown } = await mount();

        const event = { stopPropagation: vi.fn() };
        controller.toggle(event);

        const insideEvent = new MouseEvent('click', { bubbles: true });
        Object.defineProperty(insideEvent, 'target', { value: div, configurable: true });
        document.dispatchEvent(insideEvent);

        expect(panel.hasAttribute('hidden')).toBe(false);

        teardown();
    });

    it('markAllRead() resets unreadCount and hides badge', async () => {
        const { badge, item1, controller, teardown } = await mount({ unreadCount: 2 });

        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true }));

        await controller.markAllRead();

        expect(badge.hasAttribute('hidden')).toBe(true);
        expect(badge.textContent).toBe('');
        expect(item1.classList.contains('opacity-60')).toBe(true);

        teardown();
    });

    it('clear() empties the list and adds empty state element', async () => {
        const { list, controller, teardown } = await mount({ unreadCount: 1, emptyLabel: 'All clear!' });

        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true }));

        await controller.clear();

        expect(list.querySelectorAll('li').length).toBe(1);
        const span = list.querySelector('span');
        expect(span.textContent).toBe('All clear!');

        teardown();
    });
});
