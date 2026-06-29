/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus'

export default class extends Controller {
    static targets = ['submit']

    #onFormChange = () => this.#update()

    connect() {
        this.element.addEventListener('input', this.#onFormChange)
        this.element.addEventListener('change', this.#onFormChange)
        this.#update()
    }

    disconnect() {
        this.element.removeEventListener('input', this.#onFormChange)
        this.element.removeEventListener('change', this.#onFormChange)
    }

    #update() {
        const valid = this.element.checkValidity()
        for (const btn of this.submitTargets) {
            btn.disabled = !valid
            btn.setAttribute('aria-disabled', valid ? 'false' : 'true')
        }
    }
}