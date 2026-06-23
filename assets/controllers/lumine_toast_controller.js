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

    addItem(message, type = 'info') {
        const styles = {
            success: 'bg-green-50 border-green-200 text-green-800 dark:bg-green-900/40 dark:border-green-700 dark:text-green-300',
            error:   'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/40 dark:border-red-700 dark:text-red-300',
            info:    'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-900/40 dark:border-blue-700 dark:text-blue-300',
        };
        const item = document.createElement('div');
        item.setAttribute('data-lumine-toast-target', 'item');
        item.setAttribute('role', 'alert');
        item.className = `pointer-events-auto flex items-start gap-3 rounded-lg border px-4 py-3 shadow-lg transition duration-300 ${styles[type] ?? styles.info}`;
        const span = document.createElement('span');
        span.className = 'flex-1 text-sm font-medium';
        span.textContent = message;
        item.appendChild(span);
        this.element.appendChild(item);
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
        const onTransitionEnd = (e) => {
            if (e.target !== item) return;
            item.removeEventListener('transitionend', onTransitionEnd);
            clearTimeout(fallback);
            item.remove();
        };
        item.addEventListener('transitionend', onTransitionEnd);
    }
}
