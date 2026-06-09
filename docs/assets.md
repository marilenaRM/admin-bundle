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

## JavaScript Runtime

The consuming application needs Symfony UX's Stimulus bootstrap and the LiveComponent runtime in its importmap:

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
    '@symfony/stimulus-bundle' => [
        'path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js',
    ],
    '@symfony/ux-live-component' => [
        'path' => './vendor/symfony/ux-live-component/assets/dist/live_controller.js',
    ],
]
```

The demo app entrypoint imports the Stimulus bootstrap and the shared CSS:

```js
// app/assets/app.js
import './stimulus_bootstrap.js';
import './styles/app.css';
```

The bundle controllers live under `assets/controllers/` and are registered through the standard Stimulus bundle loader. The current controller set covers:

- layout and dark mode
- sidebar open/close on mobile
- flash toasts
- confirm delete dialog
- bulk selection
- modal actions
- tabs and wizard navigation
- collapsible sections
- tags, slug, password and rich-text widgets
- collection entry management
- chart rendering

## LiveComponent

`symfony/ux-live-component` is required by the bundle package and used for the resource list and global search. The application must load the LiveComponent runtime through its importmap and include the generated LiveComponent CSS from the package.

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

The bundled chart controller expects `chart.js/auto` and the associated color helper from the importmap. Without it, dashboard chart widgets cannot initialize.

## Stimulus Controllers

The bundle's frontend interactions are implemented with Stimulus controllers, not Alpine.js. That includes the sidebar, tabs, wizard, toast, confirm modal, bulk actions, collection rows, tags, slug, password, rich text and chart widgets.

Keep custom JavaScript in the application if you need extra behavior. The bundle does not expose Alpine-specific hooks or a public Alpine contract.

## Practical Setup

For a consuming application, the minimal frontend checklist is:

1. Include the bundle templates in Tailwind's `@source`.
2. Load the standard Symfony Stimulus bootstrap.
3. Keep `@symfony/ux-live-component` in the importmap.
4. Add Chart.js only if you use dashboard charts.
5. Do not add Alpine.js for the bundle itself.
