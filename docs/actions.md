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

Primary, row, modal and built-in bulk actions share role, visibility, disabled-state and confirmation configuration:

```php
ModalAction::make('ship')
    ->requireRole('ROLE_MANAGER')
    ->visibleWhen(fn (Order $order): bool => $order->canShip())
    ->disabledWhen(fn (Order $order): bool => $order->isLocked())
    ->requiresConfirmation();
```

`visibleWhen()` and `disabledWhen()` receive the current record for CRUD, row and modal actions, and the selected records for bulk actions. Page-level actions such as create, import and export receive `null`. Conditions are UI hints and server-enforced guards on bundle endpoints; a stale or forged request receives HTTP 403.

`ConditionalActionInterface` exposes this common contract without changing `ActionInterface` or `BulkActionInterface`, so existing custom implementations remain compatible.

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

`BulkAction::make(string $name, ?callable $handler = null)` creates a custom bulk action. The existing constructor handler remains supported; `->handle($handler)` is the common fluent alternative. `requiresConfirmation()` routes the submit through the shared confirmation dialog while preserving selected IDs.

The handler receives:

| Argument | Type | Description |
|---|---|---|
| `$ids` | `array` | Selected submitted IDs. |
| `$em` | `EntityManagerInterface` | Entity manager used by the bundle. |

Use a stable, URL-safe action name because it becomes the `{action}` route parameter.

On interruption, the bulk endpoint rolls back and redirects to the resource list with the validator or hook message in an error flash. Unexpected exceptions from `BulkAction` also roll back and produce a generic error flash. HTTP exceptions raised by application authorization remain unchanged.

## Business Action Lifecycle

Custom `BulkAction` and `ModalAction` builders support the same lifecycle hooks:

```php
use Sensiolabs\LumineAdminBundle\Action\ActionInterruptedException;
use Symfony\Component\Translation\TranslatableMessage;

ModalAction::make('approveExpense')
    ->validateUsing(static fn (Expense $expense): ?TranslatableMessage => $expense->getTotal() <= 0
        ? new TranslatableMessage('expense.total_must_be_positive')
        : null)
    ->before(static function (Expense $expense): void {
        if ($expense->isLocked()) {
            throw new ActionInterruptedException('This expense is locked.');
        }
    })
    ->handle(static fn (Expense $expense): mixed => $expense->approve())
    ->after(static fn (Expense $expense): mixed => $expense->recordApprovalAudit());
```

`validateUsing()` returns `null` to continue, or a string/`TranslatableInterface` to interrupt with a safe user-facing message. A `before()` hook may also interrupt explicitly by throwing `ActionInterruptedException`. The last callback configured for each hook replaces the previous one.

Callbacks run in this order: `validateUsing()`, `before()`, the handler, then `after()`. Modal callbacks receive the same `$record`, `$data`, `$em` arguments as the modal handler. Bulk callbacks receive the same `$ids`, `$em` arguments as the bulk handler. Authorization, CSRF validation and modal form validation happen before lifecycle callbacks.

The complete lifecycle and the controller flush run in one Doctrine transaction. An interruption or any exception from the validator, hooks, handler or flush rolls back database writes, including writes from an explicit handler-level `flush()` on the same connection. `after()` means after the handler but before the transaction commit, so an `after()` exception also rolls back the handler. The entity manager is cleared after rollback.

Doctrine cannot roll back external side effects such as sent email, API calls or filesystem changes. Use Messenger or a transactional outbox for effects that must happen only after a successful commit.

These hooks apply only to custom business actions. CRUD lifecycle remains covered by the configurable `BeforeCreate`, `AfterCreate`, `BeforeUpdate`, `AfterUpdate`, `BeforeDelete` and `AfterDelete` events; `BulkDeleteAction` does not duplicate them.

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

The same role, visibility and disabled-state rules apply when a row or modal action is nested in an `ActionGroup`; groups with no visible items are omitted.

