# État des lieux — App de démo LumineAdminBundle (vitrine des fonctionnalités)

> Date : 2026-07-02
> Objet : évaluer dans quelle mesure l'app de démo (`app/`) exploite **clairement** les fonctionnalités du bundle (`src/`), la rapprocher de la démo publique Filament ([demo.filamentphp.com](https://demo.filamentphp.com/)), et rendre visible sur chaque page quelles fonctionnalités du bundle y sont démontrées.
> Sources : audit du code réel `app/src/` et `src/` (inventaire exhaustif), mémoire projet d'alignement Filament (BKL-235→240, livrés).

---

## 1. Synthèse exécutive

L'app de démo est **déjà très riche** : 23 resources principales + 5 variantes, 3 dashboards, 2 relation managers, 1 page custom, couvrant ~16 entités. Le premier chantier d'alignement Filament (BKL-235→240) a comblé les gaps les plus visibles (stats cards / tabs / table summary sur `Order`, filtre dashboard RH, badges avec icône).

**Constat principal :** le vrai déficit n'est **pas** la couverture fonctionnelle (le bundle et la démo sont déjà proches de Filament en capacités), mais **la lisibilité de la vitrine** :

1. **Aucune page n'indique quelles fonctionnalités du bundle elle démontre.** Un visiteur qui découvre la démo ne sait pas que la page `Order` illustre *wizard + repeater + table tabs + stats cards + modal action + polling + soft-delete*. C'est l'objet central de cette demande.
2. **Quelques capacités du bundle restent sans vitrine** (`FilterLayout::Sidebar`/`Modal`, `GroupableFieldInterface`, `withShortcut()`/`withTooltip()` sur les actions, `ColorPalette` infolist).
3. **La `FeaturesPage` existante** (`/features`) est une grille statique de 6 cartes descriptives sans lien vers les resources qui démontrent réellement chaque capacité — l'inverse du « showcase » Filament.

Ce document dresse l'inventaire, la matrice de couverture, la comparaison Filament, et propose **8 tickets** (BKL-241 → BKL-248) — dont le cœur est un mécanisme d'**encart « Fonctionnalités démontrées » par page**.

---

## 2. Inventaire de la démo

### 2.1 Resources principales

| Resource | Entité | Fonctionnalités bundle démontrées |
|---|---|---|
| `ProductResource` | Product | Champs variés (Text/Image/Money/Boolean/DateTime/Relation/Media), `ProductPriceField` custom, **stats cards**, **colonnes toggleable**, modal action `applyDiscount`, bulk delete, export **CSV+XLSX**, 7 types de filtres, global search |
| `OrderResource` | Order | **Wizard** (3 étapes), **RepeaterField** (`withReorder`/`withTotal`), **table groups** (statut/date), **5 table tabs** avec badge, **stats cards**, modal action `cancelOrder`, **polling 30 s + Mercure**, soft-delete, badges `icons()` |
| `ArticleResource` | Article | **Tabs de formulaire**, **RichText**, **SlugField** auto, **CollectionField**, **TagsField**, **Infolist** riche (Icon/Table/Repeatable/KeyValue/RichText/Media entries), 4 table tabs, action groups, `icons()`, bulk publish, force-delete, soft-delete |
| `UserResource` | User | **PasswordField** + confirmation, **StackedColumn**, **Copyable**, tabs, import CSV, global search, `requireRole` |
| `EmployeeResource` | Employee | Tabs, **MoneyField `->summarize('sum')`** (table summary), **Copyable**, 3 table tabs, global search |
| `LeaveRequestResource` | LeaveRequest | EnumField `colors()`, 4 table tabs, modal actions approve/reject |
| `MediaResource` | Media | FileField, ImageField, EnumField, bulk action custom `delete_files` |
| `QuoteResource` | Quote | **Champs réactifs** : `withVisibleWhen`/`withRequiredWhen`/`withDisabledWhen`/`withComputedFrom` |
| `SettingsResource` | Setting | **ColorField**, **RangeField**, **KeyValueField** |
| `TagResource` | Tag | **Reorderable**, export |
| `WeatherResource` | WeatherForecast (DTO) | **DataProvider custom non-Doctrine** (in-memory) |
| `CategoryResource`, `DepartmentResource`, `NoteResource`, `CommentResource`, `AuditLogResource` | — | Relations OneToMany, soft-delete fallback (`Note`), resources show-only |

**Variantes (démontrent des configurations spécifiques) :** `InStockProductResource` (vue filtrée), `FeaturedProductResource` (edit-only + `findDataItem` override), `PrivateProductResource` (search custom + sécurité), `LockedProductResource` (create/edit-only), `CustomAliasProductResource` (alias QueryBuilder), `ArticleBuilderResource` (**BuilderField**).

