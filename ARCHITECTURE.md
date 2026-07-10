# LumineAdminBundle — Architecture technique

> Document de prise en main rapide pour un nouvel arrivant.
> Stack : PHP 8.3+, Symfony 7.x, Doctrine ORM 3.x, Symfony UX (LiveComponent, Stimulus, Turbo), Tailwind CSS v4.

---

## Vue d'ensemble

LumineAdminBundle est un bundle Symfony qui génère automatiquement une interface d'administration CRUD à partir de classes PHP annotées. L'approche est déclarative : le développeur définit **Resources**, le bundle génère les routes, formulaires, listes et vues.

```
App (consuming project)
│
├── src/Admin/ProductResource.php   ← Resource annotée #[AsAdminResource]
│         extends AbstractResource
│
└── config/packages/lumine_admin.yaml

Bundle (sensiolabs/lumine-admin-bundle)
│
├── LumineAdminBundle.php           ← point d'entrée DI + config
├── src/Routing/AdminRouteLoader.php ← génère toutes les routes dynamiquement
├── src/Controller/AdminController.php ← un seul contrôleur, toutes les actions
├── src/Component/ResourceListComponent.php ← LiveComponent liste + filtres
└── templates/                      ← Twig + Tailwind CSS
```

---

## Arborescence `src/`

