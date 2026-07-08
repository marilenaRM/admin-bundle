# Configuration Reference

For the route-name, template, and backward compatibility contract, see the [Public API and BC policy](public-api.md).

## Installation

### With Symfony Flex (recommended)

```bash
composer require sensiolabs/lumine-admin-bundle
```

The package requires Symfony, Doctrine ORM and Symfony UX LiveComponent. Install the frontend/runtime packages expected by the bundled UI templates in your application:

```bash
composer require symfony/asset symfony/asset-mapper symfony/ux-live-component symfonycasts/tailwind-bundle
```

For chart widgets, install Chart.js in your importmap:

```bash
php bin/console importmap:require chart.js
```

Excel `.xlsx` export is optional and requires PhpSpreadsheet:

```bash
composer require phpoffice/phpspreadsheet
```

Flex automatically generates:
- `config/packages/lumine_admin.yaml` — base configuration
- `config/routes/lumine_admin.yaml` — route import

> **Contrib recipes** require `"allow-contrib": true` in your project's `composer.json`. Enable it with:
> ```bash
> composer config extra.symfony.allow-contrib true
> ```

### Without Symfony Flex

Create the files manually:

```yaml
# config/routes/lumine_admin.yaml
lumine_admin:
    resource: '@LumineAdminBundle/config/routes.yaml'
```

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    title: 'Administration'
    security:
        guard_role: 'ROLE_ADMIN'
        login_route: 'app_login'
```

---

## `lumine_admin.yaml` keys

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    title: 'Administration'      # Displayed in the navbar and browser <title>
    route_prefix: '/admin'       # URL prefix for all admin routes
    primary_color: 'indigo'      # Tailwind color name for buttons and accents
    dark_mode: false             # Static default — users can toggle at runtime
    showcase_features: false     # Demo/dev only — never force true in production
    locales: ['en', 'fr']        # Locales exposed in the admin language switcher

    security:
        guard_role: 'ROLE_ADMIN'   # Role required to access any admin page
        login_route: 'app_login'   # Route name for the login page redirect

    impersonation:
        enabled: false             # Opt-in: show switch_user UI in the sidebar
```

### `title`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.title` | `'Administration'` | `string` |

Displayed in the sidebar header, page `<title>`, and flash messages.

### `route_prefix`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.route_prefix` | `'/admin'` | `string` |

Prefix for all auto-generated routes (`admin_dashboard`, `admin_resource_list`, etc.). Change it if `/admin` conflicts with an existing route.

### `primary_color`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.primary_color` | `'indigo'` | `string` |

Any Tailwind v4 color name: `blue`, `violet`, `emerald`, `rose`, etc. Used for primary buttons and focus rings.

The bundle maps every `primary-*` CSS variable to the configured Tailwind palette
in the base layout, so changing this option changes buttons, links, focus rings,
badges, and other accents consistently. The value must be a Tailwind color name;
arbitrary CSS and the reserved name `primary` are rejected.

The host stylesheet must emit the Tailwind palettes and declare the semantic
`primary` namespace used by the bundle templates:

```css
@import "tailwindcss" theme(static);
@source "../vendor/sensiolabs/lumine-admin-bundle/templates/**/*.twig";

@theme {
    --color-primary-50: var(--color-indigo-50);
    --color-primary-100: var(--color-indigo-100);
    --color-primary-200: var(--color-indigo-200);
    --color-primary-300: var(--color-indigo-300);
    --color-primary-400: var(--color-indigo-400);
    --color-primary-500: var(--color-indigo-500);
    --color-primary-600: var(--color-indigo-600);
    --color-primary-700: var(--color-indigo-700);
    --color-primary-800: var(--color-indigo-800);
    --color-primary-900: var(--color-indigo-900);
    --color-primary-950: var(--color-indigo-950);
}
```

Applications overriding the `stylesheets` block should keep the variables emitted
by the base layout or reproduce the same aliases in their own stylesheet. The base
layout falls back to the current indigo palette when a selected Tailwind variable
is absent, preserving the default rendering for applications using the previous
stylesheet setup.

### `dark_mode`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.dark_mode` | `false` | `bool` |

Static default loaded on first visit. Users can toggle dark mode at runtime; the choice is stored in `localStorage`.

### `showcase_features`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.showcase_features` | `false` | `bool` |

