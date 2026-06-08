# AdminBundle — Backlog

**Global status:** MVP (E1–E6 ✅, E7 ❌) · i18n EN+FR · 20 tests · PHP 8.3 / Symfony 7.x

Reference for work sessions. Read at the start of a session, not the full codebase.
Source of truth: `Backlog.html` (47 US, 10 epics, 6 sprints).

---

## Architecture decisions

| Topic | Decision |
|---|---|
| `AbstractBundle::configure()` vs `DependencyInjection/` | ✅ Keep `AbstractBundle` — idiomatic Symfony 7, officially recommended |
| `navbar.html.twig` separate component | ✅ No — inline in `layout.html.twig` with `{% block breadcrumb %}` is the correct Twig pattern |
| LiveComponent tests | ✅ Native `InteractsWithLiveComponents` trait from UX — no Panther |

---

## E2 — CRUD Engine (extension hooks)

- [x] **US-009 — `findDataCollection()` override** ✅ (commit ff760e0)

  `AbstractResource::findDataCollection(EntityManagerInterface $em): QueryBuilder` — returns QB
  with alias `e`. `ResourceListComponent::buildQueryBuilder()` delegates to it.
  Note: returns `QueryBuilder` (not `Query`) — necessary for clone/COUNT and search/sort layering.
  Test fixture: `app/src/Admin/InStockProductResource` + `testFindDataCollectionOverrideFiltersResults`.

- [x] **US-010 — `findDataItem()` override** ✅ (commit 3062592)

  Currently: `AdminController` calls `$em->getRepository($class)->find($id)`.
  Target: overridable method in `AbstractResource`.

  ```php
  public function findDataItem(EntityManagerInterface $em, int|string $id): ?object
  {
      return $em->getRepository($this->getEntityClass())->find($id);
  }
  ```
  Useful for composite identifiers and custom eager-loads.

---

## E3 — Field System (LayoutTag compliance)

- [x] **US-016 — LayoutTag enum** ✅ (commit 275b086)

  `LayoutTag` enum (HIDE_ON_INDEX, HIDE_ON_FORM, ONLY_ON_DETAIL) remplace les booleans.
  API: `->hideOnIndex()`, `->hideOnForm()`, `->onlyOnDetail()`.
  `FieldInterface`: `isShownOnIndex()` / `isShownOnForm()`. Breaking rename — Option A.

---

## E4 — Interface (missing views)

- [x] **US-021 — Detail view (`show.html.twig`) + `ShowAction`** ✅

  Delivered: `ShowAction`, route `admin_resource_show` (`GET /{resourceSlug}/{id}`, `\d+` requirement),
  `AdminController::show()`, `templates/resource/show.html.twig`.
  Activate per resource by adding `ShowAction::make()` in `configureActions()`.

- [x] **US-022 — Runtime dark mode toggle** ✅

  Currently: configurable via `admin.yaml` (static).
  Target: toggle button in the navbar + `localStorage` persistence.

  ```js
  // Stimulus controller or inline Alpine.js
  // toggle class 'dark' on <html> + localStorage.setItem('theme', 'dark'|'light')
  ```
  Read `localStorage` on load before render (avoid flash).

---

## E6 — Live Components (missing tests)

- [x] **Reactive behavior (search AJAX, sort, pagination)** ✅ (commit e1fd803)

  `tests/Component/ResourceListComponentTest.php` — 6 tests via `InteractsWithLiveComponents`:
  live search (match + no match), sort ASC/DESC, pagination pages 1 et 2.

---

## E7 — Charts & Dashboard *(entire epic missing)*

- [x] **US-033 — Configurable DashboardResource** ✅ (commit 63eb395)

  `AbstractDashboard::configureWidgets(): WidgetInterface[]` — enregistré via tag `admin.dashboard`.
  `DashboardRegistry` collecte le dashboard, retourne `null` si aucun.
  `AdminController::dashboard()` délègue au dashboard ou fallback stats-cards.
  `WidgetInterface::getType()` — contrat pour les widgets concrets (US-034+).

- [x] **US-034 — StatsCard + PieChart** ✅ (commit a588256)
- [x] **US-035 — LineChart** (Low)
- [x] **US-036 — BarChart** (Low)

  Library: Chart.js via AssetMapper importmap (no external bundle).
  ```php
  PieChart::new('Distribution')->data(['Active' => 42, 'Inactive' => 8])->colors([...])
  ```

---

## E8 — Maker (interactive mode)

- [x] **US-039 — make:admin:resource interactive mode** ✅ (commit 3a202a3)

  Currently: positional `entity-class` argument only.
  Target: guided questions with `SymfonyStyle`.

  ```
  > Target entity? [autocomplete from Doctrine metadata]
  > Include DELETE action? [yes/no]
  > Required role? [default: ROLE_ADMIN]
  > Summary → generate
  ```

---

## E9 — Tests & Quality

- [x] **US-040 — Field unit tests** ✅

  No unit tests on `TextField`, `NumberField`, `BooleanField`, `DateTimeField`, `RelationField`.
  ```php
  // tests/Unit/Field/TextFieldTest.php
  // Verify: getName(), getLabel(), getFormType(), getFormOptions(), renderValue()
  // DataProvider for null / empty value / normal value cases
  ```

