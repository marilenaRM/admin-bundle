/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['trigger', 'panel', 'badge', 'list', 'item'];
    static values = {
        markReadUrl: String,
        clearUrl: String,
        csrfToken: String,
        unreadCount: { type: Number, default: 0 },
    };

    #open = false;
    #onClickOutside = null;
    #srcElement = null;

    get #reducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    connect() {
        this.#srcElement = this.element;
        this.#onClickOutside = (e) => this.#handleClickOutside(e);
        document.addEventListener('click', this.#onClickOutside);
        this.panelTarget.setAttribute('hidden', '');
        this.panelTarget.setAttribute('inert', '');
        this.triggerTarget.setAttribute('aria-expanded', 'false');
        this.#updateBadge();
    }

    disconnect() {
        document.removeEventListener('click', this.#onClickOutside);
    }

    toggle(event) {
        event.stopPropagation();
        this.#open ? this.#close() : this.#openPanel();
    }

    async markAllRead() {
        await this.#post(this.markReadUrlValue, {});
        this.itemTargets.forEach(item => {
            item.classList.add('opacity-60');
            const dot = item.querySelector('.rounded-full[aria-hidden]');
            if (dot) dot.remove();
        });
        this.unreadCountValue = 0;
        this.#updateBadge();
    }

    async clear() {
        await this.#post(this.clearUrlValue, {});
        while (this.listTarget.firstChild) {
            this.listTarget.removeChild(this.listTarget.firstChild);
        }
        const li = document.createElement('li');
        li.className = 'flex flex-col items-center gap-2 px-4 py-8 text-center';
        const span = document.createElement('span');
        span.className = 'text-sm text-gray-400 dark:text-gray-500';
        span.textContent = this.element.dataset.emptyLabel ?? '';
        li.appendChild(span);
        this.listTarget.appendChild(li);
        this.unreadCountValue = 0;
        this.#updateBadge();
    }

    #openPanel() {
        this.#open = true;
        this.panelTarget.removeAttribute('hidden');
        this.panelTarget.removeAttribute('inert');
        this.triggerTarget.setAttribute('aria-expanded', 'true');
    }

    #close() {
        this.#open = false;
        this.triggerTarget.setAttribute('aria-expanded', 'false');
        this.panelTarget.setAttribute('hidden', '');
        this.panelTarget.setAttribute('inert', '');
    }

    #handleClickOutside(event) {
        if (this.#open && this.#srcElement && !this.#srcElement.contains(event.target)) {
            this.#close();
        }
    }

    #updateBadge() {
        const count = this.unreadCountValue;
        if (count > 0) {
            this.badgeTarget.removeAttribute('hidden');
            this.badgeTarget.textContent = String(count);
        } else {
            this.badgeTarget.setAttribute('hidden', '');
            this.badgeTarget.textContent = '';
        }
    }

    async #post(url, extra = {}) {
        const body = new URLSearchParams({ _token: this.csrfTokenValue, ...extra });
        try {
            const res = await fetch(url, { method: 'POST', body });
            if (!res.ok) console.error('lumine-notifications:', res.status);
            return res;
        } catch (err) {
            console.error('lumine-notifications: network error', err);
        }
    }
}