```
src/
├── LumineAdminBundle.php          # Entrée bundle : DI, config, autoconfiguration
│
├── Attribute/                     # PHP 8 Attributes pour l'autodiscovery
│   ├── AsAdminResource.php        # Décore une Resource : label, slug, icon, order, perPage
│   ├── AsAdminPage.php            # Décore une Page personnalisée : template, routeName
│   └── AsDashboard.php            # Décore un Dashboard : slug, ordre, rôle
│
├── Resource/                      # Cœur : mapping entité → section admin
│   ├── AbstractResource.php       # Classe de base à étendre (toutes les méthodes configure*)
│   └── ResourceListState.php      # DTO LiveComponent : page, tri, filtres, tab, q, showDeleted
│
├── Registry/                      # Catalogues des extensions
│   ├── ResourceRegistryInterface.php
│   └── ResourceRegistry.php       # Tagged iterator lumine_admin.resource → map slug → Resource
│
├── Routing/
│   └── AdminRouteLoader.php       # Génère admin_resource_list, _new, _edit, _show, _delete…
│
├── Controller/
│   ├── AdminController.php        # 1 contrôleur : dashboard, list, new, edit, show, delete,
│   │                              #   restore, replicate, export, import, bulk*, relation*, modal*
│   ├── AutocompleteController.php # Endpoint JSON pour RelationField (SearchDocument)
│   ├── InlineCreateController.php # Endpoint Turbo Frame pour création inline dans un RelationField
│   ├── LocaleController.php       # Changement de locale via cookie
│   ├── NotificationController.php # Endpoint JSON pour les notifications (marquer lu)
│   └── ReactiveFormController.php # Endpoint pour rechargement de formulaires réactifs
│
├── Dashboard/
│   ├── AbstractDashboard.php      # Tag lumine_admin.dashboard : configureWidgets(), configureFilters()
│   ├── DashboardRegistry.php      # Résout le dashboard actif (slug ou premier enregistré)
│   ├── Filter/
│   │   ├── DashboardFilter.php    # Définition d'un filtre de dashboard (label, type, options)
│   │   └── DashboardFilters.php   # Collection + hydratation depuis query string
│   └── Widget/
│       ├── WidgetInterface.php
│       ├── StatsCard.php          # Carte métrique avec valeur callable ou statique
│       ├── AbstractChartWidget.php
│       ├── BarChart.php / LineChart.php / PieChart.php  # Chart.js
│       ├── ChartWidgetInterface.php
│       └── AbstractTableWidget.php # Widget tableau paginé dans le dashboard
│
├── Page/
│   ├── AbstractAdminPage.php      # Tag lumine_admin.page : getTemplate(), getRole(), getContext()
│   └── AdminPageRegistry.php      # Résout une page par routeName
│
├── Field/                         # Champs de formulaire / liste / détail
│   ├── FieldInterface.php         # getName(), getLabel(), getFormType(), getFormOptions()…
│   ├── AbstractField.php          # Implémentation de base (fluent, readOnly, hidden…)
│   ├── FieldCollection.php        # Conteneur + helpers getListFields(), getFormFields(), getDetailFields()
│   ├── FieldOrSectionInterface.php # Union : Field | Section | Tab | Wizard | Step
│   ├── GroupableFieldInterface.php # Capacité groupBy (TextField, DateField, EnumField)
│   ├── GroupableFieldTrait.php
│   ├── CopyableFieldInterface.php / CopyableFieldTrait.php
│   ├── StackedColumnInterface.php / StackedColumn.php / StackedColumnTrait.php
│   ├── SummarizableFieldTrait.php # summarize(TableSummary) → pied de tableau agrégat
│   ├── ReactiveFieldTrait.php     # Champ réactif (reload onChange)
│   ├── ToggleableFieldInterface.php # Colonne togglable par l'utilisateur
│   │
│   ├── # --- Champs scalaires ---
│   ├── TextField.php
│   ├── TextareaField.php
│   ├── EmailField.php
│   ├── NumberField.php
│   ├── MoneyField.php
│   ├── BooleanField.php
│   ├── DateField.php
│   ├── DateTimeField.php
│   ├── TimeField.php
│   ├── ColorField.php
│   ├── RangeField.php
│   ├── PasswordField.php
│   ├── SlugField.php
│   ├── EnumField.php
│   ├── ChoiceField.php
│   ├── TagsField.php
│   ├── RichTextField.php
│   ├── KeyValueField.php
│   │
│   ├── # --- Champs fichiers ---
│   ├── FileField.php
│   ├── ImageField.php
│   ├── MediaField.php
│   │
│   ├── # --- Champs relations ---
│   ├── RelationField.php          # ManyToOne / autocomplete + inline create
│   ├── OneToManyField.php         # Collection embarquée
│   ├── CollectionField.php        # symfony/form CollectionType générique
│   ├── RepeaterField.php          # Répéteur de blocs typés
│   │
│   ├── # --- Layout de formulaire ---
│   ├── Section.php                # Groupe de champs avec titre (colonnes)
│   ├── Tab.php / Tabs.php         # Onglets dans un formulaire
│   ├── Wizard.php / Step.php      # Assistant multi-étapes
│   ├── Callout.php                # Bloc informatif statique
│   ├── LayoutTag.php              # Tag interne (discriminant Section/Tab/Wizard)
│   ├── BuilderField.php           # Éditeur de blocs de contenu (page builder)
│   ├── BuilderBlockDefinition.php
│   └── FormSectionBuilder.php     # Service : FieldCollection → sections pour Twig
│
├── Filter/                        # Filtres de liste
│   ├── FilterInterface.php        # applyTo(QueryBuilder, value): void
│   ├── AbstractFilter.php         # Base : label, field, alias, withAlias() clone-pattern
│   ├── FilterCollection.php
│   ├── FilterLayout.php           # Disposition (horizontal / vertical)
│   ├── TextFilter.php
│   ├── BooleanFilter.php
│   ├── DateRangeFilter.php
│   ├── NumberRangeFilter.php
│   ├── EntityFilter.php
│   ├── SelectFilter.php
│   ├── TernaryFilter.php
│   └── QueryBuilderFilter.php     # Filtres AND/OR avec whitelist de champs
│
├── Action/                        # Actions configurées sur une Resource
│   ├── ActionInterface.php        # getName(), getLabel(), getRequiredRole()…
│   ├── AbstractAction.php
│   ├── ActionCollection.php       # has(name), get(name), all()
│   ├── ActionGroupCollection.php  # Groupes d'actions dans la toolbar
│   ├── ActionGroup.php
│   ├── ActionPlacement.php        # Enum : toolbar | row
│   │
│   ├── # --- Actions CRUD standards ---
│   ├── CreateAction.php
│   ├── EditAction.php
│   ├── ShowAction.php
│   ├── DeleteAction.php
│   ├── ForceDeleteAction.php
│   ├── ExportAction.php           # withFormats(['csv','xlsx'])
│   ├── ImportAction.php           # withColumns([…]) + withHandler(callable)
│   ├── ReplicateAction.php        # Clone PHP + réinitialise ID + associations inverses
│   │
│   ├── # --- Actions spéciales ---
│   ├── LinkAction.php             # Lien vers une URL externe ou route
│   ├── ModalAction.php            # Formulaire dans modal Turbo Frame
│   ├── ModalSecondaryAction.php   # Action secondaire dans modal
│   ├── ModalActionCollection.php
│   ├── BulkAction.php             # Action sur sélection multiple
│   ├── BulkDeleteAction.php
│   ├── BulkForceDeleteAction.php
│   ├── BulkActionCollection.php
│   ├── RowAction.php              # Lien par ligne (route + params callable)
│   ├── RowActionCollection.php
│   │
│   ├── # --- Interfaces de capacités ---
│   ├── BadgeCapableInterface.php / BadgeCapableTrait.php   # Badge numérique sur action
│   ├── ConditionalActionInterface.php / ConditionalActionTrait.php  # isVisible / isDisabled
│   ├── ShortcutCapableInterface.php / ShortcutCapableTrait.php
│   ├── TooltipActionInterface.php / TooltipActionTrait.php
│   ├── ColorableActionInterface.php
│   ├── ExternalUrlActionInterface.php
│   ├── LabelableActionInterface.php
│   ├── PlaceableActionInterface.php
│   ├── LifecycleActionInterface.php / LifecycleActionTrait.php  # before/after/validateUsing
│   └── ActionInterruptedException.php  # Interrompre une action proprement (message utilisateur)
│
├── Infolist/                      # Vue détail read-only (alternative à configureFields pour show)
│   ├── InfolistItemInterface.php
│   ├── EntryInterface.php
│   ├── AbstractEntry.php
│   ├── Infolist.php               # Conteneur de sections
│   ├── InfolistRenderer.php       # Service : Infolist + entity → sections Twig
│   ├── Section.php
│   ├── TextEntry.php
│   ├── BadgeEntry.php
│   ├── IconEntry.php
│   ├── ImageEntry.php
│   ├── MediaEntry.php
│   ├── RichTextEntry.php
│   ├── KeyValueEntry.php
│   ├── TableEntry.php
│   ├── RepeatableEntry.php
│   ├── ColorPalette.php           # Mapping valeur → couleur CSS pour BadgeEntry
│   └── SafeUrl.php                # Wrapper URL validée (évite javascript:)
│
├── Relation/
│   └── AbstractRelationManager.php  # Base pour CRUD de relations sur la page show/edit
│                                    # Propriétés : $relationship, getLabel()
│                                    # Méthodes : configureFields(), configureActions()
│
├── Navigation/
│   ├── NavigationItemInterface.php
│   ├── NavigationGroup.php        # Groupe dans la sidebar (label, icône)
│   ├── NavigationLink.php         # Lien externe dans la sidebar
│   ├── NavigationSeparator.php    # Séparateur visuel dans la sidebar
│   └── NavigationResolver.php     # Service : ressources + nav custom → arbre sidebar
│
├── Security/
│   ├── AdminPermission.php        # Enum : Create, Edit, Delete, View, List, Export, Import,
│   │                              #        Restore, ForceDelete, Replicate
│   ├── AdminAuthorizationSubject.php  # Sujet voter : (resource, ?record)
│   └── Voter/
│       └── ResourcePermissionVoter.php  # Voter Symfony : appelle resource->canCreate() etc.
│                                        # priorité -255 (fallback après voters applicatifs)
│
├── Service/
│   ├── ExportService.php          # streamCsv(), streamXlsx() depuis QueryBuilder + fields
│   └── ImportService.php          # processCsvImport(action, filepath) → rapport ligne par ligne
│
├── Notification/
│   ├── NotificationInterface.php
│   ├── Notification.php           # getMessage(), getType(), isRead()
│   ├── NotificationService.php    # add(), all(), markRead()
│   ├── NotificationStorageInterface.php
│   └── SessionNotificationStorage.php  # Stockage en session
│
├── Event/                         # Événements CRUD dispatchés si lumine_admin.events.enabled
│   ├── BeforeCreate.php / AfterCreate.php
│   ├── BeforeUpdate.php / AfterUpdate.php
│   ├── BeforeDelete.php / AfterDelete.php
│   └── BeforeReplicate.php / AfterReplicate.php
│
├── EventSubscriber/
│   ├── AuditLogSubscriber.php     # Optionnel : enregistre les mutations CRUD en base
│   └── MercureResourceSubscriber.php  # Optionnel : publie les mutations via Mercure SSE
│
├── EventListener/
│   └── AdminLocaleListener.php    # Kernel.request : applique la locale admin depuis cookie
│
├── Component/
│   ├── ResourceListComponent.php  # LiveComponent : liste paginée avec tri, filtres, search, groupBy
│   └── GlobalSearchComponent.php  # LiveComponent : recherche cross-resource
│
├── Table/
│   ├── TableGroup.php             # Groupe de lignes (champ, label override)
│   ├── TableGroupCollection.php   # make([TableGroup, …])
│   └── TableSummary.php           # Agrégat de colonne : sum, avg, min, max, count
│
├── TableTab/
│   ├── TableTab.php               # Onglet de liste (scope de filtre prédéfini)
│   └── TableTabCollection.php
│
├── SoftDelete/
│   └── SoftDeletableInterface.php # softDelete(entity), restore(entity), isEntityDeleted(entity)
│
├── Doctrine/
│   └── LikePattern.php            # Échappe % et _ dans les valeurs LIKE
│
├── DataCollector/
│   └── AdminDataCollector.php     # Profiler Symfony : ressources chargées, requêtes
│
├── Maker/
│   └── MakeAdminResource.php      # make:admin:resource → génère la classe Resource squelette
│
└── Twig/
    ├── AdminExtension.php         # Fonctions/filtres Twig : lumine_*, instanceof test
    └── NotificationExtension.php  # Fonction Twig : lumine_notifications()
```

