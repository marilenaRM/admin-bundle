# LumineAdminBundle Decisions

Derniere mise a jour : 2026-06-15

Ce fichier consigne les decisions mainteneur durables. Les taches issues de ces decisions vivent dans `BACKLOG.md`.

## Format

Chaque decision contient :

- statut : accepted, proposed, superseded;
- contexte;
- decision;
- consequences.

## DEC-001 - Utiliser `AbstractBundle` pour la configuration du bundle

Statut : accepted

Contexte : le bundle cible Symfony 6.4 et 7.x. `AbstractBundle` permet de centraliser `configure()`, `prependExtension()` et `loadExtension()` sans ajouter une arborescence `DependencyInjection/` prematuree.

Decision : conserver `Sensiolabs\LumineAdminBundle\LumineAdminBundle` comme point de configuration principal.

Consequences :

- configuration compacte et idiomatique Symfony moderne;
- pas de classe Extension separee pour l'instant;
- toute complexite future devra justifier une extraction.

## DEC-002 - Decouvrir les resources et dashboards par autoconfiguration

Statut : accepted

Contexte : les applications doivent pouvoir declarer des classes resource/dashboard avec autowire/autoconfigure.

Decision : tagger automatiquement `AbstractResource` avec `lumine_admin.resource` et `AbstractDashboard` avec `lumine_admin.dashboard`.

Consequences :

- DX simple pour l'application consommatrice;
- les registries restent le point central d'acces;
- duplicate slugs doivent echouer explicitement pour eviter les collisions silencieuses.

## DEC-003 - Utiliser un route loader service

Statut : accepted

Contexte : les routes admin dependent de `lumine_admin.route_prefix`.

Decision : generer les routes via `Sensiolabs\LumineAdminBundle\Routing\AdminRouteLoader`.

Consequences :

- configuration utilisateur minimale;
- route table doit rester documentee;
- les route names deviennent une API publique de fait.

## DEC-004 - Utiliser LiveComponent pour les listes reactives

Statut : accepted

Contexte : les listes ont besoin de recherche, filtres, tri, pagination et URL state sans construire une SPA.

Decision : utiliser `ResourceListComponent` avec LiveProps URL et `GlobalSearchComponent` pour la recherche globale.

Consequences :

- approche Symfony UX coherente;
- tests LiveComponent requis pour les comportements reactifs;
- les templates LiveComponent doivent rendre `{{ attributes }}` sur leur root element.

## DEC-005 - Utiliser Stimulus pour les comportements client locaux

Statut : accepted

Contexte : plusieurs interactions n'ont pas besoin d'aller-retour serveur : tabs, wizard, slug, tags, rich text, modal dialog, bulk selection, charts.

Decision : fournir des controllers Stimulus sous `assets/controllers`.

Consequences :

- comportement distribue avec le bundle;
- les controllers doivent nettoyer listeners/resources en `disconnect()`;
- les dependances JS importees doivent etre documentees.

## DEC-006 - Supprimer Alpine.js et migrer vers Stimulus

Statut : accepted (2026-06-08)

Contexte : `templates/layout.html.twig` utilise des attributs Alpine (`x-data`, `x-show`, `@click`) pour dark mode/sidebar/delete modal, tandis que le bundle fournit deja Stimulus. Alpine.js est philosophiquement incompatible avec Symfony UX : double paradigme (x-data vs data-controller), dependance non extensible pour les consommateurs du bundle, surface d'API incoherente.

Decision : supprimer completement Alpine.js. Migrer les comportements restants vers des controllers Stimulus dedies. Alpine.js ne sera pas declare comme dependance publique.

Comportements a migrer (US planifiees dans BACKLOG.md) :

- BKL-005-1 toasts flash (`flash_messages.html.twig`) — DONE (lumine-toast, commit sur feat/b5-01).
- BKL-005-2 modal de confirmation delete (`confirm_delete_modal.html.twig` + dispatchers edit/show/table) — lumine-confirm-modal.
- BKL-005-3 dark mode + sidebar mobile (`layout.html.twig`, `sidebar.html.twig`) — lumine-layout.
- BKL-005-4 section collapsible (`_section.html.twig`) — lumine-collapsible.

