/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['panel', 'button', 'prevBtn', 'nextBtn'];
    static values = {
        stepCount: Number,
        currentStep: { type: Number, default: 0 },
        storageKey: { type: String, default: '' },
    };
    static classes = ['activeButton', 'inactiveButton', 'activeBadge', 'inactiveBadge'];

    // Only allow navigating back via hash (not forward — respects US-084 sequential guard)
    #onHashChange = () => {
        if (!this.storageKeyValue) return;
        const hash = window.location.hash.slice(1);
        const key = this.storageKeyValue;
        if (hash.startsWith(key + '-')) {
            const idx = parseInt(hash.slice(key.length + 1), 10);
            if (!isNaN(idx) && idx >= 0 && idx <= this.currentStepValue) {
                this.currentStepValue = idx;
            }
        }
    };

    connect() {
        const errorStep = this.#findFirstErrorStep();
        if (errorStep !== -1) {
            this.currentStepValue = errorStep;
        } else if (this.storageKeyValue) {
            const hash = window.location.hash.slice(1);
            const key = this.storageKeyValue;
            if (hash.startsWith(key + '-')) {
                const idx = parseInt(hash.slice(key.length + 1), 10);
                if (!isNaN(idx) && idx >= 0 && idx < this.stepCountValue) {
                    this.currentStepValue = idx;
                }
            }
        }
        window.addEventListener('hashchange', this.#onHashChange);
    }

    disconnect() {
        window.removeEventListener('hashchange', this.#onHashChange);
    }

    currentStepValueChanged() {
        this.#update();
    }

    goNext() {
        if (this.currentStepValue < this.stepCountValue - 1) {
            this.currentStepValue++;
            this.#writeHash();
        }
    }

    goPrev() {
        if (this.currentStepValue > 0) {
            this.currentStepValue--;
            this.#writeHash();
        }
    }

    goTo(event) {
        const idx = this.buttonTargets.indexOf(event.currentTarget);
        if (idx !== -1 && idx <= this.currentStepValue) {
            this.currentStepValue = idx;
            this.#writeHash();
        }
    }

    #update() {
        const step = this.currentStepValue;

        this.panelTargets.forEach((panel, idx) => {
            panel.hidden = idx !== step;
        });

        this.buttonTargets.forEach((btn, idx) => {
            const isActive = idx === step;
            const isFuture = idx > step;
            if (isActive) {
                btn.setAttribute('aria-current', 'step');
                btn.classList.add(...this.activeButtonClasses);
                btn.classList.remove(...this.inactiveButtonClasses);
            } else {
                btn.removeAttribute('aria-current');
                btn.classList.add(...this.inactiveButtonClasses);
                btn.classList.remove(...this.activeButtonClasses);
            }
            btn.disabled = isFuture;
            if (isFuture) {
                btn.setAttribute('aria-disabled', 'true');
            } else {
                btn.removeAttribute('aria-disabled');
            }
            const badge = btn.querySelector('[data-step-badge]');
            if (badge) {
                if (isActive) {
                    badge.classList.add(...this.activeBadgeClasses);
                    badge.classList.remove(...this.inactiveBadgeClasses);
                } else {
                    badge.classList.add(...this.inactiveBadgeClasses);
                    badge.classList.remove(...this.activeBadgeClasses);
                }
            }
        });

        if (this.hasPrevBtnTarget) this.prevBtnTarget.hidden = step === 0;
        if (this.hasNextBtnTarget) this.nextBtnTarget.hidden = step >= this.stepCountValue - 1;
    }

    #writeHash() {
        if (this.storageKeyValue) {
            window.location.hash = `${this.storageKeyValue}-${this.currentStepValue}`;
        }
    }

    #findFirstErrorStep() {
        for (let idx = 0; idx < this.panelTargets.length; idx++) {
            if (this.panelTargets[idx].querySelector('[data-form-error]') !== null) {
                return idx;
            }
        }
        return -1;
    }
}