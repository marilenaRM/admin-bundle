import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['dialog', 'frame'];

    #opener = null;

    open({ params: { url, label } }) {
        this.#opener = document.activeElement;
        this.dialogTarget.querySelector('[data-modal-title]').textContent = label ?? '';
        this.frameTarget.src = url;
        this.dialogTarget.showModal();
    }

    close() {
        this.dialogTarget.close();
    }

    onDialogClose() {
        this.frameTarget.removeAttribute('src');
        this.frameTarget.innerHTML = '';
        if (this.#opener) {
            this.#opener.focus();
            this.#opener = null;
        }
    }
}
