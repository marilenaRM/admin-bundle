import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['dialog', 'title', 'message', 'confirmLabel'];
    static values  = { transition: { type: Number, default: 200 } };
    static classes = ['enter', 'enterFrom', 'enterTo', 'leave', 'leaveFrom', 'leaveTo'];

    #formId        = null;
    #opener        = null;
    #confirmed     = false;
    #handler       = null;
    #cancelHandler = null;
    #leaving       = false;
    #defaultText   = null;

    connect() {
        this.#defaultText = { title: this.titleTarget.textContent, message: this.messageTarget.textContent, confirmLabel: this.confirmLabelTarget.textContent };
        this.#handler = (e) => this.open({ params: { formId: e.detail?.formId ?? null } });
        window.addEventListener('lumine-confirm-modal:open', this.#handler);
        window.addEventListener('admin:confirm-delete', this.#handler);
        this.#cancelHandler = (e) => { e.preventDefault(); this.#leaveTransition(); };
        this.dialogTarget.addEventListener('cancel', this.#cancelHandler);
    }

    disconnect() {
        window.removeEventListener('lumine-confirm-modal:open', this.#handler);
        window.removeEventListener('admin:confirm-delete', this.#handler);
        this.#handler = null;
        this.dialogTarget.removeEventListener('cancel', this.#cancelHandler);
        this.#cancelHandler = null;
    }

    open({ params: { formId, title = null, message = null, confirmLabel = null } }) {
        if (!formId) return;
        this.titleTarget.textContent = title || this.#defaultText.title;
        this.messageTarget.textContent = message || this.#defaultText.message;
        this.confirmLabelTarget.textContent = confirmLabel || this.#defaultText.confirmLabel;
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
        this.#leaveTransition();
    }

    cancel() {
        this.#leaveTransition();
    }

    backdropClick(event) {
        if (event.target === this.dialogTarget) {
            this.#leaveTransition();
        }
    }

    onDialogClose() {
        if (this.#confirmed && this.#formId) {
            document.getElementById(this.#formId)?.requestSubmit();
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
            const onEnterEnd = (e) => {
                if (e.target !== this.dialogTarget) return;
                this.dialogTarget.removeEventListener('transitionend', onEnterEnd);
                clearTimeout(cleanup);
                this.dialogTarget.classList.remove(...this.enterClasses, ...this.enterToClasses);
            };
            this.dialogTarget.addEventListener('transitionend', onEnterEnd);
        });
    }

    #leaveTransition() {
        if (this.#leaving) return;
        this.#leaving = true;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.#leaving = false;
            this.dialogTarget.close();
            return;
        }
        if (!this.hasLeaveClass) {
            this.#leaving = false;
            this.dialogTarget.close();
            return;
        }
        this.dialogTarget.classList.add(...this.leaveFromClasses);
        requestAnimationFrame(() => {
            this.dialogTarget.classList.add(...this.leaveClasses);
            this.dialogTarget.classList.remove(...this.leaveFromClasses);
            this.dialogTarget.classList.add(...this.leaveToClasses);
            const fallback = setTimeout(() => this.#finishLeave(), this.transitionValue + 100);
            const onTransitionEnd = (e) => {
                if (e.target !== this.dialogTarget) return;
                this.dialogTarget.removeEventListener('transitionend', onTransitionEnd);
                clearTimeout(fallback);
                this.#finishLeave();
            };
            this.dialogTarget.addEventListener('transitionend', onTransitionEnd);
        });
    }

    #finishLeave() {
        this.#leaving = false;
        this.dialogTarget.classList.remove(...this.leaveClasses, ...this.leaveToClasses);
        this.dialogTarget.close();
    }
}
