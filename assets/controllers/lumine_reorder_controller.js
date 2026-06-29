/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['row'];
    static values = {
        reorderUrl: String,
        csrfToken: String,
        disabled: Boolean,
    };

    #dragSrcEl = null;
    #pendingRequest = false;

    rowTargetConnected(row) {
        if (this.disabledValue) return;
        if (row.dataset.dragBound) return;
        row.dataset.dragBound = '1';
        row.draggable = true;

        row.addEventListener('dragstart', (e) => {
            this.#dragSrcEl = row;
            e.dataTransfer.effectAllowed = 'move';
            if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                row.classList.add('opacity-50');
            }
        });

        row.addEventListener('dragend', () => {
            if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                row.classList.remove('opacity-50');
            }
            this.#dragSrcEl = null;
        });

        row.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            if (this.#dragSrcEl && this.#dragSrcEl !== row && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                row.classList.add('ring-2', 'ring-indigo-400');
            }
        });

        row.addEventListener('dragleave', (e) => {
            if (e.target === row) {
                row.classList.remove('ring-2', 'ring-indigo-400');
            }
        });

        row.addEventListener('drop', (e) => {
            e.preventDefault();
            row.classList.remove('ring-2', 'ring-indigo-400');
            const src = this.#dragSrcEl;
            if (!src || src === row) return;

            const rows = this.rowTargets;
            const srcIdx = rows.indexOf(src);
            const dstIdx = rows.indexOf(row);
            if (srcIdx < dstIdx) {
                row.after(src);
            } else {
                row.before(src);
            }

            this.#persist();
        });
    }

    async #persist() {
        if (this.#pendingRequest) return;
        this.#pendingRequest = true;

        const ids = this.rowTargets.map((row) => row.dataset.id);

        try {
            const response = await fetch(this.reorderUrlValue, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.csrfTokenValue,
                },
                body: JSON.stringify({ ids }),
            });
            if (!response.ok) {
                window.location.reload();
            }
        } catch {
            window.location.reload();
        } finally {
            this.#pendingRequest = false;
        }
    }
}