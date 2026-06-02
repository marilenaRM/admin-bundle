# AdminBundle

[![CI](https://github.com/marilenaRM/admin-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/marilenaRM/admin-bundle/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.3-8892BF)](https://php.net)
[![Symfony](https://img.shields.io/badge/Symfony-6.4%7C7.x-000000)](https://symfony.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

Modern Symfony admin panel — auto-generated CRUD from annotated Resource classes.

**CRUD auto-generated · Live search · Sidebar · Tailwind CSS v4 · Alpine.js · Chart.js dashboard**

---

## Quick Start (5 min)

### 1. Install

```bash
composer require sensiolabs/lumine-admin-bundle
composer require symfony/ux-live-component symfonycasts/tailwind-bundle
```

> **With Symfony Flex** — `config/packages/lumine_admin.yaml` and `config/routes/lumine_admin.yaml` are generated automatically. Skip to step 4.
> Contrib recipes require `"allow-contrib": true` — run `composer config extra.symfony.allow-contrib true` if files are not generated.

### 2. Register routes (without Flex)

```yaml
# config/routes/lumine_admin.yaml
lumine_admin:
    resource: '@LumineAdminBundle/config/routes.yaml'
```

### 3. Configure (without Flex)

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    title: 'My Administration'
    route_prefix: '/admin'
    primary_color: 'indigo'
    security:
        guard_role: 'ROLE_ADMIN'
        login_route: 'app_login'
```

### 4. Add Tailwind sources

```css
/* assets/styles/app.css */
@import "tailwindcss";
@source "../vendor/sensiolabs/lumine-admin-bundle/templates/**/*.twig";
```

```bash
php bin/console tailwind:build
```

### 5. Create your first Resource

```bash
php bin/console make:admin:resource Product
```

Or manually:

```php
// src/Admin/ProductResource.php
#[AsAdminResource(label: 'Products', icon: 'shopping-bag', order: 1)]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string { return Product::class; }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')->setSortable()->setSearchable(),
            NumberField::new('price')->setLabel('Price (€)'),
            BooleanField::new('inStock')->setLabel('In stock'),
            DateTimeField::new('createdAt')->setSortable()->hideOnForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
            DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
```

### 6. Enable autodiscovery

```yaml
# config/services.yaml
App\Admin\:
    resource: '../src/Admin/'
    autoconfigure: true
    autowire: true
```

Open **`/admin`** — done.

---

## Features

| Feature | Details |
|---|---|
| CRUD | Auto-generated list, create, edit, delete, show |
| Live search | Debounced AJAX via Symfony UX LiveComponent |
| Sorting & pagination | Column sort, configurable per page |
| Fields | TextField, EmailField, TextareaField, NumberField, MoneyField, BooleanField, DateTimeField, ChoiceField, EnumField, RelationField (ManyToOne, ManyToMany, OneToMany), CollectionField, FileField, ImageField |
| Form layout | `Section` — labeled collapsible card groups; `Tabs` — Alpine.js tab navigation with validation error badges and URL-hash persistence |
| Actions | CreateAction, EditAction, DeleteAction, ShowAction + per-action role |
| Bulk actions | BulkDeleteAction + custom BulkAction(callable) — checkboxes, select-all, bar with CSRF protection |
| Row actions | RowAction(route + params callable) — custom buttons per row linking to any route |
| Column filters | TextFilter, BooleanFilter, DateRangeFilter, EntityFilter — filter bar UI with active count badge, reset button, URL-persisted via LiveComponent |
| Dashboard | StatsCard, PieChart, LineChart, BarChart via Chart.js |
| Navigation | `configureNavigation()` — group sidebar resources via `NavigationGroup`, add external links via `NavigationLink`, insert dividers via `NavigationSeparator`; `setBadge(callable)` adds a live counter badge on any resource link |
| Maker | `make:admin:resource` — interactive, autocomplete entity names |
| Dark mode | Toggle in navbar, persisted to `localStorage` |
| i18n | EN + FR translations bundled |
| Export | CSV export (built-in); Excel `.xlsx` export when `phpoffice/phpspreadsheet` is installed — active filters applied, formula-injection safe |
| Soft delete | Implement `SoftDeletableInterface` (or add a `deletedAt` property) — delete moves entities to trash, "Show deleted" toggle in list, Restore button per row |
| Security | Per-resource guard role, per-action role override |

---

## Requirements

- PHP 8.3+
- Symfony 6.4 | 7.x
- Doctrine ORM 2.x | 3.x
- `symfony/ux-live-component`
- `symfonycasts/tailwind-bundle`
- `symfony/asset-mapper` + `symfony/asset`

---

## Documentation

- [Field reference](docs/fields.md)
- [Configuration reference](docs/configuration.md)
- [Examples](examples/)
- [CHANGELOG](CHANGELOG.md)
- [Contributing](CONTRIBUTING.md)

---

## Local development (Docker)

```bash
make install   # build + up + composer + DB + fixtures + Tailwind
```

App: **http://localhost:8081** — `admin@example.com` / `admin`

```bash
make test           # run full test suite
make tailwind       # compile CSS once
make tailwind-watch # compile in watch mode
make sh             # shell into PHP container
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the full contributor workflow.

---

## License

MIT — see [LICENSE](LICENSE).