- [x] **Controller edge case tests** ✅ (commit a0d0e0d)

  - 404 on unknown resource slug: `GET /admin/doesnotexist`
  - 403 on unconfigured action: `product-instock` (no actions) → `GET /admin/product-instock/1/edit`
  - Invalid form: empty name → 422 + form re-rendered (Symfony 6.3+ returns 422 on validation failure)

- [x] **Maker test (US-037/038)** ✅ (commit ac3210d)

  `CommandTester` — 4 tests: fields from ClassMetadata, DeleteAction default, requireRole default, unknown entity → error + no file.
  MakerBundle enabled in `test` env. setUp deletes pre-existing file (Generator refuses to overwrite).

- [x] **US-043 — Coverage > 80%** ✅

  Add Xdebug/PCOV config in `phpunit.xml.dist` + HTML report.
  Codecov badge in README.

---

## E1 — i18n

- [x] **Internationalisation** ✅ (commit feab5d8)

  `translations/AdminBundle.{en,fr}.yaml` — 30+ keys (actions, nav, flash, pagination, modal…).
  `TranslatorInterface` injected in `AdminController`, flash messages via `trans()`.
  All template strings replaced with `|trans({}, 'AdminBundle')`.
  Translation path registered via `prependExtension()` (not `loadExtension()`).
  `symfony/translation ^7.0` added as bundle dependency.

---

## E10 — Documentation & Publication

- [x] **US-044 — README Quick Start (5 min)** ✅ (commit 36a67be)

  Install → Config → First Resource → Features table. Badges: CI, PHP, Symfony, MIT.

- [x] **US-045 — Field + configuration reference** ✅ (commit 36a67be)

  `docs/fields.md` — LayoutTag table, all field types with modifiers.
  `docs/configuration.md` — all `lumine_admin.yaml` keys, route table, dashboard example.

- [x] **US-046 — Annotated examples** ✅ (commit 36a67be)

  `examples/simple-crud.php`, `role-security.php`, `relation-field.php`, `dashboard.php`.

- [x] **US-047 — CHANGELOG + CONTRIBUTING** ✅ (commit 36a67be)

  Keep a Changelog format (Unreleased / 0.9.0 / 0.1.0). `CONTRIBUTING.md` with Docker setup, test commands, coding standards.

- [x] **CI/CD `.github/workflows/ci.yml`** ✅ (commit 36a67be)

  PHP 8.3, PostgreSQL 16 service, Codecov upload. DB host override via `sed` on `phpunit.xml.dist`.

- [x] **Final namespace** ✅ (commit 36a67be)

  `Maruf\AdminBundle` → `Sensiolabs\LumineAdminBundle`. Bundle class: `LumineAdminBundle`. Twig alias: `@LumineAdmin`. Config key: `lumine_admin`. Package: `sensiolabs/lumine-admin-bundle`.

- [x] **Symfony 6.4 compatibility** (post-publication) ✅ (US-048, commit 48edc2c)

  Currently PHP 8.3+ / Symfony ^7.0 only. To be addressed before widening the matrix.

---

## Key files (post-rename)

| File | Role |
|---|---|
| `src/LumineAdminBundle.php` | Inline DI config (`configure` + `loadExtension`) |
| `src/Resource/AbstractResource.php` | Injectable base — `findDataCollection/Item` overridable |
| `src/Registry/ResourceRegistry.php` | Collects `lumine_admin.resource` tagged services |
| `src/Controller/AdminController.php` | CRUD: new, show, edit, delete (list → LiveComponent) |
| `src/Component/ResourceListComponent.php` | LiveComponent: search, sort, pagination |
| `src/Routing/AdminRouteLoader.php` | 6 dynamic routes from `%lumine_admin.route_prefix%` |
| `templates/layout.html.twig` | Main layout (includes sidebar, flash, modal) |
| `templates/components/ResourceList.html.twig` | LiveComponent template (includes table) |
| `templates/components/table.html.twig` | Table + empty state (includes pagination) |
| `config/services.yaml` | DI wiring: `tagged_iterator lumine_admin.resource` + route loader |
| `tests/Functional/AdminControllerTest.php` | 26 functional tests |
| `Backlog.html` | Source of truth — 47 US, 10 epics, 6 sprints |

# LumineAdminBundle — Backlog (TODO)

**Global status:** MVP delivered (E1–E9 ✅, E10 ✅) · Post-MVP complete (E11–E22 ✅) · Published as `sensiolabs/lumine-admin-bundle`
**This file:** missing features identified post-MVP, sorted by priority.

---

## Priority levels

| Level | Meaning |
|---|---|
| 🔴 Critical | Adoption blocker — must be addressed before wide release |
| 🟠 Important | Community expectation — fills a clear gap |
| 🟡 Nice to have | Differentiator vs EasyAdmin — adds value |
| 🔵 Ecosystem | Publication, adoption, credibility |

---

## E11 — Symfony 6.4 LTS compatibility

> 🔴 Critical — blocks ~60% of production projects

- [x] **US-048 — Symfony 6.4 LTS support** ✅

  The vast majority of active projects run on Symfony 6.4 (supported until November 2026).
  The bundle is currently limited to `^7.0`.

  Actions:
  - Lower the `require` in `composer.json`: `symfony/* ^6.4 || ^7.0`
  - Verify `AbstractBundle` compatibility (introduced in 6.1 — OK)
  - Verify `registerForAutoconfiguration()` — available since 3.3 — OK
  - Audit PHP attributes used (`#[AsLiveComponent]` etc.) — UX compatibility to verify
  - Extend CI matrix: add `symfony: ['6.4', '7.0', '7.1']`
  - Update the Symfony badge in the README

