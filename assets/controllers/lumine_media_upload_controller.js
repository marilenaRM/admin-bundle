/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

const IMAGE_EXTENSIONS = new Set(['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg']);

export default class extends Controller {
    static targets = ['item', 'list', 'fileInput', 'existingHidden', 'deletedHidden'];
    static values = {
        uploadDir: { type: String, default: 'uploads/media' },
        maxFiles: { type: Number, default: 10 },
        existing: { type: Array, default: [] },
    };

    #dragSrcEl = null;
    #changeHandler = null;
    #srcElement = null;
    #leaving = false;
    #objectUrls = [];
    #dataTransfer = null;

    connect() {
        this.#srcElement = this.element;
        this.#dataTransfer = new DataTransfer();
        this.#changeHandler = this.#onFilesChange.bind(this);
        this.fileInputTarget.addEventListener('change', this.#changeHandler);
        this.#renderExisting();
    }

    disconnect() {
        this.fileInputTarget.removeEventListener('change', this.#changeHandler);
        for (const url of this.#objectUrls) {
            URL.revokeObjectURL(url);
        }
        this.#objectUrls = [];
    }

    itemTargetConnected(item) {
        this.#setupDrag(item);
    }

    triggerPick() {
        this.fileInputTarget.click();
    }

    removeItem(event) {
        const item = event.currentTarget.closest('[data-lumine-media-upload-target="item"]');
        if (!item) return;

        if (item.dataset.new !== 'true') {
            const filename = item.dataset.filename;
            if (filename) {
                let deleted = [];
                try {
                    deleted = JSON.parse(this.deletedHiddenTarget.value || '[]');
                    if (!Array.isArray(deleted)) deleted = [];
                } catch {
                    deleted = [];
                }
                if (!deleted.includes(filename)) {
                    deleted.push(filename);
                }
                this.deletedHiddenTarget.value = JSON.stringify(deleted);
            }
        } else {
            const removedName = item.dataset.filename ?? '';
            const remaining = new DataTransfer();
            for (const file of this.#dataTransfer.files) {
                if (file.name !== removedName) {
                    remaining.items.add(file);
                }
            }
            this.#dataTransfer = remaining;
            this.fileInputTarget.files = this.#dataTransfer.files;
        }

        item.remove();
        this.#syncExistingHidden();
    }

    #renderExisting() {
        const list = this.existingValue;
        if (!Array.isArray(list)) return;

        for (const filename of list) {
            const li = this.#buildItemElement(filename);
            this.listTarget.appendChild(li);
        }
    }

    #buildItemElement(filename, isNew = false) {
        const li = document.createElement('li');
        li.setAttribute('data-lumine-media-upload-target', 'item');
        li.setAttribute('data-filename', filename);
        if (isNew) {
            li.setAttribute('data-new', 'true');
        }
        li.className = 'flex items-center gap-2 px-2 py-1 rounded border border-gray-200 bg-white';

        // Grip icon
        const grip = document.createElement('span');
        grip.setAttribute('aria-hidden', 'true');
        grip.className = 'cursor-grab text-gray-400 select-none';
        grip.textContent = '⠿';
        li.appendChild(grip);

        // Preview
        const ext = filename.split('.').pop()?.toLowerCase() ?? '';
        if (IMAGE_EXTENSIONS.has(ext)) {
            const img = document.createElement('img');
            img.src = '/' + this.uploadDirValue + '/' + filename;
            img.className = 'h-10 w-10 object-cover rounded';
            img.setAttribute('alt', '');
            li.appendChild(img);
        } else {
            const icon = document.createElement('span');
            icon.setAttribute('aria-hidden', 'true');
            icon.className = 'h-10 w-10 flex items-center justify-center text-gray-400 text-xl';
            icon.textContent = '📄';
            li.appendChild(icon);
        }

        // Filename label
        const label = document.createElement('span');
        label.textContent = filename;
        label.className = 'flex-1 text-sm truncate';
        li.appendChild(label);

        // Delete button
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.dataset.action = 'click->lumine-media-upload#removeItem';
        btn.setAttribute('aria-label', 'Supprimer ' + filename);
        btn.className = 'text-red-500 hover:text-red-700 text-sm leading-none';
        btn.textContent = '×';
        li.appendChild(btn);

        return li;
    }

    #setupDrag(item) {
        if (item.dataset.dragBound) return;
        item.dataset.dragBound = '1';
        item.draggable = true;

        item.addEventListener('dragstart', (e) => {
            this.#dragSrcEl = item;
            e.dataTransfer.effectAllowed = 'move';
        });

        item.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
        });

        item.addEventListener('drop', (e) => {
            e.preventDefault();
            if (this.#dragSrcEl === item) return;

            const items = Array.from(this.itemTargets);
            const srcIdx = items.indexOf(this.#dragSrcEl);
            const dstIdx = items.indexOf(item);

            if (srcIdx < dstIdx) {
                item.after(this.#dragSrcEl);
            } else {
                item.before(this.#dragSrcEl);
            }

            this.#syncExistingHidden();
        });
    }

    #onFilesChange(event) {
        const files = event.target.files;
        if (!files) return;

        for (const file of files) {
            if (this.#countAllItems() >= this.maxFilesValue) break;

            this.#dataTransfer.items.add(file);

            const li = document.createElement('li');
            li.setAttribute('data-lumine-media-upload-target', 'item');
            li.setAttribute('data-new', 'true');
            li.setAttribute('data-filename', file.name);
            li.className = 'flex items-center gap-2 px-2 py-1 rounded border border-gray-200 bg-white';

            // Grip icon
            const grip = document.createElement('span');
            grip.setAttribute('aria-hidden', 'true');
            grip.className = 'cursor-grab text-gray-400 select-none';
            grip.textContent = '⠿';
            li.appendChild(grip);

            // Preview
            if (file.type.startsWith('image/')) {
                const objectUrl = URL.createObjectURL(file);
                this.#objectUrls.push(objectUrl);
                const img = document.createElement('img');
                img.src = objectUrl;
                img.className = 'h-10 w-10 object-cover rounded';
                img.setAttribute('alt', '');
                li.appendChild(img);
            } else {
                const icon = document.createElement('span');
                icon.setAttribute('aria-hidden', 'true');
                icon.className = 'h-10 w-10 flex items-center justify-center text-gray-400 text-xl';
                icon.textContent = '📄';
                li.appendChild(icon);
            }

            // Filename label
            const label = document.createElement('span');
            label.textContent = file.name;
            label.className = 'flex-1 text-sm truncate';
            li.appendChild(label);

            // Delete button
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.action = 'click->lumine-media-upload#removeItem';
            btn.setAttribute('aria-label', 'Supprimer ' + file.name);
            btn.className = 'text-red-500 hover:text-red-700 text-sm leading-none';
            btn.textContent = '×';
            li.appendChild(btn);

            this.listTarget.appendChild(li);
        }

        this.fileInputTarget.files = this.#dataTransfer.files;

        this.#syncExistingHidden();
    }

    #syncExistingHidden() {
        const filenames = this.itemTargets
            .filter(item => !item.dataset.new)
            .map(item => item.dataset.filename)
            .filter(Boolean);

        this.existingHiddenTarget.value = JSON.stringify(filenames);
    }

    #countAllItems() {
        return this.itemTargets.length;
    }
}