---

## Concepts clés

### 1. Resource

Point d'extension principal. Chaque Resource est un service PHP qui :
- décore une entité Doctrine
- déclare les champs (liste, formulaire, détail)
- déclare les actions disponibles
- déclare les filtres, tabs, groupes, bulk actions, modal actions, relation managers

```
AbstractResource
 └── getEntityClass(): string                    [OBLIGATOIRE]
 └── configureFields(): FieldCollection          [OBLIGATOIRE]
 └── configureActions(): ActionCollection        [OBLIGATOIRE]
 └── configureFilters(): FilterCollection        [optionnel]
 └── configureInfolist(): ?Infolist              [optionnel, override show]
 └── configureTableTabs(): TableTabCollection    [optionnel]
 └── configureTableGroups(): TableGroupCollection [optionnel]
 └── configureListWidgets(): StatsCard[]         [optionnel]
 └── configureBulkActions(): BulkActionCollection [optionnel]
 └── configureRowActions(): RowActionCollection  [optionnel]
 └── configureModalActions(): ModalActionCollection [optionnel]
 └── configureRelationManagers(): string[]       [optionnel, FQCNs]
 └── configureNavigation(): NavigationGroup|... [optionnel]
 └── canCreate/Edit/Delete/Show(): bool|string   [permission niveau resource]
 └── canEditRecord/canDeleteRecord(entity): bool [permission niveau enregistrement]
 └── findDataCollection(em): QueryBuilder        [optionnel, query de base liste]
 └── findDataItem(em, id): ?object               [optionnel, lookup unitaire]
 └── getEntityIdentifier(entity): string|int     [optionnel, default getId()]
 └── getEntityLabel(entity): string              [optionnel, titre dans show/edit]
 └── configureFormOptions(operation): array      [optionnel, validation_groups…]
 └── getSlug(): string                           [résolu depuis AsAdminResource::slug ou entityClass]
 └── getLabel(): string
 └── getIcon(): string
 └── isSoftDeletable(): bool                     [auto-détecté via SoftDeletableInterface ou deletedAt]
```

