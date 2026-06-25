import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import RepeaterController from '../../assets/controllers/lumine_repeater_controller.js';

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

async function mountRepeater({
    allowDelete = true,
    allowReorder = false,
    prototype = '<input name="rows[__name__][quantity]"><input name="rows[__name__][unitPrice]">',
    indexValue = 0,
} = {}) {
    const app = Application.start();
    app.register('lumine-repeater', RepeaterController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-repeater');
    div.setAttribute('data-prototype', prototype);
    div.setAttribute('data-lumine-repeater-index-value', String(indexValue));
    div.setAttribute('data-lumine-repeater-allow-delete-value', String(allowDelete));
    div.setAttribute('data-lumine-repeater-allow-reorder-value', String(allowReorder));

    const table = document.createElement('table');
    const tbody = document.createElement('tbody');
    tbody.setAttribute('data-lumine-repeater-target', 'rows');
    table.appendChild(tbody);

    const totalEl = document.createElement('span');
    totalEl.setAttribute('data-lumine-repeater-target', 'total');
    totalEl.textContent = '0.00';

    const addBtn = document.createElement('button');
    addBtn.type = 'button';
    addBtn.setAttribute('data-action', 'click->lumine-repeater#addRow');

    div.appendChild(table);
    div.appendChild(totalEl);
    div.appendChild(addBtn);
    document.body.appendChild(div);

    await new Promise((r) => setTimeout(r, 0));

    return {
        app,
        div,
        tbody,
        totalEl,
        addBtn,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_repeater_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('addRow appends a new table row', async () => {
        const { tbody, addBtn, teardown } = await mountRepeater();

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(tbody.querySelectorAll('tr[data-lumine-repeater-target="row"]').length).toBe(1);

        teardown();
    });

    it('addRow replaces __name__ with the current index', async () => {
        const { tbody, addBtn, teardown } = await mountRepeater();

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const input = tbody.querySelector('input[name="rows[0][quantity]"]');
        expect(input).not.toBeNull();

        teardown();
    });

    it('addRow increments index on each call', async () => {
        const { tbody, addBtn, teardown } = await mountRepeater();

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));
        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const rows = tbody.querySelectorAll('tr[data-lumine-repeater-target="row"]');
        expect(rows.length).toBe(2);

        const inputs = tbody.querySelectorAll('input[name^="rows["]');
        const names = Array.from(inputs).map((i) => i.name);
        expect(names).toContain('rows[0][quantity]');
        expect(names).toContain('rows[1][quantity]');

        teardown();
    });

    it('addRow adds delete button when allowDelete is true', async () => {
        const { tbody, addBtn, teardown } = await mountRepeater({ allowDelete: true });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const deleteBtn = tbody.querySelector('button[data-action="click->lumine-repeater#removeRow"]');
        expect(deleteBtn).not.toBeNull();

        teardown();
    });

    it('addRow omits delete button when allowDelete is false', async () => {
        const { tbody, addBtn, teardown } = await mountRepeater({ allowDelete: false });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const deleteBtn = tbody.querySelector('button[data-action="click->lumine-repeater#removeRow"]');
        expect(deleteBtn).toBeNull();

        teardown();
    });

    it('removeRow removes the correct row', async () => {
        const { tbody, addBtn, teardown } = await mountRepeater({ allowDelete: true });

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));
        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(tbody.querySelectorAll('tr').length).toBe(2);

        const firstDeleteBtn = tbody.querySelector('button[data-action="click->lumine-repeater#removeRow"]');
        firstDeleteBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(tbody.querySelectorAll('tr').length).toBe(1);

        teardown();
    });

    it('recalculates total when inputs change', async () => {
        const { tbody, addBtn, totalEl, teardown } = await mountRepeater();

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        const qtyInput = tbody.querySelector('[name$="[quantity]"]');
        const priceInput = tbody.querySelector('[name$="[unitPrice]"]');

        qtyInput.value = '3';
        priceInput.value = '10.00';

        // Trigger input event on the controller element
        qtyInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(totalEl.textContent).toBe('30.00');

        teardown();
    });

    it('total is 0 when no rows exist', async () => {
        const { totalEl, teardown } = await mountRepeater();

        expect(totalEl.textContent).toBe('0.00');

        teardown();
    });

    it('does not add row when no prototype attribute is set', async () => {
        const app = Application.start();
        app.register('lumine-repeater', RepeaterController);

        const div = document.createElement('div');
        div.setAttribute('data-controller', 'lumine-repeater');
        div.setAttribute('data-lumine-repeater-index-value', '0');
        div.setAttribute('data-lumine-repeater-allow-delete-value', 'true');
        // No data-prototype

        const table = document.createElement('table');
        const tbody = document.createElement('tbody');
        tbody.setAttribute('data-lumine-repeater-target', 'rows');
        table.appendChild(tbody);
        div.appendChild(table);

        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.setAttribute('data-action', 'click->lumine-repeater#addRow');
        div.appendChild(addBtn);

        document.body.appendChild(div);
        await new Promise((r) => setTimeout(r, 0));

        addBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(tbody.querySelectorAll('tr').length).toBe(0);

        app.stop();
        document.body.innerHTML = '';
    });
});
