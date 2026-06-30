/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['rows', 'row', 'subtotal', 'total', 'handle'];
    static values = {
        index: { type: Number, default: 0 },
        allowDelete: { type: Boolean, default: true },
        allowReorder: { type: Boolean, default: false },
    };

    #dragSrcEl = null;
    #inputHandler = null;

    connect() {
        this.#inputHandler = () => this.#recalculate();
        this.element.addEventListener('input', this.#inputHandler);
    }

    disconnect() {
        this.element.removeEventListener('input', this.#inputHandler);
    }

    addRow() {
        const proto = this.element.dataset.prototype;
        if (!proto) return;

        const idx = this.indexValue;
        const html = proto.replace(/__name__/g, String(idx));

        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        const fragment = tpl.content;

        const tr = document.createElement('tr');
        tr.dataset.lumineRepeaterTarget = 'row';

        const inputs = Array.from(fragment.querySelectorAll('input, select, textarea'));
        inputs.forEach((input) => {
            const td = document.createElement('td');
            td.className = 'px-3 py-2';
            td.appendChild(input);
            tr.appendChild(td);
        });

        if (this.allowDeleteValue) {
            const td = document.createElement('td');
            td.className = 'px-3 py-2';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.action = 'click->lumine-repeater#removeRow';
            btn.className = 'text-red-500 hover:text-red-700 text-sm';
            btn.textContent = '×';
            td.appendChild(btn);
            tr.appendChild(td);
        }

        this.rowsTarget.appendChild(tr);
        this.indexValue = idx + 1;
    }

    removeRow(event) {
        const row = event.currentTarget.closest('tr[data-lumine-repeater-target="row"]');
        row?.remove();
        this.#recalculate();
    }

    rowTargetConnected() {
        this.#recalculate();
        if (this.allowReorderValue) {
            this.#setupDrag();
        }
    }

    totalTargetConnected() {
        this.#recalculate();
    }

    #recalculate() {
        let total = 0;

        this.rowTargets.forEach((row) => {
            const qty = parseFloat(row.querySelector('[name$="[quantity]"]')?.value ?? '0') || 0;
            const price = parseFloat(row.querySelector('[name$="[unitPrice]"]')?.value ?? '0') || 0;
            const sub = qty * price;

            const subtotalEl = row.querySelector('[data-lumine-repeater-target="subtotal"]');
            if (subtotalEl) subtotalEl.textContent = sub.toFixed(2);

            total += sub;
        });

        if (this.hasTotalTarget) {
            this.totalTarget.textContent = total.toFixed(2);
        }
    }

    #setupDrag() {
        this.rowTargets.forEach((row) => {
            if (row.dataset.dragBound) return;
            row.dataset.dragBound = '1';
            row.draggable = true;

            row.addEventListener('dragstart', (e) => {
                this.#dragSrcEl = row;
                e.dataTransfer.effectAllowed = 'move';
            });

            row.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
            });

            row.addEventListener('drop', (e) => {
                e.preventDefault();
                if (this.#dragSrcEl === row) return;
                if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                const rows = Array.from(this.rowTargets);
                const srcIdx = rows.indexOf(this.#dragSrcEl);
                const dstIdx = rows.indexOf(row);

                if (srcIdx < dstIdx) {
                    row.after(this.#dragSrcEl);
                } else {
                    row.before(this.#dragSrcEl);
                }
            });
        });
    }
}