import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['dialog'];
    static values  = { transition: { type: Number, default: 200 } };
    static classes = ['enter', 'enterFrom', 'enterTo'];

    #formId    = null;
    #opener    = null;
    #confirmed = false;
    #handler   = null;

    connect() {
        this.#handler = (e) => this.open({ params: { formId: e.detail?.formId ?? null } });
        window.addEventListener('lumine-confirm-modal:open', this.#handler);
        window.addEventListener('admin:confirm-delete', this.#handler);
    }

    disconnect() {
        window.removeEventListener('lumine-confirm-modal:open', this.#handler);
        window.removeEventListener('admin:confirm-delete', this.#handler);
        this.#handler = null;
    }

    open({ params: { formId } }) {
        if (!formId) return;
        this.#formId  = formId;
        this.#opener  = document.activeElement;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && this.hasEnterClass) {
            this.dialogTarget.classList.add(...this.enterFromClasses);
        }
        this.dialogTarget.showModal();
        this.#enterTransition();
    }

    confirm() {
        this.#confirmed = true;
        this.dialogTarget.close();
    }

    cancel() {
        this.dialogTarget.close();
    }

    backdropClick(event) {
        if (event.target === this.dialogTarget) {
            this.dialogTarget.close();
        }
    }

    onDialogClose() {
        if (this.#confirmed && this.#formId) {
            document.getElementById(this.#formId)?.submit();
        }
        this.#formId    = null;
        this.#confirmed = false;
        this.#opener?.focus();
        this.#opener = null;
    }

    #enterTransition() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        if (!this.hasEnterClass) return;
        requestAnimationFrame(() => {
            this.dialogTarget.classList.add(...this.enterClasses);
            this.dialogTarget.classList.remove(...this.enterFromClasses);
            this.dialogTarget.classList.add(...this.enterToClasses);
            const cleanup = setTimeout(() => {
                this.dialogTarget.classList.remove(...this.enterClasses, ...this.enterToClasses);
            }, this.transitionValue + 50);
            this.dialogTarget.addEventListener('transitionend', () => {
                clearTimeout(cleanup);
                this.dialogTarget.classList.remove(...this.enterClasses, ...this.enterToClasses);
            }, { once: true });
        });
    }
}
