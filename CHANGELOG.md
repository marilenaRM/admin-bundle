# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Added

- ORM-agnostic filter criteria model (`Sensiolabs\LumineAdminBundle\DataProvider\Criteria`: `Expression`, `Comparison`, `CompositeExpression`, `CollectionComparison`, and the `Operator`/`Combinator`/`ValueType` enums) plus `DataQueryInterface::where(Expression)`, letting filters express criteria without depending on Doctrine; `DoctrineDataQuery::where()` translates the tree to parameterized DQL while keeping operator injection structurally impossible (BKL-265)
- Bundle translations for `de`, `es`, `it`, `pt`, `nl` and `pl`, alongside the existing `en`/`fr` (`translations/LumineAdminBundle.*.yaml`), with an automated key-parity test (`tests/Unit/Translation/LocaleParityTest.php`) guarding every locale against the `en` reference
- `UrlField`, `TelephoneField`, `PercentField`, `HiddenField` and `IdField` — trivial field types for URLs, phone numbers, percentages, form-only hidden values and read-only identifiers
- `CountryField`, `CurrencyField`, `LanguageField`, `LocaleField` and `TimezoneField` — Intl field types backed by `symfony/intl` (now an explicit dependency), rendering localized names in the current admin locale
- `CodeEditorField` (CodeMirror 6 via importmap, lazy Stimulus controller, dark-mode aware), `AvatarField` (round `ImageField` variant with initials fallback) and `ArrayField` (scalar-list editing reusing the repeater controller)
- Public `@LumineAdmin/form_theme.html.twig` form theme to render arbitrary Symfony forms with the admin design system (Tailwind, dark mode) inside `#[AdminAction]`/`#[AsAdminPage]` pages
- Split-button mode for `ActionGroup` via `withPrimaryAction()` — a direct primary action button plus a caret dropdown for the remaining items, backward compatible
- RTL support — bundle templates migrated to Tailwind v4 logical properties, with `dir="rtl"` on `<html>` for configurable RTL locales (`lumine_admin.rtl_locales`)
- Per-page "Demonstrated features" showcase callout via the optional `getShowcasedFeatures()` hook on `AbstractResource`/`AbstractDashboard`, gated by the `lumine_admin.showcase_features` flag (disabled by default)
- Demo app: the demo resources and dashboards now declare their showcased features (via the `ShowcaseFeature` catalog), so the showcase callout is populated across the demo
- Transactional `validateUsing()`, `before()` and `after()` lifecycle hooks for custom modal and bulk business actions, with safe user interruption messages
- Shared conditional action API (`visibleWhen()`, `disabledWhen()`, `requiresConfirmation()`, `handle()`) with server enforcement for CRUD, modal and bulk workflows and record actions on detail pages
- Opt-in `QueryBuilderFilter` with whitelisted text, boolean, number, date and single-relation rules combined through `AND`/`OR`
- Toggleable resource-list columns with accessible controls and per-resource browser persistence
- Filter-aware resource list `StatsCard` widgets through `AbstractResource::configureListWidgets()` and `ResourceListState`
- Prioritized Symfony voter authorization through `AdminPermission` and `AdminAuthorizationSubject`
- CI/CD workflow (GitHub Actions, PHP 8.3, PostgreSQL 16)
- `docs/fields.md` — field reference
- `docs/configuration.md` — configuration reference
- `docs/public-api.md` — public API and backward compatibility policy
- `examples/` — annotated usage examples
- Demo app: field-level permissions (`setPermission()` with a role and with an `Expression`) demonstrated on `EmployeeResource`/`UserResource`, with a dedicated `ROLE_HR` demo user (BKL-259)
- Demo app: action lifecycle hooks (`before()`/`after()`), a colored action badge (`withBadgeColor()`) and real `NotificationService` dispatch demonstrated on order cancellation (BKL-260)
- Demo app: enriched Weather fixtures (10 cities × 7-day forecast) plus a data-driven Weather dashboard with line/bar/pie charts and aggregate stat cards (BKL-263)
- `Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator` — public in-memory executor for a `GenericDataQuery` criteria tree (promoted from the test fixtures), reusable by custom in-memory/remote/file data providers; backed-enum record values compare by their backing value (BKL-275)
- Demo app: the Weather domain now sources its 10-city/7-day forecast from the live Open-Meteo API (CC BY 4.0, no API key) through a dedicated scoped HTTP client, with responses cached for 1h and a deterministic in-memory fallback when the network is unavailable; attribution shown on the Weather dashboard subtitle (BKL-274)
- 12 additional bundle locales — `ar` (RTL), `cs`, `da`, `el`, `fi`, `hu`, `ja`, `ko`, `ru`, `tr`, `uk`, `zh_CN` — bringing the bundle to 20 locales, each with full key parity against `en` (machine-translated, flagged for native review in `CONTRIBUTING.md`); `ar` is the first shipped RTL locale, exercising the existing `lumine_admin.rtl_locales` support (BKL-272)
- `ModalAction` implements `TooltipActionInterface` (via `TooltipActionTrait`): `withTooltip()` on a modal action now renders an escaped `title` tooltip (previously a silent no-op) (BKL-273)

### Changed

