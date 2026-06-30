/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['trigger', 'menu'];
    static values = { transition: { type: Number, default: 150 } };

    #open = false;
    #leaving = false;
    #onClickOutside = null;

    connect() {
        this.#onClickOutside = (e) => this.#handleClickOutside(e);
        document.addEventListener('click', this.#onClickOutside);

        this.menuTarget.setAttribute('hidden', '');
        this.menuTarget.setAttribute('inert', '');
        this.triggerTarget.setAttribute('aria-expanded', 'false');
    }

    disconnect() {
        document.removeEventListener('click', this.#onClickOutside);
    }

    toggle(event) {
        event.preventDefault();
        this.#open ? this.close() : this.open();
    }

    open() {
        this.#open = true;
        this.menuTarget.removeAttribute('hidden');
        this.menuTarget.removeAttribute('inert');
        this.triggerTarget.setAttribute('aria-expanded', 'true');

        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.menuTarget.classList.add('opacity-100');
        }

        const items = this.#getMenuItems();
        if (items.length > 0) {
            items[0].focus();
        }
    }

    close() {
        if (this.#leaving) return;
        this.#leaving = true;

        this.#open = false;
        this.triggerTarget.setAttribute('aria-expanded', 'false');
        this.menuTarget.setAttribute('hidden', '');
        this.menuTarget.setAttribute('inert', '');
        this.menuTarget.classList.remove('opacity-100');

        this.#leaving = false;

        this.triggerTarget.focus();
    }

    onKeydown(event) {
        const items = this.#getMenuItems();
        const current = document.activeElement;
        const currentIndex = items.indexOf(current);

        switch (event.key) {
            case 'Escape':
                event.preventDefault();
                this.close();
                this.triggerTarget.focus();
                break;

            case 'ArrowDown':
                event.preventDefault();
                if (!this.#open) {
                    this.open();
                } else if (items.length > 0) {
                    const next = currentIndex < items.length - 1 ? currentIndex + 1 : 0;
                    items[next].focus();
                }
                break;

            case 'ArrowUp':
                event.preventDefault();
                if (this.#open && items.length > 0) {
                    const prev = currentIndex > 0 ? currentIndex - 1 : items.length - 1;
                    items[prev].focus();
                }
                break;

            case 'Home':
                event.preventDefault();
                if (this.#open && items.length > 0) {
                    items[0].focus();
                }
                break;

            case 'End':
                event.preventDefault();
                if (this.#open && items.length > 0) {
                    items[items.length - 1].focus();
                }
                break;
        }
    }

    #handleClickOutside(event) {
        if (this.#open && !this.element.contains(event.target)) {
            this.close();
        }
    }

    #getMenuItems() {
        return Array.from(this.menuTarget.querySelectorAll('[role="menuitem"]'));
    }
}