---
title: Configuration Reference
description: All lumine_admin.yaml keys, route table, and bundle configuration options.
---

## Full configuration

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    title: 'Administration'      # Displayed in the navbar and browser <title>
    route_prefix: '/admin'       # URL prefix for all admin routes
    primary_color: 'indigo'      # Tailwind color name for buttons and accents
    dark_mode: false             # Static default — users can toggle at runtime

    security:
        guard_role: 'ROLE_ADMIN'   # Role required to access any admin page
        login_route: 'app_login'   # Route name for the login page redirect
```

## Keys

### `title`

| Default | Type |
|---|---|
| `'Administration'` | `string` |

Displayed in the sidebar header, page `<title>`, and flash messages.

### `route_prefix`

| Default | Type |
|---|---|
| `'/admin'` | `string` |

Prefix for all auto-generated routes (`admin_dashboard`, `admin_resource_list`, etc.). Change it if `/admin` conflicts with an existing route.

### `primary_color`

| Default | Type |
|---|---|
| `'indigo'` | `string` |

Any Tailwind v4 color name: `blue`, `violet`, `emerald`, `rose`, etc. Used for primary buttons and focus rings.

The base layout maps the semantic `primary-*` CSS variables to this palette at
runtime. Import Tailwind with `theme(static)` and declare the `primary` namespace
as shown in the Getting Started stylesheet, so every selectable palette is emitted
by the host stylesheet.

### `dark_mode`

| Default | Type |
|---|---|
| `false` | `bool` |

Static default loaded on first visit. Users can toggle dark mode at runtime via the navbar button; the choice is stored in `localStorage`.

### `security.guard_role`

| Default | Type |
|---|---|
| `'ROLE_ADMIN'` | `string` |

Minimum role required to access **any** admin page. Individual actions can require a stricter role via `->requireRole()` or resource-level `canCreate/Edit/Delete/Show()`.

### `security.login_route`

| Default | Type |
|---|---|
| `'app_login'` | `string` |

Route name used for the access-denied redirect.

---

## Routes

Eight routes are generated automatically from `route_prefix`:

| Name | Path | Method | Action |
|---|---|---|---|
| `admin_dashboard` | `/admin` | GET | Dashboard |
| `admin_resource_list` | `/admin/{resourceSlug}` | GET | List (LiveComponent) |
| `admin_resource_new` | `/admin/{resourceSlug}/new` | GET/POST | Create |
| `admin_resource_export` | `/admin/{resourceSlug}/export` | GET | Export (CSV / xlsx) |
| `admin_resource_show` | `/admin/{resourceSlug}/{id}` | GET | Detail |
| `admin_resource_edit` | `/admin/{resourceSlug}/{id}/edit` | GET/POST | Edit |
| `admin_resource_delete` | `/admin/{resourceSlug}/{id}/delete` | POST | Delete |
| `admin_resource_bulk` | `/admin/{resourceSlug}/bulk/{action}` | POST | Bulk action |

Import them in your app:

```yaml
# config/routes/lumine_admin.yaml
lumine_admin:
    resource: '@LumineAdminBundle/config/routes.yaml'
```

---

## Without Symfony Flex

If the Flex recipe was not applied automatically, create the files manually:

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

Register the bundle in `config/bundles.php`:

```php
Sensiolabs\LumineAdminBundle\LumineAdminBundle::class => ['all' => true],
```
