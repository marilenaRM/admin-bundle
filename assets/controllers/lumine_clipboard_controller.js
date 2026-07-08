/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['button'];
    static values = {
        text:         String,
        successLabel: { type: String, default: 'Copied!' },
        errorLabel:   { type: String, default: 'Copy failed' },
        duration:     { type: Number, default: 2000 },
    };
    static outlets = ['lumine-toast'];

    #srcElement = null;

    connect() {
        this.#srcElement = this.element;
    }

    async copy() {
        try {
            await navigator.clipboard.writeText(this.textValue);
            this.#notify(this.successLabelValue, 'success');
        } catch {
            this.#notify(this.errorLabelValue, 'error');
        }
    }

    #notify(message, type) {
        if (this.hasLumineToastOutlet) {
            this.lumineToastOutlet.addItem(message, type);
            return;
        }
        // Fallback: inject standalone toast into body
        const styles = {
            success: 'bg-green-50 border-green-200 text-green-800',
            error:   'bg-red-50 border-red-200 text-red-800',
            info:    'bg-blue-50 border-blue-200 text-blue-800',
        };
        const el = document.createElement('div');
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-live', 'polite');
        el.className = `fixed top-8 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 z-50 rounded-lg border px-4 py-3 shadow-lg text-sm font-medium pointer-events-none ${styles[type] ?? styles.info}`;
        const text = document.createTextNode(message);
        el.appendChild(text);
        document.body.appendChild(el);
        setTimeout(() => el.remove(), this.durationValue);
    }
}