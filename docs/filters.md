# Filter Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

Filters declare the filter bar rendered by the resource list LiveComponent. They are configured from a resource and applied to the Doctrine query returned by `findDataCollection()`.

```php
use App\Entity\Category;
use App\Entity\ProductStatus;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\QueryBuilderFilter;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;

public function configureFilters(): FilterCollection
{
    return FilterCollection::make([
        TextFilter::make('name')->setLabel('Name'),
        BooleanFilter::make('inStock')->setLabel('In stock'),
        NumberRangeFilter::make('price')->setLabel('Price'),
        DateRangeFilter::make('createdAt')->setLabel('Created between'),
        EntityFilter::make('category')->setLabel('Category'),
        SelectFilter::make('status')
            ->setLabel('Status')
            ->options(ProductStatus::class)
            ->multiple(),
        QueryBuilderFilter::make('advanced')
            ->setLabel('Advanced filters')
            ->addTextField('name', 'Name')
            ->addBooleanField('inStock', 'In stock')
            ->addNumberField('price', 'Price')
            ->addDateField('createdAt', 'Created at')
            ->addRelationField('category', 'Category', 'name'),
    ]);
}
```

The list page renders the filter bar only when `configureFilters()` returns at least one filter.

## Common Filter API

All bundled filters are created with `::make(string $name)`.

```php
TextFilter::make('published_title')
    ->setLabel('Title')
    ->withField('title')
    ->setAlias('article');
```

| Method | Description |
|---|---|
| `setLabel(string $label)` | Sets the label shown above the filter input. When omitted, the filter name is humanized. |
| `withField(string $field)` | Uses a different Doctrine field/property than the filter name. |
| `setAlias(string $alias)` | Uses a different Doctrine query alias. The default is `e`. |

The filter name is the LiveComponent state key and should be unique inside the resource. `FilterCollection` stores filters by name; adding the same name twice replaces the previous filter.

Current implementation limitation: the resource list, counts, exports, search, sort and soft-delete conditions still assume the root Doctrine alias `e`. Keep the default alias unless `findDataCollection()` joins another alias that is available when the filter is applied. The `e` alias requirement is tracked as technical debt and is not intended as a long-term API constraint.

## `TextFilter`

`TextFilter` renders a debounced text input and applies a case-insensitive `LIKE` condition:

```php
TextFilter::make('name')
```

It filters on:

```sql
LOWER(e.name) LIKE LOWER(:filter_name)
```

The submitted value is wrapped in `%...%`. Case handling is explicit and does not depend on the database collation. Use it for string columns such as names, titles, slugs or email addresses.
Literal `%` and `_` characters entered by the user are escaped before the query is executed, so they do not act as SQL wildcards.

Avoid using `TextFilter` on non-string Doctrine fields. Doctrine may cast some database values, but that behavior is platform-specific and not part of the bundle contract. Use a range, boolean, entity or select filter for typed values.

## `BooleanFilter`

`BooleanFilter` renders a select with "Any", "Yes" and "No":

```php
BooleanFilter::make('enabled')->setLabel('Enabled')
```

It applies an equality condition on the configured field. Values `'1'`, `1` and `true` are treated as `true`; value `'0'` is treated as `false`.

When the "Yes" / "No" labels do not fit the field's domain language, use `TernaryFilter` instead.

## `TernaryFilter`

`TernaryFilter` renders the same three-option select as `BooleanFilter` — "any", "yes" and "no" — but lets each filter instance supply its own option labels:

```php
TernaryFilter::make('featured')
    ->setLabel('Featured')
    ->withTrueLabel('article.filter.featured_yes')
    ->withFalseLabel('article.filter.featured_no')
```

Use `TernaryFilter` instead of `BooleanFilter` when the default "Yes" / "No" labels do not match the domain language of the field (e.g. "Featured" / "Standard", "Published" / "Draft").

The null option label can also be customised:

```php
->withNullLabel('article.filter.featured_any')
```

Label values are passed through `|trans` without a forced translation domain. Pass a translation key to resolve it in your application's default domain, or a plain string to display it as-is.

`apply()` behaviour is identical to `BooleanFilter`: values `'1'`, `1` and `true` resolve to `true`; any other non-empty value resolves to `false`.

## `DateRangeFilter`

`DateRangeFilter` renders two date inputs:

```php
DateRangeFilter::make('publishedAt')->setLabel('Published between')
```

It stores URL state with two keys:

| Key | Meaning |
|---|---|
| `filters[publishedAt_from]` | Lower date bound. |
| `filters[publishedAt_to]` | Upper date bound. |

When both values are present, it applies `BETWEEN`. With only one value, it applies `>=` or `<=`. Invalid dates are ignored.

The values are converted to `DateTimeImmutable` with PHP's default parsing. Use ISO date values from the rendered date input (`YYYY-MM-DD`) for predictable behavior.

