import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['item'];
    static values = { delay: { type: Number, default: 5000 }, transition: { type: Number, default: 300 } };
    static classes = ['hiding'];

    #timers = [];

    connect() {
        this.itemTargets.forEach(item => this.#schedule(item));
    }

    disconnect() {
        this.#timers.forEach(id => clearTimeout(id));
        this.#timers = [];
    }

    itemTargetConnected(item) {
        this.#schedule(item);
    }

    dismiss(event) {
        this.#hide(event.currentTarget.closest('[data-lumine-toast-target="item"]'));
    }

    #schedule(item) {
        if (this.delayValue > 0) {
            this.#timers.push(setTimeout(() => this.#hide(item), this.delayValue));
        }
    }

    #hide(item) {
        if (!item || item.dataset.hiding) return;
        item.dataset.hiding = '1';
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            item.remove();
            return;
        }
        item.classList.add(...this.hidingClasses);
        const fallback = setTimeout(() => item.remove(), this.transitionValue + 100);
        item.addEventListener('transitionend', () => { clearTimeout(fallback); item.remove(); }, { once: true });
    }
}