Renders a "Demonstrated features" callout on top of each page, exposed to Twig as `admin.showcase_features`. Intended for demo/dev environments to highlight bundle capabilities; disable by default so it never leaks into real applications. Enable it only under `when@dev`/`when@test` in `config/packages/lumine_admin.yaml` — never force it on in production.

### `locales`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.locales` | `['en', 'fr']` | `string[]` |

Locales exposed in the navbar language switcher. The selected locale is stored in the user's session and applied to later admin requests. Only list locales your application actually supports here — this key does not need to match the full set of locales the bundle ships translations for (see below).

#### Locales shipped with the bundle

The `LumineAdminBundle` translation domain (`translations/LumineAdminBundle.*.yaml`) ships complete translations for:

| Code | Language |
|---|---|
| `en` | English (reference locale) |
| `fr` | French |
| `de` | German |
| `es` | Spanish |
| `it` | Italian |
| `pt` | Portuguese |
| `nl` | Dutch |
| `pl` | Polish |

`en` is the reference locale: every other locale file is guaranteed, by an automated test, to expose the exact same set of translation keys — no missing or extra keys, and no empty values. Add any of these codes to `lumine_admin.locales` to expose them in the language switcher; no further setup is required.

None of the shipped locales are right-to-left; enabling a RTL locale in `lumine_admin.locales` (or via `AdminLocaleListener`) requires contributing its `LumineAdminBundle.<locale>.yaml` translation file first (see below). See [RTL support](rtl.md) for the `rtl_locales` option and the logical-properties migration.

### `rtl_locales`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.rtl_locales` | `['ar', 'he', 'fa', 'ur']` | `string[]` |

Locale codes rendered right-to-left. When the current admin locale (`app.request.locale`) is in this list, the base layout sets `dir="rtl"` on `<html>`; otherwise `dir="ltr"`. Independent from `locales` — a locale does not need to be in `lumine_admin.locales` to be treated as RTL here. See [RTL support](rtl.md) for the full logical-properties migration this powers.

#### Contributing a locale

To add a new locale to the bundle:

1. Copy `translations/LumineAdminBundle.en.yaml` to `translations/LumineAdminBundle.<locale>.yaml` (e.g. `LumineAdminBundle.ja.yaml`).
2. Translate every value, keeping the key on the left untouched — the key tree must stay identical to the `en` file.
3. Preserve placeholders exactly as written (`%count%`, `%label%`, `%field%`, `__item__`, etc.) — only translate the surrounding text.
4. YAML quoting: wrap any value containing an apostrophe (`'`) in double quotes (`"..."`) instead of single quotes, since an unescaped `'` inside single-quoted YAML breaks parsing. Values without an apostrophe can use single or no quotes, matching the style of the surrounding file.
5. Mind admin-specific vocabulary (record, soft delete, bulk action, slug, impersonation…) — prefer the idiomatic term used by admin/back-office tools in the target language over a literal translation.
6. Run the parity test to confirm the new file is complete and well-formed:
   ```bash
   php vendor/bin/phpunit tests/Unit/Translation/LocaleParityTest.php
   ```
   It fails with the exact list of missing, extra, or empty keys if anything is off.

### `security.guard_role`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.security.guard_role` | `'ROLE_ADMIN'` | `string` |

Minimum role required to access **any** admin page. Individual actions can require a stricter role via `->requireRole()`.

### Per-action permissions (resource-level)

Authorization is evaluated through Symfony voters using `AdminPermission` and `AdminAuthorizationSubject`. Override `canCreate()`, `canEdit()`, `canDelete()`, or `canShow()` only for simple fallback rules. The return type is `bool|string`:

- `true` — allow (default)
- `false` — deny (403)
- `string` — require the given Symfony role

```php
// String role: simple delegation to Symfony's denyAccessUnlessGranted()
public function canDelete(): bool|string
{
    return 'ROLE_SUPER_ADMIN';
}

// Callable: inject Security via $this->security (autowired)
public function canEdit(): bool|string
{
    return $this->security->isGranted('ROLE_ADMIN')
        && $this->security->isGranted('IS_AUTHENTICATED_FULLY');
}
```

`$this->security` is automatically injected into every resource. The fallback voter runs before the action's `->requireRole()` when both are set. Configure Symfony's `priority` access-decision strategy and add an application voter to replace fallback decisions with entity-specific rules.