---

## E12 — Relation fields

> 🔴 Critical — makes the bundle unusable on real-world entities

- [x] **US-049 — RelationField ManyToOne** ✅

  Use case: `Article` entity with a `category` field (ManyToOne → `Category`).

  Expected behaviour:
  - Index: displays the related entity's `__toString()` or a configurable field
  - Form: Symfony `EntityType` — select with available entities
  - Configurable: `->setChoiceLabel('name')`, `->setQueryBuilder(fn($repo) => ...)`

  ```php
  RelationField::new('category')
      ->setChoiceLabel('name')
      ->setQueryBuilder(fn($repo) => $repo->createQueryBuilder('c')->orderBy('c.name'));
  ```

- [x] **US-050 — RelationField ManyToMany** ✅

  Use case: `Article` entity with a `tags` field (ManyToMany → `Tag`).

  Expected behaviour:
  - Index: displays labels separated by commas (or as badges)
  - Form: `EntityType` with `multiple: true` — checkboxes or select2-like
  - Configurable: `->setChoiceLabel('name')`, `->expanded(true|false)`

- [x] **US-051 — RelationField OneToMany (read-only)** ✅

  Use case: display the list of `Comment` entries for an `Article` on the detail view.
  Read-only only (no inline editing for this iteration).
  Rendering: embedded table in `show.html.twig`.

---

## E13 — Column filters

> 🔴 Critical — expected in every admin panel

- [x] **US-052 — Filter infrastructure** ✅

  Add `configureFilters(): FilterCollection` to `AbstractResource`.
  `ResourceListComponent` applies active filters to the `QueryBuilder`.
  Filter state persisted in the URL via `#[LiveProp(url: true)]`.

  ```php
  public function configureFilters(): FilterCollection
  {
      return FilterCollection::make([
          TextFilter::new('name')->setLabel('Name'),
          BooleanFilter::new('isActive')->setLabel('Active'),
          DateRangeFilter::new('createdAt')->setLabel('Created between'),
          EntityFilter::new('category')->setChoiceLabel('name'),
      ]);
  }
  ```

- [x] **US-053 — TextFilter**

  Text filter on a field — appends `WHERE e.field LIKE :val` to the QB.

- [x] **US-054 — BooleanFilter**

  Yes / No / All filter — select with 3 options.

- [x] **US-055 — DateRangeFilter** ✅ (commit 0efeaac)

  Two date inputs (from/to) — `WHERE e.field BETWEEN :from AND :to`.

- [x] **US-056 — EntityFilter (ManyToOne)** ✅ (commit 42acf4f)

  Related entity select — `WHERE e.relation = :id`.

- [x] **US-057 — Filter UI** ✅

  Filter bar above the table in `ResourceList.html.twig`.
  "Reset filters" button. Visual indicator showing the number of active filters.
  URL persistence for sharing and back-navigation.

---

## E14 — Missing form fields

> 🟠 Important — covers common use cases

- [x] **US-058 — TextareaField** ✅

  `Symfony\Component\Form\Extension\Core\Type\TextareaType`.
  `->setRows(int)` option to control height.

- [x] **US-059 — EnumField (PHP 8.1+ BackedEnum)** ✅

  `EnumField::forEnum('status', StatusEnum::class)`.
  Index: calls `->label()` if defined, otherwise `->value`.
  Form: Symfony `EnumType` — select generated from the enum cases.

- [x] **US-060 — ChoiceField** ✅

  Symfony `ChoiceType` with configurable options.
  `->setChoices(['Active' => 'active', 'Inactive' => 'inactive'])`.
  `->expanded(true)` option for radio buttons. `->multiple(true)` supported.
  `renderValue` handles both scalar and array (multiple) values.

- [x] **US-061 — MoneyField** ✅

  Displays the value with currency symbol (`€`, `$`, `£`, `CHF`).
  `->setCurrency('EUR')`, French number format (comma decimal, space thousands).
  Form: Symfony `MoneyType` with `input='string'` (preserves decimal precision).

- [x] **US-062 — CollectionField (inline OneToMany)** ✅

  `CollectionField::forType('items', EntryType::class)->allowAdd()->allowDelete()`.
  Form: Symfony `CollectionType` with `by_reference=false`.
  UI: Alpine.js `lumineCollection` component (Add/Remove buttons, `data-prototype`).
  Template: dedicated branch in `_form_fields.html.twig` for `collection` block prefix.

---

## E15 — Advanced actions

> 🟠 Important — standard feature in any admin panel

- [x] **US-063 — Bulk actions** ✅

  Checkboxes on each row + "select all".
  Bulk action bar appears at the bottom when rows are selected.
  Default bulk action: mass delete.
  API for custom bulk actions:

  ```php
  public function configureBulkActions(): BulkActionCollection
  {
      return BulkActionCollection::make([
          BulkDeleteAction::make()->requireRole('ROLE_ADMIN'),
          BulkAction::make('publish', fn(array $ids, EntityManagerInterface $em) => ...)
              ->setLabel('Publish selection')
              ->setIcon('check'),
      ]);
  }
  ```

