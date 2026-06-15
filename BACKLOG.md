# LumineAdminBundle Backlog

Derniere mise a jour : 2026-06-15 (BKL-031/BKL-032 decisions acceptees)

Ce fichier est la source de suivi operationnelle courante. Il liste les travaux actionnables issus de l'audit mainteneur et de l'etat reel du code.

Les fichiers `BACKLOG-BUNDLE.md`, `BACKLOG-DEMO.md`, `Backlog.html` et `.codex/backlog-triage.md` sont des archives/historiques utiles pour comprendre l'origine des fonctionnalites, mais ils ne doivent plus etre utilises comme source de verite de l'etat courant.

## Statut actuel

Le bundle expose deja une surface fonctionnelle large :

- ressources admin auto-decouvertes via `AbstractResource`;
- CRUD genere, detail, restauration soft delete, export CSV/XLSX, import CSV;
- liste reactive LiveComponent avec recherche, tri, pagination, filtres, suppression douce;
- recherche globale LiveComponent;
- actions CRUD, row actions, bulk actions, modal actions;
- champs riches, champs relationnels, layout Section/Tabs/Wizard;
- relation managers;
- dashboards et widgets dynamiques;
- navigation configurable avec groupes, liens et badges;
- demo app Symfony utilisant les principales fonctionnalites;
- tests unitaires, composants LiveComponent et fonctionnels.

Le risque principal est la discipline de release : documentation incomplete, backlog historique incoherent, absence de gate statique visible et politique d'API publique a clarifier.

## P0 - Bloquants release

### BKL-001 - Implementer `bin/agent-check`

Statut : fait

Livre :

- executable shell non interactif;
- utilise Docker pour Composer, Symfony Console et PHPUnit;
- valide le `composer.json` racine et celui de l'app de demo;
- lance les tests via l'app de demo;
- lint le container, les templates bundle/demo et les YAML bundle/demo;
- retourne un code non-zero au premier echec.

Prerequis : les conteneurs Docker doivent etre demarres (`docker compose up -d` ou `make up`).

### BKL-002 - Reconciler README, docs et `composer.json`

Statut : fait

Livre :

- requirements coherents entre README, docs et Composer;
- separation claire entre dependances du bundle, dependances de l'app consommatrice et dependances optionnelles;
- `phpoffice/phpspreadsheet` declare comme suggestion Composer pour l'export XLSX;
- route table a jour avec import, restore, relation managers et modal actions;
- exemples et skeleton maker synchronises avec le namespace public actuel.

Reste suivi par BKL-010 a BKL-017 : pages de reference dediees pour les APIs publiques avancees.

### BKL-003 - Declarer la politique d'API publique

Statut : fait

Livre :

- `docs/public-api.md` documente les points d'extension stables : `AbstractResource`, fields, filters, actions, dashboards, navigation, relation managers et soft delete;
- les classes internes non promises en BC sont explicitees;
- la stabilite des noms de routes, templates et blocs Twig est clarifiee;
- la politique de BC pour les methodes publiques/protegees est definie;
- la convention Doctrine alias `e` et la limite actuelle aux IDs numeriques generes sont documentees.

### BKL-004 - Ajouter un gate de qualite statique

Statut : fait

Livre :

- PHPStan choisi comme gate statique, avec niveau cible progressif `level: 0`;
- configuration racine `phpstan.neon` couvrant le bundle, les tests et l'app de demo;
- integration dans `bin/agent-check`, CI et script Composer `analyze` de l'app;
- exclusions limitees aux integrations optionnelles non installees dans l'app de demo : PhpSpreadsheet et VichUploaderBundle.

### BKL-005 - Supprimer Alpine.js (DEC-006 accepted 2026-06-08)

Statut : decide — migration vers Stimulus (voir DEC-006 dans DECISIONS.md)

Sous-taches :

- [x] BKL-005-1 — lumine-toast controller (flash_messages) — DONE feat/b5-01
  - Implemented: lumine_toast_controller.js (Stimulus), flash_messages.html.twig rewritten, flash include moved before </body>
- [x] BKL-005-2 — lumine-confirm-modal controller (confirm_delete_modal + dispatchers edit/show/table) — DONE feat/bkl-005-2
  - Implemented: lumine_confirm_modal_controller.js (Stimulus, native <dialog>, enterFrom/enterTo classes, prefers-reduced-motion guard), confirm_delete_modal.html.twig rewritten (ARIA), 4 Alpine @click dispatchers migrated to data-action params
