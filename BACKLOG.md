# AdminBundle — Backlog

**Global status:** MVP (E1–E5) + partial Phase 2 (E6 ✅, E7 ❌) · 20 tests · PHP 8.3 / Symfony 7.x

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

- [ ] **US-009 — `findDataCollection()` override**

  Currently: `ResourceListComponent` calls `createQueryBuilder('e')` directly.
  Target: overridable method in `AbstractResource` for custom queries.

  ```php
  // AbstractResource.php
  public function findDataCollection(EntityManagerInterface $em, array $criteria = []): Query
  {
      return $em->getRepository($this->getEntityClass())->createQueryBuilder('e')->getQuery();
  }
  ```
  The component calls `$resource->findDataCollection($em)` instead of its own QB.

- [ ] **US-010 — `findDataItem()` override**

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

- [ ] **US-016 — LayoutTag enum**

  Currently: `hideInList()` / `hideInForm()` booleans in `AbstractField`.
  Backlog target: `LayoutTag` enum + API `->hideOnIndex()`, `->hideOnForm()`, `->onlyOnDetail()`.

  **Decision needed:** current API is functional but names differ from the brief.
  - Option A: rename `hideInList()` → `hideOnIndex()`, `hideInForm()` → `hideOnForm()` (breaking)
  - Option B: keep current API, add aliases

---

## E4 — Interface (missing views)

- [x] **US-021 — Detail view (`show.html.twig`) + `ShowAction`** ✅

  Delivered: `ShowAction`, route `admin_resource_show` (`GET /{resourceSlug}/{id}`, `\d+` requirement),
  `AdminController::show()`, `templates/resource/show.html.twig`.
  Activate per resource by adding `ShowAction::make()` in `configureActions()`.

- [ ] **US-022 — Runtime dark mode toggle**

  Currently: configurable via `admin.yaml` (static).
  Target: toggle button in the navbar + `localStorage` persistence.

  ```js
  // Stimulus controller or inline Alpine.js
  // toggle class 'dark' on <html> + localStorage.setItem('theme', 'dark'|'light')
  ```
  Read `localStorage` on load before render (avoid flash).

---

## E6 — Live Components (missing tests)

- [ ] **Reactive behavior (search AJAX, sort, pagination)**

  Use the official trait — not Panther.

  ```php
  // tests/Component/ResourceListComponentTest.php
  use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

  final class ResourceListComponentTest extends KernelTestCase
  {
      use InteractsWithLiveComponents;

      public function testLiveSearch(): void
      {
          // create products in DB via $this->em
          $component = $this->createLiveComponent(
              name: 'Admin:ResourceList',
              data: ['resourceSlug' => 'product'],
          );
          $component->set('q', 'Laptop');
          $html = $component->render()->toString();
          $this->assertStringContainsString('Laptop', $html);
          $this->assertStringNotContainsString('Mouse', $html);
      }

      public function testLiveSort(): void { ... }
      public function testLivePagination(): void { ... }
  }
  ```

---

## E7 — Charts & Dashboard *(entire epic missing)*

- [ ] **US-033 — Configurable DashboardResource**

  Currently: dashboard = simple stats cards list from `ResourceRegistry`.
  Target: injectable `AbstractDashboard` with `configureDashboard()` → widgets.

  ```php
  // src/Resource/AbstractDashboard.php
  abstract class AbstractDashboard
  {
      abstract public function configureWidgets(): array; // [StatsCard, PieChart, ...]
  }
  ```
  Registered via `admin.dashboard` tag, rendered in `dashboard.html.twig`.

- [ ] **US-034 — StatsCard + PieChart** (Medium)
- [ ] **US-035 — LineChart** (Low)
- [ ] **US-036 — BarChart** (Low)

  Library: Chart.js via AssetMapper importmap (no external bundle).
  ```php
  PieChart::new('Distribution')->data(['Active' => 42, 'Inactive' => 8])->colors([...])
  ```

---

## E8 — Maker (interactive mode)

- [ ] **US-039 — make:admin:resource interactive mode**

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

