import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['button', 'body', 'icon'];
    static values  = {
        open:          { type: Boolean, default: true  },
        transition:    { type: Number,  default: 300   },
        labelCollapse: String,
        labelExpand:   String,
    };
    static classes = ['bodyHidden', 'iconRotated', 'iconTransition'];

    #initialized = false;

    toggle() {
        this.openValue = !this.openValue;
    }

    openValueChanged() {
        if (!this.#initialized) {
            this.#initialized = true;
            this.#syncDOM(false);
            return;
        }
        this.#syncDOM(true);
    }

    #syncDOM(animate) {
        const open    = this.openValue;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        this.buttonTarget.setAttribute('aria-expanded', String(open));
        this.buttonTarget.setAttribute('aria-label', open ? this.labelCollapseValue : this.labelExpandValue);

        this.bodyTarget.classList.toggle(this.bodyHiddenClasses[0], !open);

        if (!animate || reduced) {
            this.iconTarget.classList.toggle(this.iconRotatedClasses[0], open);
            return;
        }

        if (this.hasIconTransitionClass) {
            this.iconTarget.classList.add(...this.iconTransitionClasses);
        }
        requestAnimationFrame(() => {
            this.iconTarget.classList.toggle(this.iconRotatedClasses[0], open);
            const cleanup = setTimeout(() => {
                this.iconTarget.classList.remove(...this.iconTransitionClasses);
            }, this.transitionValue + 50);
            this.iconTarget.addEventListener('transitionend', () => {
                clearTimeout(cleanup);
                this.iconTarget.classList.remove(...this.iconTransitionClasses);
            }, { once: true });
        });
    }
}
