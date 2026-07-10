---
title: Export
description: CSV and optional Excel export with active filters applied.
---

## CSV export

An **Export** button appears in the list toolbar automatically. Clicking it downloads a CSV file with:

- All rows matching the current active filters (reuses the LiveComponent QueryBuilder).
- Columns from fields marked with `->showOnIndex()` (i.e., visible on the index view).
- Formula-injection safe values (cells starting with `=`, `+`, `-`, `@` are prefixed with a tab).
- Streamed via `StreamedResponse` + `toIterable()` — O(1) memory regardless of dataset size.

No configuration required. The export route is `admin_resource_export` at `GET /admin/{slug}/export`.

### Content-Disposition header

The filename is RFC 6266-compliant (built via `HeaderUtils::makeDisposition()`).

---

## Excel export (optional)

If `phpoffice/phpspreadsheet` is installed, an **Export XLSX** button is added to the toolbar automatically.

```bash
composer require phpoffice/phpspreadsheet
```

Detection is done via `class_exists()` at container build time — no configuration required. If the library is not installed, a `?format=xlsx` request returns `501 Not Implemented`.

The `lumine_xlsx_available` Twig global controls the button visibility in the template.

---

## Customising the exported columns

The export includes exactly the fields that are visible on the index view. To exclude a field from exports, use `hideOnIndex()`:

```php
TextField::make('internalNote')
    ->hideOnIndex()    // hidden on index and therefore excluded from exports
```

To include a field in the export but hide it from the visual table (not supported in the current version — export mirrors the index view).