- [x] BKL-005-2-debt — lumine-confirm-modal: add leave/exit CSS transition on dialog close [review-debt]
  - Implemented: #leaveTransition() / #finishLeave() with prefers-reduced-motion guard, e.target guard on transitionend, re-entrancy flag; Escape key intercepted via native cancel event
- [x] BKL-005-3 — lumine-layout controller (dark mode + sidebar mobile, layout.html.twig + sidebar.html.twig) — DONE feat/bkl-005-3-lumine-layout-controller
- [x] BKL-005-4 — lumine-collapsible controller (_section.html.twig collapsible)
  - Implemented: lumine_collapsible_controller.js (Stimulus), _section.html.twig collapsible branch rewritten (no Alpine.js)
- [x] BKL-005-4-debt — lumine-collapsible: add functional test asserting data-controller="lumine-collapsible" rendered when section.isCollapsible() = true [review-debt]
  - Implemented: functional tests testCollapsibleSectionRendersDataController and testNonCollapsibleSectionOmitsDataController added; Classification section marked collapsible in demo ProductResource
- [x] BKL-005-6-debt — lumine-collapsible: fix transition value default mismatch (JS default 300 vs template 200) and add e.target guard on transitionend handler [review-debt]
  - Implemented: Stimulus default aligned to 200ms and transitionend cleanup guarded to the icon target.
- [x] BKL-005-5 — Retirer la balise `<script>` Alpine de layout.html.twig
  - Implemented: removed `alpinejs` entry from app/importmap.php — zero Alpine usage remaining

## P1 - Documentation publique manquante

### BKL-010 - Creer `docs/resources.md`

Statut : fait

Livre :

- `docs/resources.md` documente le cycle de vie d'une resource;
- les methodes obligatoires `getEntityClass()`, `configureFields()` et `configureActions()` sont couvertes;
- les hooks optionnels sont documentes : filters, bulk actions, row actions, modal actions, relation managers et global search;
- les permissions resource-level et record-level sont explicitees;
- `findDataCollection()` documente la limitation actuelle autour de l'alias Doctrine `e`, sans en faire un objectif d'API durable;
- `findDataItem()` documente la limite actuelle des routes generees aux IDs numeriques;
- README reference la nouvelle page de documentation.

### BKL-011 - Creer `docs/actions.md`

Statut : fait

Livre :

- `CreateAction`, `ShowAction`, `EditAction`, `DeleteAction`;
- `ExportAction` CSV/XLSX et dependance optionnelle PhpSpreadsheet;
- `ImportAction` CSV, colonnes, handler, erreurs;
- `BulkAction` et `BulkDeleteAction`;
- `RowAction`;
- `ModalAction`, formulaire, roles, erreurs.
- README reference la nouvelle page de documentation.

### BKL-012 - Creer `docs/filters.md`

Statut : fait

Livre :

- `TextFilter`, `BooleanFilter`, `DateRangeFilter`, `NumberRangeFilter`, `EntityFilter`, `SelectFilter`;
- etat URL LiveComponent;
- filtres multiples;
- enum/select;
- limites des champs relationnels et champs non-string.
- README reference la nouvelle page de documentation.

### BKL-013 - Creer `docs/layouts.md`

Statut : fait

Livre :

- `Section`, `Tabs`, `Wizard`;
- comportement formulaire/detail;
- persistance par hash;
- affichage des erreurs de validation;
- limites UX connues.

### BKL-014 - Creer `docs/relations.md`

Statut : fait

Livre :

- `RelationField` many-to-one/many-to-many/read-only;
- `OneToManyField`;
- relation managers;
- routes relationnelles;
- contraintes d'association et ownership check.
- README reference la nouvelle page de documentation.

### BKL-015 - Creer `docs/dashboard.md`

Statut : fait

Livre :

- `AbstractDashboard`;
- widgets stats, pie, line, bar, table;
- callbacks dynamiques resolus avec Doctrine;
- navigation groups, links, separators;
- badges de navigation.
- README reference la nouvelle page de documentation.

### BKL-016 - Creer `docs/security.md`

Statut : fait

Livre :

