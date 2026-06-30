/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'toggle'];
    static values = {
        showLabel: { type: String, default: 'Show password' },
        hideLabel: { type: String, default: 'Hide password' },
    };

    toggle(event) {
        event.preventDefault();
        const isPassword = this.inputTarget.type === 'password';
        this.inputTarget.type = isPassword ? 'text' : 'password';
        this.toggleTarget.setAttribute('aria-label', isPassword ? this.hideLabelValue : this.showLabelValue);
    }
}