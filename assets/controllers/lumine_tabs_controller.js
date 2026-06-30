/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['tab', 'panel'];
    static values = { storageKey: String, tabCount: Number };
    static classes = ['activeTab', 'inactiveTab'];

    #activeTab = 0;
    #onHashChange = () => {
        const hash = window.location.hash.slice(1);
        const key = this.storageKeyValue;
        if (hash.startsWith(key + '-')) {
            const idx = parseInt(hash.slice(key.length + 1), 10);
            if (!isNaN(idx) && idx >= 0 && idx < this.tabCountValue) {
                this.#activeTab = idx;
                this.#update();
            }
        }
    };

    connect() {
        const hash = window.location.hash.slice(1);
        const key = this.storageKeyValue;
        if (hash.startsWith(key + '-')) {
            const idx = parseInt(hash.slice(key.length + 1), 10);
            if (!isNaN(idx) && idx >= 0 && idx < this.tabCountValue) {
                this.#activeTab = idx;
            }
        }
        window.addEventListener('hashchange', this.#onHashChange);
        this.#update();
        this.#checkErrors();
    }

    disconnect() {
        window.removeEventListener('hashchange', this.#onHashChange);
    }

    setTab(event) {
        this.#activeTab = this.tabTargets.indexOf(event.currentTarget);
        window.location.hash = `${this.storageKeyValue}-${this.#activeTab}`;
        this.#update();
    }

    #update() {
        this.tabTargets.forEach((tab, idx) => {
            const isActive = idx === this.#activeTab;
            tab.setAttribute('aria-selected', String(isActive));
            if (isActive) {
                tab.classList.add(...this.activeTabClasses);
                tab.classList.remove(...this.inactiveTabClasses);
            } else {
                tab.classList.add(...this.inactiveTabClasses);
                tab.classList.remove(...this.activeTabClasses);
            }
        });
        this.panelTargets.forEach((panel, idx) => {
            panel.hidden = idx !== this.#activeTab;
        });
    }

    #checkErrors() {
        this.panelTargets.forEach((panel, idx) => {
            const badge = this.tabTargets[idx]?.querySelector('[data-error-badge]');
            if (badge) badge.hidden = panel.querySelectorAll('[data-form-error]').length === 0;
        });
    }
}