- [x] **US-064 — Custom row actions** ✅

  Add business-logic action buttons on each row beyond Show / Edit / Delete.

  ```php
  RowAction::make('send_email')
      ->setLabel('Send email')
      ->setIcon('mail')
      ->setRoute('app_user_send_email', fn($entity) => ['id' => $entity->getId()])
      ->requireRole('ROLE_ADMIN')
  ```

  Rendering: buttons in the actions column per row. URL generated server-side via UrlGenerator.

---

## E16 — File uploads

> 🟠 Important — highly requested

- [x] **US-065 — FileField (native upload)**

  File upload with no required external dependency.
  Configurable storage: local (`public/uploads/`) or via a `StorageInterface`.
  Form: Symfony `FileType` with MIME and max-size validation.
  Index: download link.

- [x] **US-066 — ImageField**

  Extends `FileField` — image-only MIME validation.
  Index: `<img>` thumbnail with configurable dimensions.
  Form: preview of the current image + replacement button.
  `->setUploadDir('images/products')` option.

- [x] **US-067 — Optional VichUploaderBundle integration**

  If `oneup/vich-uploader-bundle` is installed, `ImageField` and `FileField`
  delegate to VichUploader automatically.
  Detection via `class_exists()` — no required dependency.

---

## E17 — Configurable navigation

> 🟡 Nice to have — significantly improves admin UX

- [x] **US-068 — Navigation groups in the sidebar** ✅ (2026-05-28)

  Allow resources to be grouped into labelled sections.

  ```php
  // In AbstractDashboard::configureNavigation()
  NavigationGroup::make('Catalogue')
      ->setIcon('package')
      ->add(ProductResource::class)
      ->add(CategoryResource::class),
  NavigationGroup::make('Users')
      ->setIcon('users')
      ->add(UserResource::class),
  ```

  `src/Navigation/NavigationGroup.php` — fluent value object.
  `AbstractDashboard::configureNavigation(): NavigationGroup[]` — default `[]`.
  `ResourceRegistry::getByClass(class-string): ?AbstractResource` — lookup by resource class.
  `AdminController::resolveNavigation()` — resolves groups + appends ungrouped resources as unlabelled group.
  Resources not in any group are still rendered (no silent disappearance).

- [x] **US-069 — External links and separators in the sidebar**

  `NavigationLink::make('Documentation', 'https://...')` — external link with `target="_blank"`.
  `NavigationSeparator::make()` — visual divider line.

- [x] **US-070 — Counter badge on navigation items** ✅ (2026-05-28)

  `->setBadge(fn(EntityManagerInterface $em) => $em->getRepository(Order::class)->countPending())`.
  Refreshed on every page load. Displayed conditionally when > 0.

- [x] **US-079 — Request-scoped cache for navigation badge queries** ✅ (2026-05-28)

  > 🟡 Nice to have — performance optimisation

  Context: `resolveNavigation()` is called on every admin page render and issues one `COUNT` query per
  resource that has a badge callback. With N badged resources and no caching, each page load triggers N
  extra round-trips to the database.

  Target behaviour:
  - `resolveNavigation()` result is memoised for the duration of the HTTP request (one computation per
    request, regardless of how many times the method is called in future refactors).
  - Badge callbacks are never called more than once per request per resource.

  Implementation sketch:
  ```php
  // AdminController
  private ?array $resolvedNavigation = null;

  private function resolveNavigation(): array
  {
      return $this->resolvedNavigation ??= $this->computeNavigation();
  }

  private function computeNavigation(): array { /* existing logic */ }
  ```

  Acceptance criteria:
  - A controller action that calls `resolveNavigation()` twice in the same request issues badge queries
    only once (covered by a unit test on `AdminController` with a mock registry).
  - Existing functional navigation tests remain green.
  - No change to the public `AbstractResource` API.

---

## E18 — Granular permissions

> 🟡 Nice to have — differentiator vs EasyAdmin

- [x] **US-071 — Per-field permissions** ✅ (2026-05-28)

  Hide or make a field read-only based on a role or a callable.

  ```php
  TextField::new('internalNote')
      ->hideWhen(fn(Security $s) => !$s->isGranted('ROLE_SUPER_ADMIN')),

  TextField::new('email')
      ->readOnlyWhen(fn(Security $s) => !$s->isGranted('ROLE_ADMIN')),
  ```

  `hideWhen`: field absent from index, form and detail view. Callable receives `Security`.
  `readOnlyWhen`: field visible on form but rendered with `disabled` attribute. Callable receives `Security`.
  `FieldCollection::getListFields(?Security)` and `getFormFields(?Security)` accept optional Security.
  `AdminController` injects `Security` and evaluates conditions at form-build and show time.
  `ResourceListComponent` injects `Security` and filters list fields per request.

- [x] **US-072 — Per-action permissions on the resource** ✅ (2026-05-28)

  Action-level granularity: `canCreate()`, `canEdit()`, `canDelete()`, `canShow()`.
  Accepts a role (string) or a callable with injected `Security`.

  ```php
  public function canDelete(): bool|string
  {
      return 'ROLE_SUPER_ADMIN';
  }

  public function canEdit(): bool
  {
      return $this->security->isGranted('ROLE_ADMIN')
          && $this->security->isGranted('IS_AUTHENTICATED_FULLY');
  }
  ```

