/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['content', 'chevron'];
    static values = {
        open:       { type: Boolean, default: true },
        storageKey: { type: String,  default: '' },
        active:     { type: Boolean, default: false },
    };

    #leaving = false;

    connect() {
        if (this.activeValue) {
            // Auto-expand: active resource in this group takes priority
            this.openValue = true;
        } else if (this.storageKeyValue !== '') {
            const stored = localStorage.getItem(this.storageKeyValue);
            if (stored !== null) {
                this.openValue = stored === 'true';
            }
        }
        this.#applyState(false);
    }

    toggle() {
        if (this.#leaving) {
            return;
        }
        this.openValue = !this.openValue;
        this.#persist();
        this.#applyState(true);
    }

    #persist() {
        if (this.storageKeyValue !== '') {
            localStorage.setItem(this.storageKeyValue, String(this.openValue));
        }
    }

    #applyState(animate) {
        const open = this.openValue;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Rotate chevron: 90deg when open
        if (this.hasChevronTarget) {
            this.chevronTarget.style.transform = open ? 'rotate(90deg)' : '';
        }

        if (!this.hasContentTarget) {
            return;
        }

        const content = this.contentTarget;

        if (!animate || reduced) {
            content.style.height = open ? '' : '0px';
            content.style.overflow = open ? '' : 'hidden';
            return;
        }

        if (!open) {
            // Closing: measure current height, animate to 0
            this.#leaving = true;
            const startHeight = content.scrollHeight;
            content.style.height = startHeight + 'px';
            content.style.overflow = 'hidden';

            requestAnimationFrame(() => {
                content.style.transition = 'height 200ms ease-in-out';
                content.style.height = '0px';

                const onTransitionEnd = (e) => {
                    if (e.target !== content) {
                        return;
                    }
                    content.removeEventListener('transitionend', onTransitionEnd);
                    content.style.transition = '';
                    this.#leaving = false;
                };
                content.addEventListener('transitionend', onTransitionEnd);
            });
        } else {
            // Opening: animate from 0 to scrollHeight
            content.style.overflow = 'hidden';
            content.style.height = '0px';

            requestAnimationFrame(() => {
                const targetHeight = content.scrollHeight;
                content.style.transition = 'height 200ms ease-in-out';
                content.style.height = targetHeight + 'px';

                const onTransitionEnd = (e) => {
                    if (e.target !== content) {
                        return;
                    }
                    content.removeEventListener('transitionend', onTransitionEnd);
                    content.style.transition = '';
                    content.style.height = '';
                    content.style.overflow = '';
                };
                content.addEventListener('transitionend', onTransitionEnd);
            });
        }
    }
}
