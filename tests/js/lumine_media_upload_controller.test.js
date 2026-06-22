import { describe, it, expect, afterEach, beforeEach, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import MediaUploadController from '../../assets/controllers/lumine_media_upload_controller.js';

if (typeof DataTransfer === 'undefined') {
    global.DataTransfer = class {
        #files = [];
        get items() {
            const self = this;
            return {
                add(file) { self.#files.push(file); },
                remove(index) { self.#files.splice(index, 1); },
            };
        }
        get files() {
            const arr = [...this.#files];
            arr[Symbol.iterator] = Array.prototype[Symbol.iterator];
            return arr;
        }
    };
}

async function mountMediaUpload({
    existing = [],
    uploadDir = 'uploads/media',
    maxFiles = 10,
} = {}) {
    const app = Application.start();
    app.register('lumine-media-upload', MediaUploadController);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-media-upload');
    div.setAttribute('data-lumine-media-upload-upload-dir-value', uploadDir);
    div.setAttribute('data-lumine-media-upload-max-files-value', String(maxFiles));
    div.setAttribute('data-lumine-media-upload-existing-value', JSON.stringify(existing));

    // List container
    const ul = document.createElement('ul');
    ul.setAttribute('data-lumine-media-upload-target', 'list');
    div.appendChild(ul);

    // File input target
    const fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.multiple = true;
    fileInput.setAttribute('data-lumine-media-upload-target', 'fileInput');
    div.appendChild(fileInput);

    // existingHidden target
    const existingHidden = document.createElement('input');
    existingHidden.type = 'hidden';
    existingHidden.value = '[]';
    existingHidden.setAttribute('data-lumine-media-upload-target', 'existingHidden');
    div.appendChild(existingHidden);

    // deletedHidden target
    const deletedHidden = document.createElement('input');
    deletedHidden.type = 'hidden';
    deletedHidden.value = '[]';
    deletedHidden.setAttribute('data-lumine-media-upload-target', 'deletedHidden');
    div.appendChild(deletedHidden);

    document.body.appendChild(div);

    // Wait for Stimulus to connect
    await new Promise((resolve) => setTimeout(resolve, 0));

    return {
        app,
        div,
        ul,
        fileInput,
        existingHidden,
        deletedHidden,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_media_upload_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('renders existing files as <li> elements on connect()', async () => {
        const { ul, teardown } = await mountMediaUpload({
            existing: ['photo.jpg', 'document.pdf'],
        });

        const items = ul.querySelectorAll('li[data-lumine-media-upload-target="item"]');
        expect(items).toHaveLength(2);
        expect(items[0].dataset.filename).toBe('photo.jpg');
        expect(items[1].dataset.filename).toBe('document.pdf');

        teardown();
    });

    it('renders no <li> when existing value is empty', async () => {
        const { ul, teardown } = await mountMediaUpload({ existing: [] });

        const items = ul.querySelectorAll('li');
        expect(items).toHaveLength(0);

        teardown();
    });

    it('clicking the delete button adds filename to deletedHidden', async () => {
        const { ul, deletedHidden, teardown } = await mountMediaUpload({
            existing: ['photo.jpg'],
        });

        const btn = ul.querySelector('button[aria-label="Supprimer photo.jpg"]');
        expect(btn).not.toBeNull();
        btn.click();

        const deleted = JSON.parse(deletedHidden.value);
        expect(deleted).toContain('photo.jpg');

        teardown();
    });

    it('clicking the delete button removes the <li> from the DOM', async () => {
        const { ul, teardown } = await mountMediaUpload({
            existing: ['photo.jpg'],
        });

        const btn = ul.querySelector('button[aria-label="Supprimer photo.jpg"]');
        btn.click();

        const items = ul.querySelectorAll('li[data-lumine-media-upload-target="item"]');
        expect(items).toHaveLength(0);

        teardown();
    });

    it('does not add a new file item to deletedHidden when removed', async () => {
        const { ul, deletedHidden, teardown } = await mountMediaUpload({
            existing: ['photo.jpg'],
        });

        // Simulate a newly added item (data-new="true") — these should not go into deleted
        const newLi = document.createElement('li');
        newLi.setAttribute('data-lumine-media-upload-target', 'item');
        newLi.setAttribute('data-new', 'true');
        newLi.setAttribute('data-filename', 'new-upload.png');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.dataset.action = 'click->lumine-media-upload#removeItem';
        btn.setAttribute('aria-label', 'Supprimer new-upload.png');
        btn.textContent = '×';
        newLi.appendChild(btn);
        ul.appendChild(newLi);

        btn.click();

        const deleted = JSON.parse(deletedHidden.value);
        expect(deleted).not.toContain('new-upload.png');

        teardown();
    });

    it('builds image items via DOM API — no innerHTML with filename content', async () => {
        const { ul, teardown } = await mountMediaUpload({
            existing: ['photo.jpg'],
        });

        const li = ul.querySelector('li[data-filename="photo.jpg"]');
        expect(li).not.toBeNull();

        // The img must be created via createElement — verify src attribute is set, not innerHTML
        const img = li.querySelector('img');
        expect(img).not.toBeNull();
        expect(img.src).toContain('photo.jpg');

        // Confirm that innerHTML of the li does NOT contain unsanitized filename as raw HTML injection
        // (the filename itself is used in src/alt/aria-label but should not appear as raw HTML tags)
        const dangerousFilename = '<img src=x onerror=alert(1)>.jpg';
        const { ul: ul2, teardown: teardown2 } = await mountMediaUpload({
            existing: [dangerousFilename],
        });

        const li2 = ul2.querySelector(`li[data-filename="${dangerousFilename}"]`);
        expect(li2).not.toBeNull();

        // The span label should use textContent, not innerHTML — no raw <img> tag in the DOM
        const injectedImgs = li2.querySelectorAll('img[onerror]');
        expect(injectedImgs).toHaveLength(0);

        teardown2();
        teardown();
    });

    it('existing image files get an <img> element, non-image files get a span icon', async () => {
        const { ul, teardown } = await mountMediaUpload({
            existing: ['photo.png', 'report.pdf'],
        });

        const imgItem = ul.querySelector('li[data-filename="photo.png"]');
        const pdfItem = ul.querySelector('li[data-filename="report.pdf"]');

        expect(imgItem.querySelector('img')).not.toBeNull();
        expect(pdfItem.querySelector('img')).toBeNull();
        expect(pdfItem.querySelector('span[aria-hidden]')).not.toBeNull();

        teardown();
    });
});
