---
title: Field Reference
description: All 14 field types with modifiers, layout tags, and filters.
---

## Available fields

| Class | Form type | Rendered value | Notes |
|---|---|---|---|
| `TextField` | `TextType` | Escaped string | Default field type |
| `EmailField` | `EmailType` | Escaped string | Same as TextField, semantic |
| `TextareaField` | `TextareaType` | Escaped string | `->setRows(int)` |
| `NumberField` | `NumberType` | Number (monospace) | Handles null, int, float, string |
| `MoneyField` | `MoneyType` | `1 299,00 €` | `->setCurrency('EUR')` |
| `BooleanField` | `CheckboxType` | `Oui` / `Non` badge | Handles null as Non |
| `DateTimeField` | `DateTimeType` | `dd/mm/yyyy HH:mm` | Configurable format |
| `ChoiceField` | `ChoiceType` | Label of selected value | `->setChoices()`, `->expanded()`, `->multiple()` |
| `EnumField` | `EnumType` | `->label()` or `->value` | `forEnum(name, FQN)` — PHP 8.1+ BackedEnum |
| `RelationField` | `EntityType` | `__toString()` of related entity | ManyToOne, ManyToMany, OneToMany |
| `CollectionField` | `CollectionType` | Comma-separated labels | `forType(name, EntryType::class)` — inline editing |
| `FileField` | `FileUploadType` | Download link | `->setUploadDir()`, `->setAllowedMimeTypes()`, `->setMaxSize()` |
| `ImageField` | `ImageUploadType` | `<img>` thumbnail | Extends FileField — `->setThumbnailWidth()`, `->setThumbnailHeight()` |

---

## Common modifiers

All fields extend `AbstractField` and share these modifiers:

```php
TextField::make('name')
    ->setLabel('Full name')      // override auto-generated label
    ->setSortable()              // enable column sorting on index
    ->setSearchable()            // include in full-text search
    ->hideOnIndex()              // shown on form and detail only
    ->hideOnForm()               // shown on index and detail only
    ->onlyOnDetail()             // shown on detail view only
```

### Layout tag summary

| Method | Index | Form | Detail |
|---|---|---|---|
| *(none)* | ✓ | ✓ | ✓ |
| `hideOnIndex()` | ✗ | ✓ | ✓ |
| `hideOnForm()` | ✓ | ✗ | ✓ |
| `onlyOnDetail()` | ✗ | ✗ | ✓ |

---

## Field details

### TextField

```php
TextField::make('name')
    ->setLabel('Product name')
    ->setSortable()
    ->setSearchable()
```

### EmailField

```php
EmailField::make('email')
    ->setSortable()
    ->setSearchable()
```

### TextareaField

```php
TextareaField::make('description')
    ->setLabel('Description')
    ->setRows(8)       // default: 4
    ->hideOnIndex()
```

### NumberField

Renders `null` as `—`, integers and floats as-is.

```php
NumberField::make('quantity')
    ->setLabel('Quantity')
    ->setSortable()
```

### MoneyField

Renders as `1 299,00 €` (French format, non-breaking thousands separator). Uses `input=string` internally to preserve decimal precision.

```php
MoneyField::make('price')
    ->setLabel('Price')
    ->setCurrency('EUR')   // default; also: USD, GBP, CHF
    ->setSortable()
```

### BooleanField

Renders `true` as **Oui**, `false`/`null`/`0` as **Non**.

```php
BooleanField::make('isActive')
    ->setLabel('Active')
```

### DateTimeField

Default format: `d/m/Y H:i`.

```php
DateTimeField::make('createdAt')
    ->setLabel('Created at')
    ->setSortable()
    ->hideOnForm()
```

### ChoiceField

```php
ChoiceField::make('status')
    ->setLabel('Status')
    ->setChoices(['Active' => 'active', 'Inactive' => 'inactive'])
    ->expanded()       // renders as radio buttons instead of select
    ->multiple()       // renders as checkboxes; renderValue handles array values
```