- `lumine_admin.security.guard_role`;
- roles par action;
- hooks `canCreate/Edit/Delete/Show`;
- hooks record-level;
- comportement export/import/modal actions;
- champs hidden/read-only : UX vs securite.
- README reference la nouvelle page de documentation.

### BKL-017 - Creer `docs/assets.md`

Statut : fait

Livre :

- `docs/assets.md` documente Tailwind v4 `@source`;
- integration AssetMapper/importmap et entrypoint `{{ importmap('app') }}`;
- controllers Stimulus fournis et responsabilites;
- requirements Symfony UX LiveComponent et auto-import CSS;
- Chart.js via importmap pour les widgets dashboard;
- absence d'Alpine.js comme dependance publique selon DEC-006/BKL-005;
- references Alpine.js residuelles retirees de `docs/fields.md`.

## P1 - Tests et robustesse

### BKL-020 - Tester la configuration du bundle

Statut : fait

Livre :

- defaults de `lumine_admin`;
- valeurs personnalisees;
- injection des parametres;
- prepend translator/assets/twig/stimulus.

### BKL-021 - Tester le route loader

Statut : fait

Livre :

- noms de routes;
- chemins avec prefix custom;
- methodes HTTP;
- contraintes ID;
- coherence avec la documentation `docs/configuration.md`.

### BKL-022 - Faire echouer les slugs dupliques

Statut : fait

Constat : `ResourceRegistry` ecrase silencieusement une resource si deux resources ont le meme slug.

Livre :

- exception explicite;
- test unitaire;
- message indiquant les classes en conflit.

### BKL-023 - Couvrir import/export

Statut : fait

Livre :

- permissions export : action configuree, `canShow()` et `ExportAction::requireRole()`;
- formats autorises par `ExportAction::withFormats()`;
- comportement sans PhpSpreadsheet;
- protection injection CSV/XLSX pour `=`, `+`, `-`, `@`;
- import success, erreurs ligne, erreurs batch, erreurs final flush et colonnes/handler manquants;
- fixtures de resources import/export chargees uniquement en environnement `test`.

### BKL-024 - Couvrir modal actions

Statut : fait

Livre :

- action inconnue;
- role requis;
- validation invalide;
- exception domaine;
- succes et flush;
- interaction avec permissions record-level selon decision documentee.

### BKL-025 - Couvrir relation managers

Statut : fait

Livre :

- create/edit/delete relationnel;
- ownership check;
- CSRF delete;
- mapped-by non expose;
- erreurs de configuration.

### BKL-026 - Couvrir global search

Statut : fait

Livre :

- resources non searchable ignorees (deja couvert) ;
- permissions `canShow` : test `testCanShowFalseExcludesResource` ;
- soft delete exclu : test `testSoftDeletedArticleExcludedFromGlobalSearch` ;
- champs invalides : validation eager via `ClassMetadata` dans `GlobalSearchComponent::getResults()`, levee d'`InvalidArgumentException` avec liste des champs invalides ; test `testInvalidFieldThrowsInvalidArgumentException`.
- bugfix : `$qb->where($orX)` → `$qb->andWhere($orX)` pour ne pas ecraser le filtre soft-delete.

### BKL-027 - Ne plus imposer l'alias Doctrine `e`

Statut : fait

Constat : `AbstractResource::findDataCollection()` documente actuellement l'obligation de retourner un `QueryBuilder` dont l'alias racine est `e`. C'est pratique pour le bundle, mais ce n'est pas une convention Doctrine officielle et cela surprend les applications qui utilisent des alias metier (`product`, `user`, etc.).

Attendu :

- detecter l'alias racine via `QueryBuilder::getRootAliases()` apres appel a `findDataCollection()`;
- utiliser l'alias detecte pour search, sort, soft delete, count et export au lieu de coder `e` en dur;
- adapter les filtres integres pour utiliser l'alias racine detecte par defaut;
- supprimer l'obligation publique d'utiliser l'alias `e` et documenter que tout alias racine Doctrine valide est accepte;
- lever une exception explicite si aucun alias racine exploitable n'est disponible;
- ajouter des tests avec une resource custom retournant un alias autre que `e`;
- mettre a jour `docs/public-api.md` et `docs/resources.md` quand cette derniere existe.

