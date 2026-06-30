/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus'

export default class extends Controller {
    static targets = ['submit']

    #initialSnapshot = null
    #onFormChange = () => this.#update()

    connect() {
        this.#initialSnapshot = this.#buildSnapshot()
        this.element.addEventListener('input', this.#onFormChange)
        this.element.addEventListener('change', this.#onFormChange)
        this.#update()
    }

    disconnect() {
        this.element.removeEventListener('input', this.#onFormChange)
        this.element.removeEventListener('change', this.#onFormChange)
    }

    /**
     * Build a snapshot of the form's current state, excluding _token and file inputs.
     * Returns a JSON string for easy comparison.
     *
     * @returns {string}
     */
    #buildSnapshot() {
        const data = new FormData(this.element)
        const snapshot = {}

        for (const [key, value] of data.entries()) {
            if (key === '_token') continue
            // Skip file inputs (FormData gives File objects for file fields)
            if (value instanceof File) continue

            if (Object.prototype.hasOwnProperty.call(snapshot, key)) {
                const existing = snapshot[key]
                if (Array.isArray(existing)) {
                    existing.push(value)
                } else {
                    snapshot[key] = [existing, value]
                }
            } else {
                snapshot[key] = value
            }
        }

        return JSON.stringify(snapshot)
    }

    #update() {
        const isDirty = this.#buildSnapshot() !== this.#initialSnapshot
        for (const btn of this.submitTargets) {
            btn.disabled = !isDirty
            btn.setAttribute('aria-disabled', isDirty ? 'false' : 'true')
        }
    }
}