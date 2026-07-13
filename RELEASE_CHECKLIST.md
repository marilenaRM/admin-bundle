# LumineAdminBundle Release Checklist

Derniere mise a jour : 2026-06-08

Cette checklist doit etre verte avant de tagger une release publique stabilisee. Les commandes PHP/Composer/Symfony/PHPUnit doivent etre executees via Docker conformement a `AGENTS.md`.

## 1. Sources de verite

- [ ] `BACKLOG.md` contient uniquement les taches courantes.
- [ ] `ROADMAP.md` contient les jalons actifs.
- [ ] `DECISIONS.md` contient les decisions mainteneur durables.
- [ ] Les anciens backlogs sont marques comme historiques.
- [ ] `.codex/roadmap.md` ou les instructions agent pointent vers la roadmap courante.

## 2. Validation locale

- [x] `bin/agent-check` existe, est executable et non vide.
- [x] `bin/agent-check` utilise Docker pour tout tooling PHP.
- [x] `bin/agent-check` echoue au premier probleme bloquant.
- [ ] La commande documentee fonctionne sur une checkout propre.
- [x] Le Makefile et `bin/agent-check` ne divergent pas sur la commande de test principale.

## 3. CI

- [ ] CI installe l'app de demo depuis le package local.
- [ ] CI teste Symfony 6.4 et 7.x supportes.
- [ ] CI teste PHP 8.3 au minimum.
- [ ] CI lance PHPUnit.
- [x] CI lance static analysis.
- [ ] CI lance coding style ou lint equivalent.
- [ ] CI valide les assets frontend necessaires.
- [ ] CI publie ou genere la couverture sans rendre la release dependante d'un service externe.
- [ ] La politique de deprecations est explicite.

## 4. Composer et dependances

- [x] `composer.json` requirements correspondent au README.
- [ ] `app/composer.json` reste coherent avec le bundle teste.
- [x] Doctrine ORM supporte dans README correspond a la contrainte Composer.
- [x] `symfony/asset` et `symfony/asset-mapper` sont soit requis, soit documentes comme requirements d'application.
- [x] `symfony/ux-live-component` est documente comme requirement.
- [x] `symfonycasts/tailwind-bundle` est documente comme requirement d'integration UI.
- [x] `phpoffice/phpspreadsheet` est declare en `suggest` si XLSX reste optionnel.
- [x] Chart.js/importmap est documente cote app.
- [ ] Alpine.js est retire du contrat public : tous les templates utilisent Stimulus uniquement (B5-02/B5-03/B5-04).

## 5. Documentation utilisateur

- [ ] README Quick Start est executable.
- [ ] README features refletent l'etat reel du code.
- [ ] `docs/configuration.md` liste toutes les options.
- [x] `docs/configuration.md` liste toutes les routes generees avec methodes.
- [ ] `docs/fields.md` couvre tous les fields publics.
- [ ] `docs/resources.md` existe.
- [ ] `docs/actions.md` existe.
- [ ] `docs/filters.md` existe.
- [ ] `docs/layouts.md` existe.
- [ ] `docs/relations.md` existe.
- [ ] `docs/dashboard.md` existe.
- [ ] `docs/security.md` existe.
- [ ] `docs/assets.md` existe.
- [ ] Les exemples `examples/` compilent conceptuellement avec l'API actuelle.

## 6. API publique et BC

- [x] Les extension points stables sont documentes.
- [x] Les classes internes sont marquees ou documentees comme internes.
- [x] Les noms de routes supportes sont explicites.
- [x] Les templates/blocs Twig personnalisables sont explicites.
- [x] La convention alias Doctrine `e` pour `findDataCollection()` est documentee.
- [x] La limite ou le support des IDs string/UUID est tranche.
- [x] `DataProviderInterface`, `DataQueryInterface` et `ResourceMetadataInterface` sont documentes comme extension points stables (`docs/public-api.md#data-provider`).
- [x] Aucun `EntityManagerInterface` ni `QueryBuilder` n'apparait dans les signatures publiques stables en dehors de `src/DataProvider/Doctrine/` (verifier : `grep -r "EntityManagerInterface\|QueryBuilder" src/ --include="*.php" -l | grep -v "src/DataProvider/Doctrine/"`).
- [ ] Les duplicate resource slugs echouent avec une exception claire.
- [ ] Les champs global search invalides echouent avec une erreur claire ou sont valides.
- [ ] Les dependances optionnelles ont un comportement teste.