Row actions only generate links. `requireRole()`, `visibleWhen()` and `disabledWhen()` control list rendering. Authorization still belongs to the target route because the generated URL can point outside the bundle; protect sensitive targets with Symfony security.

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
                NumberField::make('percent')
                    ->setLabel('Percent')
                    ->setMin(1)
                    ->setMax(100),
            ])
            ->handle(function (object $record, array $data, EntityManagerInterface $em): void {
                $record->applyDiscount((int) $data['percent']);
            })
            ->requireRole('ROLE_MANAGER'),
    ]);
}
```

Modal form fields use the same field objects as resource forms. `action()` remains a backward-compatible alias of `handle()`. Actions are rendered on both resource lists and record detail headers. The form is loaded with `GET admin_modal_action_form` and submitted with `POST admin_modal_action_submit`.

The modal handler receives:

| Argument | Type | Description |
|---|---|---|
| `$record` | `object` | The record addressed by the row action. |
| `$data` | `array` | Submitted form data keyed by field name. |
| `$em` | `EntityManagerInterface` | Entity manager used by the bundle. |

Authorization checks the global guard role, the modal action `requireRole()`, its visibility/disabled conditions and `LUMINE_ADMIN_EDIT` for the record unless `skipRecordPermissionCheck()` is configured. Conditions are checked on both GET and POST.

Error handling:

| Situation | Result |
|---|---|
| Unknown modal action | 404 response. |
| Invalid form | Form is re-rendered with HTTP 422. |
| Validator returns an interruption reason, or a hook throws `ActionInterruptedException` | The transaction is rolled back, the safe interruption message is flashed, and the form is re-rendered with HTTP 422. |
| Handler or hook throws `LogicException` or `InvalidArgumentException` | The transaction is rolled back, the exception message is flashed, and the form is re-rendered with HTTP 422. |
| Handler or hook throws another exception | The transaction is rolled back, a generic error flash is shown, and the form is re-rendered with HTTP 422. |
| Success | The transaction is committed, a success flash is shown, and the user is redirected to the resource list. |

Use modal actions for small record-level workflows. For full CRUD or multi-step workflows, prefer a dedicated route or resource.

## Tooltips

Any action implementing `TooltipActionInterface` (all built-in actions and `RowAction`) accepts an optional tooltip:

```php
ShowAction::make()->withTooltip('View brand details')
EditAction::make()->withTooltip('Edit brand information')
RowAction::make('visit_website')
    ->withLabel('Visit')
    ->withTooltip('Open the brand website in a new tab')
```

The tooltip is rendered as both `title` (browser hover tooltip) and `aria-label` (screen reader accessible name) on the action element.

## LinkAction — External URLs

`LinkAction` renders a link to an absolute external URL, bypassing the Symfony router entirely.

```php
use Sensiolabs\LumineAdminBundle\Action\LinkAction;

public function configureActions(): ActionCollection
{
    return ActionCollection::make([
        CreateAction::make(),
        ShowAction::make(),
        EditAction::make(),
        DeleteAction::make(),
        LinkAction::make()
            ->withLabel('Visit website')
            ->withUrl('https://example.com')
            ->withTarget('_blank')        // optional, default: _blank
            ->withTooltip('Open the brand public website'),
    ]);
}
```

**URL validation** — only `http` and `https` schemes are accepted. Passing any other scheme (`javascript:`, `data:`, `ftp:`) throws `\InvalidArgumentException` at configuration time.

**Target values** — `_blank` (default), `_self`, `_parent`, `_top`. Any other value throws `\InvalidArgumentException`.

External links always include `rel="noopener noreferrer"` in the rendered HTML.

### Symfony route vs. absolute URL

| Scenario | Solution |
|---|---|
| Link to a Symfony route | `RowAction::setRoute()` or a built-in CRUD action — URL generated by the router |
| Link to an external absolute URL | `LinkAction::withUrl()` — bypasses the router |

## Action Badges

Actions implementing `BadgeCapableInterface` (all built-in actions except `ImportAction` and `ExportAction`) can display a numeric badge. The badge value is either a static integer or a callable that receives the entity manager.

```php
EditAction::make()
    ->withBadge(3)
    ->withBadgeColor('red')
```

For dynamic badge counts, pass a callable:

```php
EditAction::make()
    ->withBadge(fn(EntityManagerInterface $em) => $em->getRepository(Order::class)->countPending())
    ->withBadgeColor('yellow')
```

**N+1 guard note:** Badge callables are wrapped in try-catch; any exception returns 0. Avoid triggering expensive queries that execute per action per render. Prefer pre-aggregated counts in a separate `badge_count` column or cached value instead of querying related entities.

Available badge colors: `gray`, `green`, `red`, `yellow`, `blue`, `indigo`, `purple`, `pink`.

## Keyboard Shortcuts

Actions implementing `ShortcutCapableInterface` (page and detail actions) register a global `keydown` listener via the `lumine-shortcuts` Stimulus controller. When the shortcut is pressed, the action link is activated.

```php
EditAction::make()
    ->withShortcut('ctrl+shift+e')
```

**Format:** `[ctrl+][meta+][alt+][shift+]key` where `key` is the lowercase name as in `KeyboardEvent.key`. The `meta` modifier corresponds to Cmd on macOS and Windows key on Windows.

Examples: `ctrl+s`, `meta+enter`, `alt+shift+d`, `shift+a`.

### Browser conflict list

Some shortcuts are intercepted by the browser or operating system and cannot be used reliably:

| Shortcut | Browser/OS conflict |
|---|---|
| Ctrl+S | Save page (all browsers) |
| Ctrl+F | Find in page (all browsers) |
| Ctrl+P | Print (all browsers) |
| Ctrl+Z | Undo (all browsers) |
| Ctrl+W | Close tab (all browsers) |
| Ctrl+T | New tab (all browsers) |
| Ctrl+R / F5 | Reload (all browsers) |
| Ctrl+L | Address bar focus (most browsers) |
| Ctrl+H | History (Chrome/Edge) |
| Meta+H | Hide app (macOS) |
| Meta+Q | Quit app (macOS) |
| Meta+W | Close window (macOS) |
| Alt+F4 | Close window (Windows) |

**Form field suppression:** Shortcuts are not triggered when the focused element is an `input`, `textarea`, or `select` element. This prevents interference with form data entry.