---

## E19 — Export

> 🟡 Nice to have — recurring community request

- [x] **US-073 — CSV export** ✅

  "Export" button in the list toolbar.
  Exports the current dataset **with active filters applied** (reuses the LiveComponent QB).
  Columns = fields marked with `->showOnIndex()`.
  Direct download via `StreamedResponse`.
  No external dependency — native PHP `fputcsv`.

- [x] **US-074 — Excel export (optional)** ✅

  If `phpoffice/phpspreadsheet` is installed, adds an `.xlsx` export option.
  Detection via `class_exists()` — no required entry in `composer.json`.
  `lumine_xlsx_available` Twig global set once at container build time.
  501 response if `?format=xlsx` is requested without the library installed.

- [x] **US-080 — True streaming for CSV export via `toIterable()`**

  Currently `AdminController::export()` loads all entities via `getResult()` and builds
  `$dataRows` entirely in memory before the `StreamedResponse` callback runs — the streaming
  is cosmetic only.

  Target: replace with `$qb->getQuery()->toIterable()` iterated directly inside the callback,
  so each entity is hydrated, rendered, and released before the next one is loaded.
  Memory footprint becomes O(1) regardless of dataset size.

  Acceptance criteria:
  - Export of 100 000+ rows does not trigger OOM.
  - Existing export functional tests remain green.
  - `em->clear()` called periodically inside the loop to release the identity map.

- [x] **US-081 — Extract shared QueryBuilder logic into AbstractResource**

  `AdminController::export()` duplicates ~30 lines of QB construction (search + filters + sort)
  from `ResourceListComponent::buildQueryBuilder()`. Any future change to filter/sort logic
  (new security check, new filter type) must be applied in both places independently.

  Target: add `AbstractResource::buildFilteredQueryBuilder(FieldCollection, array $criteria, Security): QueryBuilder`
  (or an equivalent service) shared by the controller and the component.

  `$criteria` shape: `['q' => string, 'sort' => string, 'dir' => string, 'filters' => array]`.

  Acceptance criteria:
  - `ResourceListComponent::buildQueryBuilder()` and `AdminController::export()` both delegate
    to the shared method.
  - No behavioural change on existing tests.

- [x] **US-082 — Use `HeaderUtils::makeDisposition()` for CSV filename**

  `AdminController::export()` builds the `Content-Disposition` header via `sprintf` without
  encoding the filename (RFC 6266). A resource slug containing `"`, `\`, or `\r\n` produces a
  malformed header or enables HTTP response splitting.

  Target: replace
  ```php
  sprintf('attachment; filename="%s"', $filename)
  ```
  with Symfony's built-in:
  ```php
  HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename)
  ```

  Acceptance criteria:
  - A slug containing `"` or whitespace produces a valid, RFC 6266-compliant header.
  - Existing export tests remain green.

---

## E20 — Soft delete

> 🟡 Nice to have

- [x] **US-075 — Soft delete support** ✅

  Automatic detection if the entity implements a `SoftDeletableInterface`
  or has a `deletedAt: ?\DateTimeImmutable` field.

  Behaviour:
  - Index: default filter on `deletedAt IS NULL`
  - "Show deleted" toggle in the filters
  - "Restore" button on deleted entities (replaces "Delete")
  - Compatible with `gedmo/doctrine-extensions` (SoftDeleteable)

---

## E21 — Symfony Flex recipe

> 🔵 Ecosystem — lowers the barrier to adoption

- [x] **US-076 — `symfony/recipes-contrib` recipe**

  Create and submit an official recipe to `symfony/recipes-contrib`.

  Files generated on install (`composer require sensiolabs/lumine-admin-bundle`):
  - `config/packages/lumine_admin.yaml` — commented base configuration
  - `config/routes/lumine_admin.yaml` — bundle route import
  - `src/Admin/.gitkeep` — target directory for Resource classes

  `config/bundles.php` update — handled automatically by Flex.

---

## E22 — Documentation website

> 🔵 Ecosystem — credibility and adoption

- [x] **US-077 — Dedicated documentation website** ✅

  Reference bundles (EasyAdmin, API Platform) all have a dedicated site.
  The existing `docs/` files are a good foundation — needs to be transformed.

  Recommended stack: **Starlight (Astro)** or **Docusaurus** — deployed on GitHub Pages.

  Minimum sections:
  - Getting Started (5 min)
  - Configuration reference
  - Fields reference (with visual examples)
  - Dashboard & Widgets
  - Security
  - Extending (hooks, custom fields)
  - Cookbook (common recipes)

- [x] **US-078 — Interactive demos** ✅

  Online demo environment (StackBlitz or hosted instance) with a sample dataset —
  allows a developer to evaluate the bundle without a local install.

  Implemented via **GitHub Codespaces** (`.devcontainer/`): 1-click cloud environment
  with PHP 8.3, PostgreSQL 16, Nginx, sample fixtures loaded automatically.
  Also documented Docker-based local option. Demo page added to Starlight docs (`/demo/`).

---

## B2 — Upload improvements

### B2-04 — Graceful error handling when upload directory cannot be created

**Priority:** Low | **Status:** Open

