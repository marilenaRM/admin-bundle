/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['checkbox', 'selectAll', 'bar', 'count'];

    #selected = new Set();
    #checkboxCount = 0;

    toggle(event) {
        const { value, checked } = event.currentTarget;
        if (checked) {
            this.#selected.add(value);
        } else {
            this.#selected.delete(value);
        }
        this.#update();
    }

    toggleAll(event) {
        if (event.currentTarget.checked) {
            this.checkboxTargets.forEach(cb => {
                this.#selected.add(cb.value);
                cb.checked = true;
            });
        } else {
            this.#selected.clear();
            this.checkboxTargets.forEach(cb => { cb.checked = false; });
        }
        this.#update();
    }

    clear() {
        this.#selected.clear();
        this.checkboxTargets.forEach(cb => { cb.checked = false; });
        if (this.hasSelectAllTarget) {
            this.selectAllTarget.checked = false;
            this.selectAllTarget.indeterminate = false;
        }
        this.#update();
    }

    submit(event) {
        const form = event.currentTarget;
        form.querySelectorAll('input[name="ids[]"]').forEach(i => i.remove());
        this.#selected.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            form.appendChild(input);
        });
    }

    checkboxTargetConnected(element) {
        this.#checkboxCount++;
        if (this.#selected.has(element.value)) {
            element.checked = true;
        }
        this.#update();
    }

    checkboxTargetDisconnected(element) {
        this.#checkboxCount--;
        this.#selected.delete(element.value);
        this.#update();
    }

    selectAllTargetConnected() {
        this.#update();
    }

    #update() {
        const count = this.#selected.size;
        const total = this.#checkboxCount;
        if (this.hasCountTarget) this.countTarget.textContent = String(count);
        if (this.hasBarTarget) this.barTarget.hidden = count === 0;
        if (this.hasSelectAllTarget) {
            this.selectAllTarget.checked = count > 0 && count === total;
            this.selectAllTarget.indeterminate = count > 0 && count < total;
        }
    }
}