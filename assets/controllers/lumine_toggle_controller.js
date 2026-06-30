/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input'];
    static values = {
        onClass:  { type: String, default: '' },
        offClass: { type: String, default: '' },
        onLabel:  { type: String, default: '' },
        offLabel: { type: String, default: '' },
    };

    #reduced = false;

    connect() {
        this.#reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.element.setAttribute('role', 'switch');
        this.element.setAttribute('tabindex', '0');
        this.#syncDOM(false);
    }

    toggle() {
        this.inputTarget.checked = !this.inputTarget.checked;
        this.inputTarget.dispatchEvent(new Event('change', { bubbles: true }));
        this.#syncDOM(true);
    }

    onKeydown(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            this.toggle();
        }
    }

    #syncDOM(animate) {
        const checked = this.inputTarget.checked;

        this.element.setAttribute('aria-checked', String(checked));

        const ariaLabel = checked ? this.onLabelValue : this.offLabelValue;
        if (ariaLabel) {
            this.element.setAttribute('aria-label', ariaLabel);
        }

        for (const cls of this.onClassValue.split(/\s+/).filter(Boolean)) {
            this.element.classList.toggle(cls, checked);
        }
        for (const cls of this.offClassValue.split(/\s+/).filter(Boolean)) {
            this.element.classList.toggle(cls, !checked);
        }

        if (!animate || this.#reduced) {
            return;
        }
    }
}