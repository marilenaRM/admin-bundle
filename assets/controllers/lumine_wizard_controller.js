import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['panel', 'button', 'prevBtn', 'nextBtn'];
    static values = {
        stepCount: Number,
        currentStep: { type: Number, default: 0 },
    };
    static classes = ['activeButton', 'inactiveButton', 'activeBadge', 'inactiveBadge'];

    currentStepValueChanged() {
        this.#update();
    }

    goNext() {
        if (this.currentStepValue < this.stepCountValue - 1) {
            this.currentStepValue++;
        }
    }

    goPrev() {
        if (this.currentStepValue > 0) {
            this.currentStepValue--;
        }
    }

    goTo(event) {
        const idx = this.buttonTargets.indexOf(event.currentTarget);
        if (idx !== -1) {
            this.currentStepValue = idx;
        }
    }

    #update() {
        const step = this.currentStepValue;

        this.panelTargets.forEach((panel, idx) => {
            panel.hidden = idx !== step;
        });

        this.buttonTargets.forEach((btn, idx) => {
            const isActive = idx === step;
            if (isActive) {
                btn.setAttribute('aria-current', 'step');
                btn.classList.add(...this.activeButtonClasses);
                btn.classList.remove(...this.inactiveButtonClasses);
            } else {
                btn.removeAttribute('aria-current');
                btn.classList.add(...this.inactiveButtonClasses);
                btn.classList.remove(...this.activeButtonClasses);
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
}
