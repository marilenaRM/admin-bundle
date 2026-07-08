# RTL Support

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

LumineAdminBundle renders `dir="rtl"` on `<html>` when the current admin locale is a right-to-left language, and its bundled templates use Tailwind v4 logical properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`, `text-end`, `border-s`, `border-e`, `rounded-s*`, `rounded-e*`) instead of physical directional classes (`ml-*`, `mr-*`, `left-*`, `right-*`, `text-left`, `text-right`, `border-l`, `border-r`, `rounded-l*`, `rounded-r*`) so the layout mirrors correctly without template changes.

## Configuration

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    locales: ['en', 'fr', 'ar']
    rtl_locales: ['ar', 'he', 'fa', 'ur']   # default
```

`rtl_locales` defaults to `['ar', 'he', 'fa', 'ur']` (Arabic, Hebrew, Persian, Urdu) and does not need to be a subset of `locales` — a locale can be marked RTL without being exposed in the language switcher (e.g. set via `AdminLocaleListener`/application logic rather than the switcher). The base layout (`templates/layout.html.twig`) exposes the configured list as the `admin.rtl_locales` Twig global and computes `dir` locally: `{% set text_direction = app.request.locale in admin.rtl_locales ? 'rtl' : 'ltr' %}`, then `<html lang="{{ app.request.locale }}" dir="{{ text_direction }}">`. This mirrors the existing `admin.locales` pattern already used a few lines below for the language switcher, rather than introducing a separate PHP-side direction resolver.

Applications with a fully custom locale list only need to list the RTL ones they actually enable; the default already covers the four most common RTL admin locales.

## Audit methodology

The audit scans `templates/**/*.twig` (bundle templates only; the demo app under `app/templates/` is out of scope for this ticket) for physical directional Tailwind utilities, one category at a time, with word-boundary regexes to exclude look-alikes such as `rounded-lg` (size) matching a naive `rounded-l*` pattern:

```bash
grep -rnoE '\bml-[0-9a-z\./%-]+' templates/ | wc -l   # etc. per category
```

A first pass using an overly narrow character class under-counted `pl-*`/`pr-*`/`left-*`/`right-*` (missed classes glued to a `class="` attribute without inner whitespace, e.g. `class="... pl-10 ..."` still matched, but the includes/left-`\b` combination on `GlobalSearch.html.twig` and `ResourceList.html.twig` did not — verified and corrected before counting). The counts below are from the corrected regex set, one category run per line with plain `grep -rnoE '<pattern>' templates/ | wc -l`, no chained `&&` between unrelated categories (a `grep` with zero matches exits 1 and would silently truncate a `&&` chain).

## Occurrences by category (`templates/`)

| Category | Pattern | Count |
|---|---|---|
| `ml-*` | `\bml-[0-9a-z\./%-]+` | 20 |
| `mr-*` | `\bmr-[0-9a-z\./%-]+` | 5 |
| `pl-*` | `\bpl-[0-9a-z\./%-]+` | 13 |
| `pr-*` | `\bpr-[0-9a-z\./%-]+` | 13 |
| `left-*` (positioning) | `\bleft-[0-9a-z\./%-]+` | 7 |
| `right-*` (positioning) | `\bright-[0-9a-z\./%-]+` | 10 |
| `text-left` | `\btext-left\b` | 16 |
| `text-right` | `\btext-right\b` | 7 |
| `border-l` / `border-l-*` | `\bborder-l\b\|\bborder-l-[0-9a-z-]+` | 7 |
| `border-r` / `border-r-*` | `\bborder-r\b\|\bborder-r-[0-9a-z-]+` | 0 |
| `rounded-l-*` | `\brounded-l-[0-9a-z-]+` | 3 |
| `rounded-r-*` | `\brounded-r-[0-9a-z-]+` | 1 |
| `rounded-tl-*` / `rounded-bl-*` | — | 0 |
| `rounded-tr-*` / `rounded-br-*` | — | 0 |
| `space-x-*` | `\bspace-x-[0-9a-z-]+` | 0 |
| `divide-x-*` | `\bdivide-x-[0-9a-z-]*` | 0 |
| `translate-x-*` (incl. negative) | `[-]?translate-x-[0-9a-z/%-]+` | 9 |
| `origin-left` / `origin-right` | — | 0 |
| `float-left` / `float-right` | — | 0 |

**Total: 104 tagged occurrences across 19 template files.** `space-x-*`, `divide-x-*`, `float-*` and `origin-{left,right}` are already absent from the bundle. `ml-*`/`mr-*`/`pl-*`/`pr-*`/positional `left-*`/`right-*` account for 68 of the 104 and are concentrated in the list/table/search components below.

## Occurrences by file

