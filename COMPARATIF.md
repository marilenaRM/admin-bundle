# Comparatif AdminBundle vs EasyAdmin / API Platform / Filament / React Admin

> Analyse au 30 juin 2026
> Source AdminBundle : audit du code réel (`src/`, `config/`, `templates/`, `assets/`, `tests/`).
> Sources concurrents : documentation officielle et changelogs 2025-2026.

L'« AdminBundle » désigne ici **`sensiolabs/lumine-admin-bundle`** (LumineAdminBundle), bundle Symfony 6.4/7.x, PHP 8.3+, générant un CRUD auto-discovery à partir de classes Resource annotées, rendu côté serveur avec Symfony UX (Turbo, Stimulus, LiveComponent) et Tailwind CSS v4.

---

## 1. Vue d'ensemble

| Catégorie | **LumineAdminBundle**                      | EasyAdmin 5 | API Platform 3 (Admin) | Filament 3 | React Admin 5 |
|---|--------------------------------------------|---|---|---|---|
| Framework hôte | Symfony 6.4/7.x                            | Symfony 6.4/7.x | Symfony (API) + SPA React | Laravel | Agnostique (n'importe quelle API) |
| Langage | PHP 8.2+                                   | PHP 8.2+ | PHP (back) + TS/React (front) | PHP 8.2+ | TypeScript/React |
| Rendu UI | Server-side (Twig + Symfony UX)            | Server-side (Twig + Bootstrap 5) | SPA cliente (React + MUI) | Server-side (Livewire + Alpine) | SPA cliente (React + MUI) |
| Stack CSS/JS | Tailwind v4 + Turbo/Stimulus/LiveComponent | Bootstrap 5 + Stimulus | Material UI | Tailwind + Alpine + Livewire | Material UI |
| Configuration | Classes Resource PHP + attributs           | Classes CRUD PHP + attributs | Annotations API Platform → guesser | Classes Resource PHP | Composants React JSX |
| Couplage front/back | Fort (monolithe Symfony)                   | Fort (monolithe Symfony) | Découplé (API-first) | Fort (monolithe Laravel) | Découplé (API-first) |
| Modèle de licence | MIT (open source)                          | MIT | MIT (Enterprise payant) | MIT (plugins payants) | MIT + **Enterprise payant** |
| Maturité / écosystème | Jeune, en construction                     | Mature, large | Mature | Très large (marketplace) | Très large |

---

## 2. LumineAdminBundle — Analyse détaillée

### 2.1 Architecture & intégration

- **`AbstractBundle`** moderne (`src/LumineAdminBundle.php`) : `configure()` (TreeBuilder via `DefinitionConfigurator`), `prependExtension()` (wiring auto de `translator`, `asset_mapper`, `twig form_themes`, `stimulus controller_paths`), `loadExtension()` avec chargement conditionnel (`class_exists`) des services optionnels (Maker, Mercure, AuditLog, DataCollector profiler).
- **Auto-discovery** par `registerForAutoconfiguration()` sur 3 classes de base : `AbstractResource` (tag `lumine_admin.resource`), `AbstractDashboard`, `AbstractAdminPage`.
- **Routing dynamique** : `AdminRouteLoader` (service `type: service`) génère toutes les routes à partir de `route_prefix`.
- **Configuration** : `title`, `route_prefix`, `primary_color` (palette Tailwind validée par regex), `dark_mode`, `locales`, `security` (guard_role/logout_route), `events` (toggles create/update/delete/replicate), `impersonation`, `audit_log` (entity_class).
- **Registries** : `ResourceRegistry`, `DashboardRegistry`, `AdminPageRegistry`.

### 2.2 Ressources & CRUD

- `AbstractResource` : `getEntityClass()`, `configureFields()`, `configureActions()` abstraits ; ~40 hooks `configure*()` surchargeables (filtres, infolist, tabs de table, groupes de table, bulk/row/modal actions, action groups, relation managers, list widgets, form options par opération).
- **ORM-agnosticisme** : `DataProviderInterface` / `DataQueryInterface` / `ResourceMetadataInterface` (BKL-213→218) découplent le bundle de Doctrine ORM. `doctrine/orm` est optionnel : une resource peut utiliser un provider custom (DTO, API externe, in-memory) via un service `DataProviderInterface` déclaré dans `services.yaml`. Implémentation Doctrine incluse (`DoctrineOrmDataProvider`, `DoctrineResourceMetadata`). Les widgets dashboard (`AbstractChartWidget`, `StatsCard`, `AbstractTableWidget`) restent couplés à `EntityManagerInterface` (migration partielle).
- Génération list / new / edit / delete / show pilotée par `AdminController`.
- `buildFilteredQueryBuilder()` : recherche LIKE multi-champs, jointures relationnelles auto (`rel_*`), tri (y compris champs relationnels `relation.field`), filtres, table-tabs query callback, exclusion soft-delete.
- Identité d'entité personnalisable (`getEntityIdentifier()`, slug via `findDataItem()`), label intelligent (`__toString` → name/title/label/number/code/reference/email).
- **Temps réel** : `poll(intervalMs)` (≥5000ms) OU `mercure(...topics)` (exclusifs) ; `reorderable(field)` drag-and-drop ; `inlineModal()` CRUD en dialog ; `setBadge(callable)` compteur live sur le lien sidebar.

### 2.3 Champs (`src/Field/`)

~30 fields : Text, Email, Textarea, Number, Money, Boolean, Date, DateTime, Time, Choice, Enum, Relation, OneToMany, Collection, File, Image, Media, RichText, Color, Password, Tags, Range, Slug, KeyValue, Repeater, Builder (blocs configurables), Callout. Layout : Section, Tabs/Tab, Wizard/Step, StackedColumn.
Capacités via **interfaces dédiées + traits** (pattern systématique, jamais `method_exists`) : `GroupableFieldInterface`, `ToggleableFieldInterface`, `CopyableFieldInterface`, `StackedColumnInterface`, `SummarizableFieldTrait`, `ReactiveFieldTrait`, **`SecuredFieldInterface`** (permission `string|Expression` par champ). Setters fluent en `with*`/`set*`. Visibilité : `hideOnIndex()`, `hideOnForm()`, `onlyOnDetail()`, `readOnlyWhen()`, **`setPermission()`**.

### 2.4 Infolists (`src/Infolist/`)

Vue détail read-only dédiée (pattern inspiré de Filament) : `Infolist`, `Section`, entries Text/Badge/Icon/Image/Media/RichText/KeyValue/Repeatable/Table, `SafeUrl`, `ColorPalette`, rendu par `InfolistRenderer`.

### 2.5 Filtres (`src/Filter/`)

Text, Boolean, Ternary, Select, Entity, NumberRange, DateRange, et **`QueryBuilderFilter`** opt-in (règles whitelistées text/bool/number/date/relation combinées en AND/OR). Layout Inline ou panneau. Immutabilité (`withAlias()`/`withField()` clone). Persistance URL via LiveComponent.

### 2.6 Actions (`src/Action/`)

CRUD (Create/Edit/Delete/Show/ForceDelete), Export, Import, **BulkAction** (callable + BulkDelete/BulkForceDelete, sélection avec CSRF), **RowAction** (route + params), **ModalAction** (form en Turbo Frame + callable, hooks `validateUsing`/`before`/`after` transactionnels, `skipRecordPermissionCheck()`), **ReplicateAction** (clone + reset ID + associations + events), **LinkAction** (externe), **ActionGroup** (dropdown avec `requiredRole`). Interfaces de capacité : Conditional (`visibleWhen`/`disabledWhen`/`requiresConfirmation`), Badge, Tooltip, Color, Shortcut (raccourcis clavier), Placeable, Lifecycle. **`requireRole(string|Expression)`** par action — accepte un rôle string ou une expression Symfony Security (`is_granted(...) and user.getTeam() == subject.getTeam()`).

### 2.7 Navigation & Dashboards

- `configureNavigation()` : **`NavigationGroup`** (collapsible, ouverture/fermeture au clic, état persisté), `NavigationLink` (externe), **`NavigationDashboard`** (référencer un autre dashboard par FQCN dans la sidebar), `NavigationSeparator` ; catch-all des ressources non groupées.
- **Multi-dashboards** (`#[AsDashboard]`, BKL-186) : plusieurs dashboards par domaine, `requiredRole`, `default`, slug. `NavigationDashboard` permet d'exposer un dashboard lié dans la sidebar d'un autre.
- Widgets : `StatsCard`, `PieChart`/`LineChart`/`BarChart` (Chart.js v4 via AssetMapper), `AbstractTableWidget`, filtres de dashboard partagés (`DashboardFilters`), `configureListWidgets()` filter-aware sur la liste.
- **Pages custom** : `#[AsAdminPage]` / `AbstractAdminPage` (route, groupe, rôle).

### 2.8 Permissions & sécurité

- **Voter priorisé** `ResourcePermissionVoter` + enum `AdminPermission` (List/View/Create/Edit/Delete/Restore/ForceDelete/Export/Import/Replicate) + `AdminAuthorizationSubject` (resource + record).
- 4 niveaux : guard global (`guard_role`) → resource-level (`canCreate/canEdit/canDelete/canShow`, retournent `bool|string|Expression`) → **record-level** (`canEditRecord/canDeleteRecord/canShowRecord/canForceDeleteRecord`) → **field-level** (`SecuredFieldInterface::setPermission(string|Expression)`).
- **Expressions Symfony Security** acceptées partout où un rôle est attendu (`requireRole`, `setPermission`, navigation `setPermission`) : `is_granted('ROLE_HR') and user.isDepartmentHead()`.
- Ordre canonique resource → fetch entité → record (évite l'oracle IDOR). `RelationManager` protégé contre IDOR (scope via inversedBy).
- **`#[AdminAction]`** (BKL-224) : annoter n'importe quelle méthode d'un controller applicatif existant pour l'exposer dans le layout admin (sidebar, breadcrumb, guard) sans étendre `AbstractAdminPage`.

### 2.9 Frontend & UX

~32 contrôleurs Stimulus (tous testés Vitest) : dropdown, tabs, wizard, modal_action/modal_crud, reactive_form, autocomplete, builder, bulk, collection, repeater, slug, dirty_form, form_guard, table_columns, reorder, rich_text, tags, media_upload, password, shortcuts, toast/notifications, row_link, clipboard, collapsible, toggle, chart, confirm_modal, layout. Accessibilité soignée : ARIA (`aria-modal`, `aria-current`, live regions), `inert` sidebar fermée, respect `prefers-reduced-motion`. Dark mode persisté localStorage. LiveComponent pour live search / filtres / tabs.

### 2.10 Autres

- **Soft delete** : `SoftDeletableInterface` OU détection auto propriété `deletedAt` nullable, toggle « Show deleted », Restore par ligne, ForceDelete.
- **Export** : CSV natif + Excel `.xlsx` (si `phpoffice/phpspreadsheet`), filtres actifs appliqués, anti-injection de formule. **Import** (`ImportService`/`ImportAction`).
- **Relations** : `RelationField`, `OneToManyField`, `AbstractRelationManager` (CRUD lié depuis la page détail, page dédiée optionnelle).
- **i18n** : EN + FR bundlés, `AdminLocaleListener`, `LocaleController`, `enabled_locales`.
- **Notifications** : service + stockage session + UI toast.
- **Profiler** : `AdminDataCollector` (panneau WebProfiler).
- **Maker** : `make:admin:resource` interactif (autocomplete entité, toggle delete, prompt rôle, détection champs via ClassMetadata).
- **Événements** : Before/After Create/Update/Delete/Replicate ; `MercureResourceSubscriber` ; `AuditLogSubscriber` opt-in.
- **Tests** : sandbox `app/`, ~216 fichiers PHPUnit (Unit/Functional/Component), couverture lignes ≥80 % (PCOV), tests JS Vitest+JSDOM, e2e Playwright. ~297 références backlog (BKL).

---

## 3. Comparatif par dimension

### 3.1 Architecture & intégration Symfony

| | Lumine | EasyAdmin 5 | API Platform Admin | Filament 3 | React Admin 5 |
|---|---|---|---|---|---|
| Idiomatique Symfony | ✅ AbstractBundle, voters, UX | ✅ Référence Symfony | 🟡 back Symfony, front découplé | ❌ Laravel | ❌ agnostique |
| Découplage front/back | ❌ monolithe | ❌ monolithe | ✅ API-first | ❌ monolithe | ✅ API-first |
| Auto-discovery ressources | ✅ tag DI | ✅ | ✅ (guesser API) | ✅ | 🟡 (déclaratif JSX) |
| Actions controller existant | ✅ `#[AdminAction]` | ✅ `#[AdminRoute]` | 🟡 | 🟡 | 🟡 |
| Expressions Security | ✅ `string\|Expression` partout | ✅ | 🟡 (access_control) | ❌ | 🟡 (Enterprise) |

Lumine et EasyAdmin 5 partagent la même philosophie « monolithe Symfony server-rendered » et atteignent désormais une parité fonctionnelle sur les nouvelles fonctionnalités EA5 (field-level permissions, `#[AdminAction]`, expressions Security). API Platform/React Admin imposent une SPA découplée (idéal API-first, plus lourd pour un simple back-office). Filament est l'équivalent Laravel.

### 3.2 Champs & formulaires

EasyAdmin et Filament ont les catalogues de champs les plus larges et matures. Lumine est déjà très complet (~30 fields + layouts Section/Tabs/Wizard + Builder/Repeater/KeyValue/Media), au niveau ou au-dessus d'EasyAdmin sur certains points (Wizard multi-step natif, Builder de blocs, Infolists). React Admin/API Platform « devinent » les inputs depuis la doc API (rapide mais moins de contrôle fin sans code React).

### 3.3 Filtres & recherche

- **Lumine** : 8 types + QueryBuilderFilter AND/OR whitelisté + global search cross-resource (LiveComponent). Persistance URL.
- **EasyAdmin** : filtres auto-typés selon la propriété, custom filters.
- **Filament** : filtres riches, ternary, query scopes.
- **React Admin** : filtres puissants côté client/serveur, filtre « always show all » (v5).
- **API Platform** : filtres dérivés des filters API Platform (Search/Date/Range…).

### 3.4 Actions

Lumine couvre tout le spectre : CRUD, Bulk (CSRF), Row, Modal (Turbo Frame + hooks transactionnels), Replicate, Link, ActionGroup, conditional/visible/confirm, raccourcis clavier. Filament est la référence en richesse d'actions (notifications, wizards d'action, bulk). EasyAdmin couvre CRUD/batch/custom mais sans modal-form natif aussi intégré. React Admin gère bulk + custom via composants.

### 3.5 Permissions & sécurité

- **Lumine** : voters Symfony priorisés, 10 permissions enum, record-level complet, **field-level** (`setPermission(string|Expression)` sur tout field), **expressions Symfony Security** acceptées partout, anti-IDOR. Pas de multi-tenancy natif.
- **EasyAdmin 5** : `setPermission`/`setEntityPermission`, voters, field-level, expressions Security, `#[AdminRoute]` sur tout controller. Parité fonctionnelle avec Lumine sur ces points.
- **Filament** : policies Laravel + **multi-tenancy out of the box** (scoping auto), plugin Shield (RBAC UI). Le plus complet.
- **React Admin** : RBAC (Enterprise, payant), `canAccess()` granulaire pages/champs/boutons.
- **API Platform** : sécurité au niveau ressource/opération (expressions), héritée de l'API.

Filament domine (multi-tenant natif). **Lumine atteint la parité EasyAdmin 5** sur les permissions (field-level + expressions) ; les deux restent sans multi-tenancy natif.

### 3.6 Frontend & UX

- **Lumine** : Tailwind v4 + Symfony UX (Turbo/Stimulus/LiveComponent), 32 contrôleurs testés, ARIA/reduced-motion soignés, dark mode. Server-rendered sans build JS opaque (AssetMapper).
- **EasyAdmin** : Bootstrap 5 + Stimulus, mature mais visuellement plus « classique ».
- **Filament** : Tailwind + Livewire + Alpine, UI très léchée, design system riche.
- **React Admin / API Platform** : Material UI, SPA fluide, mais nécessite build front et compétences React.

Lumine se distingue par l'usage **complet et idiomatique de Symfony UX** là où EasyAdmin reste sur Bootstrap.

### 3.7 Navigation & dashboards

- **Lumine** : multi-dashboards par domaine (rôle, default), widgets Chart.js + StatsCard + table, filtres partagés, pages custom, groupes/séparateurs/liens externes, badges live.
- **EasyAdmin** : dashboard unique (menu principal), widgets via templates custom.
- **Filament** : dashboards + widgets (stats, charts, tables) très riches, plugins.
- **React Admin** : dashboard custom (composant React).

Le **multi-dashboard par domaine métier** de Lumine est un différenciateur vs EasyAdmin.

### 3.8 Relations & CRUD imbriqué

- **Lumine** : `RelationField`, `OneToManyField`, `AbstractRelationManager` (CRUD lié + page dédiée), anti-IDOR.
- **Filament** : **Relation Managers** = référence du marché (attach/detach/associate/dissociate/edit inline).
- **EasyAdmin** : associations via fields, pas de relation manager dédié aussi abouti.
- **React Admin** : `<ReferenceManyField>`, edition inline.

Lumine s'inspire clairement de Filament ici ; Filament reste plus complet (attach/detach pivot).

### 3.9 i18n & accessibilité

Lumine : EN/FR bundlés, locale switcher, et un **vrai effort ARIA/WCAG** (aria-modal, live regions, inert, reduced-motion) rarement aussi explicite chez les concurrents. EasyAdmin : nombreuses traductions communautaires. Filament/React Admin : i18n large via packages. Sur l'accessibilité documentée dans le code, Lumine est en avance.

### 3.10 Testing & DX

- **Lumine** : sandbox app, ~216 fichiers PHPUnit (≥80 % lignes), Vitest/JSDOM sur tous les contrôleurs Stimulus, Playwright e2e, PHPStan. DX : Maker interactif, backlog/decisions/roadmap structurés.
- **EasyAdmin** : WebTestCase, doc mature.
- **Filament** : helpers de test Livewire/Pest excellents, DX best-in-class (générateurs).
- **React Admin** : tests front (Jest/RTL), Storybook.

Lumine a une **discipline de test inhabituelle pour un bundle jeune** (front + back + e2e).

### 3.11 Extensibilité & écosystème

- **Lumine** : extensible (interfaces/traits, events, voters, hooks), mais **écosystème naissant**, pas de marketplace de plugins.
- **EasyAdmin** : extensions communautaires, large adoption Symfony.
- **Filament** : **marketplace massive** de plugins/thèmes (le plus gros atout).
- **React Admin** : 58+ data providers, modules Enterprise, énorme communauté.
- **API Platform** : écosystème API Platform complet.

---

## 4. Matrice de positionnement

| Fonctionnalité | Lumine | EasyAdmin 5 | API Platform | Filament 3 | React Admin 5 |
|---|---|---|---|---|---|
| CRUD auto-généré | ✅ | ✅ | ✅ | ✅ | ✅ |
| Live search debounced | ✅ (LiveComponent) | 🟡 | ✅ | ✅ | ✅ |
| Catalogue de champs riche | ✅ (~30) | ✅ | 🟡 (guesser) | ✅ | ✅ |
| Infolists (vue détail dédiée) | ✅ | 🟡 (detail page) | 🟡 | ✅ | 🟡 |
| Form layout Tabs/Wizard | ✅ | 🟡 (tabs) | ❌ | ✅ | 🟡 |
| Builder de blocs / Repeater | ✅ | ❌ | ❌ | ✅ | 🟡 |
| Filtres avancés (AND/OR whitelist) | ✅ | 🟡 | 🟡 | ✅ | ✅ |
| Global search cross-resource | ✅ | ❌ | ❌ | ✅ (global search) | 🟡 |
| Bulk actions (CSRF) | ✅ | ✅ | 🟡 | ✅ | ✅ |
| Modal actions (form) | ✅ | 🟡 | 🟡 | ✅ | ✅ |
| Replicate / Clone | ✅ | 🟡 | ❌ | ✅ | 🟡 |
| Relation managers (CRUD imbriqué) | ✅ | 🟡 | 🟡 | ✅ (référence) | ✅ |
| Permissions record-level | ✅ | ✅ | 🟡 | ✅ | ✅ (Enterprise) |
| Permissions field-level | ✅ `setPermission()` | ✅ `setPermission()` | ❌ | ✅ | 🟡 |
| Expressions Symfony Security | ✅ partout | ✅ | 🟡 (access_control) | ❌ | 🟡 (Enterprise) |
| Action sur controller existant | ✅ `#[AdminAction]` | ✅ `#[AdminRoute]` | 🟡 | 🟡 | 🟡 |
| Groupes navigation collapsibles | ✅ | 🟡 | ❌ | ✅ | 🟡 |
| Multi-tenancy natif | ❌ | ❌ | 🟡 | ✅ | 🟡 |
| Soft delete + restore | ✅ | ❌ (manuel) | ❌ | ✅ (Laravel) | 🟡 |
| Export CSV/Excel | ✅ | 🟡 (CSV) | 🟡 | ✅ | ✅ |
| Import | ✅ | ❌ | ❌ | ✅ (plugins) | 🟡 |
| Temps réel (Mercure/poll) | ✅ | ❌ | 🟡 (Mercure) | 🟡 (poll) | 🟡 |
| Drag & drop reorder | ✅ | ❌ | ❌ | ✅ | ✅ |
| Multi-dashboards par domaine | ✅ | ❌ | ❌ | ✅ (multi-panel) | 🟡 |
| Charts widgets | ✅ (Chart.js) | 🟡 | 🟡 | ✅ | ✅ |
| Audit log | ✅ (opt-in) | ❌ | 🟡 | 🟡 (plugins) | 🟡 |
| Impersonation | ✅ (opt-in) | 🟡 (Symfony) | 🟡 | ✅ | 🟡 |
| Raccourcis clavier | ✅ | ❌ | 🟡 | 🟡 | 🟡 |
| Accessibilité ARIA explicite | ✅ | 🟡 | 🟡 | 🟡 | ✅ |
| Dark mode | ✅ | 🟡 | ✅ | ✅ | ✅ |
| Maker / scaffolding | ✅ (interactif) | ✅ | ✅ (guesser) | ✅ (best) | 🟡 |
| Marketplace plugins | ❌ | 🟡 | 🟡 | ✅ (massive) | ✅ |
| Data provider ORM-agnostique | 🟡 (interface stable, widgets encore Doctrine) | ❌ | ✅ (agnostique natif) | ❌ (Eloquent) | ✅ (58+ providers) |
| Découplage SPA (API-first) | ❌ | ❌ | ✅ | ❌ | ✅ |

Légende : ✅ natif/complet · 🟡 partiel/via extension/manuel · ❌ absent.

---

## 5. Points forts distinctifs du LumineAdminBundle

1. **Symfony UX de bout en bout** : seul à exploiter pleinement Turbo + Stimulus + LiveComponent + Tailwind v4 sans build opaque (AssetMapper). EasyAdmin 5 reste sur Bootstrap.
2. **Richesse fonctionnelle inhabituelle pour un bundle jeune** : Infolists, Wizard, Builder de blocs, multi-dashboards, groupes de navigation collapsibles, soft-delete auto-détecté, temps réel (Mercure/poll), reorder, import/export Excel, audit log, impersonation, raccourcis clavier — un périmètre proche de Filament, côté Symfony.
3. **Sécurité en profondeur** : voters priorisés, 10 permissions, record-level, **field-level** (`setPermission(string|Expression)` sur tout field), **expressions Symfony Security partout**, anti-IDOR, anti-oracle dans les relation managers — parité ou supériorité EasyAdmin 5 sur tous les axes sécurité.
4. **Accessibilité traitée comme un invariant** : ARIA, `inert`, `prefers-reduced-motion`, live regions câblés et testés.
5. **Discipline d'ingénierie** : ~216 tests PHPUnit (≥80 %), Vitest sur 32 contrôleurs, Playwright e2e, PHPStan, gouvernance (BACKLOG/DECISIONS/ROADMAP), pattern d'API stable (interfaces de capacité + setters `with*`).
6. **Multi-dashboards par domaine métier**, **global search cross-resource**, **`#[AdminAction]`** sur tout controller applicatif : différenciateurs nets face à EasyAdmin 5 (qui rattrape EA4 sur le routing mais reste sans multi-dashboard ni global search).

---

## 6. Lacunes & axes d'amélioration

1. **Pas de multi-tenancy natif** — Filament en fait un argument central ; à considérer si cible SaaS.
2. **Écosystème / marketplace inexistant** — pas de plugins tiers, thèmes, ni communauté (vs Filament/React Admin).
3. **Pas d'option SPA/API-first** — non adapté si le besoin est un back-office découplé consommant une API (terrain d'API Platform/React Admin).
4. **Maturité & adoption** — jeune, API publique encore en stabilisation (cf. ROADMAP « avant toute stabilisation d'API »), pas de track record production large.
5. **Couplage Doctrine ORM résiduel** — `DataProviderInterface` / `DataQueryInterface` / `ResourceMetadataInterface` livrées (BKL-213→218) ; `doctrine/orm` est optionnel ; une resource peut s'appuyer sur un provider custom (API externe, DTO in-memory, etc.). Reste couplé Doctrine : `AbstractChartWidget`, `AbstractTableWidget`, `StatsCard`, `ResolvableWidgetInterface` et `NavigationResolver` injectent encore `EntityManagerInterface` directement (périmètre non couvert par BKL-216).
6. **Documentation publique** encore en cours de consolidation (jalon M2 ROADMAP).

---

## 7. Verdict

**Positionnement : « le Filament du monde Symfony, server-rendered et idiomatique ».**

Le LumineAdminBundle vise — et atteint sur le plan fonctionnel — un périmètre proche de **Filament 3**, mais dans l'écosystème **Symfony**, là où **EasyAdmin 5** reste plus conservateur (Bootstrap, dashboard unique, moins de fonctionnalités avancées). Avec la livraison de BKL-223/224/225, Lumine atteint la **parité complète EasyAdmin 5** sur les trois nouveautés de cette version (field-level permissions, `#[AdminAction]` sur tout controller, expressions Symfony Security) — et maintient des avantages nets : multi-dashboards par domaine, global search cross-resource, groupes collapsibles, Infolists, Wizard, Mercure/poll temps réel, soft-delete auto-détecté, Builder de blocs, import, audit log.

Pour une équipe Symfony qui veut un back-office riche, server-rendered, sans SPA ni build front complexe, Lumine offre **significativement plus qu'EasyAdmin 5** avec une **qualité d'ingénierie et une accessibilité supérieures**.

Recommandations de choix :

- **Back-office Symfony riche, monolithe, server-rendered** → **Lumine** (si l'on accepte sa jeunesse) ou **EasyAdmin 5** (si maturité/écosystème priment).
- **SaaS multi-tenant, marketplace de plugins** → **Filament** (Laravel) reste devant.
- **Back-office découplé d'une API existante** → **API Platform Admin** ou **React Admin**.
- **Front 100 % React, agnostique du back** → **React Admin**.

Le principal frein de Lumine n'est pas technique mais **l'adoption et l'écosystème** : sur le plan des fonctionnalités et de la rigueur, il soutient déjà la comparaison avec les leaders, et dépasse EasyAdmin 5 sur les fonctionnalités avancées.

---

### Sources concurrents

- [EasyAdmin 5 Documentation](https://symfony.com/bundles/EasyAdminBundle/current/index.html), [Security](https://symfony.com/bundles/EasyAdminBundle/current/security.html), [Filters](https://symfony.com/bundles/EasyAdminBundle/current/filters.html), [Actions](https://symfony.com/bundles/EasyAdminBundle/current/actions.html), [CHANGELOG 5.x](https://github.com/EasyCorp/EasyAdminBundle/blob/5.x/CHANGELOG.md)
- [Filament — Multi-tenancy](https://filamentphp.com/docs/3.x/panels/tenancy), [Filament — Relation managers](https://docs.laravel-filament.cn/docs/2.x/admin/resources/relation-managers/)
- [API Platform — The Admin](https://api-platform.com/docs/v3.3/admin/), [api-platform/admin (GitHub)](https://github.com/api-platform/admin)
- [React-admin — Features](https://marmelab.com/react-admin/Features.html), [React-admin — RBAC](https://marmelab.com/react-admin/AuthRBAC.html), [React-admin October 2024 Update](https://marmelab.com/blog/2024/09/27/react-admin-october-2024-update.html)
</content>
</invoke>