**Autoconfiguration** : tout service taggué `lumine_admin.resource` (via `registerForAutoconfiguration`) est collecté dans `ResourceRegistry`.

### 2. Dashboard

```
AbstractDashboard
 └── configureWidgets(): WidgetInterface[]       [StatsCard, BarChart, LineChart, PieChart, TableWidget]
 └── configureFilters(): DashboardFilter[]       [filtres partagés entre widgets]
 └── getSlug(): string
 └── getRequiredRole(): ?string
```

### 3. Page personnalisée

```
AbstractAdminPage
 └── getTemplate(): string                       [chemin Twig]
 └── getRole(): ?string
 └── getRouteName(): string
 └── getContext(): array                          [variables Twig]
```

### 4. Field

Chaque Field est un objet **immutable** (fluent) qui décrit comment une propriété d'entité est :
- affichée dans la liste (`renderValue()`)
- affichée dans le détail (`renderDetailValue()`)
- saisie dans le formulaire (`getFormType()`, `getFormOptions()`)

```
AbstractField
 └── getName(): string
 └── getLabel(): string
 └── getFormType(): string                       [FQCN FormType Symfony]
 └── getFormOptions(): array
 └── isShownOnIndex(): bool
 └── isShownOnForm(): bool
 └── isShownOnDetail(): bool
 └── isReadOnly(Security): bool
 └── isSortable(): bool
 └── isSearchable(): bool
 └── renderValue(mixed $raw): mixed              [valeur pour liste]
 └── renderDetailValue(mixed $raw): mixed        [valeur pour show]
```

Interfaces de capacité (ajoutées par trait, vérifiées avec `instanceof`) :
- `GroupableFieldInterface` → peut être utilisé comme `groupBy`
- `CopyableFieldInterface` → bouton copier dans la liste
- `StackedColumnInterface` → affichage multi-lignes dans une cellule
- `ToggleableFieldInterface` → l'utilisateur peut masquer/afficher la colonne
- `SummarizableFieldTrait` → `->summarize(TableSummary::sum())`

### 5. Action

Les actions se déclarent dans `configureActions()`, `configureBulkActions()`, `configureRowActions()`, `configureModalActions()`.

