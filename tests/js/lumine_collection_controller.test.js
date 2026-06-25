import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import CollectionController from '../../assets/controllers/lumine_collection_controller.js';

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

async function mountCollection({
    prototype = '<input name="items[__name__][label]">',
    allowDelete = true,
    indexValue = 0,
} = {}) {
    const app = Application.start();
    app.register('lumine-collection', CollectionController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-collection');
    div.setAttribute('data-prototype', prototype);
    div.setAttribute('data-lumine-collection-index-value', String(indexValue));
    div.setAttribute('data-lumine-collection-allow-delete-value', String(allowDelete));

    const ul = document.createElement('ul');
    ul.setAttribute('data-lumine-collection-target', 'entries');
    div.appendChild(ul);

    const addBtn = document.createElement('button');
    addBtn.type = 'button';
    addBtn.setAttribute('data-action', 'click->lumine-collection#addEntry');
    div.appendChild(addBtn);

    document.body.appendChild(div);
    await new Promise((r) => setTimeout(r, 0));

    return {
        app,
        div,
        ul,
        addBtn,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_collection_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('addEntry appends a new entry to the entries list', async () => {
        const { ul, addBtn, teardown } = await mountCollection();

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(ul.querySelectorAll('li').length).toBe(1);

        teardown();
    });

    it('addEntry replaces __name__ with incrementing index', async () => {
        const { ul, addBtn, teardown } = await mountCollection();

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));
        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const inputs = ul.querySelectorAll('input');
        expect(inputs[0].name).toBe('items[0][label]');
        expect(inputs[1].name).toBe('items[1][label]');

        teardown();
    });

    it('addEntry includes delete button when allowDelete is true', async () => {
        const { ul, addBtn, teardown } = await mountCollection({ allowDelete: true });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const deleteBtn = ul.querySelector('button[data-action="click->lumine-collection#removeEntry"]');
        expect(deleteBtn).not.toBeNull();

        teardown();
    });

    it('addEntry omits delete button when allowDelete is false', async () => {
        const { ul, addBtn, teardown } = await mountCollection({ allowDelete: false });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const deleteBtn = ul.querySelector('button[data-action="click->lumine-collection#removeEntry"]');
        expect(deleteBtn).toBeNull();

        teardown();
    });

    it('removeEntry removes the li from the list', async () => {
        const { ul, addBtn, teardown } = await mountCollection({ allowDelete: true });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));
        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(ul.querySelectorAll('li').length).toBe(2);

        const firstDeleteBtn = ul.querySelector('button[data-action="click->lumine-collection#removeEntry"]');
        firstDeleteBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(ul.querySelectorAll('li').length).toBe(1);

        teardown();
    });

    it('addEntry continues indexing from initial indexValue', async () => {
        const { ul, addBtn, teardown } = await mountCollection({ indexValue: 5 });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const input = ul.querySelector('input');
        expect(input.name).toBe('items[5][label]');

        teardown();
    });

    it('does not add entry when no prototype attribute is set', async () => {
        const app = Application.start();
        app.register('lumine-collection', CollectionController);

        const div = document.createElement('div');
        div.setAttribute('data-controller', 'lumine-collection');
        div.setAttribute('data-lumine-collection-index-value', '0');
        div.setAttribute('data-lumine-collection-allow-delete-value', 'true');
        // No data-prototype

        const ul = document.createElement('ul');
        ul.setAttribute('data-lumine-collection-target', 'entries');
        div.appendChild(ul);

        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.setAttribute('data-action', 'click->lumine-collection#addEntry');
        div.appendChild(addBtn);

        document.body.appendChild(div);
        await new Promise((r) => setTimeout(r, 0));

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(ul.querySelectorAll('li').length).toBe(0);

        app.stop();
        document.body.innerHTML = '';
    });
});
