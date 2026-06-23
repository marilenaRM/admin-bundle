# Next Task

Last checked: 2026-06-19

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
- `BKL-051 - Completer la couverture demo des champs et options de champs` is implemented on branch `feat/bkl-051-field-demo-coverage`.
- `BKL-052 - Completer la couverture demo des dashboards` is implemented on branch `feat/bkl-052-dashboard-demo-coverage`.
- `BKL-053 - Completer la couverture demo des permissions et roles d'actions` is implemented on branch `feat/bkl-053-permission-action-demo-coverage`.
- `BKL-054` to `BKL-060` are done.
- `BKL-061` and `BKL-062` are done.
- `BKL-063 - Propager filters et showDeleted dans pagination et tri` is done.
- `BKL-064 - Page show - resoudre l'identifiant dynamiquement` is implemented on branch `fix/bkl-064-show-dynamic-identifier`.
- `BKL-065 - ColorField -> ColorType natif Symfony` is done.
- `BKL-066 - Clamper page dans ResourceListComponent` is done.
- `BKL-067` to `BKL-070` are done.
- `BKL-072`, `BKL-073`, and `BKL-075` to `BKL-080` are done.
- `BKL-082 - Pagination configurable par resource` is implemented on branch `feat/bkl-082-resource-pagination`.
- `BKL-083 - Autorisation unifiee des resources et records` is done.
- `BKL-084 - Redirections post-submit configurables` is done.
- `BKL-085 - DateRangeFilter bounds and end-of-day handling` is done.
- `BKL-086 - Harmoniser la sensibilite a la casse des recherches LIKE` is done.
- `BKL-087-debt - Messages d'erreur d'import CSV non traduits` is done.
- `BKL-088 - Ajouter des pages admin custom` is implemented on branch `feat/bkl-088-custom-admin-pages`.
- `BKL-089 - Ajouter des filtres de dashboard partages par les widgets` is done.
- `BKL-090` to `BKL-095` are done.
- `BKL-096 - Unifier et enrichir les actions record/page/bulk` is implemented on branch `feat/bkl-096-unified-actions`.
- `BKL-097 - Ajouter les groupes d'actions` is done.
- `BKL-099 - Ajouter des hooks de cycle de vie sur les actions metier` is implemented on branch `feat/bkl-099-action-lifecycle-hooks`.
- `BKL-098` and `BKL-100` to `BKL-128` are product backlog items derived from the Filament demo analysis files.

## Next User Story

`BKL-098 - [feature/P1] Enrichir les modales d'action et ajouter le mode slide-over`

Goal: support richer modal workflows and slide-over presentation.

Expected outcome:

- extend `ModalAction` with `slideOver()`;
- add modal icon, color, heading and description configuration;
- support secondary footer actions such as `Ship & notify`;
- define handler/form semantics and test focus, closing, CSRF and validation errors.

## Operational Notes

- Some repository files may be owned by `root`/`nobody` on the host, including docs or demo source files generated through Docker. If `apply_patch` cannot write a file because of permissions, perform the minimal edit through `docker compose exec php` against `/srv/...`, then verify the host diff; do not spend time on interactive `sudo`.
- Functional tests that need extra admin resources should place them under `tests/Fixtures/Admin/...` and register them through `app/config/services_test.yaml`, not under `app/src/Admin`, to avoid polluting the demo UI.
- New product backlog source files:
  - `docs/internal/research/filament-hr-gap-analysis.md`
  - `docs/internal/research/filament-welcome-shop-gap-analysis.md`

Validation remains:

```bash
./bin/agent-check
```