- [ ] **US-040 — Field unit tests**

  No unit tests on `TextField`, `NumberField`, `BooleanField`, `DateTimeField`, `RelationField`.
  ```php
  // tests/Unit/Field/TextFieldTest.php
  // Verify: getName(), getLabel(), getFormType(), getFormOptions(), renderValue()
  // DataProvider for null / empty value / normal value cases
  ```

- [ ] **Controller edge case tests**

  - 404 on unknown resource slug: `GET /admin/doesnotexist`
  - 403 on unconfigured action: resource without `EditAction` → `GET /admin/x/1/edit`
  - Invalid form: empty submission → 200 + validation errors

- [ ] **Maker test (US-037/038)**

  `CommandTester` + verify generated file (fields detected from ClassMetadata).

- [ ] **US-043 — Coverage > 80%**

  Add Xdebug/PCOV config in `phpunit.xml.dist` + HTML report.
  Codecov badge in README.

---

## E1 — i18n

- [ ] **Internationalisation**

  UI labels hardcoded in French. Dedicated translation domain (like EasyAdminBundle).

  ```yaml
  # translations/AdminBundle.fr.yaml
  action.save: Save
  action.delete: Delete
  action.cancel: Cancel
  action.new: New
  flash.created: '"%s" created successfully.'
  flash.updated: '"%s" updated successfully.'
  flash.deleted: Entry deleted successfully.
  ```
  Inject `TranslatorInterface` in `AdminController` + `ResourceListComponent`.
  Templates: `{{ 'action.save'|trans({}, 'AdminBundle') }}`.

---

## E10 — Documentation & Publication

- [ ] **US-044 — README Quick Start (5 min)**

  Sections: Install → Config → First AdminResource → Screenshot.
  Badges: Packagist version, CI, coverage, MIT license.

- [ ] **US-045 — Field + configuration reference**

  `docs/fields.md` (table per field: options, default, description).
  `docs/configuration.md` (all `admin.yaml` keys).

- [ ] **US-046 — Annotated examples**

  `examples/`: simple CRUD, role-based security, RelationField, Dashboard with charts.

- [ ] **US-047 — CHANGELOG + CONTRIBUTING**

  Keep a Changelog format. `CONTRIBUTING.md` + GitHub issue templates.

- [ ] **CI/CD `.github/workflows/ci.yml`**

  Matrix: PHP 8.2/8.3 × Symfony 6.4/7.x.
  Steps: `composer install`, `phpunit`, `php-cs-fixer check`.

- [ ] **Final namespace**

  `Maruf\AdminBundle` → rename before Packagist publication.
  Impact: all `src/`, `config/`, alias `@Admin`, `tests/`, `composer.json`.

- [ ] **Symfony 6.4 compatibility**

  Backlog targets PHP 8.1+ / Symfony 6.4/7.x.
  Currently: PHP 8.3+ / Symfony 7.x only.
  Check: `AbstractBundle::configure()` available since Symfony 6.1 ✅.
  Risk: other Symfony 7-specific usages to identify.

---

## Key files

| File | Role |
|---|---|
| `src/AdminBundle.php` | Inline DI config (`configure` + `loadExtension`) |
| `src/Resource/AbstractResource.php` | Injectable base — to be enriched with `findDataCollection/Item` |
| `src/Registry/ResourceRegistry.php` | Collects `admin.resource` tagged services |
| `src/Controller/AdminController.php` | CRUD: new, edit, delete (list → LiveComponent) |
| `src/Component/ResourceListComponent.php` | LiveComponent: search, sort, pagination |
| `src/Routing/AdminRouteLoader.php` | 5 dynamic routes from `%admin.route_prefix%` |
| `templates/layout.html.twig` | Main layout (includes sidebar, flash, modal) |
| `templates/components/ResourceList.html.twig` | LiveComponent template (includes table) |
| `templates/components/table.html.twig` | Table + empty state (includes pagination) |
| `config/services.yaml` | DI wiring: `tagged_iterator` + `routing.route_loader` |
| `tests/Functional/AdminControllerTest.php` | 20 functional tests |
| `Backlog.html` | Source of truth — 47 US, 10 epics, 6 sprints |