```
ActionInterface
 └── getName(): string
 └── getLabel(): string
 └── getRequiredRole(): ?string                  # vide = pas de restriction

ConditionalActionInterface (optionnel)
 └── isVisible(entity): bool
 └── isDisabled(entity): bool

LifecycleActionInterface (optionnel, pour BulkAction / ModalAction)
 └── validateUsing(callable): static            # retourne ?string (message erreur)
 └── before(callable): static                   # hook avant execute
 └── after(callable): static                    # hook après execute

ModalAction
 └── form([Field, …]): static                   # champs du formulaire modal
 └── handle(callable): static                   # (entity, data, em) => void
 └── skipRecordPermissionCheck(): static        # désactive canEditRecord par défaut
```

### 6. Filter

```
FilterInterface
 └── applyTo(QueryBuilder $qb, mixed $value, string $alias): void

AbstractFilter
 └── withAlias(string): static                  # clone-pattern (immuable)
 └── withField(string): static
```

Les filtres sont appliqués par `buildFilteredQueryBuilder()` dans `AbstractResource` avant que le LiveComponent ne pagine.

### 7. Infolist

Alternative à `configureFields()` pour la vue show : layout read-only avec sections, badges, icônes, images, tableaux imbriqués.

```
Infolist::make([Section::make('title', [
    TextEntry::make('name'),
    BadgeEntry::make('status')->colors(['active' => 'green']),
])->columns(2)])
```

### 8. RelationManager

CRUD embarqué sur la page show/edit d'une entité parente :

```
AbstractRelationManager
 └── $relationship: string                       # nom de la propriété sur l'entité parente
 └── configureFields(): FieldCollection
 └── configureActions(): ActionCollection        # CreateAction, EditAction, DeleteAction
 └── getLabel(): string
 └── hasDedicatedPage(): bool                    # optionnel : page list dédiée
 └── initializeNewEntity(child, parent, user): void  # hook pré-création
```

---

## Flux d'une requête HTTP

### Exemple : `GET /admin/product` (liste)

```
1. Symfony Router
   ↓  AdminRouteLoader a généré la route admin_resource_list
   ↓  → AdminController::list(resourceSlug: 'product', request)

2. AdminController::list()
   ├── denyAccessUnlessGranted(guard_role)
   ├── registry->getBySlug('product')  → ProductResource
   ├── denyResourcePermission(AdminPermission::List, resource)
   │     → ResourcePermissionVoter::vote()
   │           → resource->canShow() / canEdit() / …
   └── render('@LumineAdmin/resource/list.html.twig', [resource, actions, navigationGroups])

3. Twig : resource/list.html.twig
   ├── extends layout.html.twig          (sidebar, navbar, flash messages)
   └── <twig:ResourceList :resource="resource" />
         → ResourceListComponent (LiveComponent)

4. ResourceListComponent (LiveComponent PHP)
   ├── LiveProps : page, q, sort, dir, filters, showDeleted, groupBy, groupDir, tab
   ├── render() :
   │     qb = resource->findDataCollection(em)
   │     qb = resource->buildFilteredQueryBuilder(em, fields, criteria)
   │     paginate(qb)
   │     → render(@LumineAdmin/components/ResourceList.html.twig)
   └── → TableComponent avec lignes, pagination, filtres, bulk actions
```

### Exemple : `POST /admin/product/new` (création)

```
AdminController::new()
├── denyUnauthorizedAction(resource, 'create')
├── entity = new ProductClass()
├── form = buildEntityForm(fields, entity, resource, 'create')
├── form->handleRequest(request)
├── if valid:
│   ├── finalizeFileUploads(…)        # move() vers public/uploads/
│   ├── dispatch(BeforeCreate)
│   │     ← subscribers applicatifs peuvent stopper la propagation
│   ├── em->persist(entity) + em->flush()
│   ├── dispatch(AfterCreate)
│   ├── addFlash('success', …)
│   └── redirect → list | edit | show | new   (selon _redirect token)
└── else: render new.html.twig (form avec erreurs)
```

---

## Routing dynamique

`AdminRouteLoader` est un `routing.route_loader` Symfony. Il est exécuté une seule fois au warm-up du cache. Il génère les routes suivantes depuis le paramètre `lumine_admin.route_prefix` (défaut `/admin`) :