### `security.login_route`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.security.login_route` | `'app_login'` | `string` |

Route name used for the "Back to login" link and the access-denied redirect.

---

### `impersonation.enabled`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.impersonation.enabled` | `false` | `bool` |

Opt-in feature. When `true`, a switch-user input is rendered at the bottom of the admin sidebar for users who hold `ROLE_ALLOWED_TO_SWITCH`. Typing an email or username and submitting triggers Symfony's built-in `switch_user` firewall listener via `?_switch_user=<identifier>`.

When an impersonation session is active (the current user holds `ROLE_PREVIOUS_ADMIN`), the input is replaced by an "Exit impersonation" link (`?_switch_user=_exit`). This banner is always displayed regardless of the `enabled` flag so that administrators can always exit an active impersonation.

**Prerequisites** — the bundle only renders the UI. You must enable `switch_user` in your application's firewall:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            switch_user: true   # or: { role: ROLE_ALLOWED_TO_SWITCH }
```

Grant `ROLE_ALLOWED_TO_SWITCH` to the administrators who should be allowed to impersonate:

```yaml
# config/packages/security.yaml
security:
    role_hierarchy:
        ROLE_SUPER_ADMIN: [ROLE_ADMIN, ROLE_ALLOWED_TO_SWITCH]
```

The bundle does **not** enable `switch_user` automatically — this is intentional so that applications that do not need impersonation are not exposed to the feature.

---

## Requirements

The bundle package requires:

- PHP 8.3+
- Symfony FrameworkBundle, TwigBundle, Form, Security, Validator and Translation 6.4 or 7.x
- Doctrine ORM 2.17+ or 3.x with DoctrineBundle 2.11+
- Symfony UX LiveComponent

The consuming application must also provide the frontend/runtime integration used by the templates. These packages are not direct bundle requirements:

- `symfony/asset`
- `symfony/asset-mapper`
- `symfonycasts/tailwind-bundle`
- Chart.js in importmap if chart widgets are used

Optional:

- `phpoffice/phpspreadsheet` for Excel `.xlsx` export, declared as a Composer suggestion

---

## Routes

Routes are generated automatically from `route_prefix`:

| Name | Path | Route methods | Action |
|---|---|---|---|
| `admin_dashboard` | `/admin` | ANY | Dashboard |
| `admin_dashboard_slug` | `/admin/dashboard/{slug}` | GET | Dashboard by slug (multiple dashboards) |
| `admin_locale_switch` | `/admin/_locale` | POST | Persist the selected admin locale in the session |
| `admin_notifications_mark_read` | `/admin/_notifications/mark-read` | POST | Mark one or all notifications as read |
| `admin_notifications_clear` | `/admin/_notifications/clear` | POST | Clear all notifications |
| `admin_autocomplete` | `/admin/autocomplete/{resourceSlug}/{field}` | GET | AJAX autocomplete for RelationField |
| `admin_inline_create_form` | `/admin/inline-create/{resourceSlug}` | GET | Inline create form |
| `admin_inline_create_submit` | `/admin/inline-create/{resourceSlug}` | POST | Inline create submit |
| `admin_reactive_compute` | `/admin/reactive/compute` | POST | Computes server-side values for reactive computed fields. |
| `admin_resource_reorder` | `/admin/{resourceSlug}/reorder` | POST | Drag-and-drop reorder |
| `admin_resource_list` | `/admin/{resourceSlug}` | ANY | List (LiveComponent) |
| `admin_resource_new` | `/admin/{resourceSlug}/new` | ANY | Create |
| `admin_resource_export` | `/admin/{resourceSlug}/export` | GET | CSV export (`?format=xlsx` for Excel if `phpoffice/phpspreadsheet` is installed) |
| `admin_resource_import` | `/admin/{resourceSlug}/import` | GET/POST | CSV import |
| `admin_relation_list` | `/admin/{resourceSlug}/{id}/relation/{relationship}` | GET | List related records on a dedicated page |
| `admin_relation_new` | `/admin/{resourceSlug}/{id}/relation/{relationship}/new` | GET/POST | Create related record |
| `admin_relation_edit` | `/admin/{resourceSlug}/{id}/relation/{relationship}/{relId}/edit` | GET/POST | Edit related record |
| `admin_relation_delete` | `/admin/{resourceSlug}/{id}/relation/{relationship}/{relId}/delete` | POST | Delete related record |
| `admin_resource_show` | `/admin/{resourceSlug}/{id}` | ANY | Detail |
| `admin_resource_edit` | `/admin/{resourceSlug}/{id}/edit` | ANY | Edit |
| `admin_resource_delete` | `/admin/{resourceSlug}/{id}/delete` | POST | Delete |
| `admin_resource_restore` | `/admin/{resourceSlug}/{id}/restore` | POST | Restore a soft-deleted record |
| `admin_resource_force_delete` | `/admin/{resourceSlug}/{id}/force-delete` | POST | Permanently delete a soft-deleted record |
| `admin_resource_replicate` | `/admin/{resourceSlug}/{id}/replicate` | POST | Duplicate a record |
| `admin_resource_bulk` | `/admin/{resourceSlug}/bulk/{action}` | POST | Bulk action |
| `admin_modal_action_form` | `/admin/{resourceSlug}/{id}/modal/{action}` | GET | Modal action form |
| `admin_modal_action_submit` | `/admin/{resourceSlug}/{id}/modal/{action}` | POST | Modal action submit |
| `admin_resource_modal_form` | `/admin/{resourceSlug}/inline-modal/{action}/{id}` | GET | Inline modal CRUD form |
| `admin_resource_modal_submit` | `/admin/{resourceSlug}/inline-modal/{action}/{id}` | POST | Inline modal CRUD submit |

`ANY` means the current route loader does not restrict the HTTP method at the routing layer.
The `id` and `relId` route parameters accept any non-slash string value (numeric IDs, UUIDs, slugs). Override `findDataItem()` in your resource to resolve the identifier accordingly.

Autoconfigured [custom admin pages](pages.md) add GET routes before the resource catch-all route. For example, a page declaring `/features` generates `admin_page_features` at `/admin/features`. [`#[AdminAction]`](pages.md#adminaction--existing-controller-methods-in-the-admin-layout) routes are added to the same collection, in the same position — before `admin_resource_list`/`admin_resource_bulk` — which is why they take priority over the resource catch-all even though they live in application code, not in the bundle's own route loader.

