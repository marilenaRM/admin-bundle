import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = { toolbar: Array };
    static classes = ['toolbar', 'editor', 'button'];

    #textarea = null;
    #toolbarEl = null;
    #editorEl = null;
    #submitHandler = null;

    connect() {
        this.#textarea = this.element.querySelector('textarea');
        if (!this.#textarea) return;

        this.#toolbarEl = document.createElement('div');
        this.#toolbarEl.className = this.toolbarClasses.join(' ');
        this.#buildButtons(this.#toolbarEl);
        this.element.prepend(this.#toolbarEl);

        this.#editorEl = document.createElement('div');
        this.#editorEl.setAttribute('contenteditable', 'true');
        this.#editorEl.setAttribute('role', 'textbox');
        this.#editorEl.setAttribute('aria-multiline', 'true');
        this.#editorEl.className = this.editorClasses.join(' ');
        this.#editorEl.innerHTML = this.#sanitize(this.#textarea.value);
        this.#toolbarEl.after(this.#editorEl);

        this.#submitHandler = () => {
            this.#textarea.value = this.#editorEl.innerHTML;
        };
        this.#textarea.form?.addEventListener('submit', this.#submitHandler);
    }

    disconnect() {
        if (this.#submitHandler) {
            this.#textarea?.form?.removeEventListener('submit', this.#submitHandler);
        }
        this.#toolbarEl?.remove();
        this.#editorEl?.remove();
        this.#toolbarEl = null;
        this.#editorEl = null;
        this.#submitHandler = null;
    }

    // Strips event-handler attributes and removes unsafe elements from HTML produced by the editor.
    // Server-side renderDetailValue() applies an equivalent strip on save; this covers the edit page load path.
    #sanitize(html) {
        const doc = document.implementation.createHTMLDocument('');
        const root = doc.body.appendChild(doc.createElement('div'));
        root.innerHTML = html;
        root.querySelectorAll('script,style,iframe,object,embed,form,input').forEach(el => el.remove());
        root.querySelectorAll('*').forEach(el => {
            Array.from(el.attributes).forEach(attr => {
                if (/^on/i.test(attr.name)) el.removeAttribute(attr.name);
            });
        });
        return root.innerHTML;
    }

    #buildButtons(container) {
        const commands = [
            { cmd: 'bold', html: '<strong>B</strong>', title: 'Gras' },
            { cmd: 'italic', html: '<em>I</em>', title: 'Italique' },
            { cmd: 'underline', html: '<u>U</u>', title: 'Souligné' },
            { cmd: 'strikeThrough', html: '<s>S</s>', title: 'Barré' },
            { cmd: 'insertOrderedList', html: '1.', title: 'Liste numérotée' },
            { cmd: 'insertUnorderedList', html: '•', title: 'Liste à puces' },
        ];
        const allowed = this.toolbarValue;
        for (const { cmd, html, title } of commands) {
            if (allowed.length > 0 && !allowed.includes(cmd)) continue;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerHTML = html;
            btn.title = title;
            btn.className = this.buttonClasses.join(' ');
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                document.execCommand(cmd, false, null);
            });
            container.appendChild(btn);
        }
    }
}