Livre : detection de l'alias racine via `getRootAliases()` dans `buildFilteredQueryBuilder()` et `getTotal()` ; exception `\\LogicException` si aucun alias disponible ; propagation aux filtres avec garde `getAlias() === 'e'` ; resource `CustomAliasProductResource` + 4 tests composant + 1 test unitaire \\LogicException ; docs `public-api.md` et `resources.md` mises a jour.

### BKL-028 - Ajouter une suite de tests JS Stimulus

Statut : fait

Constat : `BKL-005-6-debt` corrige un comportement interne de `lumine-collapsible` (`transitionend` et valeur Stimulus par defaut), mais la suite actuelle couvre seulement le rendu fonctionnel PHP/Twig du controller. Aucun outil de test JS leger n'est encore configure pour verifier les controllers Stimulus isoles.

Attendu :

- ajouter un setup minimal Vitest + JSDOM pour les controllers Stimulus fournis par le bundle;
- exposer un script non interactif pour lancer ces tests depuis Docker;
- integrer ce script dans `bin/agent-check` uniquement si le cout CI reste faible et stable;
- ajouter un test `lumine_collapsible_controller` qui verifie le default `transition` a 200ms;
- ajouter un test qui verifie que le cleanup `transitionend` ignore les evenements dont `event.target` n'est pas l'icone cible;
- documenter brievement dans le workflow mainteneur comment lancer les tests JS;
- ne pas introduire Playwright pour ce besoin : le test attendu porte sur une logique Stimulus isolee, pas sur un workflow navigateur complet.

Livre :

- `package.json` racine avec devDependencies vitest, jsdom, @hotwired/stimulus;
- `vitest.config.js` a la racine avec environment jsdom et include `tests/js/**/*.test.js`;
- `bin/test-js` non interactif, skip gracieux si npm absent;
- `bin/agent-check` appelle `bin/test-js` apres les lints PHP;
- `tests/js/lumine_collapsible_controller.test.js` avec deux tests : default transition=200 et guard e.target sur transitionend;
- section "Running JS tests" ajoutee dans CONTRIBUTING.md.

### BKL-027-1-debt - Filter alias mutation immutable [review-debt]

Statut : fait

Constat : `buildFilteredQueryBuilder()` appelle `$filter->setAlias($alias)` directement sur l'instance retournee par `configureFilters()`. Aujourd'hui sans risque car toutes les implementations connues de `configureFilters()` retournent une `FilterCollection` fraiche a chaque appel. Mais rien dans le contrat de `FilterInterface`/`AbstractFilter` n'empeche une resource de mettre en cache sa `FilterCollection` comme propriete, ce qui causerait une mutation permanente de l'alias.

