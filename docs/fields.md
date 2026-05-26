# Field Reference

## Available Fields

| Class | Form Type | Rendered value | Notes |
|---|---|---|---|
| `TextField` | `TextType` | Escaped string | Default field type |
| `EmailField` | `EmailType` | Escaped string | Same as TextField, semantic |
| `NumberField` | `NumberType` | Number (monospace) | Handles null, int, float, string |
| `BooleanField` | `CheckboxType` | `Oui` / `Non` badge | Handles null as `Non` |
| `DateTimeField` | `DateTimeType` | `dd/mm/yyyy HH:mm` | Configurable format |
| `RelationField` | `EntityType` | `__toString()` of related entity | ManyToOne, ManyToMany, OneToMany |

---

## Common Modifiers

All fields extend `AbstractField` and share these modifiers:

```php
TextField::new('name')
    ->setLabel('Full name')      // override auto-generated label
    ->setSortable()               // enable column sorting on index
    ->setSearchable()             // include in full-text search
    ->hideOnIndex()               // show on form/detail only
    ->hideOnForm()                // show on index/detail only
    ->onlyOnDetail()              // show on detail view only, hidden on index and form
```

---

## Field Details

### TextField

```php
TextField::new('name')
    ->setLabel('Product name')
    ->setSortable()
    ->setSearchable()
```

### EmailField

```php
EmailField::new('email')
    ->setSortable()
    ->setSearchable()
```

### NumberField

```php
NumberField::new('price')
    ->setLabel('Price (€)')
    ->setSortable()
```

Renders `null` as `—`, integers and floats as-is.

### BooleanField

```php
BooleanField::new('isActive')
    ->setLabel('Active')
```

Renders `true` as **Oui**, `false`/`null`/`0` as **Non**.

### DateTimeField

```php
DateTimeField::new('createdAt')
    ->setLabel('Created at')
    ->setSortable()
    ->hideOnForm()           // audit field — no form input
```

Default format: `d/m/Y H:i`. Pass a custom format to `renderValue()` if needed.

### RelationField

```php
// Use forEntity() — not new()
RelationField::forEntity('category', Category::class, 'name')
```

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` | Property name on the parent entity |
| `$entityClass` | `class-string` | Target entity FQCN |
| `$choiceLabel` | `string\|Closure` | Property or callable for the dropdown label |

Renders the related object via `__toString()`. Falls back to class name if `__toString()` not defined.

**ManyToMany** — add `->multiple()` to render as comma-separated badges and use a multi-select on the form:

```php
RelationField::forEntity('tags', Tag::class, 'name')
    ->multiple()
```

**OneToMany (read-only)** — displayed as an embedded table on the detail view. Not editable:

```php
RelationField::forEntity('comments', Comment::class, 'content')
    ->readOnly()
    ->onlyOnDetail()
```

---

## Filters

Filters are declared in `configureFilters()` on your Resource and applied to the QueryBuilder. Their state is persisted in the URL via LiveComponent.

```php
public function configureFilters(): FilterCollection
{
    return FilterCollection::make([
        TextFilter::new('name')->setLabel('Name'),
        BooleanFilter::new('isActive')->setLabel('Active'),
        DateRangeFilter::new('createdAt')->setLabel('Created between'),
    ]);
}
```

### TextFilter

Appends `WHERE e.field LIKE :val` (case-insensitive prefix/suffix wildcard).

```php
TextFilter::new('name')->setLabel('Name')
```

### BooleanFilter

Three-state select: **All** / **Yes** / **No**.

```php
BooleanFilter::new('isActive')->setLabel('Active')
```

### DateRangeFilter

Two date inputs (from / to). Generates:

- Both filled → `WHERE e.field BETWEEN :from AND :to`
- From only → `WHERE e.field >= :from`
- To only → `WHERE e.field <= :to`

```php
DateRangeFilter::new('createdAt')->setLabel('Created between')
```

### EntityFilter

Select populated with all entities of the associated class. Generates `WHERE IDENTITY(e.relation) = :id`. The choice label defaults to `__toString()`.

```php
EntityFilter::new('category')->setLabel('Category')
EntityFilter::new('category')->setChoiceLabel('name')
```

---

## Filter UI

When `configureFilters()` returns at least one filter, a filter bar is automatically rendered above the table:

- Each filter type renders its appropriate input (text input, select, or date range picker).
- An active filter count badge appears next to the "Filters" label when filters are active.
- A **Reset filters** button appears when at least one filter is active.
- Filter state is persisted in the URL via LiveComponent (`url: true` LiveProp).

---

## LayoutTag Summary

| Method | Index | Form | Detail |
|---|---|---|---|
| *(none)* | ✓ | ✓ | ✓ |
| `hideOnIndex()` | ✗ | ✓ | ✓ |
| `hideOnForm()` | ✓ | ✗ | ✓ |
| `onlyOnDetail()` | ✗ | ✗ | ✓ |