Currently `FileUploadType` throws a `RuntimeException` (HTTP 500) if `mkdir` fails on the upload directory (missing write permission, disk full, etc.). This is acceptable in development but exposes a raw error page in production.

**Acceptance criteria:**
- Catch the `RuntimeException` in the upload transformer (or in a dedicated `EventSubscriber`).
- Surface the failure as a form error on the file field ("Upload directory unavailable — contact your administrator").
- Add a note in the deployment docs recommending pre-creation of upload directories (`public/uploads/`) with correct ownership before first request.

**Scope:** `src/Form/Type/FileUploadType.php` + `docs/fields.md` (note already added in Sprint C).

---

## B3 — Layout components (Sections, Tabs, Wizard)

- [x] **B3-01 Section** ✅ PR#2 open (feat/b3-01-section-layout)
- [x] **B3-02 Tabs** ✅ PR#4 open (feat/b3-02-tabs-layout)
- [x] **B3-03 Wizard** ✅ feat/b3-03-wizard · commit e176a32 · PR à créer

### US-B3-04 — Migrate Alpine.js interactivity to Stimulus controllers ✅

**Priority:** Medium | **Status:** Done (feat/b3-04-stimulus-migration)

Migrated 4 Alpine.js components to Stimulus controllers:
- `lumine_tabs_controller.js` — tab activation, URL hash sync, hashchange listener, error badge
- `lumine_collection_controller.js` — Add/Remove entry (collection forms)
- `lumine_bulk_controller.js` — bulk selection (survives LiveComponent re-renders via `checkboxTargetConnected`)
- `lumine_wizard_controller.js` — multi-step navigation via `currentStepValueChanged`

Also fixes `LumineAdminBundle::prependExtension` to register `assets/controllers/` with Stimulus
bundle (was missing — `chart_controller.js` was also not auto-discovered before this).
Guard: `$builder->hasExtension('stimulus')` to avoid crash in non-frontend apps.

### US-083 — Wizard: persist active step across form resubmit ✅

**Priority:** Low | **Status:** Done

`lumine_wizard_controller.js` now supports a `storageKey` value (set automatically
via `data-lumine-wizard-storage-key-value` in `_wizard.html.twig`).

Behaviour on `connect()`:
1. If any panel contains `[data-form-error]`, jump to the first such step.
2. Else restore from `window.location.hash` (format: `{key}-{idx}`).

Hash is written only in user-action methods (`goNext`, `goPrev`, `goTo`) via `#writeHash()`,
never in `currentStepValueChanged()` — avoids the spurious history entry that value callbacks
would produce on initial page load (Stimulus fires them after `connect()`).

A `hashchange` listener (`#onHashChange`) allows Back/Forward browser navigation to update
the wizard step, guarded to `idx <= currentStepValue` (no forward-jump via history).
Registered in `connect()`, removed in `disconnect()`.

Note: error recovery via `#findFirstErrorStep()` requires the bundle's form theme
(`@LumineAdmin/form/lumine_form_theme.html.twig`) to emit `[data-form-error]` attributes.

### US-084 — Wizard: restrict free step-jumping via stepper buttons ✅

**Priority:** Low | **Status:** Done

`goTo()` guards `idx <= this.currentStepValue` — users can navigate to past steps but cannot
skip forward by clicking stepper header buttons. Future-step buttons receive `disabled` and
`aria-disabled="true"` via `#update()`; the template adds `disabled:opacity-50
disabled:cursor-not-allowed` for visual affordance.

---

---

## Demo App — Sprint A

### D9-02 — NavigationGroup pour les resources existantes ✅

**Priority:** Low | **Status:** Done

Sidebar regroupée en 3 groupes distincts : `Catalogue` (Product, Category, Tag),
`Contenu` (Article, icône `document-text`), `Utilisateurs` (User).
Test `testNavigationGroupLabelsAppearInSidebar` mis à jour pour asserter les 3 labels.

### D1-03 — EnumField badge coloré sur ArticleResource ✅

**Priority:** Low | **Status:** Done

`EnumField::forEnum('status', ArticleStatus::class)->colors(['draft' => 'gray', 'published' => 'green', 'archived' => 'red'])`.
Les clés sont les backing values de l'enum (`->value`), résolues par `resolveBadgeColor()`.

### D1-04 — BulkAction "Publier la sélection" sur ArticleResource ✅

**Priority:** Low | **Status:** Done

`BulkAction::make('publish', fn)` — change le statut en `ArticleStatus::Published` et
initialise `publishedAt` à `new \DateTimeImmutable()` si non déjà défini.

### D1-06 — Tabs dans le formulaire ArticleResource ✅

**Priority:** Low | **Status:** Done

Wizard remplacé par `Tabs::make()->tab(...)` — 3 onglets : Contenu (title, content, coverImage),
Publication (status, publishedAt, featured, priority), Métadonnées (viewCount readOnly, keywords).

### D2-06 — Sections dans le formulaire ProductResource ✅

**Priority:** Low | **Status:** Done

`Section::make('Tarification')->columns(2)->fields([price, inStock])` et
`Section::make('Classification')->fields([category, tags])`. Champs `name`/`description` restent
en top-level ; `createdAt` index-only (`hideOnForm()`).

### D4-02 — Tabs dans le formulaire UserResource ✅

**Priority:** Low | **Status:** Done

