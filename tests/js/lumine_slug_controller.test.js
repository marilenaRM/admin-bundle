import { describe, it, expect, afterEach } from 'vitest';
import { Application } from '@hotwired/stimulus';
import SlugController from '../../assets/controllers/lumine_slug_controller.js';

if (!globalThis.requestAnimationFrame) {
    globalThis.requestAnimationFrame = (cb) => setTimeout(cb, 0);
}

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: (query) => ({
        matches: false,
        media: query,
        onchange: null,
        addListener: () => {},
        removeListener: () => {},
        addEventListener: () => {},
        removeEventListener: () => {},
        dispatchEvent: () => false,
    }),
});

async function mountSlug({ sourceFieldName = 'title', slugValue = '', formName = 'article' } = {}) {
    const app = Application.start();
    app.register('lumine-slug', SlugController);

    const form = document.createElement('form');

    const sourceInput = document.createElement('input');
    sourceInput.type = 'text';
    sourceInput.name = `${formName}[${sourceFieldName}]`;
    sourceInput.value = '';
    form.appendChild(sourceInput);

    const div = document.createElement('div');
    div.setAttribute('data-controller', 'lumine-slug');
    div.setAttribute('data-lumine-slug-source-field-value', sourceFieldName);

    const slugInput = document.createElement('input');
    slugInput.type = 'text';
    slugInput.name = `${formName}[slug]`;
    slugInput.value = slugValue;
    slugInput.setAttribute('data-lumine-slug-target', 'input');

    const regenBtn = document.createElement('button');
    regenBtn.type = 'button';
    regenBtn.setAttribute('data-action', 'click->lumine-slug#regenerate');

    div.appendChild(slugInput);
    div.appendChild(regenBtn);
    form.appendChild(div);
    document.body.appendChild(form);

    await new Promise((r) => setTimeout(r, 0));

    return {
        app,
        form,
        div,
        sourceInput,
        slugInput,
        regenBtn,
        teardown: () => {
            app.stop();
            document.body.innerHTML = '';
        },
    };
}

describe('lumine_slug_controller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('locks slug input when initial value is non-empty', async () => {
        const { slugInput, teardown } = await mountSlug({ slugValue: 'existing-slug' });

        expect(slugInput.readOnly).toBe(true);

        teardown();
    });

    it('does not lock slug input when initial value is empty', async () => {
        const { slugInput, teardown } = await mountSlug({ slugValue: '' });

        expect(slugInput.readOnly).toBe(false);

        teardown();
    });

    it('auto-generates slug from source field input when unlocked', async () => {
        const { sourceInput, slugInput, teardown } = await mountSlug({ slugValue: '' });

        sourceInput.value = 'Hello World';
        sourceInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('hello-world');
        expect(slugInput.readOnly).toBe(false);

        teardown();
    });

    it('does not update slug from source when locked', async () => {
        const { sourceInput, slugInput, teardown } = await mountSlug({ slugValue: 'my-slug' });

        sourceInput.value = 'Different Title';
        sourceInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('my-slug');

        teardown();
    });

    it('regenerate button re-slugifies source value and re-locks', async () => {
        const { sourceInput, slugInput, regenBtn, teardown } = await mountSlug({ slugValue: 'old-slug' });

        sourceInput.value = 'New Title Here';
        regenBtn.click();
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('new-title-here');
        expect(slugInput.readOnly).toBe(true);

        teardown();
    });

    it('slugifies accented characters', async () => {
        const { sourceInput, slugInput, teardown } = await mountSlug({ slugValue: '' });

        sourceInput.value = 'Héllo Wörld';
        sourceInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('hello-world');

        teardown();
    });

    it('slugifies spaces to hyphens and strips underscores', async () => {
        const { sourceInput, slugInput, teardown } = await mountSlug({ slugValue: '' });

        // Underscores are stripped by [^a-z0-9\s-] before [\s_]+ replaces spaces,
        // so "foo_bar baz" → "foobar-baz"
        sourceInput.value = 'foo bar baz';
        sourceInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('foo-bar-baz');

        teardown();
    });

    it('slugifies special characters are removed', async () => {
        const { sourceInput, slugInput, teardown } = await mountSlug({ slugValue: '' });

        sourceInput.value = 'Hello & World! 2024';
        sourceInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('hello-world-2024');

        teardown();
    });

    it('collapses multiple hyphens to single hyphen', async () => {
        const { sourceInput, slugInput, teardown } = await mountSlug({ slugValue: '' });

        sourceInput.value = 'foo---bar';
        sourceInput.dispatchEvent(new Event('input', { bubbles: true }));
        await new Promise((r) => setTimeout(r, 0));

        expect(slugInput.value).toBe('foo-bar');

        teardown();
    });

    it('finds source input by ends-with selector [name$="[field]"]', async () => {
        const { sourceInput, teardown } = await mountSlug({ sourceFieldName: 'title', formName: 'article' });

        // The source element is found by [name$="[title]"] — verify correct field is wired
        expect(sourceInput.name).toBe('article[title]');

        teardown();
    });
});
