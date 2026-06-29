/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input'];
    static values = { sourceField: { type: String, default: '' } };

    #sourceListener = null;
    #srcElement = null;

    connect() {
        this.#sourceListener = (e) => this.#onSourceInput(e);
        this.#srcElement = this.#findSourceInput();
        if (this.#srcElement) {
            this.#srcElement.addEventListener('input', this.#sourceListener);
        }
        if (this.inputTarget.value !== '') {
            this.#lock();
        }
    }

    disconnect() {
        if (this.#srcElement && this.#sourceListener) {
            this.#srcElement.removeEventListener('input', this.#sourceListener);
        }
        this.#srcElement = null;
        this.#sourceListener = null;
    }

    regenerate(event) {
        event.preventDefault();
        const rawValue = this.#srcElement ? this.#srcElement.value : '';
        this.#unlock();
        this.inputTarget.value = this.#slugify(rawValue);
        if (this.inputTarget.value !== '') {
            this.#lock();
        }
    }

    #onSourceInput(event) {
        if (!this.inputTarget.readOnly) {
            this.inputTarget.value = this.#slugify(event.target.value);
        }
    }

    #findSourceInput() {
        const form = this.element.closest('form');
        if (!form) return null;
        const name = this.sourceFieldValue;
        let el = form.querySelector(`[name="${name}"]`);
        if (!el) {
            el = form.querySelector(`[name$="[${name}]"]`);
        }
        return el;
    }

    #lock() {
        this.inputTarget.readOnly = true;
        this.inputTarget.classList.add('bg-gray-50', 'text-gray-500', 'cursor-not-allowed', 'dark:bg-gray-800', 'dark:text-gray-400');
        this.inputTarget.classList.remove('bg-white', 'dark:bg-gray-700');
    }

    #unlock() {
        this.inputTarget.readOnly = false;
        this.inputTarget.classList.remove('bg-gray-50', 'text-gray-500', 'cursor-not-allowed', 'dark:bg-gray-800', 'dark:text-gray-400');
        this.inputTarget.classList.add('bg-white', 'dark:bg-gray-700');
    }

    #slugify(str) {
        return str
            .normalize('NFD')
            .replace(/\p{M}/gu, '')
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/[\s_]+/g, '-')
            .replace(/-{2,}/g, '-')
            .replace(/^-+|-+$/g, '');
    }
}