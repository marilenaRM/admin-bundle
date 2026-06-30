# Infolist Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

Infolists describe the read-only content of a resource detail page independently from its list and form fields. Define one by overriding `configureInfolist()` on the resource:

```php
use Sensiolabs\LumineAdminBundle\Infolist\BadgeEntry;
use Sensiolabs\LumineAdminBundle\Infolist\ImageEntry;
use Sensiolabs\LumineAdminBundle\Infolist\KeyValueEntry;
use Sensiolabs\LumineAdminBundle\Infolist\RichTextEntry;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;
use Sensiolabs\LumineAdminBundle\Infolist\Infolist;
use Sensiolabs\LumineAdminBundle\Infolist\Section;

public function configureInfolist(): ?Infolist
{
    return Infolist::make([
        Section::make('Product', [
            ImageEntry::make('coverImage')
                ->label('Cover')
                ->urlUsing(static fn (?string $state): ?string => null === $state ? null : '/uploads/images/' . $state)
                ->width(160)
                ->height(160),
            TextEntry::make('name')->label('Name'),
            BadgeEntry::make('status')
                ->label('Status')
                ->colors([
                    'published' => 'green',
                    'draft' => 'gray',
                ]),
        ])->description('Public catalogue information')->columns(2),
        Section::make('Content', [
            RichTextEntry::make('description')->placeholder('No description'),
            KeyValueEntry::make('metadata')->label('Metadata'),
        ]),
    ]);
}
```

`configureFields()` remains required and continues to configure lists and Symfony forms. When `configureInfolist()` returns `null`, the detail page uses the existing field-based rendering unchanged. Returning an empty `Infolist` intentionally renders no infolist entries.

## Values and labels

An entry name is a Symfony PropertyAccess path resolved against the current record. Nested paths are supported when the entity exposes them to the property accessor:

```php
TextEntry::make('customer.email')->label('Customer email')
```

Use `stateUsing()` when the displayed state does not map directly to a property:

```php
TextEntry::make('displayName')
    ->stateUsing(static fn (object $record): string => sprintf(
        '%s — %s',
        $record->getReference(),
        $record->getName(),
    ))
```

Use `formatStateUsing()` to transform a resolved value for display:

```php
TextEntry::make('price')
    ->label('Price')
    ->formatStateUsing(static fn (mixed $state): string => sprintf('%.2f EUR', $state))
```

`stateUsing()` receives the record and replaces property-path resolution. `formatStateUsing()` receives the resulting state and the record. Application callbacks are trusted configuration code, but their returned strings are still escaped by text-oriented entries.

Labels are generated from the entry name when `label()` is omitted. Labels, section titles, descriptions and placeholders may be application translation keys and are translated by the detail template.

`placeholder()` defines the value shown for `null` or an empty string. The default placeholder is an em dash. It does not replace `false`, `0`, non-empty collections or other valid values.

## Sections and columns

`Section` groups related entries into a read-only card:

```php
Section::make('Commercial information', [
    TextEntry::make('reference'),
    TextEntry::make('price'),
])
    ->description('Values visible to the sales team')
    ->columns(2)
```

The second argument and `entries()` both define the entries in the section:

```php
Section::make('Audit')
    ->entries([
        TextEntry::make('createdAt'),
        TextEntry::make('updatedAt'),
    ])
```

`columns()` controls the section grid and accepts values from one to four. An entry spans one column by default. Use `columnSpan()` with the same range for wider content:

```php
RichTextEntry::make('description')->columnSpan(2)
```

Column counts are presentation hints. They do not affect value resolution, authorization or the record model.

## Entry types

### `TextEntry`

`TextEntry` escapes scalar and stringable values. Use it for plain text, dates or values formatted by a callback; use structured entries for arrays and collections:

```php
TextEntry::make('createdAt')
    ->label('Created at')
    ->formatStateUsing(static fn (?\DateTimeInterface $state): ?string => $state?->format('Y-m-d H:i'))
```

### `BadgeEntry`

`BadgeEntry` renders a compact colored label. Supported colors are `gray`, `green`, `red`, `yellow`, `blue`, `indigo`, `purple` and `pink`. Unknown colors fall back to `gray`.

```php
BadgeEntry::make('status')->colors([
    'paid' => 'green',
    'pending' => 'yellow',
    'cancelled' => 'red',
])

BadgeEntry::make('priority')
    ->color(static fn (mixed $state): string => $state === 'urgent' ? 'red' : 'gray')
```

Use either `colors()` or `color()` on one entry, not both.

### `IconEntry`

`IconEntry` renders an icon and may derive its icon or color from the current state:

```php
IconEntry::make('inStock')
    ->label('Availability')
    ->icon(static fn (mixed $state): string => $state ? 'check' : 'x-mark')
    ->color(static fn (mixed $state): string => $state ? 'green' : 'red')
```

