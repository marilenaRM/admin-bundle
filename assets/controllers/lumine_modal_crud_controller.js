import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['dialog', 'frame'];
    static values = { transition: { type: Number, default: 200 } };
    static classes = ['enter', 'enterFrom', 'enterTo', 'leave', 'leaveFrom', 'leaveTo'];

    #opener = null;
    #leaving = false;
    #leaveHandler = null;

    open({ params }) {
        this.#opener = document.activeElement;

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduced && this.hasEnterFromClass) {
            this.enterFromClasses.forEach(c => this.dialogTarget.classList.add(c));
        }

        this.dialogTarget.showModal();
        this.#enterTransition();

        this.frameTarget.src = params.url;
    }

    close() {
        this.#leaveTransition();
    }

    backdropClick(event) {
        if (event.target === this.dialogTarget) {
            this.#leaveTransition();
        }
    }

    onDialogClose() {
        this.frameTarget.src = '';
        this.frameTarget.innerHTML = '';
        if (this.#opener) {
            this.#opener.focus();
            this.#opener = null;
        }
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

    #leaveTransition() {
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
        this.dialogTarget.close();
        this.#leaving = false;
    }
}