- The eight built-in filters (`TextFilter`, `BooleanFilter`, `TernaryFilter`, `EntityFilter`, `DateRangeFilter`, `NumberRangeFilter`, `SelectFilter`, `QueryBuilderFilter`) now build neutral criteria expressions via `DataQueryInterface::where()` instead of reaching into a Doctrine `QueryBuilder`, so the same filter classes can run against non-Doctrine data providers (BKL-265)
- Migrated the last inline `style` attribute in a bundle template (`infolist/_entry.html.twig`) to a CSS custom property consumed by a utility class, keeping bundle and demo templates free of static inline styles (BKL-262, `/twig-declass`)
- The ORM-agnostic autocomplete path now restricts its search allowlist to text fields via the new `ResourceMetadataInterface::isTextSearchable()`, matching the Doctrine path (previously any non-association mapped field was searchable) (BKL-267)
- Extracted the duplicated ORM-agnostic query construction from the resource-list and export paths into `AbstractResource::buildGenericDataQuery()`, symmetric to `buildFilteredQueryBuilder()` (BKL-268)
- A resource whose entity class is not Doctrine-mapped (a DTO) now routes through the neutral `GenericDataQuery` path at every decision point (list, count, export, adjacent-record navigation, global search, autocomplete; summary row and tab badges degrade to empty) even when `doctrine/orm` is installed, decided per resource via `ClassMetadataFactory::isTransient()`; the demo Weather domain drops its `setWeatherCriteria()`/empty-QueryBuilder side-channel and executes the neutral query through the promoted evaluator (BKL-275)
- Promoted the rich stable multi-key in-memory sort into the public `InMemoryCriteriaEvaluator::sort()`; the in-memory fixture provider and the Weather demo provider both delegate to it (BKL-274)
- Dashboard `getTitle()`/`getSubtitle()` values without a `nav.`/`dashboard.` prefix are now resolved through the app's default `messages` translation domain (page title, breadcrumb and heading); bundle-prefixed keys keep resolving in the bundle domain and plain literals render unchanged via the translator's id fallback — no BC break; the three demo dashboards migrate to localized `dashboard_page.<slug>.*` keys (BKL-276)
- Symfony 8 constraints: all `symfony/*` requirements widened to `^6.4|^7.0|^8.0` (root + demo app) while keeping the minimum PHP at `>=8.3` — projects on PHP 8.4 can install the bundle with Symfony 8, PHP 8.3 projects stay on Symfony 7; forward-compat deprecations fixed (`TaggedLocator`→`AutowireLocator`, `Voter::voteOnAttribute` `?Vote` parameter, `property_info`/Doctrine config, routing `errors.php`, Twig `??` precedence); CI gains a PHP-8.4/Symfony-8.0 matrix job. Note: Symfony 8 itself requires PHP ≥ 8.4, so native SF8 runs only on PHP 8.4+ (BKL-271)

### Fixed

- Installing the bundle no longer unregisters the application's own Stimulus controllers. Prepending `stimulus.controller_paths` suppressed the option's default value (`%kernel.project_dir%/assets/controllers`), so every controller of the host application silently stopped being registered — pages still rendered and test suites stayed green. The bundle now re-states the application path next to its own, unless the application configures `controller_paths` itself (in which case its declaration is authoritative and nothing is duplicated). Applications that worked around this with a hand-written `config/packages/stimulus.yaml` can drop it

## [0.9.0] — 2026-05-22

### Added

- **E9 — Tests & Quality**
  - Controller edge case tests: 404 (unknown slug), 403 (unconfigured action), 422 (invalid form)
  - Maker tests via `CommandTester`: field detection from ClassMetadata, default options, unknown entity guard
  - Lines coverage: 80.72% (PCOV)

- **E8 — Maker interactive mode**
  - `make:admin:resource` guided wizard: entity autocomplete, delete toggle, role prompt, summary before generate

- **E7 — Charts & Dashboard**
  - `AbstractDashboard` + `DashboardRegistry` — pluggable dashboard via tagged service
  - `StatsCard`, `PieChart`, `LineChart`, `BarChart` widgets
  - Stimulus `chart_controller.js` + Chart.js v4 via AssetMapper importmap

- **E6 — LiveComponent tests**
  - `ResourceListComponentTest`: live search, sort ASC/DESC, pagination pages 1 & 2

- **E4 — Missing views**
  - `ShowAction` + `show.html.twig` detail view
  - Runtime dark mode toggle (navbar button + `localStorage`)

- **E3 — Field system**
  - `LayoutTag` enum: `HIDE_ON_INDEX`, `HIDE_ON_FORM`, `ONLY_ON_DETAIL`
  - API: `hideOnIndex()`, `hideOnForm()`, `onlyOnDetail()`

- **E2 — CRUD hooks**
  - `AbstractResource::findDataCollection()` — overridable QueryBuilder
  - `AbstractResource::findDataItem()` — overridable entity lookup

- **E1 — i18n**
  - EN + FR translations (`translations/AdminBundle.{en,fr}.yaml`)
  - 30+ keys: actions, nav, flash messages, pagination, modal

### Changed

- Widget fluent setters renamed to `with*` prefix (`withData()`, `withColors()`, `withDescription()`)

---

## [0.1.0] — Initial

### Added

- `AbstractResource` + `#[AsAdminResource]` attribute
- `ResourceRegistry` with auto-tagging via `registerForAutoconfiguration()`
- `AdminController` — dynamic CRUD (list, new, edit, delete)
- `ResourceListComponent` — LiveComponent with live search, sort, pagination
- Fields: `TextField`, `EmailField`, `NumberField`, `BooleanField`, `DateTimeField`, `RelationField`
- Actions: `CreateAction`, `EditAction`, `DeleteAction`, `ShowAction` + `requireRole()`
- `AdminRouteLoader` — dynamic routes from `%admin.route_prefix%`
- Tailwind CSS v4 layout with Alpine.js sidebar, flash toasts, confirm delete modal
- `make:admin:resource` Maker command
- Docker dev stack (PHP 8.3-FPM, Nginx, PostgreSQL 16)
