/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['trigger'];

    #onKeydown = null;

    connect() {
        this.#onKeydown = (e) => this.#handleKeydown(e);
        document.addEventListener('keydown', this.#onKeydown);
    }

    disconnect() {
        document.removeEventListener('keydown', this.#onKeydown);
    }

    #handleKeydown(e) {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName ?? '')) {
            return;
        }

        const parts = [];
        if (e.ctrlKey) parts.push('ctrl');
        if (e.metaKey) parts.push('meta');
        if (e.altKey) parts.push('alt');
        if (e.shiftKey) parts.push('shift');
        parts.push(e.key.toLowerCase());
        const canonical = parts.join('+');

        for (const trigger of this.triggerTargets) {
            if (trigger.dataset.lumineShortcutsKey === canonical) {
                e.preventDefault();
                trigger.click();
                return;
            }
        }
    }
}