Attendu :
- introduire un mecanisme d'application de l'alias sans mutation (ex. cloner le filtre, passer l'alias en parametre a `apply()`, ou ajouter un contrat explicite interdisant le cache de `FilterCollection` dans la doc publique).

Implémentation : ajout de `AbstractFilter::withAlias(): static` (clone-based) + usage dans `buildFilteredQueryBuilder()` ; `setAlias()` conservé.

### BKL-027-2-debt - withField() mutating vs with* naming convention [review-debt]

Statut : [x] livré feat/BKL-027-2-debt-withfield-immutable

Constat : `withField()` dans `AbstractFilter` utilise le préfixe `with*` (convention immutable) mais mute `$this` et retourne `$this`. Depuis l'ajout de `withAlias()` (clone-based), l'incohérence est visible : un appelant peut supposer que `withField()` retourne aussi un clone.

Attendu :
- Soit renommer `withField()` en `setField()` pour aligner sur la convention mutable.
- Soit rendre `withField()` immutable par clone, comme `withAlias()`.

Implémentation : `withField()` rendu immutable via clone (même pattern que `withAlias()`). Deux tests d'immutabilité ajoutés dans `AbstractFilterTest`.

## P2 - Clarifications produit et DX

### BKL-030 - Support IDs string/UUID ou documentation de non-support

Statut : fait

Constat : `findDataItem()` accepte `int|string`, mais plusieurs routes imposent `\d+`.

Implémenté : remplacement de tous les requirements `\d+` par `[^/]+` dans `AdminRouteLoader`; signatures `int|string $id` uniformisées dans `AdminController`; documentation mise à jour.

### BKL-031 - Clarifier l'autorisation d'export

Statut : fait

Constat : export reutilise `canShow()`.

Decision : `canShow()` est la permission de lecture resource-level reutilisee par l'export. Un hook dedie `canExport()` reste une evolution future possible si un besoin concret apparait.

Livre :

- DEC-013 acceptee;
- documentation existante synchronisee dans `docs/security.md`, `docs/actions.md` et `docs/resources.md`;
- tests existants couvrant `canShow()` et `ExportAction::requireRole()` conserves.

### BKL-032 - Clarifier l'autorisation des modal actions

Statut : fait

Constat : les modal actions verifient le guard global et le role de la modal action, mais pas les hooks record-level edit/show/delete.

Decision : les modal actions sont des permissions autonomes tant qu'une API d'intention (`read`, `write`, `delete`) n'existe pas.

Livre :

- DEC-014 acceptee;
- documentation existante synchronisee dans `docs/security.md`, `docs/actions.md` et `docs/resources.md`;
- test existant `testModalActionSuccessFlushesWithoutRecordLevelPermissionCheck()` conserve pour figer le comportement actuel.

### BKL-033 - Declarer les dependances optionnelles Composer

Statut : fait

Attendu :

- fait : `phpoffice/phpspreadsheet` est declare en `suggest` pour l'export XLSX;
- documenter Chart.js/importmap cote app;
- documenter Tailwind/AssetMapper/Stimulus/LiveComponent dans `docs/assets.md`.

### BKL-034 - Nettoyer la navigation de demo

Statut : [x] livré feat/BKL-034-clean-demo-navigation

Constat : `OrderResource` est ajoute dans deux groupes de navigation (`Commandes` et `Commerce`). Le code deduplique, mais l'exemple est ambigu.

Attendu :

- un seul groupe responsable;
- demo plus lisible comme reference.

Implémentation : suppression du groupe `Commerce` dupliqué dans `AppDashboard::configureNavigation()` — `OrderResource` reste uniquement dans `Commandes`.

## P3 - Backlog historique a archiver

### BKL-040 - Marquer les anciens backlogs comme historiques

Statut : fait

Attendu :

- ajouter un en-tete d'avertissement a `BACKLOG-BUNDLE.md`, `BACKLOG-DEMO.md` et `Backlog.html` si conserve;
- pointer vers `BACKLOG.md`, `ROADMAP.md`, `DECISIONS.md`, `RELEASE_CHECKLIST.md`.

### BKL-041 - Mettre a jour `.codex/roadmap.md` ou references AGENTS

Statut : fait

Constat : `AGENTS.md` demande de lire `.codex/roadmap.md`, mais ce fichier n'existe pas.

Options :

- creer `.codex/roadmap.md` comme pointeur vers `ROADMAP.md`;
- modifier les instructions projet si elles doivent pointer vers le fichier racine.

### BKL-043 - Uniformiser `restore()` avec `findEntityOrThrow()` [review-debt]

Statut : fait

Constat : `AdminController::restore()` appelle `$resource->findDataItem()` directement avec `?? throw`, au lieu de `findEntityOrThrow()` comme tous les autres endpoints — divergence de cohérence interne.

Action : remplacer l'appel inline dans `restore()` par `findEntityOrThrow($resource, $id)`.

Livre : `AdminController::restore()` utilise maintenant `findEntityOrThrow()` comme les autres endpoints manipulant un record existant.

### BKL-042 - Securiser le pipeline d'upload (COR-01)

Statut : fait

Attendu :

- SVG retire des defauts ImageUploadType et ImageField;
- deplacement fichier differe au POST_SUBMIT avec priorite -1 et rollback sur echec validation;
- option delete_orphans configuree;
- tests : MIME refuse → aucun fichier sur disque; remplacement → ancien fichier supprime.

Livre : SVG retire des defauts ImageUploadType/ImageField ; deplacement fichier differe au POST_SUBMIT (priorite -1) avec rollback sur echec validation ; option delete_orphans ; tests : MIME refuse → aucun fichier sur disque ; remplacement → ancien fichier supprime.

## Done recemment verifie par audit

- Bundle moderne via `AbstractBundle`.
- Autoconfiguration des resources et dashboards.
- Route loader dynamique.
- CRUD complet incluant show, delete, restore, import, export.
- LiveComponent resource list.
- Global search.
- Rich fields et layouts avances.
- Relation managers.
- Dashboard widgets dynamiques.
- Demo app riche.
- Suite de tests existante avec 50 fichiers.
