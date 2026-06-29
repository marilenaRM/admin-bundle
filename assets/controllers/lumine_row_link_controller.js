/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

const INTERACTIVE_SELECTOR = 'a, button, input, select, textarea, label, form';

export default class extends Controller {
    static values = { url: String };

    navigate(event) {
        if (event.target.closest(INTERACTIVE_SELECTOR)) {
            return;
        }
        window.location.href = this.urlValue;
    }

    handleKeydown(event) {
        if (event.key !== 'Enter') {
            return;
        }
        if (event.target.closest(INTERACTIVE_SELECTOR)) {
            return;
        }
        window.location.href = this.urlValue;
    }
}