| Route name | Pattern | Controller method |
|---|---|---|
| `admin_dashboard` | `/admin` | `AdminController::dashboard` |
| `admin_dashboard_slug` | `/admin/dashboard/{slug}` | `AdminController::dashboard` |
| `admin_page` | `/admin/page/{pageRouteName}` | `AdminController::page` |
| `admin_resource_list` | `/admin/{resourceSlug}` | `AdminController::list` |
| `admin_resource_new` | `/admin/{resourceSlug}/new` | `AdminController::new` |
| `admin_resource_show` | `/admin/{resourceSlug}/{id}` | `AdminController::show` |
| `admin_resource_edit` | `/admin/{resourceSlug}/{id}/edit` | `AdminController::edit` |
| `admin_resource_delete` | `/admin/{resourceSlug}/{id}/delete` | `AdminController::delete` |
| `admin_resource_restore` | `/admin/{resourceSlug}/{id}/restore` | `AdminController::restore` |
| `admin_resource_force_delete` | `/admin/{resourceSlug}/{id}/force-delete` | `AdminController::forceDelete` |
| `admin_resource_replicate` | `/admin/{resourceSlug}/{id}/replicate` | `AdminController::replicate` |
| `admin_resource_reorder` | `/admin/{resourceSlug}/reorder` | `AdminController::reorder` |
| `admin_resource_export` | `/admin/{resourceSlug}/export` | `AdminController::export` |
| `admin_resource_import` | `/admin/{resourceSlug}/import` | `AdminController::import` |
| `admin_resource_bulk` | `/admin/{resourceSlug}/bulk/{action}` | `AdminController::bulkAction` |
| `admin_resource_relation_list` | `/admin/{resourceSlug}/{id}/relation/{relationship}` | `AdminController::relationList` |
| `admin_resource_relation_new` | `…/relation/{relationship}/new` | `AdminController::relationNew` |
| `admin_resource_relation_edit` | `…/relation/{relationship}/{relId}/edit` | `AdminController::relationEdit` |
| `admin_resource_relation_delete` | `…/relation/{relationship}/{relId}/delete` | `AdminController::relationDelete` |
| `admin_modal_crud_form` | `/admin/{resourceSlug}/modal/{action}` | `AdminController::modalCrudForm` |
| `admin_modal_crud_submit` | `/admin/{resourceSlug}/modal/{action}/submit` | `AdminController::modalCrudSubmit` |
| `admin_modal_action_form` | `/admin/{resourceSlug}/{id}/modal-action/{action}` | `AdminController::modalActionForm` |
| `admin_modal_action_submit` | `…/modal-action/{action}/submit` | `AdminController::modalActionSubmit` |
| `admin_autocomplete` | `/admin/_autocomplete/{resourceSlug}` | `AutocompleteController` |
| `admin_inline_create` | `/admin/_inline-create/{resourceSlug}` | `InlineCreateController` |
| `admin_locale` | `/admin/_locale/{locale}` | `LocaleController` |
| `admin_notifications` | `/admin/_notifications` | `NotificationController` |
| `admin_reactive_form` | `/admin/_reactive-form/{resourceSlug}` | `ReactiveFormController` |

---

## Sécurité

```
HTTP request
 └── denyAccessUnlessGranted(lumine_admin.security.guard_role)  # global, toutes routes admin
      └── denyResourcePermission(AdminPermission::XYZ, resource, ?entity)
           └── Security::isGranted(permission.value, AdminAuthorizationSubject(resource, entity))
                └── ResourcePermissionVoter::vote()   [priority -255, fallback]
                     ├── resource->canCreate()         # bool|string (role)
                     ├── resource->canEdit()
                     ├── resource->canDelete()
                     ├── resource->canShow()
                     ├── resource->canEditRecord(entity)    # niveau enregistrement
                     └── resource->canDeleteRecord(entity)
```

Pour surcharger, enregistrer un voter Symfony avec une priorité > -255 :

```php
#[AsVoter]
class ProductVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof AdminAuthorizationSubject
            && $subject->resource instanceof ProductResource;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // logique métier
    }
}
```

---

## Composants frontend (Stimulus)

Chaque contrôleur Stimulus est dans `assets/controllers/` et suit la convention `lumine_*_controller.js`.