Import them in your app:

```yaml
# config/routes/admin.yaml
_admin:
    resource: '@LumineAdminBundle/config/routes.yaml'
```

---

## Dashboard

Extend `AbstractDashboard` and register the class as an autowired/autoconfigured service:

```php
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            StatsCard::make('Users')
                ->withValue(142)
                ->withDescription('Total registered'),
            StatsCard::make('Orders')
                ->withValue(38)
                ->withDescription('This month'),
            PieChart::make('Status')
                ->withData(['Active' => 120, 'Inactive' => 22])
                ->withColors(['#6366f1', '#e5e7eb']),
            LineChart::make('Revenue')
                ->withData(['Jan' => 4200, 'Feb' => 5800, 'Mar' => 7100])
                ->withColors(['#6366f1']),
        ];
    }
}
```

If no `AbstractDashboard` is registered, the dashboard falls back to a stats-cards grid (one card per resource with entity count).

## Navigation

Override `configureNavigation()` in your dashboard to customise the sidebar. Three item types are available: `NavigationGroup`, `NavigationLink`, and `NavigationSeparator`.

Resources can also display a **counter badge** in the sidebar by calling `setBadge()` in their constructor:

```php
use Doctrine\ORM\EntityManagerInterface;

final class OrderResource extends AbstractResource
{
    public function __construct()
    {
        parent::__construct();
        $this->setBadge(fn (EntityManagerInterface $em) => $em->getRepository(Order::class)->count(['status' => 'pending']));
    }
}
```

The badge is resolved on every page load and displayed conditionally (hidden when the count is 0). If the callback throws an exception, the badge is silently omitted.

### NavigationGroup

Groups sidebar resources under a labelled section header:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;

NavigationGroup::make('Catalogue')
    ->setIcon('package')
    ->add(ProductResource::class)
    ->add(CategoryResource::class),
```

Resources not added to any group are automatically rendered at the bottom of the sidebar without a section header. If `configureNavigation()` returns `[]` (the default), all resources are displayed as a flat list.

### NavigationLink

Renders an external link in the sidebar, opening in a new tab:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;

NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html'),
```

