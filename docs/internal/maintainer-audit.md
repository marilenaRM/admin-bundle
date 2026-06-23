# Maintainer Audit

Date: 2026-06-08

Scope: repository analysis only. No production code was changed.

## Executive Summary

LumineAdminBundle is no longer a minimal CRUD MVP. The current source exposes a broad admin-bundle surface: resource discovery, generated CRUD routes, LiveComponent list/search/filtering, global search, dashboard widgets, rich field types, form layouts, import/export, bulk and modal actions, relation managers, soft delete, a maker, bundled translations, assets, and a demo application.

The architecture is recognizable and Symfony-aligned: the bundle uses `AbstractBundle`, autoconfiguration tags for resources and dashboards, a service route loader, private-by-default service wiring, Twig templates, Stimulus controllers for client-only behavior, and LiveComponent for server-reactive lists/search.

The main maintainer risk is not missing features; it is release discipline. The public API has grown faster than the docs, tests, validation script, and backlog metadata. Several features are implemented but undocumented or only lightly covered. The demo app is useful, but it currently acts as both showcase and integration fixture without a clear contract for what must stay stable.

## Repository Map

- `src/LumineAdminBundle.php`: bundle configuration, default parameters, autoconfiguration, asset/translation/Twig/stimulus prepend wiring.
- `config/services.yaml`: bundle service discovery, resource and dashboard tagged iterators, route loader registration.
- `config/routes.yaml` and `src/Routing/AdminRouteLoader.php`: generated admin routes from `lumine_admin.route_prefix`.
- `src/Resource/AbstractResource.php`: primary extension point for entity class, fields, actions, filters, permissions, query overrides, soft delete, navigation badge, global search, relation managers.
- `src/Controller/AdminController.php`: CRUD orchestration, export/import, bulk actions, soft delete restore, relation manager CRUD, modal action forms.
- `src/Component/ResourceListComponent.php`: list LiveComponent with URL-persisted search, pagination, sorting, filters, soft-delete toggle, row/action resolution.
- `src/Component/GlobalSearchComponent.php`: resource-wide global search LiveComponent.
- `src/Field`, `src/Filter`, `src/Action`, `src/Dashboard`, `src/Navigation`, `src/Relation`: public API families.
- `templates/`, `assets/controllers/`, `translations/`: bundled UI, Stimulus behavior, and EN/FR translation domains.
- `app/`: demo/test Symfony app consuming the bundle through a path repository.
- `tests/`: unit, component, and functional bundle tests.
- `BACKLOG*.md`: roadmap and feature-status notes. These contain useful history but are not fully current.

## Public API Assessment

The main public contract is resource classes extending `AbstractResource`. This is pragmatic and easy to adopt, but it makes every public/protected method on `AbstractResource`, every field/action/filter constructor, and every route name a de facto API.

Current extension points that should be treated as stable:

- `getEntityClass()`, `configureFields()`, `configureActions()`.
- Permission hooks: `canCreate()`, `canEdit()`, `canDelete()`, `canShow()`, and record-level show/edit/delete hooks.
- Query hooks: `findDataCollection()` and `findDataItem()`.
- Optional hooks: filters, bulk actions, row actions, modal actions, relation managers, global search fields.
- Dashboard hooks: `configureWidgets()` and `configureNavigation()`.

Before tagging a stable release, each public class family needs an explicit support posture:

- Which methods are stable user API.
- Which classes are extension points.
- Which classes are internal implementation details.
- Which route names and template blocks are supported for downstream customization.

## Architecture Strengths

- Bundle bootstrapping is compact and idiomatic for modern Symfony. `AbstractBundle::configure()`, `prependExtension()`, `loadExtension()`, and autoconfiguration are used coherently.
- Resource and dashboard discovery use explicit tags with tagged iterators, which keeps application integration simple.
- The LiveComponent list is correctly rooted with `{{ attributes }}` and uses URL-backed live props for shareable state.
- Stimulus controllers are narrowly scoped and generally clean up listeners/resources in `disconnect()` where needed.
- The demo app exercises real workflows: tabs, wizard, relation managers, import, export, modal actions, dynamic dashboard widgets, badges, filters, and global search.
- Tests are not limited to smoke tests. There are focused field/action/filter unit tests, component tests, and functional controller coverage.

## Release Blockers

1. `bin/agent-check` is empty.

   The repository instructions require `./bin/agent-check` before finishing user stories, but the file is zero bytes. This makes the required validation command meaningless. It should become the canonical local quality gate, using Docker as required by `AGENTS.md`.