| Contrôleur | Rôle |
|---|---|
| `lumine_row_link` | Clic sur une ligne → navigate vers show |
| `lumine_bulk` | Checkboxes de sélection multiple + bar d'actions bulk |
| `lumine_confirm_modal` | Dialog HTML natif pour confirmation de suppression |
| `lumine_modal_action` | Charge le formulaire modal via Turbo Frame |
| `lumine_modal_crud` | Modal create/edit inline via Turbo Frame |
| `lumine_dirty_form` | Bloque la navigation si le formulaire a des modifications non sauvegardées |
| `lumine_form_guard` | Désactive le bouton submit pendant la soumission |
| `lumine_tabs` | Navigation par onglets dans les formulaires (Section/Tabs) |
| `lumine_wizard` | Navigation multi-étapes avec validation par étape |
| `lumine_autocomplete` | Champ RelationField avec recherche debounced |
| `lumine_inline_create` | Création inline depuis un RelationField |
| `lumine_slug` | Génère un slug depuis un champ source |
| `lumine_rich_text` | Éditeur RichText (TipTap / Quill) |
| `lumine_collection` | CollectionType Symfony (ajouter/supprimer des entrées) |
| `lumine_repeater` | Répéteur de blocs typés |
| `lumine_builder` | Page builder (blocs de contenu drag & drop) |
| `lumine_media_upload` | Upload fichier avec preview et DataTransfer |
| `lumine_tags` | Champ tags avec suggestions |
| `lumine_password` | Toggle visibilité mot de passe |
| `lumine_clipboard` | Copier valeur dans le presse-papiers |
| `lumine_dropdown` | Menu déroulant avec navigation clavier |
| `lumine_collapsible` | Section repliable |
| `lumine_toggle` | Interrupteur booléen |
| `lumine_table_columns` | Masquer/afficher colonnes (préférence localStorage) |
| `lumine_reorder` | Réordonner les lignes par drag & drop |
| `lumine_shortcuts` | Raccourcis clavier globaux |
| `lumine_notifications` | Panneau de notifications (polling SSE ou Mercure) |
| `lumine_toast` | Flash messages animés |
| `lumine_reactive_form` | Rechargement partiel de formulaire via Turbo Frame |
| `lumine_layout` | Sidebar toggle + dark mode |
| `chart` | Wrappeur Chart.js (bar, line, pie) |

---

## Templates Twig

```
templates/
├── layout.html.twig               # Base : sidebar, navbar, dark mode, flash messages, blocks
├── dashboard.html.twig            # Page dashboard (widgets, filtres)
│
├── resource/
│   ├── list.html.twig             # <twig:ResourceList> LiveComponent
│   ├── new.html.twig              # Formulaire création
│   ├── edit.html.twig             # Formulaire édition + relation managers
│   ├── show.html.twig             # Vue détail (infolist ou fields) + relation managers
│   ├── import.html.twig           # Upload CSV + rapport
│   ├── modal_action_form.html.twig  # Formulaire modal action (Turbo Frame)
│   ├── modal_crud_form.html.twig    # Formulaire modal CRUD (Turbo Frame)
│   ├── inline_create_form.html.twig # Formulaire inline RelationField
│   └── _resource_nav.html.twig    # Fil d'Ariane resource
│
├── relation/
│   ├── list.html.twig             # Liste dédiée d'un RelationManager
│   └── form.html.twig             # Formulaire création/édition relation
│
├── infolist/
│   ├── _infolist.html.twig        # Rendu d'une Infolist (sections)
│   └── _entry.html.twig           # Dispatch vers le bon partial selon type d'Entry
│
├── components/
│   ├── ResourceList.html.twig     # Template LiveComponent : table, filtres, pagination
│   ├── GlobalSearch.html.twig     # Template LiveComponent : recherche globale
│   ├── sidebar.html.twig          # Sidebar avec navigation
│   ├── table.html.twig            # Table HTML (lignes, colonnes, groupe, summary)
│   ├── pagination.html.twig       # Pagination
│   ├── flash_messages.html.twig   # Flash messages
│   ├── notifications_panel.html.twig
│   ├── stats_card.html.twig       # Carte métrique (usage in-resource)
│   ├── confirm_delete_modal.html.twig
│   ├── modal_action_modal.html.twig
│   ├── modal_crud_modal.html.twig
│   ├── inline_create_modal.html.twig
│   ├── _form_fields.html.twig     # Rendu des champs de formulaire
│   ├── _section.html.twig         # Bloc Section (colonnes)
│   ├── _tabs.html.twig            # Onglets formulaire
│   ├── _callout.html.twig         # Bloc informatif
│   ├── _wizard.html.twig          # Wizard multi-étapes
│   └── widgets/                   # Templates des widgets dashboard
│       ├── stats_card.html.twig
│       ├── bar_chart.html.twig
│       ├── line_chart.html.twig
│       ├── pie_chart.html.twig
│       └── table_widget.html.twig
│
├── form/
│   └── lumine_form_theme.html.twig  # Thème de formulaire Symfony (Tailwind)
│
├── data_collector/
│   └── lumine_admin.html.twig     # Panel Profiler Symfony Web Debug Toolbar
│
└── skeleton/
    └── AdminResource.tpl.php      # Squelette généré par make:admin:resource
```

---

## Configuration (`config/packages/lumine_admin.yaml`)