### NavigationSeparator

Inserts a horizontal divider line between sidebar items:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

NavigationSeparator::make(),
```

### Full example

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

final class AppDashboard extends AbstractDashboard
{
    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('Catalogue')
                ->setIcon('package')
                ->add(ProductResource::class)
                ->add(CategoryResource::class),
            NavigationGroup::make('Users')
                ->setIcon('users')
                ->add(UserResource::class),
            NavigationSeparator::make(),
            NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html'),
        ];
    }
}
```

---

## Soft delete

Implement `SoftDeletableInterface` on your entity (or simply add a nullable `deletedAt` property) to enable soft delete on a resource.

### SoftDeletableInterface

```php
use Sensiolabs\LumineAdminBundle\SoftDelete\SoftDeletableInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article implements SoftDeletableInterface
{
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function getDeletedAt(): ?\DateTimeImmutable { return $this->deletedAt; }
    public function setDeletedAt(?\DateTimeImmutable $d): static { $this->deletedAt = $d; return $this; }
}
```

Alternatively, a plain `deletedAt` property (without the interface) is also detected automatically via reflection — the interface is recommended for type safety.

### Behaviour

| Feature | Description |
|---|---|
| Default filter | `WHERE deletedAt IS NULL` applied automatically on the list QB |
| "Show deleted" toggle | Checkbox above the list table — toggles the QB filter via LiveComponent |
| Soft delete | The DELETE action sets `deletedAt` instead of calling `em->remove()` |
| Restore | A **Restore** button replaces the Delete button for deleted rows; POST to `/{slug}/{id}/restore` |
| Bulk delete | `BulkDeleteAction` respects soft delete — sets `deletedAt` instead of removing |

### Gedmo SoftDeleteable compatibility

If `gedmo/doctrine-extensions` is installed and the entity uses `@SoftDeleteable`, Gedmo's Doctrine filter adds `WHERE deletedAt IS NULL` at SQL level. The bundle adds its own DQL condition on top, which is harmless (both filters agree). When "Show deleted" is toggled on, the bundle's DQL condition is removed but Gedmo's SQL filter may still hide deleted rows — disable Gedmo's filter in your event subscriber if full visibility is required.

---

## Notification Center

The notification center is a persistent dropdown panel in the admin header, separate from ephemeral flash messages. It stores notifications in the user's session and provides CSRF-protected routes to manage them.

### Injecting and using notifications

Inject `NotificationService` into any application controller or event listener to push notifications:

```php
use Sensiolabs\LumineAdminBundle\Notification\NotificationService;

final class OrderController
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function shipOrder(Request $request): Response
    {
        // ...do work...
        $this->notificationService->push('Order shipped successfully', 'success');
        // ...redirect...
    }
}
```

Notification types are: `success`, `error`, `warning`, `info`.

### Storage abstraction

The bundle uses `NotificationStorageInterface` to persist notifications. The default implementation is `SessionNotificationStorage`, which stores notifications in the session under the key `lumine_admin.notifications`.

To use a custom storage (database, Redis, etc.), bind your implementation in the DIC:

```yaml
# config/services.yaml
Sensiolabs\LumineAdminBundle\Notification\NotificationStorageInterface:
    alias: App\Notification\MyCustomStorage
```

Your implementation must satisfy the interface:

```php
namespace App\Notification;

use Sensiolabs\LumineAdminBundle\Notification\NotificationInterface;
use Sensiolabs\LumineAdminBundle\Notification\NotificationStorageInterface;

final class MyCustomStorage implements NotificationStorageInterface
{
    public function all(): iterable { /* ... */ }
    public function push(NotificationInterface $notification): void { /* ... */ }
    public function markRead(string $id): void { /* ... */ }
    public function markAllRead(): void { /* ... */ }
    public function clear(): void { /* ... */ }
}
```

### Routes

Two CSRF-protected POST routes are available:

| Route | Purpose |
|---|---|
| `admin_notifications_mark_read` | Mark one notification as read (or all if `?all=1`) |
| `admin_notifications_clear` | Clear all notifications from storage |

These are wired automatically in the notification panel Stimulus controller (`lumine-notifications`) and do not require manual routing.
