# Action Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

Actions declare which operations are available for a resource. Primary actions are configured with `configureActions()`, while bulk, row and modal actions use dedicated hooks on the resource.

```php
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;

public function configureActions(): ActionCollection
{
    return ActionCollection::make([
        CreateAction::make(),
        ShowAction::make(),
        EditAction::make(),
        DeleteAction::make(),
        ExportAction::make()->withFormats(['csv', 'xlsx']),
        ImportAction::make()
            ->withColumns(['name', 'email'])
            ->withHandler($handler),
    ]);
}
```

Configured actions are stored by their action name. If two actions with the same name are added to the same collection, the later one replaces the earlier one.

## Common Action API

`CreateAction`, `ShowAction`, `EditAction`, `DeleteAction`, `ExportAction` and `ImportAction` are created with `::make()`.

All primary actions support:

```php
DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN');
```

For CRUD actions, `requireRole()` is checked after the corresponding admin voter permission:

| Action | Resource permission | Record permission |
|---|---|---|
| `CreateAction` | `LUMINE_ADMIN_CREATE` | none |
| `ShowAction` | `LUMINE_ADMIN_VIEW` | same permission with the record |
| `EditAction` | `LUMINE_ADMIN_EDIT` | same permission with the record |
| `DeleteAction` | `LUMINE_ADMIN_DELETE` | same permission with the record |

The global `lumine_admin.security.guard_role` is always checked before resource actions.

## CRUD Actions

### `CreateAction`

Enables the `admin_resource_new` route and the "New" button on the list page.

```php
CreateAction::make()
```

The controller creates a new instance of the resource entity class, builds a form from fields visible on forms, persists the entity and redirects to the resource list after a valid submission.

### `ShowAction`

Enables the `admin_resource_show` route and detail links.

```php
ShowAction::make()
```

The detail view renders fields visible on detail. Relation managers configured by the resource are displayed from the detail page.

### `EditAction`

Enables the `admin_resource_edit` route and edit links.

```php
EditAction::make()
```

The edit form uses fields visible on forms. On valid submission, the entity manager is flushed and the user is redirected to the resource list.

### `DeleteAction`

Enables the `admin_resource_delete` route and delete controls.

```php
DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN')
```

Delete is submitted with `POST` and a CSRF token. For soft-deletable resources, deletion calls the resource soft-delete behavior; otherwise the entity is removed. The restore route uses `LUMINE_ADMIN_RESTORE` plus the same `DeleteAction` and `requireRole()` requirement.

## `ExportAction`

`ExportAction` displays export buttons on the list page.

```php
ExportAction::make() // CSV only

ExportAction::make()->withFormats(['csv', 'xlsx'])
```

Supported formats:

| Format | Availability | Route |
|---|---|---|
| `csv` | Built in | `admin_resource_export` |
| `xlsx` | Requires `phpoffice/phpspreadsheet` | `admin_resource_export?format=xlsx` |

CSV is the default export format. XLSX links are rendered only when PhpSpreadsheet is installed and the action allows `xlsx`. The export endpoint rejects formats that are not declared by `withFormats()`.

Install the optional dependency in the consuming application when Excel export is needed:

```bash
composer require phpoffice/phpspreadsheet
```

Exported data comes from the resource list fields and uses the active search, sort and filter query parameters. Values are rendered through the field renderer, stripped of HTML and written as strings. CSV and XLSX exports prefix values starting with `=`, `+`, `-` or `@` with a single quote to avoid spreadsheet formula injection. The generated filename uses the resource slug and current date.

Effective authorization for the export endpoint is the global guard role, a configured `ExportAction`, `LUMINE_ADMIN_EXPORT`, the action `requireRole()` when set, and an allowed format.

## `ImportAction`

`ImportAction` enables CSV import for a resource.

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Symfony\Component\Translation\TranslatableMessage;

ImportAction::make()
    ->withColumns(['name', 'email', 'roles'])
    ->withChunkSize(100)
    ->withHandler(function (array $row, EntityManagerInterface $em): string|TranslatableMessage|null {
        if ($row['name'] === '' || $row['email'] === '') {
            return new TranslatableMessage('user.import.error.required_columns');
        }

        $user = new User();
        $user->setName($row['name']);
        $user->setEmail($row['email']);
        $em->persist($user);

        return null;
    })
