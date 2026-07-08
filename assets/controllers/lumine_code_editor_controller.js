/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
import { EditorState } from '@codemirror/state';
import { EditorView, keymap, lineNumbers, highlightActiveLine, highlightActiveLineGutter } from '@codemirror/view';
import { defaultKeymap, history, historyKeymap, indentWithTab } from '@codemirror/commands';
import { syntaxHighlighting, defaultHighlightStyle, indentOnInput, bracketMatching } from '@codemirror/language';
import { oneDark } from '@codemirror/theme-one-dark';
import { javascript } from '@codemirror/lang-javascript';
import { json } from '@codemirror/lang-json';
import { html } from '@codemirror/lang-html';
import { css } from '@codemirror/lang-css';
import { php } from '@codemirror/lang-php';
import { markdown } from '@codemirror/lang-markdown';

const LANGUAGE_EXTENSIONS = {
    javascript: () => javascript(),
    json: () => json(),
    html: () => html(),
    css: () => css(),
    php: () => php(),
    markdown: () => markdown(),
};

export default class extends Controller {
    static values = { language: { type: String, default: 'plain' } };
    static classes = ['editor'];

    #view = null;
    #textarea = null;
    #submitHandler = null;
    #themeObserver = null;

    connect() {
        this.#textarea = this.element.querySelector('textarea');
        if (!this.#textarea) return;

        this.#textarea.classList.add('sr-only');
        this.#textarea.setAttribute('tabindex', '-1');
        this.#textarea.setAttribute('aria-hidden', 'true');

        const mount = document.createElement('div');
        mount.className = this.hasEditorClass ? this.editorClasses.join(' ') : '';
        this.#textarea.after(mount);

        this.#view = new EditorView({
            state: this.#buildState(this.#textarea.value, this.#isDarkMode()),
            parent: mount,
        });

        this.#submitHandler = () => {
            this.#textarea.value = this.#view.state.doc.toString();
        };
        this.#textarea.form?.addEventListener('submit', this.#submitHandler);

        this.#themeObserver = new MutationObserver(() => this.#applyTheme());
        this.#themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    }

    disconnect() {
        if (this.#submitHandler) {
            this.#textarea?.form?.removeEventListener('submit', this.#submitHandler);
        }
        this.#themeObserver?.disconnect();
        this.#themeObserver = null;
        this.#view?.destroy();
        this.#view = null;
        this.#submitHandler = null;
    }

    #buildState(doc, dark) {
        return EditorState.create({
            doc,
            extensions: [
                lineNumbers(),
                highlightActiveLine(),
                highlightActiveLineGutter(),
                history(),
                indentOnInput(),
                bracketMatching(),
                syntaxHighlighting(defaultHighlightStyle, { fallback: true }),
                keymap.of([...defaultKeymap, ...historyKeymap, indentWithTab]),
                this.#languageExtension(),
                dark ? oneDark : [],
                EditorView.theme({ '&': { fontSize: '0.8125rem' } }),
            ],
        });
    }

    #languageExtension() {
        const build = LANGUAGE_EXTENSIONS[this.languageValue];

        return build ? build() : [];
    }

    #isDarkMode() {
        return document.documentElement.classList.contains('dark');
    }

    #applyTheme() {
        if (!this.#view) return;

        const dark = this.#isDarkMode();
        this.#view.setState(this.#buildState(this.#view.state.doc.toString(), dark));
    }
}