`Tabs::make()->tab('Profil', [name, email])->tab('Statut', [isActive, createdAt readOnly])`.
`createdAt` rendu read-only via `readOnlyWhen(fn () => true)` (disabled en form, visible en détail).

### D5-01 — Entité Media + MediaType enum ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d5-01-02-03-04-sprint-c (commit 1d370af)

`app/src/Entity/MediaType.php` (enum Image/Document/Video) + `app/src/Entity/Media.php` (id, name, type, filePath, document, mimeType, fileSize, createdAt).

---

### D5-02 — MediaResource avec ImageField + FileField ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d5-01-02-03-04-sprint-c (commit 1d370af)

`ImageField::new('filePath')->setUploadDir('uploads/media')->setMaxSize('5M')` + `FileField::new('document')->setUploadDir('uploads/documents')->hideOnIndex()`.

---

### D5-03 — Affichage liste avec miniature ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d5-01-02-03-04-sprint-c (commit 1d370af)

`->setThumbnailWidth(40)->setThumbnailHeight(40)` sur ImageField. Colonne visible en liste.

---

### D5-04 — BulkAction "Supprimer les fichiers physiques" ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d5-01-02-03-04-sprint-c (commit 1d370af)

`BulkAction::make('delete_files', fn)` : unlink + nullify filePath/document. `#[Autowire('%kernel.project_dir%')]` dans le constructeur. Upload dirs via constantes de classe.

---

### D6-01 — Entité Setting ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d6-01-02-03-sprint-c

`app/src/Entity/Setting.php` — colonnes `brandColor` (string 7, défaut `#3b82f6`), `metadata` (json array), `itemsPerPage` (int, défaut 10).

---

### D6-02 — SettingsResource avec ColorField / RangeField / KeyValueField ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d6-01-02-03-sprint-c

Bundle : `ColorField` (B1-02), `RangeField` (B1-05), `KeyValueField` + `KeyValueType` (B1-07).
`KeyValueType` lève `TransformationFailedException` sur JSON invalide.
`ColorField::renderValue` valide le format `#RGB`/`#RRGGBB` avant d'injecter dans `style`.

---

### D6-03 — SettingsResource en mode "single record" ✅

**Priority:** High | **Status:** Done (2026-06-03) | **Branch:** feat/d6-01-02-03-sprint-c

`configureActions()` : `ShowAction` + `EditAction` uniquement. Groupe `Configuration` ajouté dans `AppDashboard`.

---

### D3-02 — OrderResource avec Wizard layout et RelationManager ✅

**Priority:** High | **Status:** Done (2026-06-08) | **Branch:** feat/d3-02-order-resource-wizard

