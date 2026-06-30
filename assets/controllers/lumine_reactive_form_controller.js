/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        computeUrl:   { type: String, default: '' },
        debounce:     { type: Number, default: 300 },
        resourceSlug: { type: String, default: '' },
    };

    #onFormInput  = null;
    #debounceTimer = null;

    connect() {
        this.#onFormInput = (e) => this.#handleInput(e);
        this.element.addEventListener('input',  this.#onFormInput);
        this.element.addEventListener('change', this.#onFormInput);
        this.#evaluate(null);
    }

    disconnect() {
        this.element.removeEventListener('input',  this.#onFormInput);
        this.element.removeEventListener('change', this.#onFormInput);
        this.#onFormInput = null;
        clearTimeout(this.#debounceTimer);
    }

    #handleInput(event) {
        this.#evaluate(event.target.name);
    }

    #evaluate(changedFieldName) {
        const fields = this.element.querySelectorAll('input, select, textarea');

        for (const input of fields) {
            if (input.dataset.reactiveVisibleWhen !== undefined) {
                const spec = JSON.parse(input.dataset.reactiveVisibleWhen);
                if (changedFieldName === null || spec.field === changedFieldName || this.#fieldNameMatches(spec.field, changedFieldName)) {
                    const shouldShow = this.#testCondition(spec, this.#getFieldValue(spec.field));
                    const wrapper = input.closest('[data-reactive-wrapper]') ?? input.closest('div');
                    if (wrapper) wrapper.hidden = !shouldShow;
                    if (!shouldShow) input.value = '';
                }
            }

            if (input.dataset.reactiveDisabledWhen !== undefined) {
                const spec = JSON.parse(input.dataset.reactiveDisabledWhen);
                if (changedFieldName === null || spec.field === changedFieldName || this.#fieldNameMatches(spec.field, changedFieldName)) {
                    const conditionMet = this.#testCondition(spec, this.#getFieldValue(spec.field));
                    input.disabled = conditionMet;
                    input.setAttribute('aria-disabled', conditionMet ? 'true' : 'false');
                }
            }

            if (input.dataset.reactiveRequiredWhen !== undefined) {
                const spec = JSON.parse(input.dataset.reactiveRequiredWhen);
                if (changedFieldName === null || spec.field === changedFieldName || this.#fieldNameMatches(spec.field, changedFieldName)) {
                    const conditionMet = this.#testCondition(spec, this.#getFieldValue(spec.field));
                    input.required = conditionMet;
                    input.setAttribute('aria-required', conditionMet ? 'true' : 'false');
                }
            }

            if (input.dataset.reactiveComputed === 'true') {
                const watchFields = JSON.parse(input.dataset.reactiveWatch ?? '[]');
                if (changedFieldName === null || watchFields.some((f) => this.#fieldNameMatches(f, changedFieldName))) {
                    this.#scheduleComputed();
                }
            }
        }
    }

    #scheduleComputed() {
        clearTimeout(this.#debounceTimer);
        this.#debounceTimer = setTimeout(() => this.#fetchComputed(), this.debounceValue);
    }

    async #fetchComputed() {
        if (!this.computeUrlValue) return;
        const formData  = new FormData(this.element);
        // Normalize keys: strip form prefix e.g. 'form[field]' → 'field'
        const formValues = {};
        for (const [key, value] of formData.entries()) {
            const match = key.match(/\[([^\]]+)\]$/);
            formValues[match ? match[1] : key] = value;
        }
        try {
            const resp = await fetch(this.computeUrlValue, {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body:    JSON.stringify({ resourceSlug: this.resourceSlugValue, formValues }),
            });
            if (!resp.ok) return;
            const data = await resp.json();
            for (const [name, value] of Object.entries(data.results ?? {})) {
                const input = this.element.querySelector(`[name$="[${name}]"]`);
                if (input) input.value = value;
            }
        } catch {
            // silent
        }
    }

    #testCondition(spec, currentValue) {
        switch (spec.op) {
            case 'eq':        return currentValue == spec.value;
            case 'neq':       return currentValue != spec.value;
            case 'gt':        return parseFloat(currentValue) > parseFloat(spec.value);
            case 'gte':       return parseFloat(currentValue) >= parseFloat(spec.value);
            case 'lt':        return parseFloat(currentValue) < parseFloat(spec.value);
            case 'lte':       return parseFloat(currentValue) <= parseFloat(spec.value);
            case 'in':        return Array.isArray(spec.value) && spec.value.includes(currentValue);
            case 'nin':       return Array.isArray(spec.value) && !spec.value.includes(currentValue);
            case 'empty':     return !currentValue || currentValue === '';
            case 'not_empty': return !!currentValue && currentValue !== '';
            default:          return false;
        }
    }

    #getFieldValue(fieldName) {
        const input = this.element.querySelector(`[name$="[${fieldName}]"]`);
        if (!input) return '';
        if (input.type === 'checkbox') return input.checked ? '1' : '';
        if (input.type === 'radio') {
            const checked = this.element.querySelector(`[name$="[${fieldName}]"]:checked`);
            return checked ? checked.value : '';
        }
        return input.value;
    }

    #fieldNameMatches(specField, changedName) {
        if (!changedName) return false;
        return changedName === specField || changedName.includes(`[${specField}]`) || changedName.endsWith(`[${specField}]`);
    }
}