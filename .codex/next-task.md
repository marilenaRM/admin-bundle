# Next Task

Last checked: 2026-06-09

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

## Next User Story

The next user story is:

### BKL-017 - Creer `docs/assets.md`

Source: `BACKLOG.md`

Expected scope:

- Document Tailwind v4 `@source`.
- Document AssetMapper/importmap.
- Document bundled Stimulus controllers.
- Document LiveComponent requirements.
- Document Chart.js.
- Document Alpine.js according to BKL-005.

Useful context:

- `BACKLOG.md`, BKL-017.
- `docs/public-api.md`.
- `docs/configuration.md`.
- `docs/dashboard.md`.
- `README.md`.
- `composer.json`.
- `assets/controllers/`.
- `templates/`.
- `app/importmap.php`.
- `app/assets/`.

## Operational Notes

- Some repository files may be owned by `root`/`nobody` on the host, notably docs files generated through Docker. If `apply_patch` cannot write a file because of permissions, perform the minimal edit through `docker compose exec php` against `/srv/...`, then verify the host diff.
- The current `findDataCollection()` alias `e` requirement is a temporary implementation limitation, not a desired long-term API constraint. `BACKLOG.md` tracks the technical removal under `BKL-027 - Ne plus imposer l'alias Doctrine e`.

Validation remains:

```bash
./bin/agent-check
```