## `NumberRangeFilter`

`NumberRangeFilter` renders two number inputs:

```php
NumberRangeFilter::make('price')
    ->setLabel('Price')
    ->setMin(0)
```

It stores URL state with two keys:

| Key | Meaning |
|---|---|
| `filters[price_min]` | Lower numeric bound. |
| `filters[price_max]` | Upper numeric bound. |

When both values are present, it applies `BETWEEN`. With only one value, it applies `>=` or `<=`. If the submitted minimum is greater than the maximum, the bundle swaps them before applying the query condition.

Use `setMin()` and `setMax()` to render HTML `min` and `max` attributes on both numeric inputs. Submitted values are also clamped to these bounds before the Doctrine query is built.

The query parameters are bound as Doctrine `DECIMAL` values. Use this filter for integer, decimal, money and other numeric database columns.

## `EntityFilter`

`EntityFilter` renders a select whose choices are loaded from a Doctrine association target class:

```php
EntityFilter::make('category')
    ->setLabel('Category')
    ->setChoiceLabel('name')
```

The filter name must point to a Doctrine association on the resource entity. The component resolves the association target class from Doctrine metadata and loads all target entities with `findAll()`.

By default, labels use the entity's `__toString()` result. Use `setChoiceLabel()` to display a scalar property instead.

The applied condition uses `IDENTITY()`:

```sql
IDENTITY(e.category) = :filter_category
```

`EntityFilter` is intended for single-valued associations. For many-to-many or one-to-many collection-valued associations, use `SelectFilter::asCollectionRelation()` instead.

## `SelectFilter`

`SelectFilter` renders a select from explicit options, enum cases or a closure:

```php
SelectFilter::make('status')
    ->setLabel('Status')
    ->options([
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
    ]);
```

Option arrays use submitted values as keys and labels as values.

### Enum Options

Backed enum classes can be passed directly:

```php
SelectFilter::make('status')
    ->options(ArticleStatus::class)
    ->multiple();
```

The submitted option value is the enum backing value. The label is the case `label()` result when that method exists, otherwise the case name.

### Closure Options

Closures receive the entity manager:

```php
SelectFilter::make('category_filter')
    ->withField('category')
    ->setLabel('Category')
    ->options(fn (EntityManagerInterface $em) => $em->getRepository(Category::class)->findAll())
    ->asRelation();
```

The closure may return a normal options array. If it returns objects, the component reads each object's single identifier field and casts the object to string for the label.

Closure failures are swallowed and produce an empty choice list. Keep option closures small and deterministic; expensive lookups run during component rendering.

### Multiple Values

Call `multiple()` to render a multi-select:

```php
SelectFilter::make('status')
    ->options(ArticleStatus::class)
    ->multiple();
```

Multiple values are applied with `IN (:filter_status)`. Empty values are removed before applying the condition.

### Relation Values

Call `asRelation()` when the select value should compare against the identifier of a single-valued association:

```php
SelectFilter::make('category_filter')
    ->withField('category')
    ->options(fn (EntityManagerInterface $em) => $em->getRepository(Category::class)->findAll())
    ->multiple()
    ->asRelation();
```

This applies:

```sql
IDENTITY(e.category) IN (:filter_category_filter)
```

Call `asCollectionRelation()` when the select value should compare against joined collection items:

```php
SelectFilter::make('tags_filter')
    ->withField('tags')
    ->setLabel('Tags')
    ->options(fn (EntityManagerInterface $em) => $em->getRepository(Tag::class)->findAll())
    ->multiple()
    ->asCollectionRelation();
```

This joins the collection and compares the joined entity identifier:

```sql
INNER JOIN e.tags e_tags_filter
e_tags_filter.id IN (:filter_tags_filter)
```

The query is marked `DISTINCT` when a collection relation is joined, so records matching several selected related items are not duplicated in the list.

The default joined identifier is `id`. Pass another identifier field when needed:

```php
SelectFilter::make('tags_filter')->withField('tags')->asCollectionRelation('uuid');
```

Without `asRelation()`, the filter compares the field directly:

```sql
e.status IN (:filter_status)
```

## `QueryBuilderFilter`

`QueryBuilderFilter` is an opt-in advanced filter. It lets users add rules and choose whether all rules (`AND`) or any rule (`OR`) must match. A resource must explicitly whitelist every available Doctrine field:

```php
QueryBuilderFilter::make('advanced')
    ->setLabel('Advanced filters')
    ->addTextField('name', 'Name')
    ->addBooleanField('inStock', 'In stock')
    ->addNumberField('price', 'Price')
    ->addDateField('createdAt', 'Created at')
    ->addRelationField('category', 'Category', 'name', 50)
```

