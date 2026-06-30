/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['hidden', 'pills', 'input'];
    static values  = {
        separator: { type: String, default: ',' },
        removeLabel: { type: String, default: 'Remove __tag__' },
    };
    static classes = ['pill', 'removeBtn'];

    #tags = [];

    connect() {
        try {
            const raw = this.hiddenTarget.value;
            this.#tags = JSON.parse(raw);
            if (!Array.isArray(this.#tags)) this.#tags = [];
        } catch {
            this.#tags = [];
        }
        this.#render();
    }

    addTagOnEnter(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        this.addTag();
    }

    addTag() {
        const sep = this.separatorValue;
        const val = this.inputTarget.value.trim();
        if (!val || (sep && val.includes(sep)) || this.#tags.includes(val)) {
            this.inputTarget.value = '';
            return;
        }
        this.#tags.push(val);
        this.inputTarget.value = '';
        this.#sync();
        this.#render();
    }

    removeTag(event) {
        const tag = event.currentTarget.dataset.tag;
        this.#tags = this.#tags.filter(t => t !== tag);
        this.#sync();
        this.#render();
    }

    #sync() {
        this.hiddenTarget.value = JSON.stringify(this.#tags);
    }

    #render() {
        this.pillsTarget.innerHTML = '';

        const pillCls = this.pillClasses.join(' ');
        const btnCls  = this.removeBtnClasses.join(' ');

        for (const tag of this.#tags) {
            const pill = document.createElement('span');
            pill.className = pillCls;

            pill.appendChild(document.createTextNode(tag));

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.action = 'click->lumine-tags#removeTag';
            btn.dataset.tag = tag;
            btn.className = btnCls;
            btn.setAttribute('aria-label', this.removeLabelValue.split('__tag__').join(tag));
            btn.innerHTML = '<svg class="h-3 w-3 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>';

            pill.appendChild(btn);
            this.pillsTarget.appendChild(pill);
        }
    }
}