2. Documentation is behind the implemented public API.

   `docs/configuration.md` and `docs/fields.md` cover a lot, but newer or larger APIs are missing or under-described: import actions, modal actions, relation managers, wizard layout, global search, record-level permissions, table widgets, dynamic widget callbacks, restore route, richer filter set, and security behavior around hidden/read-only fields.

3. Backlog files are stale and internally inconsistent.

   The backlog still marks or describes several items as missing even though source and demo show implementation. This is dangerous for maintainers because backlog state can drive duplicate work or regressions.

4. Static analysis and coding-style gates are not visible.

   The repository has PHPUnit and CI, but no obvious PHPStan/Psalm, Rector, CS fixer, or Symfony container lint gate. Given the broad public API and dynamic form/query behavior, static analysis should be part of release quality.

5. Optional dependency behavior needs a formal policy.

   XLSX export checks for `PhpOffice\PhpSpreadsheet` at runtime and exposes `lumine_xlsx_available` globally. `phpoffice/phpspreadsheet` is declared as `suggest`; similar expectations should be documented for Chart.js/importmap/Tailwind/Stimulus/LiveComponent integration.

## High-Priority Findings

### Validation and CI

- CI currently runs the PHPUnit suite across Symfony 6.4, 7.0, and 7.1 on PHP 8.3. That is a good baseline, but it does not appear to run a frontend build, static analysis, coding style, or deprecation budget beyond `SYMFONY_DEPRECATIONS_HELPER=weak`.
- The local Makefile test target is Docker-based, which matches `AGENTS.md`, but `bin/agent-check` should wrap the required checks rather than relying on tribal knowledge.
- The demo app has `app/phpunit.dist.xml`, while the root test suite uses `phpunit.xml.dist` with `KERNEL_CLASS=App\Kernel`. The intended test entry point should be documented and enforced.

### Documentation

- README features claim a polished product surface, but the docs index only links field/config references and examples.
- Configuration docs route table lists fewer routes than the route loader currently generates. It should include import, restore, relation routes, modal action routes, and any method/permission semantics.
- Field docs are strong for individual fields, but layout/action/filter docs should be split into dedicated references before a public release.
- Public API examples should prefer one naming style. The codebase mixes `new()` and `make()` factories across field/action APIs. If both are supported, document why; if not, normalize.

### Security

- Global admin access is consistently guarded by `lumine_admin.security.guard_role`.
- Resource-level and action-level permissions are supported, plus record-level hooks for show/edit/delete.
- Export currently uses `canShow()` as its resource-level permission. That may be acceptable, but it should be explicit in docs or changed to an export-specific permission hook before users depend on it.
- Modal actions enforce only the modal action role and global guard. They do not appear to reuse record-level edit/show/delete hooks. That should be documented or tightened depending on intended semantics.
- Import uses create permission plus action role, which is a reasonable default.
- Hidden/read-only field behavior depends on `Security` passed into `FieldCollection`; docs should define whether this is display-only or a security boundary.

### Doctrine and Query Behavior

- `findDataCollection()` requires alias `e` by convention, and list/search/sort/filter code assumes alias `e`. This is powerful but fragile. The alias requirement must be documented prominently.
- `buildFilteredQueryBuilder()` assumes a single identifier field for sorting/counting. Composite IDs are partially addressed by `findDataItem()`, but list/export routes and route requirements still strongly prefer numeric scalar IDs.
- Search uses `LIKE` on configured fields. That is simple, but relation fields, non-string DB fields, case sensitivity, and platform-specific behavior need either constraints or tests.
- Soft delete is supported by interface or a `deletedAt` property reflection fallback. The reflection fallback is convenient, but should be documented as convention-based behavior and tested against private/protected properties.

### Frontend and UX

- LiveComponent usage is appropriate for resource lists and global search.
- Stimulus controllers are correctly used for local behavior: tabs, wizard, slug, tags, rich text, collection rows, chart lifecycle, modal action dialog, password reveal, bulk selection.
- The layout still depends on Alpine-style `x-data`, `x-show`, and `@click` attributes, while the bundle also ships Stimulus controllers. This is not automatically wrong, but the dependency and loading path must be explicit. README mentions Alpine.js in the feature tagline, but `composer.json` cannot enforce it. If Alpine is required, document installation. If it is not required, migrate those interactions to Stimulus.
- Icons are inline SVGs throughout templates and controllers. That works, but it is hard to theme and maintain. If UX Icons becomes a dependency later, this should be a deliberate separate change because it affects install requirements and asset strategy.
- Chart.js is imported in `assets/controllers/chart_controller.js`; the install/docs should state how the consuming app gets the package through importmap.

### Demo App