### 2.2 Dashboards

| Dashboard | Widgets | Filtres |
|---|---|---|
| `AppDashboard` (e-commerce) | StatsCard ×7, LineChart, PieChart ×3, BarChart, `RecentOrdersWidget`, `ServiceAwareWidget` (DI) | date range + statut |
| `HrDashboard` | StatsCard ×4, `PendingLeaveRequestsWidget`, `RecentHiresWidget` | department (Closure) |
| `WeatherDashboard` | StatsCard, `requiredRole` ROLE_ADMIN | — |

### 2.3 Navigation & page custom

7 groupes de navigation collapsibles (`Catalog`, `Orders`, `Content`, `Users`, `Media`, `HR`, `Configuration`) + liens inter-dashboards + `NavigationDashboard`/`NavigationLink`/`NavigationSeparator`. Une page custom `FeaturesPage` (`/features`, `AbstractAdminPage`).

---

## 3. Matrice de couverture des fonctionnalités du bundle

Légende : ✅ démontré · ⚠️ partiel · ❌ non démontré (gap).

| Catégorie | Capacité bundle | État démo | Où / gap |
|---|---|---|---|
| **Champs** | Text/Textarea/Email/Number/Money/Range/Date(Time)/Boolean/Choice/Enum | ✅ | multiples |
| | Relation (searchable, allowCreate), Collection, Repeater, OneToMany | ✅ | Product, Order, Category |
| | File/Image/Media | ✅ | Media, Product |
| | RichText, Slug, Color, Tags, KeyValue, Builder | ✅ | Article, Settings, ArticleBuilder |
| | Badges `colors()` / `icons()` | ✅ | Order, Article, LeaveRequest |
| | `Copyable` (clipboard) | ✅ | User, Employee |
| | `summarize()` (table summary) | ✅ | Employee (salary), Order (repeater total) |
| | **`GroupableFieldInterface`** (groupes de champs) | ❌ | **gap → BKL-245** |
| | Réactifs (`withVisibleWhen`/`withComputedFrom`…) | ✅ | Quote |
| | Colonnes `toggleable()` | ✅ | Product |
| **CRUD** | list/show/edit/new, tabs, wizard, soft-delete, replicate | ✅ | Order, Article |
| | Record-level permissions (`canEditRecord`…) | ✅ | Product, Article |
| **Filtres** | Text/Boolean/Select/Entity/DateRange/NumberRange/Ternary/QueryBuilder | ✅ | Product, Article |
| | **`FilterLayout::Sidebar` / `Modal`** | ❌ | seul `Inline` (défaut) utilisé — **gap → BKL-244** |
| **Actions** | Create/Show/Edit/Delete/ForceDelete/Replicate/Link/Import/Export(CSV+XLSX) | ✅ | Product, User, Article |
| | Bulk actions, Modal actions, Action groups | ✅ | Media, Order, Article |
| | **`withShortcut()`** (raccourcis clavier) | ❌ | **gap → BKL-246** |
| | **`withTooltip()`** (tooltips actions) | ❌ | **gap → BKL-246** |
| | Action badge / conditional (`when`/`unless`) | ⚠️ | conditionnel oui, badge d'action peu visible |
| **Dashboards** | StatsCard, Bar/Line/Pie charts, table widgets, widget DI, filters | ✅ | App, Hr, Weather |
| **Navigation** | Group collapsible, Dashboard link, Link, Separator | ✅ | AppDashboard |
| **Data** | DataProvider ORM-agnostique (Doctrine + custom) | ✅ | Weather (DTO) |
| **Infolist** | Text/Badge/Icon/Image/Media/KeyValue/RichText/Repeatable/Table entries | ✅ | Article |
| | **`ColorPalette` entry** | ❌ | **gap → BKL-247** |
| **Temps réel** | Polling + Mercure | ✅ | Order |
| **i18n / sécurité / impersonation** | Translator, voters, roles, impersonation | ✅ / ⚠️ | impersonation seulement en config test |
| **Vitrine** | **Affichage des fonctionnalités démontrées par page** | ❌ | **gap central → BKL-241/242/243** |

---

## 4. Comparaison avec demo.filamentphp.com

