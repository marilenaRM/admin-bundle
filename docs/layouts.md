# Layout Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

Layouts group fields declared by `configureFields()` without changing the underlying Symfony form or Doctrine entity mapping. They are available through `Section`, `Tabs`, `Wizard`, `Callout` and `StackedColumn`.

```php
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\RelationField;
use Sensiolabs\LumineAdminBundle\Field\Section;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Field\Wizard;

public function configureFields(): FieldCollection
{
    return FieldCollection::make([
        Section::make('Pricing')
            ->withDescription('Commercial fields shown together.')
            ->withColumns(2)
            ->withFields([
                MoneyField::make('price')->setCurrency('EUR'),
                BooleanField::make('inStock')->setLabel('In stock'),
            ]),

        Tabs::make()
            ->tab('Content', [
                TextField::make('title')->setSearchable()->setSortable(),
            ])
            ->tab('Publishing', [
                DateTimeField::make('publishedAt')->hideOnIndex(),
            ]),

        Wizard::make()
            ->step('Customer', [
                RelationField::forEntity('customer', User::class),
            ])
            ->step('Confirmation', [
                DateTimeField::make('createdAt')->readOnlyWhen(fn () => true),
            ]),
    ]);
}
```

Fields inside layouts are still normal fields. Visibility methods such as `hideOnForm()`, `hideOnDetail()`, `hideOnIndex()` and role-based hiding are applied before a layout group is rendered. Empty sections, tabs or wizard steps are omitted from the current view.

Field names must remain unique across the whole `FieldCollection`, including fields nested in layouts. Adding the same field name twice throws a `LogicException`.

## Where Layouts Apply

| View or workflow | Behavior |
|---|---|
| Create and edit forms | `Section`, `Tabs` and `Wizard` render their grouped form fields. |
| Detail page | `Section` renders as a grouped read-only block, `Tabs` remains tabbed, and `Wizard` is expanded into read-only step blocks. |
| List page | `Section`, `Tabs` and `Wizard` are transparent — their visible fields are flattened into the list column set. `StackedColumn` renders as a single merged table column grouping its child field values vertically. |
| Search, sort, filters and export | Layout objects have no query behavior. Field-level search, sort and visibility rules still apply to the nested fields. |
| Relation manager forms | Relation manager fields use the same form layout rendering path. |

The generated form itself is flat. Layouts only change how fields are grouped in the bundled Twig templates.

## `Section`

Use `Section` for small groups of related fields:

```php
Section::make('Pricing')
    ->withDescription('Values used by sales and inventory workflows.')
    ->withColumns(2)
    ->withCollapsible()
    ->withFields([
        MoneyField::make('price')->setCurrency('EUR'),
        BooleanField::make('inStock')->setLabel('In stock'),
    ])
```

| Method | Description |
|---|---|
| `Section::make(string $title)` | Creates a titled section. |
| `withDescription(string $description)` | Adds helper text under the title. |
| `withColumns(int $n)` | Renders form fields in `n` columns. Values below `1` are normalized to `1`. |
| `withFields(array $fields)` | Adds the fields contained in the section. |

On create and edit forms, a section is rendered as a grouped panel. Collapsible sections are open by default and can be toggled by the user. On the detail page, a section renders as a read-only block with labels and rendered values; the collapsible behavior is not used on detail.

Column layouts are a presentation hint for forms. They do not affect the list, detail field order, validation, Doctrine mapping or form submission.

### Collapsible sections

Call `withCollapsible()` to render the section with a client-side expand/collapse control:

```php
Section::make('Classification')
    ->withDescription('Categorization used for search and reporting.')
    ->withCollapsible()
    ->withFields([
        RelationField::forEntity('category', Category::class),
        TagsField::make('tags')->hideOnIndex(),
    ])
```

| Method | Description |
|---|---|
| `withCollapsible(bool $collapsible = true)` | Renders the form section with a client-side expand/collapse control. Pass `false` to disable it again on a previously collapsible section. |
| `isCollapsible()` | Returns whether the section is collapsible. |

Collapsible sections are powered by the bundled `lumine-collapsible` Stimulus controller and are open by default; the user toggles the panel closed. The controller respects the `prefers-reduced-motion` media feature and skips the expand/collapse transition when it is set. Collapsible state is a client-side presentation concern only — all fields stay in the DOM and are submitted with the form regardless of the panel's open/closed state. On the detail page, sections always render as read-only blocks; the collapsible behavior is not used there.

## `Tabs`

Use `Tabs` when a form has several independent categories of fields:

```php
Tabs::make()
    ->tab('Content', [
        TextField::make('title'),
        RichTextField::make('content')->hideOnIndex(),
    ])
    ->tab('Metadata', [
        SlugField::make('slug')->generatedFrom('title'),
        TagsField::make('keywords')->hideOnIndex(),
    ])
```

| Method | Description |
|---|---|
| `Tabs::make()` | Creates a tab layout. |
| `tab(string $label, array $fields = [])` | Appends a tab with its label and fields. |

Tabs are rendered by the bundled `lumine-tabs` Stimulus controller. All tab panels remain in the DOM so every field is submitted with the form; the controller only manages visibility and ARIA state.

When a tab is selected, the controller writes a URL hash using the layout key and the zero-based tab index, for example `#tabs-1-2`. On page load and on `hashchange`, the controller reopens the matching tab when the hash is valid.

