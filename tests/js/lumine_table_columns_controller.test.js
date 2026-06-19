import { afterEach, describe, expect, it } from 'vitest';
import { Application } from '@hotwired/stimulus';
import TableColumnsController from '../../assets/controllers/lumine_table_columns_controller.js';

function mountTable(storageKey = 'lumine_admin.columns.product') {
    const app = Application.start();
    app.register('lumine-table-columns', TableColumnsController);

    document.body.innerHTML = `
        <div data-controller="lumine-table-columns"
             data-action="click@document->lumine-table-columns#closeOnClickOutside keydown.esc@window->lumine-table-columns#close"
             data-lumine-table-columns-storage-key-value="${storageKey}">
            <button data-lumine-table-columns-target="trigger"
                    data-action="click->lumine-table-columns#toggleMenu"
                    aria-expanded="false">Columns</button>
            <div data-lumine-table-columns-target="menu" hidden>
                <input type="checkbox" value="price" checked
                       data-lumine-table-columns-target="checkbox"
                       data-action="change->lumine-table-columns#toggleColumn">
            </div>
            <table>
                <thead><tr><th data-lumine-table-columns-target="column" data-column-name="price">Price</th></tr></thead>
                <tbody><tr><td data-lumine-table-columns-target="column" data-column-name="price">10</td></tr></tbody>
            </table>
        </div>`;

    return {
        app,
        flush: () => new Promise((resolve) => setTimeout(resolve, 0)),
        checkbox: document.querySelector('input'),
        columns: [...document.querySelectorAll('[data-column-name="price"]')],
        trigger: document.querySelector('button'),
        menu: document.querySelector('[data-lumine-table-columns-target="menu"]'),
    };
}

describe('lumine_table_columns_controller', () => {
    afterEach(() => {
        window.localStorage.clear();
        document.body.innerHTML = '';
    });

    it('restores hidden columns from resource-scoped local storage', async () => {
        window.localStorage.setItem('lumine_admin.columns.product', JSON.stringify(['price']));
        const { app, checkbox, columns, flush } = mountTable();

        await flush();

        expect(checkbox.checked).toBe(false);
        columns.forEach((column) => expect(column.hidden).toBe(true));
        app.stop();
    });

    it('toggles a column and persists the hidden names', async () => {
        const { app, checkbox, columns, flush } = mountTable();
        await flush();

        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));

        columns.forEach((column) => expect(column.hidden).toBe(true));
        expect(JSON.parse(window.localStorage.getItem('lumine_admin.columns.product'))).toEqual(['price']);
        app.stop();
    });

    it('keeps preferences isolated between resources', async () => {
        window.localStorage.setItem('lumine_admin.columns.order', JSON.stringify(['price']));
        const { app, checkbox, columns, flush } = mountTable();

        await flush();

        expect(checkbox.checked).toBe(true);
        columns.forEach((column) => expect(column.hidden).toBe(false));
        app.stop();
    });

    it('applies the preference to columns added by a live morph', async () => {
        window.localStorage.setItem('lumine_admin.columns.product', JSON.stringify(['price']));
        const { app, flush } = mountTable();
        await flush();

        const column = document.createElement('td');
        column.dataset.lumineTableColumnsTarget = 'column';
        column.dataset.columnName = 'price';
        document.querySelector('tbody tr').appendChild(column);
        await flush();

        expect(column.hidden).toBe(true);
        app.stop();
    });

    it('exposes and closes the menu accessibly', async () => {
        const { app, trigger, menu, flush } = mountTable();
        await flush();

        trigger.click();
        expect(menu.hidden).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');

        document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        expect(menu.hidden).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        app.stop();
    });
});