| Trait Filament | LumineAdminBundle démo | Verdict |
|---|---|---|
| Stats overview en tête de liste | `configureListWidgets()` (Product, Order) | ✅ à parité |
| Tabs de statut au-dessus du tableau | `configureTableTabs()` (Order, Article, Employee, LeaveRequest) | ✅ à parité |
| Lignes de synthèse « This page / All results » | `summarize()` (Employee, Order repeater) | ✅ à parité |
| Badges couleur + icône | `colors()` + `icons()` | ✅ à parité |
| Colonnes masquables | `toggleable()` (Product) | ✅ à parité |
| Relation managers (order items, comments) | `OrderItemRelationManager`, `ArticleCommentsRelationManager` | ✅ à parité |
| Infolists sur pages « view » | Infolist Article | ✅ à parité |
| Global search | ✅ plusieurs resources | ✅ à parité |
| **Clusters** (regroupement top-level de resources) | Groupes de navigation (pas de landing par cluster) | ⚠️ **partiel → BKL-248** |
| Filtres en dropdown / modal | Filtres inline uniquement | ⚠️ **gap → BKL-244** |
| **Lisibilité « quelle feature fait quoi »** | Aucune | ❌ **gap central → BKL-241** |

**Conclusion :** en capacités brutes, la démo est déjà au niveau de Filament. Ce qui manque pour qu'elle « ressemble » à la démo Filament et se vende comme vitrine, c'est (a) la **lisibilité pédagogique** (dire ce que chaque page démontre) et (b) quelques finitions (layouts de filtres, clusters, entries/actions résiduelles).

---

## 5. La demande centrale : encart « Fonctionnalités démontrées » par page

**Choix retenu (voir décision de cadrage) :** un **encart dédié** (callout) en tête de chaque page — list / show / edit / dashboard — listant les fonctionnalités du bundle que la page illustre, avec (idéalement) un lien vers la doc correspondante.

**Contrainte technique identifiée :** les templates du bundle (`templates/resource/{list,show,edit,new}.html.twig`) exposent les blocs `title`, `breadcrumb`, `header_actions`, `content` — **mais aucun bloc au-dessus de `content`** permettant d'injecter un bandeau par page sans réécrire tout `content`. Le mécanisme nécessite donc **un point d'extension côté bundle** (nouveau bloc `page_showcase` + hook resource `getShowcasedFeatures(): array`), d'où le classement de BKL-241 en `[feature/*]`.

Le composant `templates/components/_callout.html.twig` (variantes info/warning/danger/success + icône) fournit déjà le rendu visuel réutilisable.

---

## 6. Tickets proposés (BKL-241 → BKL-248)

Détail complet dans [BACKLOG.md](BACKLOG.md). Résumé :

| ID | Type/Prio | Sujet | Dépend de |
|---|---|---|---|
| BKL-241 | feature/P2 | Mécanisme d'encart « Fonctionnalités démontrées » par page (`getShowcasedFeatures()` + bloc `page_showcase`) | — |
| BKL-242 | demo/P2 | Renseigner les fonctionnalités démontrées sur toutes les resources & dashboards de la démo | BKL-241 |
| BKL-243 | demo/P3 | Refonte de `FeaturesPage` en index de vitrine (feature → lien vers la resource qui la démontre) | BKL-241 |
| BKL-244 | demo/P3 | Démontrer `FilterLayout::Sidebar` et `FilterLayout::Modal` | — |
| BKL-245 | demo/P3 | Démontrer `GroupableFieldInterface` (groupes de champs, ex. adresse) | — |
| BKL-246 | demo/P3 | Démontrer `withShortcut()` (raccourcis) et `withTooltip()` sur des actions clés | — |
| BKL-247 | demo/P4 | Démontrer l'infolist `ColorPalette` (ex. sur `SettingsResource`) | — |
| BKL-248 | demo/P3 | Landing par cluster façon Filament (Shop / Blog / HR) | — |

**Non ticketés (déjà démontrés — vérifiés par grep) :** `icons()`, `colors()`, `Copyable`, colonnes `toggleable()`, export XLSX, `RepeaterField::withTotal()`, la quasi-totalité des entries Infolist, Mercure/polling. Règle projet appliquée : *toujours grep avant de traiter une capacité comme un gap.*

---

## 7. Recommandation de séquencement

1. **BKL-241** d'abord (feature bundle : hook + bloc + rendu), avec tests.
2. **BKL-242** dans la foulée (peuplement des données, dépend de 241) — c'est ce qui rend la vitrine visible partout.
3. **BKL-243** (refonte `FeaturesPage`) pour offrir la porte d'entrée « showcase » façon Filament.
4. BKL-244 → 248 en parallèle (indépendants), via `/deliver-us` ou `/orchestrate-us`.

Le tout garde la philosophie déjà en place : capacités portées par le bundle (`src/`), simplement mieux **exposées** et **expliquées** dans la démo (`app/`).
