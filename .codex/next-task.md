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

## Next User Story

The next user story is:

### BKL-013 - Creer `docs/layouts.md`

Source: `BACKLOG.md`

Expected scope:

- Document `Section`, `Tabs` and `Wizard`.
- Document form/detail behavior.
- Document hash persistence.
- Document validation error display.
- Document known UX limitations.

Useful context:

- `BACKLOG.md`, BKL-013.
- `docs/public-api.md`.
- `docs/configuration.md`.
- `docs/resources.md`.
- `docs/fields.md`.
- `src/Resource/AbstractResource.php`.
- `src/Field/Section.php`, `src/Field/Tabs.php`, `src/Field/Wizard.php`.
- `templates/components/_section.html.twig`, `templates/components/_tabs.html.twig`, `templates/components/_wizard.html.twig`.
- `templates/resource/new.html.twig`, `templates/resource/edit.html.twig`, `templates/resource/show.html.twig`.
- `assets/controllers/lumine_tabs_controller.js`, `assets/controllers/lumine_wizard_controller.js`.
- Existing demo resources in `app/src/Admin/`.

## Operational Notes

- Some repository files may be owned by `root`/`nobody` on the host, notably docs files generated through Docker. If `apply_patch` cannot write a file because of permissions, perform the minimal edit through `docker compose exec php` against `/srv/...`, then verify the host diff.
- The current `findDataCollection()` alias `e` requirement is a temporary implementation limitation, not a desired long-term API constraint. `BACKLOG.md` tracks the technical removal under `BKL-027 - Ne plus imposer l'alias Doctrine e`.

Validation remains:

```bash
./bin/agent-check
```