```yaml
lumine_admin:
    title: 'My Administration'       # Titre affiché dans la navbar
    route_prefix: '/admin'           # Préfixe de toutes les routes admin
    primary_color: 'indigo'          # Couleur Tailwind CSS (--color-primary-*)
    dark_mode: false                 # Dark mode activé par défaut
    locales: ['en', 'fr']            # Langues disponibles dans le switcher

    security:
        guard_role: 'ROLE_ADMIN'     # Rôle requis pour accéder à /admin
        logout_route: 'app_logout'   # Route de déconnexion

    events:
        enabled: true                # Active/désactive les événements CRUD
        create: true
        update: true
        delete: true
        replicate: true

    impersonation:
        enabled: false               # Affiche le switcher d'utilisateur (SWITCH_USER)

    audit_log:
        enabled: false               # Active l'audit log
        entity_class: null           # FQCN de l'entité AuditLog applicative
```

**Paramètres DI exposés** (utilisables via `#[Autowire(param: '…')]`) :
- `lumine_admin.title`
- `lumine_admin.route_prefix`
- `lumine_admin.primary_color`
- `lumine_admin.security`
- `lumine_admin.events`
- `lumine_admin.locales`

---

## Dépendances optionnelles

| Package | Fonctionnalité débloquée |
|---|---|
| `phpoffice/phpspreadsheet` | Export `.xlsx` |
| `symfony/mercure` | Mise à jour temps réel des listes via SSE |
| `symfony/maker-bundle` | Commande `make:admin:resource` |

Chacune est gardée par `class_exists()` ou `interface_exists()` dans `loadExtension()`.

---

## Tests

```
tests/
├── bootstrap.php                          # Initialisation PHPUnit
├── Component/                             # Tests d'intégration WebTestCase
│   ├── ResourceListComponentTest.php      # Liste, pagination, tri, filtres
│   ├── ResourceListGroupingTest.php       # Groupement de lignes
│   ├── ResourceListMercureTest.php        # Intégration Mercure
│   ├── ResourceListPollTest.php           # Polling
│   ├── RelationJoinTest.php
│   └── GlobalSearchComponentTest.php
├── Functional/                            # Tests fonctionnels HTTP (actions CRUD)
│   └── (ActionGroupTest, ExportTest, ImportTest, SecurityTest…)
├── Fixtures/
│   ├── Admin/                             # Resources de test (ProductResource, UserResource…)
│   └── Entity/                            # Entités Doctrine de test (Product, User, Tag…)
└── app/                                   # Application Symfony sandbox embarquée pour les tests
    ├── composer.json                      # Dépendances de l'app sandbox
    ├── compose.yaml                       # Docker (PHP + PostgreSQL)
    └── …
```

Lancer les tests :
```bash
docker exec adminbundle-php-1 php /srv/app/bin/phpunit \
  --configuration /srv/phpunit.xml.dist --testdox
```

---

## Créer une nouvelle Resource (checklist)

```php
// 1. Créer src/Admin/InvoiceResource.php
#[AsAdminResource(label: 'Invoices', icon: 'document-text', slug: 'invoice', order: 5)]
final class InvoiceResource extends AbstractResource
{
    public function getEntityClass(): string { return Invoice::class; }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('number')->setSortable()->setSearchable(),
            MoneyField::make('total')->setCurrency('EUR')->setSortable(),
            DateTimeField::make('issuedAt')->setSortable(),
            BooleanField::make('paid'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
            ExportAction::make(),
        ]);
    }
}

// 2. S'assurer que src/Admin/ est autowired/autoconfigured dans config/services.yaml
// App\Admin\:
//     resource: '../src/Admin/'
//     autowire: true
//     autoconfigure: true

// 3. /admin/invoice est disponible automatiquement
```

---

## Ajouter une action modale custom

```php
public function configureModalActions(): ModalActionCollection
{
    return ModalActionCollection::make([
        ModalAction::make('markPaid')
            ->setLabel('Mark as paid')
            ->form([
                DateField::make('paidAt')->setLabel('Payment date'),
            ])
            ->requireRole('ROLE_ACCOUNTANT')
            ->handle(static function (object $record, array $data, EntityManagerInterface $em): void {
                $record->markAsPaid($data['paidAt']);
                // em->flush() est appelé automatiquement par le contrôleur (transaction)
            }),
    ]);
}
```

---

## Étendre via Events

```php
// src/EventSubscriber/InvoiceAdminSubscriber.php
final class InvoiceAdminSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            AfterCreate::class => 'onAfterCreate',
        ];
    }

    public function onAfterCreate(AfterCreate $event): void
    {
        if (!$event->resource instanceof InvoiceResource) { return; }
        // $event->entity = l'entité créée
        // envoyer email, notifier Slack, etc.
    }
}
```

Arrêter la propagation dans `BeforeCreate` annule la persistance (retour au formulaire sans flush).