Consequences :

- `docs/assets.md` documente uniquement Stimulus comme couche JS comportementale;
- les consommateurs du bundle peuvent etendre ou surcharger les controllers Stimulus;
- suppression de la balise `<script src="..." defer>` Alpine dans `layout.html.twig` apres B5-04.

## DEC-007 - Les anciens backlogs deviennent historiques

Statut : accepted

Contexte : `BACKLOG.md`, `docs/internal/archive/BACKLOG-BUNDLE.md`, `docs/internal/archive/BACKLOG-DEMO.md` et `docs/internal/archive/Backlog.html` melangeaient historique, roadmap et etat courant, avec des contradictions.

Decision : utiliser les fichiers racine suivants comme sources courantes :

- `BACKLOG.md` pour les taches actionnables;
- `ROADMAP.md` pour les jalons;
- `DECISIONS.md` pour les decisions;
- `RELEASE_CHECKLIST.md` pour les gates release.

Consequences :

- les anciens fichiers doivent etre marques comme archives;
- les agents et contributeurs doivent lire les nouveaux fichiers avant implementation.

## DEC-008 - La demo app est un contrat d'integration

Statut : accepted

Contexte : l'app `app/` utilise la majorite des features avancees et sert deja de banc de test fonctionnel.

Decision : traiter la demo app comme reference d'integration maintenue, pas comme code jetable.

Consequences :

- les features majeures doivent etre montrees dans la demo quand c'est pertinent;
- les regressions demo doivent etre couvertes par tests ou checklist;
- les raccourcis pedagogiques doivent etre documentes.

## DEC-009 - L'API publique doit etre explicitement classee avant stabilisation

Statut : accepted

Contexte : `AbstractResource`, fields, filters, actions, dashboards, navigation, relation managers, route names et templates sont deja utilisables par les applications.

Decision : documenter ce qui est stable, extensible, experimental ou interne avant une release stabilisee.

Consequences :

- pas de promesse BC implicite sur des classes non classees;
- la documentation API devient bloquante pour release;
- les changements de signatures publiques doivent etre evalues comme BC breaks.

## DEC-010 - `findDataCollection()` utilise l'alias Doctrine `e`

Statut : accepted

Contexte : le tri, la recherche, les filtres, le count et l'export superposent leur logique sur le `QueryBuilder` retourne par la resource.

Decision : `findDataCollection()` doit retourner un `QueryBuilder` dont l'alias racine exploitable est `e`.

Consequences :

- API simple et previsible;
- obligation fragile si elle n'est pas documentee;
- des tests doivent couvrir le cas d'une resource custom.

## DEC-011 - Les IDs string/UUID ne sont pas encore supportes par les routes generees

Statut : proposed

Contexte : `findDataItem()` accepte `int|string`, mais les routes show/edit/delete/restore/relation/modal imposent actuellement `\d+`.

Decision proposee : documenter la limite numerique pour la prochaine release, ou ouvrir explicitement les requirements aux IDs string avec tests.

Consequences :

- tant que non tranche, la promesse d'API sur les IDs est ambigue;
- le choix impacte routes, tests, docs et compatibilite.

## DEC-012 - XLSX export reste optionnel

Statut : accepted

Contexte : le code detecte `PhpOffice\PhpSpreadsheet\Spreadsheet` a runtime et expose `lumine_xlsx_available`.

Decision : conserver XLSX comme fonctionnalite optionnelle, avec `phpoffice/phpspreadsheet` declare en `suggest` et documente.

Consequences :

- le bundle reste plus leger par defaut;
- l'UI doit masquer ou refuser proprement XLSX si la dependance manque;
- tests requis pour le comportement sans dependance.

## DEC-013 - L'autorisation export reutilise `canShow()`

Statut : accepted

Contexte : l'export reutilise actuellement `canShow()` comme permission resource-level.