## 7. Securite

- [ ] Guard global `lumine_admin.security.guard_role` teste.
- [ ] Roles par action testes.
- [ ] Hooks resource-level testes.
- [ ] Hooks record-level testes.
- [ ] Autorisation export documentee et testee.
- [ ] Autorisation import documentee et testee.
- [ ] Autorisation modal actions documentee et testee.
- [ ] CSRF delete teste.
- [ ] CSRF restore teste.
- [ ] CSRF bulk action teste.
- [ ] CSRF import teste.
- [ ] CSRF relation delete teste.
- [ ] Hidden/read-only fields sont documentes comme UX ou securite.

## 8. Doctrine et donnees

- [ ] CRUD create/edit/delete/show teste sur demo app.
- [ ] Soft delete teste avec interface.
- [ ] Soft delete teste avec convention `deletedAt`.
- [ ] Restore teste.
- [ ] Search teste sur champs string.
- [ ] Sort teste sur champs autorises et interdits.
- [ ] Filters testes par type.
- [ ] Export applique recherche, tri et filtres.
- [ ] Import gere erreurs ligne et batch.
- [ ] Relation managers testent ownership.
- [ ] Composite IDs et UUID/string IDs sont soit supportes, soit explicitement non supportes.
- [x] Le conteneur compile et demarre sans doctrine/orm (services core sans EntityManagerInterface obligatoire ; export/import/global-search/autocomplete enregistres uniquement si class_exists(Doctrine\ORM\EntityManager)). (BKL-264 / DEC-017)
- [x] Sans doctrine/orm : liste, export/import, recherche globale et autocomplete de relations fonctionnent via `DataProviderInterface`/`GenericDataQuery` (plus de 501 ni de masque Twig `lumine_doctrine_available` ; export/import/global-search/autocomplete desormais enregistres inconditionnellement, EM optionnel `@?`) ; handler d'import recoit un `DataProviderInterface`. (BKL-266 / DEC-017 — clot l'arc)

## 9. Frontend et UX

- [ ] Root LiveComponent `ResourceList` rend `{{ attributes }}`.
- [ ] Root LiveComponent `GlobalSearch` rend `{{ attributes }}` dans son template.
- [ ] Stimulus controllers nettoient listeners/resources en `disconnect()` quand applicable.
- [ ] Tabs fonctionnent avec hash et erreurs validation.
- [ ] Wizard fonctionne avec hash, etapes et erreurs validation.
- [ ] Modal action dialog charge et vide correctement son frame.
- [ ] Bulk selection reste coherent apres rerender LiveComponent.
- [ ] Chart controller detruit l'instance Chart.js en `disconnect()`.
- [ ] Dark mode n'a pas de flash visible excessif.
- [ ] Sidebar mobile fonctionne selon la decision Alpine/Stimulus.

## 10. Demo app

- [ ] `make install` fonctionne.
- [ ] Login demo fonctionne.
- [ ] Chaque feature majeure est visible dans au moins une resource demo.
- [ ] Navigation demo n'a pas de doublon ambigu.
- [ ] Fixtures couvrent les listes, filtres, relations, dashboard et soft delete.
- [ ] Les raccourcis pedagogiques sont documentes.
- [ ] Les smoke tests demo couvrent les pages avancees.

## 11. Tests minimum avant release

- [ ] Bundle configuration defaults/custom values.
- [ ] Route loader complet.
- [ ] Resource registry duplicate slugs.
- [ ] ResourceList LiveComponent search/sort/pagination/filters.
- [ ] GlobalSearch LiveComponent permissions/soft delete.
- [ ] CRUD controller happy paths et edge cases.
- [ ] Export CSV/XLSX.
- [ ] Import CSV.
- [ ] Modal actions.
- [ ] Relation managers.
- [ ] Field rendering et form options.
- [ ] Filter apply behavior.
- [ ] Maker command.

## 12. Changelog et version

- [ ] `CHANGELOG.md` contient une entree Unreleased a jour.
- [ ] Les breaking changes sont explicitement appeles.
- [ ] Les nouvelles APIs publiques sont listees.
- [ ] Les dependances nouvelles ou optionnelles sont listees.
- [ ] La version cible est decidee.
- [ ] Le tag release correspond au changelog.

## Commande finale attendue

```bash
./bin/agent-check
```

La release ne doit pas etre taggee si cette commande echoue.
