/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['hidden', 'input', 'dropdown', 'pills'];
    static values = {
        url: String,
        multiple: { type: Boolean, default: false },
        minChars: { type: Number, default: 1 },
        debounce: { type: Number, default: 300 },
        initial: { type: String, default: '' },
    };

    #selected = [];
    #debounceTimer = null;
    #open = false;

    connect() {
        if (this.initialValue) {
            try {
                this.#selected = JSON.parse(this.initialValue);
                if (!Array.isArray(this.#selected)) this.#selected = [];
            } catch {
                this.#selected = [];
            }
        }
        this.#render();
    }

    disconnect() {
        clearTimeout(this.#debounceTimer);
    }

    onInput(event) {
        if (event.target !== this.inputTarget) return;
        clearTimeout(this.#debounceTimer);
        const q = event.target.value;
        this.#debounceTimer = setTimeout(() => this.#search(q), this.debounceValue);
    }

    onKeydown(event) {
        if (event.key === 'Escape') {
            this.#closeDropdown();
            return;
        }
        if (!this.#open) return;
        const options = this.dropdownTarget.querySelectorAll('[role="option"]');
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            options[0]?.focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            options[options.length - 1]?.focus();
        }
    }

    onFocusOut() {
        setTimeout(() => this.#closeDropdown(), 150);
    }

    select(event) {
        const { id, label } = event.currentTarget.dataset;
        if (this.multipleValue) {
            if (!this.#selected.find(s => s.id === id)) {
                this.#selected.push({ id, label });
            }
            this.inputTarget.value = '';
            this.#sync();
            this.#renderPills();
        } else {
            this.#selected = [{ id, label }];
            this.inputTarget.value = label;
            this.#sync();
        }
        this.#closeDropdown();
    }

    removeSelected(event) {
        const { id } = event.currentTarget.dataset;
        this.#selected = this.#selected.filter(s => s.id !== id);
        this.#sync();
        this.#renderPills();
    }

    async #search(q) {
        if (q.length < this.minCharsValue && q.length > 0) {
            this.#closeDropdown();
            return;
        }
        const url = `${this.urlValue}?q=${encodeURIComponent(q)}`;
        let response;
        try {
            response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        } catch {
            return;
        }
        if (!response.ok) return;
        const { results } = await response.json();
        this.dropdownTarget.innerHTML = '';
        if (results.length === 0) {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 text-sm text-gray-400 dark:text-gray-500';
            li.setAttribute('role', 'option');
            li.setAttribute('aria-disabled', 'true');
            li.textContent = this.element.dataset.lumineAutocompleteNoResultsLabel ?? 'No results';
            this.dropdownTarget.appendChild(li);
        } else {
            results.forEach(r => {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.setAttribute('tabindex', '-1');
                li.setAttribute('data-action', 'click->lumine-autocomplete#select keydown.enter->lumine-autocomplete#select');
                li.setAttribute('data-id', r.id);
                li.setAttribute('data-label', r.label);
                li.className = 'px-3 py-2 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700 text-sm text-gray-900 dark:text-white focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-700';
                li.textContent = r.label;
                this.dropdownTarget.appendChild(li);
            });
        }
        this.dropdownTarget.classList.remove('hidden');
        this.inputTarget.setAttribute('aria-expanded', 'true');
        this.#open = true;
    }

    #closeDropdown() {
        this.dropdownTarget.classList.add('hidden');
        this.inputTarget.setAttribute('aria-expanded', 'false');
        this.#open = false;
    }

    #sync() {
        if (this.multipleValue) {
            this.hiddenTarget.value = JSON.stringify(this.#selected.map(s => s.id));
        } else {
            this.hiddenTarget.value = this.#selected[0]?.id ?? '';
        }
    }

    #render() {
        if (!this.multipleValue) {
            this.inputTarget.value = this.#selected[0]?.label ?? '';
        }
        this.#renderPills();
    }

    #renderPills() {
        if (!this.hasPillsTarget) return;
        this.pillsTarget.innerHTML = '';
        this.#selected.forEach(s => {
            const span = document.createElement('span');
            span.className = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200';
            span.appendChild(document.createTextNode(s.label));
            const removeLabel = (this.element.dataset.lumineAutocompleteRemoveLabel ?? 'Remove __item__').replace('__item__', s.label);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-action', 'click->lumine-autocomplete#removeSelected');
            btn.setAttribute('data-id', s.id);
            btn.setAttribute('aria-label', removeLabel);
            btn.className = 'ml-0.5 text-indigo-500 hover:text-indigo-700 dark:text-indigo-400 focus:outline-none';
            btn.textContent = '×';
            span.appendChild(btn);
            this.pillsTarget.appendChild(span);
        });
    }

    selectFromInlineCreate({ id, label }) {
        const sid = String(id);
        if (this.multipleValue) {
            if (!this.#selected.find(s => s.id === sid)) {
                this.#selected.push({ id: sid, label });
                this.#renderPills();
            }
        } else {
            this.#selected = [{ id: sid, label }];
            this.inputTarget.value = label;
        }
        this.#sync();
        if (this.hasDropdownTarget) {
            this.dropdownTarget.hidden = true;
        }
    }
}