```

The import form accepts a CSV file and displays the expected columns configured with `withColumns()`.

CSV handling:

| Step | Behavior |
|---|---|
| Header row | The first CSV row is skipped. |
| Column mapping | Row values are mapped by position to `withColumns()`. |
| Short rows | Missing values are padded with empty strings. |
| Long rows | Extra values beyond configured columns are ignored. |
| Flush | The entity manager is flushed every `withChunkSize()` successful rows and once at the end. |

The handler receives the mapped row and the entity manager. It should persist or update entities itself. Return `null` for success, or return a string to record a line-level error. Existing string errors remain supported and are passed through the translator, falling back to the original string when no message exists.

For localizable errors, return Symfony's `TranslatableMessage`. It carries the application translation key, parameters and optional domain without translating before the request locale is resolved:

```php
return new TranslatableMessage('user.import.error.invalid_email', [
    '%email%' => $row['email'],
]);
```

The bundle stores the CSV line number separately and translates the final `Line N: message` wrapper in the `LumineAdminBundle` domain. Throwing an exception also records a line-level error; exception messages are displayed as-is unless the application translation catalogue contains a matching key.

Errors shown to the user include:

| Error source | Result |
|---|---|
| Missing columns or handler | `ImportAction is not properly configured...` |
| Invalid or missing uploaded file | `No valid file uploaded.` |
| Handler returns a string or `TranslatableMessage` | Localized `Line N: message` |
| Handler throws an exception | `Line N: exception message` |
| Batch flush fails | `Batch flush failed: message` |
| Final flush fails | `Final flush failed: message` |

Import requires the action to be configured. Authorization checks the global guard role, `LUMINE_ADMIN_IMPORT` and the action `requireRole()`.

## Bulk Actions

Bulk actions are configured separately from primary actions:

```php
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Doctrine\ORM\EntityManagerInterface;

public function configureBulkActions(): BulkActionCollection
{
    return BulkActionCollection::make([
        BulkDeleteAction::make(),
        BulkAction::make('publish', function (array $ids, EntityManagerInterface $em): void {
            foreach ($em->getRepository(Article::class)->findBy(['id' => $ids]) as $article) {
                $article->publish();
            }
        })
            ->setLabel('Publish')
            ->setIcon('check')
            ->requireRole('ROLE_EDITOR'),
    ]);
}
```

Bulk action forms submit to `admin_resource_bulk` with `POST`, selected IDs and a CSRF token. The controller checks the global guard role and the bulk action `requireRole()`, executes the action, flushes the entity manager and redirects to the resource list.

### `BulkDeleteAction`

`BulkDeleteAction` deletes selected records.

```php
BulkDeleteAction::make()->requireRole('ROLE_SUPER_ADMIN')
```

It finds each selected entity by ID. Soft-deletable resources are soft-deleted; other resources are removed. Missing IDs are ignored.

### Custom `BulkAction`

`BulkAction::make(string $name, callable $handler)` creates a custom bulk action.

The handler receives:

| Argument | Type | Description |
|---|---|---|
| `$ids` | `array` | Selected submitted IDs. |
| `$em` | `EntityManagerInterface` | Entity manager used by the bundle. |

Use a stable, URL-safe action name because it becomes the `{action}` route parameter.

## Row Actions

Row actions add custom links to each row in the list.

```php
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;

public function configureRowActions(): RowActionCollection
{
    return RowActionCollection::make([
        RowAction::make('open_storefront')
            ->setLabel('Open')
            ->setIcon('external-link')
            ->setRoute('product_show', fn (object $entity) => [
                'slug' => $entity->getSlug(),
            ]),
    ]);
}
```

`setRoute()` is required before rendering. If no route is configured, URL generation throws a `LogicException`; the current list component catches URL generation failures and renders `#` for that row action.

Row actions only generate links. Authorization belongs to the target route. `requireRole()` is available on the builder, but the current list rendering does not hide row actions based on that role.

## Modal Actions

Modal actions add row-level forms submitted from the list page.

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;

public function configureModalActions(): ModalActionCollection
{
    return ModalActionCollection::make([
        ModalAction::make('applyDiscount')
            ->setLabel('Apply discount')
            ->setIcon('percent')
            ->form([
                NumberField::new('percent')
                    ->setLabel('Percent')
                    ->setMin(1)
                    ->setMax(100),
            ])
            ->action(function (object $record, array $data, EntityManagerInterface $em): void {
                $record->applyDiscount((int) $data['percent']);
            })
            ->requireRole('ROLE_MANAGER'),
    ]);
}
```

Modal form fields use the same field objects as resource forms. The form is loaded with `GET admin_modal_action_form` and submitted with `POST admin_modal_action_submit`.

The modal handler receives:

| Argument | Type | Description |
|---|---|---|
| `$record` | `object` | The record addressed by the row action. |
| `$data` | `array` | Submitted form data keyed by field name. |
| `$em` | `EntityManagerInterface` | Entity manager used by the bundle. |

Authorization checks the global guard role, the modal action `requireRole()` and `LUMINE_ADMIN_EDIT` for the record unless `skipRecordPermissionCheck()` is configured.

Error handling:

| Situation | Result |
|---|---|
| Unknown modal action | 404 response. |
| Invalid form | Form is re-rendered with HTTP 422. |
| Handler throws `LogicException` or `InvalidArgumentException` | Entity manager is cleared, the exception message is flashed, and the form is re-rendered with HTTP 422. |
| Handler throws another exception | Entity manager is cleared, a generic error flash is shown, and the form is re-rendered with HTTP 422. |
| Success | Entity manager is flushed, a success flash is shown, and the user is redirected to the resource list. |

Use modal actions for small record-level workflows. For full CRUD or multi-step workflows, prefer a dedicated route or resource.
