import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['list', 'item', 'addMenu'];
    static values = {
        blockDefinitions: { type: Array, default: [] },   // [{name, label, icon}]
        blockPrototypes: { type: Object, default: {} },   // {typeName: htmlString}
        allowReorder: { type: Boolean, default: false },
        addLabel: { type: String, default: 'Add block' },
        removeLabel: { type: String, default: 'Remove' },
        moveUpLabel: { type: String, default: 'Move up' },
        moveDownLabel: { type: String, default: 'Move down' },
        index: { type: Number, default: 0 },
    };

    #clickOutsideHandler = null;

    connect() {
        this.#clickOutsideHandler = (e) => this.#closeMenuIfOutside(e);
        document.addEventListener('click', this.#clickOutsideHandler);
    }

    disconnect() {
        document.removeEventListener('click', this.#clickOutsideHandler);
    }

    openAddMenu(event) {
        event.stopPropagation(); // prevent document click from closing immediately
        if (this.hasAddMenuTarget) {
            this.addMenuTarget.hidden = !this.addMenuTarget.hidden;
        }
    }

    addBlock(event) {
        const blockType = event.params.blockType;
        const proto = this.blockPrototypesValue[blockType];
        if (!proto) return;

        const idx = this.indexValue;
        const html = proto.replace(/__name__/g, String(idx));

        // Parse the server-rendered prototype HTML (trusted — from Twig form_widget)
        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        const fragment = tpl.content.cloneNode(true);

        // Build the block card via DOM API
        const label = this.#getLabelForType(blockType);
        const card = this.#buildCard(blockType, label, fragment);

        this.listTarget.appendChild(card);
        this.indexValue = idx + 1;

        // Close the dropdown
        if (this.hasAddMenuTarget) {
            this.addMenuTarget.hidden = true;
        }
    }

    removeBlock(event) {
        const item = event.currentTarget.closest('[data-lumine-builder-target="item"]');
        item?.remove();
    }

    moveUp(event) {
        const item = event.currentTarget.closest('[data-lumine-builder-target="item"]');
        if (!item) return;
        const prev = item.previousElementSibling;
        if (prev && prev.dataset.lumineBuilderTarget === 'item') {
            const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!reduced) {
                // No animation — just DOM swap (animation would require transitionend guards)
            }
            this.listTarget.insertBefore(item, prev);
        }
    }

    moveDown(event) {
        const item = event.currentTarget.closest('[data-lumine-builder-target="item"]');
        if (!item) return;
        const next = item.nextElementSibling;
        if (next && next.dataset.lumineBuilderTarget === 'item') {
            this.listTarget.insertBefore(next, item);
        }
    }

    #getLabelForType(blockType) {
        const def = this.blockDefinitionsValue.find((d) => d.name === blockType);
        return def ? def.label : blockType;
    }

    #buildCard(blockType, label, fieldsFragment) {
        const card = document.createElement('div');
        card.dataset.lumineBuilderTarget = 'item';
        card.dataset.lumineBuilderBlockType = blockType;
        card.className = 'p-3 bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-700 first:border-t-0';

        // Header
        const header = document.createElement('div');
        header.className = 'flex items-center justify-between mb-2';

        const typeLabel = document.createElement('span');
        typeLabel.className = 'text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide';
        typeLabel.textContent = label; // textContent — safe for user-derived text
        header.appendChild(typeLabel);

        const actions = document.createElement('div');
        actions.className = 'flex items-center gap-1';

        if (this.allowReorderValue) {
            actions.appendChild(this.#buildIconButton(
                this.moveUpLabelValue,
                'click->lumine-builder#moveUp',
                'p-1 rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition',
                // chevron-up SVG
                '<svg class="h-4 w-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5"/></svg>',
            ));
            actions.appendChild(this.#buildIconButton(
                this.moveDownLabelValue,
                'click->lumine-builder#moveDown',
                'p-1 rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition',
                // chevron-down SVG
                '<svg class="h-4 w-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>',
            ));
        }

        actions.appendChild(this.#buildIconButton(
            this.removeLabelValue,
            'click->lumine-builder#removeBlock',
            'p-1 rounded text-red-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/30 dark:hover:text-red-300 transition',
            // x-mark SVG
            '<svg class="h-4 w-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>',
        ));

        header.appendChild(actions);
        card.appendChild(header);

        // Fields body
        const body = document.createElement('div');
        body.className = 'space-y-3';
        body.appendChild(fieldsFragment);
        card.appendChild(body);

        return card;
    }

    #buildIconButton(ariaLabel, action, className, svgHtml) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.dataset.action = action;
        btn.className = className;
        btn.setAttribute('aria-label', ariaLabel); // ariaLabel comes from i18n translations — trusted
        btn.innerHTML = svgHtml; // SVG is hardcoded in source — not user input
        return btn;
    }

    #closeMenuIfOutside(e) {
        if (this.hasAddMenuTarget && !this.element.contains(e.target)) {
            this.addMenuTarget.hidden = true;
        }
    }
}