- The demo is valuable and broad. It should be treated as an integration contract, not merely a screenshot fixture.
- `AppDashboard::configureNavigation()` includes `OrderResource` in both `Commandes` and `Commerce`. The controller de-duplicates grouped resources, so only the first group effectively owns it. This is harmless at runtime but confusing as documentation-by-example.
- Demo resources include business logic in closures for actions/imports. That is acceptable for a demo, but docs should distinguish demo shortcuts from recommended app architecture.
- The demo app's `extra.symfony.allow-contrib` is false while README installation notes mention contrib recipes. That may be intentional for local path development, but it is another place where setup expectations should be clarified.

## Medium-Priority Findings

- Route requirements use `\d+` for most entity IDs even though `findDataItem()` accepts `int|string`. UUID/string IDs are therefore not supported by generated routes today.
- `GlobalSearchComponent` builds queries directly from configured field names. Invalid field names will fail at runtime. Consider validating configured global search fields against Doctrine metadata or failing with a clearer exception.
- `ResourceRegistry` silently overwrites resources with duplicate slugs. Duplicate slugs should fail fast with a useful exception.
- `DashboardRegistry` was not deeply audited here, but if multiple dashboards are registered, expected behavior should be explicit.
- Import processing skips the header without validating it. This is okay for a first version but should be documented; column mismatch handling should be tested.
- CSV/XLSX export strips tags and writes strings, which is a good start for formula-injection safety. Keep dedicated tests around values beginning with `=`, `+`, `-`, and `@`.
- Doctrine ORM support was originally inconsistent between README and Composer. The project now targets broad Symfony 6.4 adoption with `doctrine/orm:^2.17 || ^3.0`; keep README, docs, app constraints, lock file, and CI matrix aligned.
- README says `symfony/asset-mapper` and `symfony/asset` are requirements, but root `composer.json` does not require them directly. If they are transitive app requirements rather than bundle requirements, document that boundary.

## Test Coverage Observations

The repository has 50 test files across unit, component, and functional layers. Existing coverage appears broad for field value rendering and core CRUD flows.

Recommended additional coverage:

- Bundle configuration tree defaults and custom values.
- Route loader output, including route names, methods, prefixes, and ID constraints.
- Resource registry duplicate slug behavior.
- Export authorization and format behavior.
- Import success/error/batch behavior.
- Modal action authorization, validation failure, domain exception, and success.
- Relation manager create/edit/delete authorization and ownership checks.
- Global search permissions, soft delete exclusion, and invalid field configuration.
- Demo-level smoke tests for the advanced resources that serve as examples.

## Documentation Plan

Suggested docs split:

- `docs/resources.md`: resource lifecycle, hooks, permissions, query overrides, soft delete, global search.
- `docs/actions.md`: CRUD actions, row actions, bulk actions, import/export, modal actions.
- `docs/filters.md`: filter types, URL state, relation filters, enum/select behavior.
- `docs/layouts.md`: sections, tabs, wizard, validation behavior, hash persistence.
- `docs/relations.md`: relation fields and relation managers.
- `docs/dashboard.md`: widgets, dynamic callbacks, table widgets, navigation.
- `docs/security.md`: global guard, resource permissions, action roles, record hooks, hidden/read-only fields.
- `docs/assets.md`: Tailwind, AssetMapper, Stimulus, LiveComponent, Chart.js, Alpine dependency status.

## Backlog Hygiene

The backlog should be split into:

- `docs/internal/roadmap.md`: future planned work only.
- `docs/internal/decision-log.md`: durable decisions with dates and rationale.
- `docs/internal/release-checklist.md`: objective release gates.
- Archived historical backlog files, clearly marked as non-authoritative.

This would prevent `BACKLOG.md`, `docs/internal/archive/BACKLOG-BUNDLE.md`, and `docs/internal/archive/BACKLOG-DEMO.md` from acting as conflicting sources of truth.

## Suggested Release Checklist

- `bin/agent-check` is implemented and runs the same checks locally and in CI.
- All public API docs are current.
- README requirements match `composer.json`.
- Optional dependencies are declared in `suggest` and documented.
- CI includes PHPUnit, static analysis, coding style, and frontend asset validation.
- Demo app install path is documented and reproducible.
- Backlog status is reconciled with source.
- CHANGELOG documents the current public surface and BC expectations.

## Immediate Next Steps

1. Implement `bin/agent-check` as the canonical Docker-based quality gate.
2. Reconcile README and docs with the actual route loader, public APIs, and composer requirements.
3. Add static analysis and coding-style tooling before expanding features.
4. Decide whether Alpine.js remains part of the public frontend contract or is replaced by Stimulus.
5. Convert stale backlog content into current roadmap, decision log, and release checklist.