Use `icons()` for a state-to-icon map when a callback is unnecessary. Supported names are `check`, `x-mark`, `information-circle`, `exclamation-triangle`, `star`, `eye`, `document`, `photo` and `link`. Unsupported names render no icon. An icon is decorative unless the adjacent label or formatted state communicates the same meaning.

### `ImageEntry`

`ImageEntry` renders an image from the resolved state or a URL resolved by `urlUsing()`. `alt()` accepts alternative text or a callback, while `width()` and `height()` configure display dimensions from 1 to 4096 pixels:

```php
ImageEntry::make('coverImage')
    ->urlUsing(static fn (mixed $state): string => '/uploads/images/products/' . $state)
    ->alt('Product cover')
    ->width(240)
    ->height(160)
```

Do not expose untrusted SVG files or unrestricted remote URLs. Upload validation, storage access and media authorization remain application responsibilities.

### `MediaEntry`

`MediaEntry` renders `image`, `audio`, `video` or `download` content. Select the presentation with `type()` and override the resolved source with `urlUsing()` when needed:

```php
MediaEntry::make('previewVideo')
    ->label('Preview')
    ->type('video')
    ->urlUsing(static fn (mixed $state): string => '/uploads/video/' . $state)
```

Only relative paths and HTTP(S) URLs without control characters are accepted. Protocol-relative and unsafe-scheme URLs are rejected. The entry does not proxy or authorize external content.

### `RichTextEntry`

`RichTextEntry` renders formatted HTML after applying the bundle's rich-text sanitizer:

```php
RichTextEntry::make('description')->placeholder('No description')
```

Unsafe elements and attributes are removed by Symfony HtmlSanitizer. Do not replace this entry with a text callback that returns raw HTML.

### `KeyValueEntry`

`KeyValueEntry` displays an array or `Traversable` value as a two-column key/value table:

```php
KeyValueEntry::make('metadata')->label('Technical metadata')
```

Keys and values are escaped. `null` and empty collections use the configured placeholder; another state type raises a `LogicException` so an invalid resource configuration fails explicitly.

### `RepeatableEntry`

`RepeatableEntry` renders each item in an iterable state with the same nested entry schema:

```php
RepeatableEntry::make('items')
    ->label('Order items')
    ->schema([
        TextEntry::make('product.name')->label('Product'),
        TextEntry::make('quantity')->label('Quantity'),
        TextEntry::make('total')->label('Total'),
    ])
```

Nested entry paths are resolved against each repeated item. The state must be an array, `Traversable` or `null`; empty collections render the repeatable entry placeholder and invalid types raise a `LogicException`.

### `TableEntry`

`TableEntry` presents iterable records as rows. `columns()` defines the entries used as table columns:

```php
TableEntry::make('items')
    ->label('Order lines')
    ->columns([
        TextEntry::make('product.name')->label('Product'),
        TextEntry::make('quantity')->label('Quantity'),
        BadgeEntry::make('status')->label('Status'),
    ])
```

Use `RepeatableEntry` for card-like structured content and `TableEntry` for compact repeated data with consistent columns. Table state follows the same iterable contract as repeatable state. Both are read-only; editing collections remains the responsibility of form fields such as `CollectionField`.

## Backward compatibility and migration

Existing resources that do not already declare an application-specific `configureInfolist()` method require no changes. Their detail pages continue to use `configureFields()`, including `onlyOnDetail()`, `hideOnDetail()`, field renderers and existing `Section`, `Tabs` and `Wizard` layouts. If an application already uses that method name for unrelated behavior, rename it or align its signature with `configureInfolist(): ?Infolist` before upgrading.

Adopt an infolist incrementally:

1. Keep every list and form field in `configureFields()`.
2. Add `configureInfolist()` with the entries required by the detail page.
3. Move detail-only presentation choices to entries.
4. Remove `onlyOnDetail()` fields only when they are no longer needed by the fallback detail.

The field and infolist layout classes are separate contracts. Use `Sensiolabs\LumineAdminBundle\Infolist\Section` inside `configureInfolist()` and `Sensiolabs\LumineAdminBundle\Field\Section` inside `configureFields()`.

## Security and limitations

- The existing show action, global guard, resource permission voter, action role and `canShowRecord()` checks run before the infolist is rendered.
- Entry visibility and formatting are presentation behavior, not authorization boundaries. Do not add sensitive state to an infolist unless the user is already authorized to read it.
- Text, labels, placeholders, keys, values, attributes and URLs are escaped. Rich text is rendered only after sanitization.
- Infolists are read-only and do not submit Symfony forms or persist data.
- Repeatable and table entries iterate already-loaded state. Applications remain responsible for Doctrine fetch strategy and avoiding N+1 queries in callbacks or entity accessors.
