/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['entries'];
    static values = { index: Number, allowDelete: Boolean };

    addEntry() {
        const proto = this.element.dataset.prototype;
        if (!proto) return;
        const idx = this.indexValue;
        this.indexValue++;
        const html = proto.replace(/__name__/g, String(idx));
        const li = document.createElement('li');
        li.className = 'flex items-start gap-2 p-3 border-t border-gray-100 dark:border-gray-700';
        const deleteBtn = this.allowDeleteValue
            ? `<button type="button" data-action="click->lumine-collection#removeEntry" class="shrink-0 mt-0.5 p-1 rounded text-red-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/30 dark:hover:text-red-300 transition"><svg class="h-4 w-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>`
            : '';
        li.innerHTML = `<div class="flex-1 space-y-3">${html}</div>${deleteBtn}`;
        this.entriesTarget.appendChild(li);
    }

    removeEntry(event) {
        event.currentTarget.closest('li').remove();
    }
}