Validation errors are detected from rendered Symfony form errors. Tabs containing errors display a small error badge, but the active tab is not automatically changed by the current tab controller.

On the detail page, tabs remain interactive and use the same hash persistence behavior.

## `Wizard`

Use `Wizard` when the form should guide users through ordered steps:

```php
Wizard::make()
    ->step('Customer', [
        RelationField::forEntity('customer', User::class),
    ])
    ->step('Information', [
        DateTimeField::make('createdAt')->readOnlyWhen(fn () => true),
    ])
```

| Method | Description |
|---|---|
| `Wizard::make()` | Creates a wizard layout. |
| `step(string $label, array $fields = [])` | Appends a step with its label and fields. |

The wizard is rendered by the bundled `lumine-wizard` Stimulus controller. All step panels remain in the DOM for normal Symfony form submission; the controller only manages visible panels, step buttons and previous/next controls.

Users can move forward with the Next button and move back with Previous or by clicking a previous step. Step buttons after the current step are disabled. This is a client-side navigation guard only; it is not a validation boundary and does not prevent submitting invalid data if another control submits the form.

Like tabs, the wizard writes a URL hash with the layout key and the zero-based step index, for example `#lumine-wizard-1-1`. On initial page load, a valid wizard hash opens the matching step. After the controller has connected, hash changes can only move back to the current or a previous step. On a form with validation errors, the wizard opens the first step containing an error.

On the detail page, wizard steps are expanded into separate read-only blocks instead of an interactive stepper.

## StackedColumn

Use `StackedColumn` to merge several related fields into a single table column on the list page:

```php
use Sensiolabs\LumineAdminBundle\Field\StackedColumn;

StackedColumn::make('identity')
    ->withLabel('user.identity')
    ->withFields([
        TextField::make('name')->setSortable()->setSearchable(),
        EmailField::make('email')->setSortable()->setSearchable()->copyable(),
    ])
```

| Method | Description |
|---|---|
| `StackedColumn::make(string $name)` | Creates a stacked column with the given name. |
| `withLabel(string $label)` | Sets the column header label. Passed through `\|trans`. |
| `withFields(array $fields)` | Sets the child `FieldInterface` objects to display in the cell. |
| `hideOnIndex(bool $hide = true)` | Hides the entire stacked column from the list table. |

Child fields are displayed vertically inside a single `<td>`. Each child retains its own sort, search, export and visibility configuration:

- `setSortable()` / `setSearchable()` on a child field work as usual — they apply at the query level, not the visual column level.
- `hideOnIndex()` on a child field hides only that child from the stacked cell.
- `copyable()` on a child field renders the clipboard widget inside the stacked cell.

`StackedColumn` has no effect on create/edit forms, detail pages or export — only the list view is affected. In all other contexts, child fields behave as independent fields.

## Callout

Display a non-interactive styled notice in a form or detail view:

```php
use Sensiolabs\LumineAdminBundle\Field\Callout;

Callout::make('Please read the terms before proceeding.')
    ->withVariant('warning')
    ->withTitle('Policy notice')
```

| Method | Description |
|---|---|
| `Callout::make(string $message)` | Creates a notice with the given message text or translation key. Default variant: `info`. |
| `withVariant(string $variant)` | Sets the visual style. Accepted: `info`, `warning`, `danger`, `success`. Throws `\InvalidArgumentException` on invalid input. |
| `withTitle(string $title)` | Optional bold heading above the message. Passed through `\|trans`. |
| `withIcon(bool $icon = true)` | Whether to show the variant icon. Default: `true`. |

Callout is layout-only: no field name, no form type, no effect on search/sort/export. Always visible in both form and detail views.

Both `message` and `title` pass through Twig's `\|trans` filter — use your application's translation keys.

## Validation Errors

The bundle uses Symfony Form validation. Layouts do not introduce separate validation groups, per-step validation or server-side tab/step state.

Form errors are rendered beside their fields by the bundled form theme. The layout controllers detect those rendered errors through the template markup:

| Layout | Error behavior |
|---|---|
| `Section` | Errors appear next to fields in the section. Collapsible sections do not automatically open or close based on errors. |
| `Tabs` | Tabs containing errors show an error badge. The current implementation does not automatically switch to the first tab with an error. |
| `Wizard` | The first step containing an error is opened when the controller connects. |

For workflows that require validation before advancing between steps, keep that logic in the application form or entity validation model. The bundled wizard currently provides navigation, not a multi-step server workflow.

## Known UX Limitations

Layouts are intentionally simple and have these current limits:

- Layouts cannot be nested inside other layouts. `Section::fields()`, `Tabs::tab()` and `Wizard::step()` are documented for field objects.
- Hash persistence uses generated layout positions such as `tabs-1` and `lumine-wizard-1`. Reordering layouts can therefore change previously shared hashes.
- The wizard is not a transactional multi-page flow. All fields are submitted in one Symfony form.
- The wizard does not keep a separate "visited steps" history. If a user goes back to an earlier step, later step buttons are disabled again until the user advances with Next.
- Tabs and wizard steps keep hidden panels in the DOM. This preserves form submission, but it also means browser autofill or native focus behavior can still interact with hidden form controls in some browsers.
- Section column counts above the explicitly styled defaults rely on generated Tailwind utility class names. In a consuming app, make sure Tailwind includes the bundled templates through the documented `@source` rule.
- Layouts are a UI grouping mechanism, not a security boundary. Use resource permissions, action roles and validation for authorization and data integrity.
