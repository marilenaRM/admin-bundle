/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['dialog', 'frame', 'title'];
    static values = { baseUrl: String, transition: { type: Number, default: 200 } };
    static classes = ['enter', 'enterFrom', 'enterTo', 'leave', 'leaveFrom', 'leaveTo'];
    static outlets = ['lumine-autocomplete'];

    #opener = null;
    #leaving = false;
    #leaveHandler = null;

    open({ params: { resourceSlug, label } }) {
        this.#opener = document.activeElement;

        this.titleTarget.textContent = label ?? '';

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduced && this.hasEnterFromClass) {
            this.enterFromClasses.forEach(c => this.dialogTarget.classList.add(c));
        }

        this.dialogTarget.showModal();
        this.#enterTransition();

        this.frameTarget.src = this.baseUrlValue.replace('PLACEHOLDER', encodeURIComponent(resourceSlug));
    }

    close() {
        if (!this.dialogTarget.open) return;
        this.#startLeave();
    }

    backdropClick(event) {
        if (event.target !== this.dialogTarget) return;
        this.#startLeave();
    }

    onDialogClose() {
        if (this.#opener) {
            this.#opener.focus();
            this.#opener = null;
        }
        this.frameTarget.src = '';
    }

    async onSubmitEnd({ detail: { fetchResponse } }) {
        if (!fetchResponse) return;
        if (fetchResponse.response.status === 201) {
            try {
                const data = await fetchResponse.response.clone().json();
                if (data.id) this.#handleSuccess(data);
            } catch (_) {}
        }
    }

    disconnect() {
        if (this.#leaveHandler) {
            this.dialogTarget.removeEventListener('transitionend', this.#leaveHandler);
            this.#leaveHandler = null;
        }
    }

    #handleSuccess({ id, label }) {
        this.dispatch('success', { detail: { id: String(id), label }, bubbles: true, cancelable: false });

        if (this.hasLumineAutocompleteOutlet) {
            this.lumineAutocompleteOutlet.selectFromInlineCreate({ id: String(id), label });
        }

        this.#startLeave();
    }

    #enterTransition() {
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) {
            if (this.hasEnterFromClass) {
                this.enterFromClasses.forEach(c => this.dialogTarget.classList.remove(c));
            }
            return;
        }
        if (!this.hasEnterClass) return;

        this.enterClasses.forEach(c => this.dialogTarget.classList.add(c));
        if (this.hasEnterToClass) {
            this.enterToClasses.forEach(c => this.dialogTarget.classList.add(c));
        }

        requestAnimationFrame(() => {
            if (this.hasEnterFromClass) {
                this.enterFromClasses.forEach(c => this.dialogTarget.classList.remove(c));
            }
            const onEnterEnd = (e) => {
                if (e.target !== this.dialogTarget) return;
                this.dialogTarget.removeEventListener('transitionend', onEnterEnd);
                clearTimeout(fallback);
                this.enterClasses.forEach(c => this.dialogTarget.classList.remove(c));
                if (this.hasEnterToClass) {
                    this.enterToClasses.forEach(c => this.dialogTarget.classList.remove(c));
                }
            };
            const fallback = setTimeout(() => {
                this.dialogTarget.removeEventListener('transitionend', onEnterEnd);
                this.enterClasses.forEach(c => this.dialogTarget.classList.remove(c));
                if (this.hasEnterToClass) {
                    this.enterToClasses.forEach(c => this.dialogTarget.classList.remove(c));
                }
            }, this.transitionValue + 50);
            this.dialogTarget.addEventListener('transitionend', onEnterEnd);
        });
    }

    #startLeave() {
        if (this.#leaving) return;
        this.#leaving = true;

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || !this.hasLeaveClass) {
            this.#finishLeave(null);
            return;
        }

        this.leaveClasses.forEach(c => this.dialogTarget.classList.add(c));
        if (this.hasLeaveFromClass) {
            this.leaveFromClasses.forEach(c => this.dialogTarget.classList.add(c));
        }

        requestAnimationFrame(() => {
            if (this.hasLeaveToClass) {
                this.leaveToClasses.forEach(c => this.dialogTarget.classList.add(c));
            }
            if (this.hasLeaveFromClass) {
                this.leaveFromClasses.forEach(c => this.dialogTarget.classList.remove(c));
            }

            this.#leaveHandler = (e) => {
                if (e.target !== this.dialogTarget) return;
                this.#finishLeave(fallback);
            };
            const fallback = setTimeout(() => {
                this.#finishLeave(null);
            }, this.transitionValue + 50);

            this.dialogTarget.addEventListener('transitionend', this.#leaveHandler);
        });
    }

    #finishLeave(fallbackTimer) {
        if (this.#leaveHandler) {
            this.dialogTarget.removeEventListener('transitionend', this.#leaveHandler);
            this.#leaveHandler = null;
        }
        if (fallbackTimer !== null) {
            clearTimeout(fallbackTimer);
        }
        this.leaveClasses.forEach(c => this.dialogTarget.classList.remove(c));
        if (this.hasLeaveToClass) {
            this.leaveToClasses.forEach(c => this.dialogTarget.classList.remove(c));
        }
        if (this.hasLeaveFromClass) {
            this.leaveFromClasses.forEach(c => this.dialogTarget.classList.remove(c));
        }
        this.#leaving = false;
        this.dialogTarget.close();
    }
}