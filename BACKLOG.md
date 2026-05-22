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

- [ ] **Symfony 6.4 compatibility** (post-publication)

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
