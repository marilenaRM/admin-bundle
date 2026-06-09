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

## Next User Story

The next user story is:

### BKL-015 - Creer `docs/dashboard.md`

Source: `BACKLOG.md`

Expected scope:

- Document `AbstractDashboard`.
- Document stats, pie, line, bar and table widgets.
- Document dynamic callbacks resolved with Doctrine.
- Document navigation groups, links and separators.
- Document navigation badges.

Useful context:

- `BACKLOG.md`, BKL-015.
- `docs/public-api.md`.
- `docs/configuration.md`.
- `docs/resources.md`.
- `src/Dashboard/AbstractDashboard.php`.
- `src/Dashboard/Widget/`.
- `src/Navigation/`.
- `templates/dashboard.html.twig`.
- `templates/components/widgets/`.
- Existing dashboard integration in `app/src/Admin/`.

## Operational Notes

- Some repository files may be owned by `root`/`nobody` on the host, notably docs files generated through Docker. If `apply_patch` cannot write a file because of permissions, perform the minimal edit through `docker compose exec php` against `/srv/...`, then verify the host diff.
- The current `findDataCollection()` alias `e` requirement is a temporary implementation limitation, not a desired long-term API constraint. `BACKLOG.md` tracks the technical removal under `BKL-027 - Ne plus imposer l'alias Doctrine e`.

Validation remains:

```bash
./bin/agent-check
```
