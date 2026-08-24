# Stimulus Controllers

LumineAdminBundle ships 33 Stimulus controllers located in `assets/controllers/`.

## Coexistence with the application's own controllers

The bundle registers `assets/controllers/` by prepending it to StimulusBundle's `controller_paths`. Because that option has a default value (`%kernel.project_dir%/assets/controllers`) and a config default only applies when *no* source sets the option, prepending a path would drop the application's own directory. The bundle therefore re-states `%kernel.project_dir%/assets/controllers` alongside its own path, so both are registered:

```console
$ php bin/console debug:config stimulus

stimulus:
    controller_paths:
        - /path/to/vendor/sensiolabs/lumine-admin-bundle/assets/controllers
        - /path/to/project/assets/controllers
```

Nothing is required on the application side. Two consequences worth knowing:

- If the application configures `controller_paths` itself (to add a directory, or to move its controllers elsewhere), the bundle does not re-state the default — the application's declaration is authoritative and the bundle only appends its own path.
- The application's directory comes last, so an application controller with the same name as a bundle one (`chart`, typically) wins.

## Eager vs. Lazy loading

Controllers are split into two loading strategies:

### Eager (5 controllers)

Loaded on every page, immediately at bootstrap. These controllers are wired directly in `layout.html.twig` and must be initialized before any user interaction.

| Controller | Role |
|---|---|
| `lumine-layout` | Sidebar open/close, dark-mode toggle |
| `lumine-modal-action` | Modal action container in the layout |
| `lumine-confirm-modal` | Confirmation dialog rendered in the layout |
| `lumine-modal-crud` | CRUD create/edit modal rendered in the layout |
| `lumine-toast` | Flash message display (`flash_messages.html.twig`) |

### Lazy (28 controllers)

Loaded on-demand via `stimulusFetch: 'lazy'`. The browser downloads the controller JS only when a matching `data-controller` attribute is detected in the DOM. Pages that do not use a given feature pay zero cost for it.

| Controller | When it appears |
|---|---|
| `chart` | Dashboard widgets (imports Chart.js) |
| `lumine-autocomplete` | `AutocompleteField` |
| `lumine-builder` | `BuilderField` |
| `lumine-bulk` | List pages with bulk actions |
| `lumine-clipboard` | `ClipboardField` |
| `lumine-code-editor` | `CodeEditorField` (imports CodeMirror 6) |
| `lumine-collapsible` | Collapsible sections and filter panels |
| `lumine-collection` | `CollectionField` |
| `lumine-dirty-form` | Edit pages (disables submit until change) |
| `lumine-dropdown` | Table action column dropdowns |
| `lumine-form-guard` | Edit pages (navigation guard) |
| `lumine-inline-create` | Inline create modal |
| `lumine-media-upload` | `FileField` / `ImageField` |
| `lumine-nav-group` | Collapsible sidebar navigation groups |
| `lumine-notifications` | Notifications panel in sidebar |
| `lumine-password` | `PasswordField` |
| `lumine-reactive-form` | Edit forms with computed/reactive fields |
| `lumine-reorder` | Reorderable list items |
| `lumine-repeater` | `RepeaterField` |
| `lumine-rich-text` | `RichTextField` |
| `lumine-row-link` | Table rows (click row → Show page) |
| `lumine-shortcuts` | Edit / Show page action shortcuts |
| `lumine-slug` | `SlugField` |
| `lumine-table-columns` | Column visibility manager |
| `lumine-tabs` | Forms and panels with tabs |
| `lumine-tags` | `TagsField` |
| `lumine-toggle` | Collapsible section toggles |
| `lumine-wizard` | Multi-step wizard forms |

## Lazy loading (BKL-220)

Symfony UX Stimulus supports per-controller lazy loading: a controller file is only fetched by the browser once a matching `data-controller` attribute shows up in the DOM. This is opt-in via a magic comment on the **first line** of the controller file:

```js
/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    // ...
}
```

The AssetMapper / UX Stimulus bridge reads this comment at bundle-generation time and registers the controller as a dynamic `import()` instead of a static one in `controllers.json`. Simple pages (e.g. a list view with no `RepeaterField`, no dashboard chart) never download the JS for controllers they don't use, which keeps the initial JS payload small.

28 of the bundle's 33 controllers are annotated this way. The remaining 5 stay eager because they back universal, layout-level UI that must be initialized before any interaction — deferring them would risk a flash of uninitialized content:

| Controller | Why it stays eager |
|---|---|
| `lumine-layout` | Sidebar open/close, dark-mode toggle — present on every page |
| `lumine-modal-action` | Modal action container wired directly into `layout.html.twig` |
| `lumine-confirm-modal` | Confirmation dialog rendered in the layout on every page |
| `lumine-modal-crud` | CRUD create/edit modal rendered in the layout on every page |
| `lumine-toast` | Flash message display, included via `flash_messages.html.twig` on every page |

## Adding a new controller

1. Create `assets/controllers/lumine_<name>_controller.js`.
2. Decide eager vs. lazy:
   - **Eager**: the controller must be mounted before any user interaction on every page. Add it to `layout.html.twig` and do **not** add the annotation.
   - **Lazy**: add `/* stimulusFetch: 'lazy' */` as the **first line** of the file.
3. Update `tests/Unit/Stimulus/StimulusLazyLoadingTest.php` — add the filename to either `EAGER_CONTROLLERS` or `LAZY_CONTROLLERS`. The `testAllControllersAreClassified` test will fail if you forget.
