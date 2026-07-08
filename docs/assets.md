# Assets Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

LumineAdminBundle ships server-rendered Twig templates, Tailwind v4 classes, Stimulus controllers and Symfony UX LiveComponent integrations. The bundle does not require Alpine.js at runtime.

## CSS Sources

The consuming application must include the bundle templates in its Tailwind v4 source scan:

```css
/* assets/styles/app.css */
@import "tailwindcss";
@source "../vendor/sensiolabs/lumine-admin-bundle/templates/**/*.twig";
```

The demo app also scans the local bundle templates:

```css
@source "../../templates/**/*.twig";
@source "../../../templates/**/*.twig";
```

Use the `@source` rules that match your project layout. If Tailwind does not scan the bundle templates, the generated admin UI renders without the expected utility classes.

## AssetMapper and Importmap

The bundled UI is designed for Symfony AssetMapper and importmap. The application entrypoint must be rendered in the base layout:

```twig
{{ importmap('app') }}
```

The demo app uses a conventional entrypoint:

```js
// assets/app.js
import '@hotwired/turbo';
import './stimulus_bootstrap.js';
import './styles/app.css';
```

AssetMapper exposes the application entrypoint, local application assets and package assets declared by importmap. The bundle templates call `asset()` only for public paths such as uploaded files; the JavaScript behavior is loaded through Stimulus, Turbo and importmap.

## JavaScript Runtime

The consuming application needs Hotwire Turbo, Symfony UX's Stimulus bootstrap and the LiveComponent runtime in its importmap:

```php
// app/importmap.php
return [
    'app' => [
        'path' => './assets/app.js',
        'entrypoint' => true,
    ],
    '@hotwired/stimulus' => [
        'version' => '3.2.2',
    ],
    '@hotwired/turbo' => [
        'version' => '8.0.23',
    ],
    '@symfony/stimulus-bundle' => [
        'path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js',
    ],
    '@symfony/ux-live-component' => [
        'path' => './vendor/symfony/ux-live-component/assets/dist/live_controller.js',
    ],
    'chart.js/auto' => [
        'version' => '4.5.1',
    ],
    '@kurkle/color' => [
        'version' => '0.3.4',
    ],
]
```

Chart entries are only required when chart widgets are used.

Turbo is required for row modal actions because their forms are loaded into a `<turbo-frame>`. Without `@hotwired/turbo` in the entrypoint, the modal opens but keeps displaying its loading state.

The demo app's `assets/controllers.json` enables Symfony UX LiveComponent and auto-imports its CSS:

```json
{
    "controllers": {
        "@symfony/ux-live-component": {
            "live": {
                "enabled": true,
                "fetch": "eager",
                "autoimport": {
                    "@symfony/ux-live-component/dist/live.min.css": true
                }
            }
        }
    }
}
```

The bundle controllers live under `assets/controllers/` and are registered through the standard Stimulus bundle loader. The current controller set is:

| Controller | Responsibility |
|---|---|
| `chart` | Chart.js dashboard widgets |
| `lumine-bulk` | Select-all and bulk action state |
| `lumine-collapsible` | Collapsible form sections |
| `lumine-code-editor` | CodeMirror 6 code editor field |
| `lumine-collection` | Collection field row add/remove |
| `lumine-confirm-modal` | Native confirm dialog for destructive actions |
| `lumine-layout` | Dark mode and mobile sidebar state |
| `lumine-modal-action` | Row modal action loading/submission |
| `lumine-password` | Password visibility toggle |
| `lumine-rich-text` | Rich text textarea toolbar behavior |
| `lumine-slug` | Slug generation helper |
| `lumine-tabs` | Form/detail tabs and URL hash state |
| `lumine-tags` | Tags input behavior |
| `lumine-toast` | Flash toast dismissal |
| `lumine-wizard` | Wizard step navigation |

## LiveComponent

`symfony/ux-live-component` is required by the bundle package and used for the resource list and global search. The application must load the LiveComponent runtime through importmap and enable the controller in `assets/controllers.json`, including the `@symfony/ux-live-component/dist/live.min.css` auto-import.

LiveComponent powers:

- debounced resource search
- list refreshes on URL state changes
- filter state persisted in the query string
- global search suggestions

## Chart.js

Chart widgets require Chart.js in the consumer application importmap:

```bash
php bin/console importmap:require chart.js
```

The bundled chart controller imports `chart.js/auto`. Importmap adds the associated `@kurkle/color` package as a transitive dependency. Without those entries, dashboard chart widgets cannot initialize.

## CodeMirror (CodeEditorField)

`CodeEditorField` requires CodeMirror 6 in the consumer application importmap. Require the modular packages individually — **not** the `codemirror` meta-package, whose larger transitive dependency graph currently trips the jsDelivr resolver used by `importmap:require` (fails resolving `crelt` as a nested dependency; requiring the `@codemirror/*` packages directly works cleanly):

```bash
php bin/console importmap:require \
    @codemirror/state @codemirror/view @codemirror/commands @codemirror/language \
    @codemirror/lang-javascript @codemirror/lang-json @codemirror/lang-html \
    @codemirror/lang-css @codemirror/lang-php @codemirror/lang-markdown \
    @codemirror/theme-one-dark
```

This pulls in `@lezer/*` parser packages, `style-mod`, `w3c-keyname`, `crelt` and `@marijn/find-cluster-break` as transitive dependencies. The bundled `lumine-code-editor` controller (`stimulusFetch: 'lazy'`) only downloads on pages that render a `CodeEditorField`; other pages pay zero cost for it. Without these importmap entries, `CodeEditorField` forms fail to mount the editor.

## Stimulus Controllers

The bundle's frontend interactions are implemented with Stimulus controllers, not Alpine.js. That includes the sidebar, tabs, wizard, toast, confirm modal, bulk actions, collection rows, tags, slug, password, rich text and chart widgets.

User-facing labels generated by Stimulus controllers are passed from Twig through translated `data-*-value` attributes. Applications can override translations in the `LumineAdminBundle` domain without replacing the controllers.

Per DEC-006, Alpine.js is not a bundle dependency and is not part of the public frontend contract. Keep custom JavaScript in the application if you need extra behavior; adding Alpine.js to the application is optional application code and does not affect LumineAdminBundle.

## Practical Setup

For a consuming application, the minimal frontend checklist is:

1. Include the bundle templates in Tailwind's `@source`.
2. Load `@hotwired/turbo` from the application entrypoint.
3. Load the standard Symfony Stimulus bootstrap.
4. Keep `@symfony/ux-live-component` in the importmap.
5. Add Chart.js only if you use dashboard charts.
6. Do not add Alpine.js for the bundle itself.