`OrderResource` registered at slug `order`, label 'Commandes', icon `shopping-cart`. Wizard 2 étapes (FieldCollection n'accepte pas les noms de champs dupliqués entre étapes) : Step 1 'Client' (customer RelationField + status EnumField coloré pending=yellow/confirmed=blue/shipped=purple/delivered=green/cancelled=red), Step 2 'Informations' (createdAt DateTimeField readOnly). `OrderItemRelationManager` sur la page show : product (RelationField nullable), quantity (NumberField), unitPrice (MoneyField). Actions : CreateAction, EditAction, DeleteAction. Dépend de D3-01 (entités Order/OrderItem/OrderStatus) et B6-01 (AbstractRelationManager).

---

### US-086 — RangeField : ajouter validation serveur min/max/step

**Priority:** Low | **Status:** Open

`RangeField` passe `min`, `max`, `step` uniquement en attributs HTML5 (`attr`).
Un POST forgé peut soumettre une valeur hors plage sans qu'aucune contrainte Symfony ne la rejette.

**Acceptance criteria:**
- Ajouter une option `->withConstraints(bool $add = true)` sur `RangeField` (opt-in pour ne pas casser les cas sans min/max).
- Quand `min` ou `max` est défini : injecter `Symfony\Component\Validator\Constraints\Range` via `getFormOptions()['constraints']`.

**Scope:** `src/Field/RangeField.php`

---

### US-087 — RichTextField : introduire `DetailRenderableInterface` pour remplacer le duck-typing `method_exists`

**Priority:** Low | **Status:** Open

`AdminController::show()` utilise `method_exists($field, 'renderDetailValue')` pour dispatcher vers un render spécifique au contexte "détail". Cette approche duck-typing n'est pas dans `FieldInterface` et échappe à l'analyse statique.

**Acceptance criteria:**
- Créer `Sensiolabs\LumineAdminBundle\Field\DetailRenderableInterface` avec `renderDetailValue(mixed $value): string`.
- `RichTextField` implements `DetailRenderableInterface`.
- `AdminController::show()` remplace `method_exists` par `instanceof DetailRenderableInterface`.
- `AbstractField` N'implémente PAS cette interface (opt-in only).

**Scope:** `src/Field/DetailRenderableInterface.php`, `src/Field/RichTextField.php`, `src/Controller/AdminController.php`

---

### US-088 — RichTextField : export CSV/XLSX utilise le texte brut complet (pas l'extrait 150 chars)

**Priority:** Low | **Status:** Open

`AdminController::export()` appelle `$field->renderValue($value)` qui, pour `RichTextField`, retourne un extrait de 150 caractères strip_tags. L'export devrait fournir le contenu textuel complet.

**Acceptance criteria:**
- Introduire `ExportRenderableInterface` avec `renderExportValue(mixed $value): string` (retourne le texte brut complet sans troncature).
- `RichTextField` implements `ExportRenderableInterface`.
- `AdminController::export()` utilise `renderExportValue` si l'interface est implémentée.

**Scope:** `src/Field/ExportRenderableInterface.php`, `src/Field/RichTextField.php`, `src/Controller/AdminController.php`

---

### US-085 — Fix test isolation : `assertContains('Contenu')` dans `testNavigationGroupLabelsAppearInSidebar`

**Priority:** Low | **Status:** Open

Depuis D1-06 (tab label "Contenu" dans ArticleResource), le test `testNavigationGroupLabelsAppearInSidebar`
qui vérifie `assertStringContainsString('Contenu', $content)` peut matcher le label de tab plutôt que
le groupe de navigation. Utiliser un sélecteur CSS ciblé (ex. `.nav-group-label:contains("Contenu")`)
pour éviter le faux positif si le groupe de navigation est renommé.

---

### US-086 — Dashboard : ajouter ResolvableWidgetInterface pour contrat explicite de callable

**Priority:** Low | **Status:** Open

`AdminController::dashboard()` utilise `method_exists($widget, 'resolveCallable')` (duck-typing).
Extraire une interface `ResolvableWidgetInterface { resolveCallable(EntityManagerInterface): void; }`
et remplacer le check par `$widget instanceof ResolvableWidgetInterface`.
Source : /code-review D7.

---

### US-087 — StatsCard : indicateur neutre pour trend = 0.0

**Priority:** Low | **Status:** Open

`withTrend(0.0)` affiche ▲ 0% en vert (`trend >= 0` traite zéro comme positif).
Afficher un indicateur neutre (→ ou gris) quand le trend est exactement 0.
Source : /code-review D7.

---

### US-088 — PieChart « Produits en stock » : fusionner les 2 COUNT en un seul GROUP BY

**Priority:** Low | **Status:** Open

AppDashboard lance deux `count(['inStock' => true/false])` séparés pour le camembert stock.
Remplacer par une seule requête `GROUP BY in_stock` via DQL ou DBAL.
Source : /code-review D7.

---

### US-089 — Fix test isolation DB : `setUpBeforeClass` résistant aux FK orphelines ✅

**Priority:** High | **Status:** Done (2026-06-05) | **Branch:** feat/b5-02-modal-action

Remplacé `dropSchema($meta)` + `createSchema($meta)` par `DROP SCHEMA public CASCADE` + `CREATE SCHEMA public` via DBAL dans `AdminControllerTest` et `ResourceListComponentTest`.

---

### US-090 — B5-02 ModalAction (Stimulus + Turbo Frame) + D2-04 + D3-04 ✅

**Priority:** High | **Status:** Done (2026-06-05) | **Branch:** feat/b5-02-modal-action

`ModalAction::make(name)->setLabel()->setIcon()->form([])->action(callable)->requireRole()`. `ModalActionCollection implements \IteratorAggregate`. 2 routes (GET form + POST submit). Stimulus `lumine_modal_action_controller.js` (controller sur `<body>`, `<dialog>` avec `showModal()`). Turbo Frame `modal-action-frame` pour chargement dynamique + gestion 422. `Product::applyDiscount(int $percent)`. `Order::cancel(string $reason)` + `OrderResource`.

---

## Demo App — Sprint D (Orders)

### D3-01 — Entités Order + OrderItem ✅

**Priority:** High | **Status:** Done (2026-06-04) | **Branch:** feat/d3-01-order-entities (commit c05c5ea)

`app/src/Entity/OrderStatus.php` (enum Pending/Confirmed/Shipped/Delivered/Cancelled avec labels FR).
`app/src/Entity/Order.php` — ManyToOne User (`onDelete: 'CASCADE'`), OneToMany OrderItem (cascade persist/remove, orphanRemoval), computed `getTotal()` (accumulation float + single `number_format`).
`app/src/Entity/OrderItem.php` — ManyToOne Order + Product (`onDelete: 'SET NULL'` sur product), quantity int, unitPrice decimal(10,2), `getSubtotal()`.
`User::$orders` : inverse OneToMany (lecture seule, suppression gérée par FK CASCADE DB).
Fixtures : 15 commandes / 34 lignes avec statuts et dates variés.

---

## Summary

| Epic | User Stories | Priority |
|---|---|---|
| E11 — Symfony 6.4 LTS | US-048 | ✅ |
| E12 — Relation fields | US-049, 050, 051 | ✅ |
| E13 — Column filters | US-052 → 057 | ✅ |
| E14 — Missing fields | US-058 → 062 | ✅ |
| E15 — Advanced actions | US-063, 064 | ✅ |
| E16 — File uploads | US-065 → 067 | ✅ |
| E17 — Configurable navigation | US-068 → 070, US-079 | ✅ |
| E18 — Granular permissions | US-071, 072 | ✅ |
| E19 — Export | US-073, 074, 080, 081, 082 | ✅ |
| E20 — Soft delete | US-075 | ✅ |
| E21 — Symfony Flex recipe | US-076 | ✅ |
| E22 — Documentation website | US-077, 078 | ✅ |

**Total: 34 user stories · 12 epics**