Decision : documenter `canShow()` comme permission de lecture resource-level reutilisee par l'export pour la prochaine release courte. Evaluer un hook dedie `canExport()` seulement si un besoin concret apparait.

Consequences :

- `docs/security.md`, `docs/resources.md` et `docs/actions.md` documentent cette equivalence;
- les tests d'autorisation export doivent rester couverts;
- les applications qui doivent filtrer des lignes exportees par utilisateur doivent le faire dans `findDataCollection()` ou dans une restriction Doctrine.

## DEC-014 - Les modal actions ont une autorisation autonome

Statut : accepted

Contexte : les modal actions ont leur propre role requis, mais ne reutilisent pas automatiquement les hooks record-level.

Decision : traiter les modal actions comme permissions autonomes tant qu'une API d'intention n'existe pas.

Consequences :

- `docs/security.md`, `docs/resources.md` et `docs/actions.md` doivent rester explicites sur l'absence d'appel automatique a `canEditRecord()` ou aux autres hooks record-level CRUD;
- les utilisateurs doivent proteger chaque modal action sensible par role, logique dans le handler ou methode de domaine;
- une API future pourra introduire des modal actions `read`/`write`/`delete`.

## DEC-015 - Supporter Doctrine ORM 2.17+ et 3.x pour l'adoption Symfony 6.4

Statut : accepted

Contexte : Symfony 6.4 est encore largement utilise dans des applications existantes, dont beaucoup sont restees sur Doctrine ORM 2. Le bundle doit viser l'adoption large Symfony 6.4, pas seulement les applications Symfony 6.4 deja migrees vers ORM 3.

Decision : declarer `doctrine/orm:^2.17 || ^3.0` dans le bundle et dans l'app de demo. `^2.17` est le plancher coherent avec DoctrineBundle recent, qui exclut ORM `<2.17`.

Consequences :

- README et docs doivent annoncer Doctrine ORM 2.17+ ou 3.x;
- CI doit tester les deux lignes Doctrine ORM;
- les nouveaux changements Doctrine doivent rester compatibles ORM 2.17+ et ORM 3.x ou annoncer explicitement un BC break.

## DEC-016 - Detecter l'alias racine Doctrine au lieu d'imposer `e`

Statut : proposed

Contexte : `findDataCollection()` impose aujourd'hui l'alias racine `e` parce que le bundle ajoute ensuite recherche, tri, filtres, soft delete, count et export sur le `QueryBuilder`. Cette contrainte est simple mais pas idiomatique pour les applications Doctrine, qui utilisent souvent des alias metier.

Decision proposee : remplacer l'obligation publique d'alias `e` par une detection de l'alias racine via `QueryBuilder::getRootAliases()`. Comme le bundle n'a pas encore de base utilisateur stabilisee, aucune compatibilite specifique avec l'ancien contrat `e` n'est necessaire au-dela du fait que `e` reste naturellement accepte comme n'importe quel alias racine Doctrine valide.

Consequences :

- les resources custom pourront retourner `createQueryBuilder('product')` sans casser les comportements de liste/export;
- les filtres integres devront recevoir ou resoudre l'alias racine detecte;
- une exception claire devra couvrir les query builders sans alias racine exploitable;
- `docs/public-api.md` devra etre mise a jour quand BKL-027 sera implementee.

## DEC-017 - Rendre le bundle agnostique de l'ORM (DataProvider abstraction)

Statut : accepted

Contexte : le bundle est aujourd'hui couplé à Doctrine ORM via `EntityManagerInterface`, `QueryBuilder` et `ClassMetadata` dans ~33 fichiers (filtres, `AbstractResource`, `ResourceListComponent`, `AdminController`, widgets, bulk/modal actions, relation managers). Ce couplage empêche toute application utilisant Doctrine ODM, MongoDB natif, un event stream ou tout autre source de données de consommer le bundle.

Decision :