| File | Tagged occurrences | Notes |
|---|---:|---|
| `templates/components/ResourceList.html.twig` | 30 | Toolbar, search input, filters, columns dropdown, bulk bar |
| `templates/components/table.html.twig` | 19 | Header cells, action cells, split-button groups, dropdown menus |
| `templates/components/_section.html.twig` | 10 | Table cells inside sections, `file:` input spacing, dropdown, toggle switch |
| `templates/components/GlobalSearch.html.twig` | 7 | Search icon, input padding, loading spinner, results dropdown |
| `templates/resource/show.html.twig` | 7 | Action badges, relation manager table |
| `templates/components/sidebar.html.twig` | 6 | Fixed position + off-canvas transform, impersonation link |
| `templates/components/_callout.html.twig` | 5 | Accent border (info/warning/danger/success variants) |
| `templates/resource/edit.html.twig` | 5 | Action badges, relation manager table |
| `templates/layout.html.twig` | 4 | Sidebar open/closed transform classes (Stimulus `data-*-class`) |
| `templates/form/lumine_form_theme.html.twig` | 3 | Tags remove button, password toggle button + input padding |
| `templates/relation/list.html.twig` | 3 | Header cell, action cell, delete button spacing |
| `templates/components/flash_messages.html.twig` | 2 | Toast container centering (`left-1/2 -translate-x-1/2`) |
| `templates/components/notifications_panel.html.twig` | 2 | Unread badge corner position, dropdown panel position |
| `templates/components/widgets/table_widget.html.twig` | 2 | Header cell, numeric cell alignment |
| `templates/resource/import.html.twig` | 2 | Result badge spacing, `file:` input spacing |
| `templates/components/_page_showcase.html.twig` | 1 | Accent border (same pattern as `_callout.html.twig`) |
| `templates/form_theme.html.twig` | 1 | `file:` input spacing |
| `templates/infolist/_entry.html.twig` | 1 | Table-type infolist entry header cell |

`assets/controllers/lumine_clipboard_controller.js` additionally builds a `left-1/2 -translate-x-1/2` class string for its toast element (same centering pattern as `flash_messages.html.twig`). `assets/controllers/lumine_toast_controller.js` only carries color utilities (`border-red-200`, etc.) matched by an early noisy grep pass — re-verified clean, no directional classes.

## Non-directional look-alikes excluded from the count

- `rounded-lg` (114 raw regex hits before filtering) — Tailwind's "large" size scale, not a directional corner. A naive `rounded-l[a-z0-9-]*` pattern matches it; the corrected pattern requires a `-` after `rounded-l`/`rounded-r` (`rounded-l-md`, `rounded-r-md`, never bare `rounded-lg`).
- `right-aligned` in a Twig comment (`templates/components/_wizard.html.twig:43`) — prose inside `{# ... #}`, not a CSS class.
- `left-1/2` / `-translate-x-1/2` pairs (`flash_messages.html.twig`, `lumine_clipboard_controller.js`) and `translate-x-5` / `translate-x-0` on the boolean switch handle (`_section.html.twig:26`) — these are direction-*symmetric* centering/toggle idioms, not asymmetric positioning. They still need an explicit `rtl:` counterpart (see below) because the base transform is only correct in one direction, but they are not simple 1:1 physical→logical renames.

## Migration approach

Two migration patterns, depending on whether the effect is naturally direction-relative:

1. **Direct logical-property rename** (majority of occurrences): `ml-*`→`ms-*`, `mr-*`→`me-*`, `pl-*`→`ps-*`, `pr-*`→`pe-*`, `left-*`→`start-*`, `right-*`→`end-*`, `text-left`→`text-start`, `text-right`→`text-end`, `border-l*`→`border-s*`, `rounded-l-*`→`rounded-s-*`, `rounded-r-*`→`rounded-e-*`. Purely mechanical, no `rtl:` variant needed — Tailwind v4's logical utilities resolve against the nearest ancestor `dir` attribute.
2. **`rtl:` variant alongside the LTR default**, for cases where a *physical* transform (`translate-x`) has no logical Tailwind equivalent: the sidebar off-canvas transform (`-translate-x-full` hides off the inline-start edge in LTR, but the inline-start edge is on the *right* in RTL, so the same negative X translation would leave it on screen) and the boolean switch handle (moves toward the inline-end edge when checked). Both keep the LTR class and add an `rtl:` counterpart with the opposite sign; the horizontally-centered toasts (`left-1/2`→`start-1/2` plus `rtl:translate-x-1/2` alongside the existing `-translate-x-1/2`) fall in the same bucket since `start-1/2` alone would decenter them in RTL.

Priority order for migration (highest-traffic templates first, per the ticket): layout shell, sidebar, table/list components, forms, dashboards, dropdowns, modals — i.e. `layout.html.twig`, `sidebar.html.twig`, `ResourceList.html.twig`, `table.html.twig`, `GlobalSearch.html.twig`, `_section.html.twig`, `form/lumine_form_theme.html.twig`, `form_theme.html.twig`, then the remaining lower-traffic files.

## Verification

`tests/Functional/RtlDirectionTest.php` asserts `dir="rtl"` on `<html>` for a configured RTL locale and `dir="ltr"` for the default locale, covering the `admin.text_direction` global end to end through a real request. The full functional suite is run after the migration to confirm no LTR regression (existing tests assert visible text and DOM structure, not raw class names, so a physical→logical rename that preserves the same rendered layout does not change their outcome).