The configuration API deliberately exposes only five field kinds:

| Method | Operators |
|---|---|
| `addTextField()` | equals, not equals, contains, does not contain, starts with, ends with, is empty, is not empty |
| `addBooleanField()` | is true, is false |
| `addNumberField()` | equals, not equals, greater/less than (or equal), is empty, is not empty |
| `addDateField()` | equals, not equals, before/after comparisons, is empty, is not empty |
| `addRelationField()` | equals, not equals, is empty, is not empty |

`addRelationField()` supports single-valued Doctrine associations. Its optional third argument is the scalar property used as the choice label; `__toString` is the default. The fourth argument limits loaded choices and defaults to `100`.

The complete query builder value is stored under the normal filter URL key:

```text
filters[advanced][combinator]=and
filters[advanced][rules][0][field]=name
filters[advanced][rules][0][operator]=contains
filters[advanced][rules][0][value]=pro
```

### Query safety

Field names and operators sent by the browser are never inserted directly into DQL. Each rule is matched against the resource's configured field/operator whitelist, values are normalized for their declared type, and all non-null values are bound as Doctrine parameters. Unknown fields, unknown operators, malformed dates and non-numeric number values are ignored. Invalid combinators fall back to `AND`.

Configured field and relation label names must be plain Doctrine identifiers; arbitrary DQL fragments are rejected during resource configuration. As with every resource API, application code controls the configuration and must point each declared field kind at compatible Doctrine metadata.

Limitations:

- rule groups are flat: one global `AND` or `OR` combinator is supported, without nested groups;
- dates use ISO `YYYY-MM-DD` values;
- relations are single-valued associations and load at most the configured number of choices;
- collection relations, custom operators and application-provided DQL are intentionally unsupported;
- the advanced filter combines with search, soft-delete and other configured filters using `AND`;
- export receives the same serialized `filters` state and therefore applies the same rules.

## LiveComponent URL State

The resource list is rendered by the `Admin:ResourceList` LiveComponent. Its search, pagination, sort, filters and soft-delete toggle are writable LiveProps synchronized to the URL:

| State | URL parameter |
|---|---|
| Search query | `q` |
| Page | `page` |
| Sort field | `sort` |
| Sort direction | `dir` |
| Filter values | `filters[...]` |
| Soft-delete toggle | `showDeleted` |

Examples:

```text
/admin/product?q=laptop&filters[name]=pro&filters[inStock]=1
/admin/article?filters[status][]=draft&filters[status][]=published
/admin/product?filters[price_min]=10&filters[price_max]=50
/admin/product?filters[createdAt_from]=2026-01-01&filters[createdAt_to]=2026-01-31
/admin/product?filters[advanced][combinator]=or&filters[advanced][rules][0][field]=inStock&filters[advanced][rules][0][operator]=is_false
```

Changing a filter re-renders the list through LiveComponent without a full page load and keeps the URL bookmarkable. Export links include the current `q`, `sort`, `dir`, `filters` and `showDeleted` values, so CSV/XLSX exports use the same filtered query and soft-delete visibility mode as the list.

The `page` URL state is normalized server-side. Values below `1` render the first page, and values above the last available page render the last page instead of triggering a Doctrine offset error or an empty out-of-range result.

The reset button calls the component's `resetFilters` live action. It clears all filter values, resets the page to `1`, and disables `showDeleted`.

## Multiple Filters

Filters are combined with `AND` in the order returned by `configureFilters()`:

```php
FilterCollection::make([
    TextFilter::make('name'),
    BooleanFilter::make('inStock'),
    NumberRangeFilter::make('price'),
]);
```

This means a row must match every active filter. Empty filters are skipped and do not affect the query. Range filters are considered active when at least one bound is filled.

The active filter count displayed in the filter bar counts configured filters, not individual range endpoints. For example, a `DateRangeFilter` with both `from` and `to` values counts as one active filter.

## Limitations

Filters are query helpers, not field renderers. They do not automatically infer behavior from `configureFields()`.

Current limitations:

- `TextFilter` should target string-like columns.
- `BooleanFilter` should target boolean columns.
- `DateRangeFilter` should target date or datetime columns.
- `NumberRangeFilter` should target numeric columns.
- `EntityFilter` and `SelectFilter::asRelation()` support single-valued associations through `IDENTITY()`.
- `QueryBuilderFilter` supports only explicitly configured text, boolean, number, date and single-valued relation fields, with a flat `AND`/`OR` rule list.
- `SelectFilter::asCollectionRelation()` supports collection-valued associations by adding an inner join on the collection field.
- `EntityFilter` loads all related entities with `findAll()`; avoid it for very large lookup tables until pagination or async choices are supported.
- The default query alias is `e`; custom aliases require a matching `findDataCollection()` query and still coexist with current list internals that assume `e`.