1. Introduire `DataProviderInterface` — remplace `EntityManagerInterface` pour lire, écrire et supprimer des records. Le bundle livrera une implémentation `DoctrineOrmDataProvider` par défaut, conditionnelle à `class_exists(EntityManagerInterface::class)`.
2. Introduire `DataQueryInterface` — objet critères neutre (champs, opérateurs, valeurs, tri, pagination) transmis aux filtres et à la couche de récupération. Remplace `QueryBuilder` comme monnaie d'échange public. Les filtres passent de `apply(QueryBuilder $qb)` à `apply(DataQueryInterface $query)`. L'implémentation Doctrine wrappera un vrai `QueryBuilder`.
3. Introduire `ResourceMetadataInterface` — abstrait les 19 appels `getClassMetadata()` (noms de champs, nullable, associations, identifiants). L'implémentation Doctrine délèguera à `ClassMetadata`.
4. Déplacer `doctrine/orm` et `doctrine/doctrine-bundle` de `require` vers `suggest` dans `composer.json`. L'implémentation Doctrine reste livrée dans le bundle mais chargée conditionnellement.

Sequence de livraison : BKL-213 (ADR + interfaces) → BKL-214 (filtres) → BKL-215 (AbstractResource + ResourceListComponent + AdminController) → BKL-216 (widgets/BulkAction/ModalAction) → BKL-217 (composer + loadExtension conditionnel) → BKL-218 (tests + doc).

Consequences :

- les applications Doctrine ORM existantes ne changent rien — `DoctrineOrmDataProvider` est l'implémentation par défaut et le comportement est préservé à l'identique;
- les applications avec une autre source de données fournissent leurs propres implémentations des trois interfaces via l'autoconfiguration Symfony;
- le bundle n'étant pas encore releasé, la nouvelle signature `FilterInterface::apply(DataQueryInterface $query)` est directement le contrat public stable — aucune période de dépréciation requise;
- les tests existants restent sur Doctrine (implémentation de référence) et couvrent implicitement `DoctrineOrmDataProvider`.

## DEC-018 - Rendre les widgets du dashboard extensibles via `getTemplate()`

Statut : accepted

Contexte : aujourd'hui `dashboard.html.twig` résout le template d'un widget par convention de nommage hardcodée (`@LumineAdmin/components/widgets/{{ widget.type }}.html.twig`). Implémenter un widget custom oblige l'application à surcharger un template du bundle. De plus, la résolution des données se fait via `method_exists($widget, 'resolveCallable')` (duck typing), ce qui est fragile et non documenté.

Decision :

1. Ajouter `getTemplate(): string` à `WidgetInterface` — chaque widget déclare son propre chemin de template Twig. Les widgets built-in retournent `@LumineAdmin/components/widgets/<type>.html.twig`. Un widget applicatif retourne n'importe quel chemin valide.
2. Modifier `dashboard.html.twig` pour utiliser `{{ include(widget.template) }}` au lieu de la convention de nommage actuelle.
3. Introduire `ResolvableWidgetInterface extends WidgetInterface` avec `resolve(EntityManagerInterface $em, ?DashboardFilters $filters): void` — remplace le duck typing `method_exists()` dans `AdminController`.

Note (scope BKL-220) : l'injection de services dans les widgets via le container est intentionnellement exclue de BKL-219 — les widgets restent des plain objects instanciés dans `configureWidgets()`. L'injection de services (class-string + factory) est traitée séparément en BKL-220.

Consequences :

- BKL-219 est un breaking change mineur : toute implémentation de `WidgetInterface` hors du bundle devra ajouter `getTemplate()`. Le bundle n'étant pas encore releasé publiquement, aucune dépréciation n'est requise.
- Les widgets built-in (`StatsCard`, `BarChart`, `LineChart`, `PieChart`, `AbstractTableWidget`) gagnent `getTemplate()` et restent rétrocompatibles en comportement.
- Un widget applicatif peut pointer vers `templates/widgets/my_custom.html.twig` sans surcharge de template bundle.
- `ResolvableWidgetInterface` remplace `method_exists` et rend le contrat d'extension explicite dans la PHPDoc.
