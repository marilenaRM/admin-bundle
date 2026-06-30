# Stimulus Controllers

LumineAdminBundle ships 31 Stimulus controllers located in `assets/controllers/`.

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

### Lazy (26 controllers)

Loaded on-demand via `stimulusFetch: 'lazy'`. The browser downloads the controller JS only when a matching `data-controller` attribute is detected in the DOM. Pages that do not use a given feature pay zero cost for it.

| Controller | When it appears |
|---|---|
| `chart` | Dashboard widgets (imports Chart.js) |
| `lumine-autocomplete` | `AutocompleteField` |
| `lumine-builder` | `BuilderField` |
| `lumine-bulk` | List pages with bulk actions |
| `lumine-clipboard` | `ClipboardField` |
| `lumine-collapsible` | Collapsible sections and filter panels |
| `lumine-collection` | `CollectionField` |
| `lumine-dirty-form` | Edit pages (disables submit until change) |
| `lumine-dropdown` | Table action column dropdowns |
| `lumine-form-guard` | Edit pages (navigation guard) |
| `lumine-inline-create` | Inline create modal |
| `lumine-media-upload` | `FileField` / `ImageField` |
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

## Adding a new controller

1. Create `assets/controllers/lumine_<name>_controller.js`.
2. Decide eager vs. lazy:
   - **Eager**: the controller must be mounted before any user interaction on every page. Add it to `layout.html.twig` and do **not** add the annotation.
   - **Lazy**: add `/* stimulusFetch: 'lazy' */` as the **first line** of the file.
3. Update `tests/Unit/Stimulus/StimulusLazyLoadingTest.php` — add the filename to either `EAGER_CONTROLLERS` or `LAZY_CONTROLLERS`. The `testAllControllersAreClassified` test will fail if you forget.
