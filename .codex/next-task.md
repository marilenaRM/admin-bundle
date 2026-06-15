# Next Task

Last checked: 2026-06-15

## Current State

- `BKL-001 - Implementer bin/agent-check` is done.
- `BKL-002 - Reconciler README, docs et composer.json` is done.
- `BKL-003 - Declarer la politique d'API publique` is done.
- `BKL-004 - Ajouter un gate de qualite statique` is done.
- `BKL-005 - Supprimer Alpine.js` tracked subtasks listed in `BACKLOG.md` are done.
- `BKL-010 - Creer docs/resources.md` is implemented on branch `feat/bkl-010-resources-docs` and PR #38.
- `BKL-011 - Creer docs/actions.md` is implemented on branch `feat/bkl-011-actions-docs`.
- `BKL-012 - Creer docs/filters.md` is implemented on branch `feat/bkl-012-filters-docs`.
- `BKL-013 - Creer docs/layouts.md` is done.
- `BKL-014 - Creer docs/relations.md` is implemented on branch `feat/bkl-014-relations-docs`.
- `BKL-015 - Creer docs/dashboard.md` is implemented on branch `feat/bkl-015-dashboard-docs`.
- `BKL-016 - Creer docs/security.md` is implemented on branch `feat/bkl-016-security-docs`.
- `BKL-017 - Creer docs/assets.md` is done.
- `BKL-020 - Tester la configuration du bundle` is implemented on branch `test/bkl-020-bundle-configuration`.
- `BKL-021 - Tester le route loader` is implemented on branch `test/bkl-021-route-loader`.
- `BKL-022 - Faire echouer les slugs dupliques` is implemented on branch `test/bkl-022-duplicate-resource-slugs`.
- `BKL-023 - Couvrir import/export` is implemented on branch `test/bkl-023-import-export-coverage`.
- `BKL-024 - Couvrir modal actions` is implemented on branch `test/bkl-024-modal-actions-coverage`.
- `BKL-025 - Couvrir relation managers` is implemented on branch `test/bkl-025-relation-managers`.
- `BKL-026 - Couvrir global search` is done.
- `BKL-027 - Ne plus imposer l'alias Doctrine e` is done.
- `BKL-028 - Ajouter une suite de tests JS Stimulus` is done.
- `BKL-030 - Support IDs string/UUID ou documentation de non-support` is done.
- `BKL-031 - Clarifier l'autorisation d'export` is done.
- `BKL-032 - Clarifier l'autorisation des modal actions` is done.
- `BKL-033 - Declarer les dependances optionnelles Composer` is done.
- `BKL-034 - Nettoyer la navigation de demo` is done.
- `BKL-040 - Marquer les anciens backlogs comme historiques` is done.
- `BKL-041 - Mettre a jour .codex/roadmap.md ou references AGENTS` is done.
- `BKL-042 - Securiser le pipeline d'upload` is done.
- `BKL-043 - Uniformiser restore() avec findEntityOrThrow()` is done.
- `BKL-050 - Ajouter une matrice de couverture demo` is done.
- `BKL-051 - Completer la couverture demo des champs et options de champs` is next.
- `BKL-052` to `BKL-060` are follow-up demo-coverage user stories listed in `BACKLOG.md`.

## Next User Story

`BKL-051 - Completer la couverture demo des champs et options de champs`

Goal: complete demo coverage for currently missing field types and field options.

Expected outcome:

- demo entities/resources exercise missing field capabilities such as `CollectionField`, `onlyOnDetail()`, `hideWhen()`, generic `badge()`, dynamic `color(Closure)`, expanded/multiple choice fields, expanded/custom-label relation fields, datetime format, file orphan deletion, key-value rows and section descriptions;
- examples remain sober and useful rather than artificial;
- coherent fixtures make rendered values visible;
- at least one functional or component test proves fragile rendering cases such as `CollectionField`, `hideWhen`, badges or dynamic colors;
- `docs/demo-coverage.md` is updated with the new proof.

## Operational Notes

- Some repository files may be owned by `root`/`nobody` on the host, notably docs files generated through Docker. If `apply_patch` cannot write a file because of permissions, perform the minimal edit through `docker compose exec php` against `/srv/...`, then verify the host diff.
- Functional tests that need extra admin resources should place them under `tests/Fixtures/Admin/...` and register them through `app/config/services_test.yaml`, not under `app/src/Admin`, to avoid polluting the demo UI.
- Tests covering optional dependencies such as PhpSpreadsheet should guard with `class_exists()` and avoid direct class references that PHPStan cannot discover when the dependency is absent.

Validation remains:

```bash
./bin/agent-check
```