### EnumField

`StatusEnum` must be a PHP 8.1+ `BackedEnum`. Calls `$value->label()` if the method exists, otherwise falls back to `$value->value`.

```php
EnumField::forEnum('status', StatusEnum::class)
    ->setLabel('Status')
```

```php
enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active   => 'Active',
            self::Inactive => 'Inactive',
        };
    }
}
```

### RelationField

```php
// ManyToOne
RelationField::forEntity('category', Category::class, 'name')

// ManyToMany — comma-separated badges, multi-select on form
RelationField::forEntity('tags', Tag::class, 'name')
    ->multiple()

// OneToMany — read-only embedded table on detail view
RelationField::forEntity('comments', Comment::class, 'content')
    ->readOnly()
    ->onlyOnDetail()
```

| Parameter | Type | Description |
|---|---|---|
| `$name` | `string` | Property name on the parent entity |
| `$entityClass` | `class-string` | Target entity FQCN |
| `$choiceLabel` | `string\|Closure` | Property or callable for the dropdown label |

### CollectionField

Inline editing for OneToMany collections with Symfony's `CollectionType` and Alpine.js UI (Add / Remove buttons, `data-prototype`).

```php
CollectionField::forType('phoneNumbers', PhoneNumberType::class)
    ->setLabel('Phone numbers')
    ->setEntryOptions(['label' => false])
    ->allowAdd()       // default: true
    ->allowDelete()    // default: true
    ->onlyOnDetail()
```

### FileField

The entity property stores the **filename** (plain string). The form handles upload automatically.

```php
FileField::make('document')
    ->setLabel('Contract')
    ->setUploadDir('uploads/contracts')       // relative to public/
    ->setAllowedMimeTypes(['application/pdf'])
    ->setMaxSize('10M')
    ->hideOnIndex()
```

### ImageField

Extends `FileField`. Restricts MIME types to images and renders a thumbnail on index.

```php
ImageField::make('photo')
    ->setUploadDir('uploads/images/products')
    ->setMaxSize('5M')
    ->setThumbnailWidth(64)   // default: 48
    ->setThumbnailHeight(64)  // default: 48
```

### VichUploaderBundle (optional)

If `vich/uploader-bundle` is installed, `FileField` and `ImageField` automatically delegate to `VichFileType` / `VichImageType`. No configuration required — detection via `class_exists()`.

```php
FileField::make('documentFile')
ImageField::make('imageFile')
```

---

## Filters

Filters are declared in `configureFilters()` on your resource and applied to the QueryBuilder. State is persisted in the URL via LiveComponent.

```php
public function configureFilters(): FilterCollection
{
    return FilterCollection::make([
        TextFilter::make('name')->setLabel('Name'),
        BooleanFilter::make('isActive')->setLabel('Active'),
        DateRangeFilter::make('createdAt')->setLabel('Created between'),
        EntityFilter::make('category')->setChoiceLabel('name'),
    ]);
}
```

### TextFilter

Appends `WHERE e.field LIKE :val` (prefix/suffix wildcard).

```php
TextFilter::make('name')->setLabel('Name')
```

### BooleanFilter

Three-state select: **All** / **Yes** / **No**.

```php
BooleanFilter::make('isActive')->setLabel('Active')
```

### DateRangeFilter

Two date inputs (from / to).

- Both filled → `WHERE e.field BETWEEN :from AND :to`
- From only → `WHERE e.field >= :from`
- To only → `WHERE e.field <= :to`

```php
DateRangeFilter::make('createdAt')->setLabel('Created between')
```

### EntityFilter

Select populated with all entities of the associated class. Generates `WHERE IDENTITY(e.relation) = :id`.

```php
EntityFilter::make('category')->setLabel('Category')
EntityFilter::make('category')->setChoiceLabel('name')
```

### Filter UI

When `configureFilters()` returns at least one filter, a filter bar is rendered above the table with an active filter count badge, a **Reset filters** button, and URL persistence.
