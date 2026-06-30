/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['menu', 'trigger', 'checkbox', 'column'];
    static values = { storageKey: String };

    initialize() {
        this.hiddenColumns = new Set();
    }

    connect() {
        this.hiddenColumns = this.#readHiddenColumns();
        this.#syncColumns();
    }

    checkboxTargetConnected(checkbox) {
        checkbox.checked = !this.hiddenColumns.has(checkbox.value);
    }

    columnTargetConnected(column) {
        column.hidden = this.hiddenColumns.has(column.dataset.columnName);
    }

    toggleMenu(event) {
        event.stopPropagation();
        const open = this.menuTarget.hidden;
        this.menuTarget.hidden = !open;
        this.triggerTarget.setAttribute('aria-expanded', String(open));
    }

    close() {
        this.menuTarget.hidden = true;
        this.triggerTarget.setAttribute('aria-expanded', 'false');
    }

    closeOnClickOutside(event) {
        if (this.menuTarget.hidden || this.menuTarget.contains(event.target) || this.triggerTarget.contains(event.target)) return;

        this.close();
    }

    toggleColumn(event) {
        const name = event.currentTarget.value;

        if (event.currentTarget.checked) {
            this.hiddenColumns.delete(name);
        } else {
            this.hiddenColumns.add(name);
        }

        this.#writeHiddenColumns();
        this.#syncColumns();
    }

    #syncColumns() {
        this.checkboxTargets.forEach((checkbox) => {
            checkbox.checked = !this.hiddenColumns.has(checkbox.value);
        });

        this.columnTargets.forEach((column) => {
            column.hidden = this.hiddenColumns.has(column.dataset.columnName);
        });
    }

    #readHiddenColumns() {
        try {
            const value = JSON.parse(window.localStorage.getItem(this.storageKeyValue) ?? '[]');

            return new Set(Array.isArray(value) ? value.filter((name) => typeof name === 'string') : []);
        } catch {
            return new Set();
        }
    }

    #writeHiddenColumns() {
        try {
            window.localStorage.setItem(this.storageKeyValue, JSON.stringify([...this.hiddenColumns]));
        } catch {
            // The current DOM state remains usable when storage is unavailable.
        }
    }
}