> **ARCHIVE — Ce fichier est conservé à titre historique.**
> La source de vérité du projet est désormais dans les fichiers racine :
> [`BACKLOG.md`](BACKLOG.md) · [`ROADMAP.md`](ROADMAP.md) · [`DECISIONS.md`](DECISIONS.md) · [`RELEASE_CHECKLIST.md`](RELEASE_CHECKLIST.md)

# LumineAdminBundle — Bundle Backlog (Roadmap Filament-parity)

> Objectif : hisser le bundle au niveau de Filament (Laravel) en richesse de composants,
> flexibilité et expérience développeur. Chaque épic est indépendant et livrable séparément.

---

## État actuel

| Domaine | Existant | Manquant vs Filament |
|---|---|---|
| Champs (fields) | 16 types | RichText, Color, Password, Tags, Range, Slug, Code, KeyValue |
| Colonnes liste | Même classe que le champ | BadgeColumn, IconColumn, ToggleColumn, LinkColumn indépendants |
| Layout de formulaire | Flat (liste de champs) | Sections, Tabs, Accordion, Wizard, Grid |
| Filtres | 4 types | NumberRange, EnumFilter, recherche globale, filtre inline |
| Actions | CRUD + BulkDelete + RowAction | Modal avec formulaire, Import, Notification toast, URL |
| Relations | RelationField, OneToManyField | HasMany inline, pivot, autocomplete AJAX |
| Dashboard | 4 widgets Chart.js | TableWidget, données dynamiques, tendances |
| Sécurité | canCreate/Edit/Delete/Show + requireRole | Policy Symfony, permission par enregistrement |
| DX | make:admin:resource | make:admin:filter, make:admin:dashboard, PHPStan |

---

## B1 — Champs riches (Rich Fields)

### B1-01 — RichTextField (éditeur WYSIWYG)
**Priorité: Haute**

Champ formulaire avec éditeur TipTap (UX TipTap) ou Quill.
- Affichage liste : extrait texte brut tronqué (150 car.)
- Affichage détail : HTML rendu (safe, `raw` Twig filtré)
- Config : `->toolbar(['bold', 'italic', 'link', 'list', 'heading'])` optionnel
- Asset : importmap `@tiptap/core` ou UX TipTap bundle si disponible

```php
RichTextField::make('content')
    ->toolbar(['bold', 'italic', 'link', 'bulletList', 'heading'])
    ->hideOnIndex()
```

### B1-02 — ColorField (sélecteur de couleur)
**Priorité: Moyenne**

Champ HTML `<input type="color">` avec rendu en pastille couleur.
- Affichage liste/détail : pastille CSS `background-color`
- Stockage : hex string `#RRGGBB`
- Option `->withAlpha()` : rgba format

```php
ColorField::make('brandColor')->withAlpha()
```

### B1-03 — PasswordField (saisie mot de passe) ✅ LIVRÉ (feat/b1-03-d4-01-password-field)

Champ `<input type="password">` avec bouton toggle visibilité (Stimulus).
- `renderValue()` → `—` (jamais le hash en liste) · `renderDetailValue()` → `••••••`
- `->hideOnDetail()` : nouveau `LayoutTag::HIDE_ON_DETAIL` + `isShownOnDetail()` sur `FieldInterface`
- `->withConfirmation()` : `RepeatedPasswordType` (compound) — deux sous-champs `first`/`second`, validation cross-field via `POST_SUBMIT`, transformer extrait `first` et hash
- `->hashOnSave(\Closure)` : `CallbackTransformer` — capture le hash courant à `transform()` time et le restitue si le champ est laissé vide en édition (évite d'écraser le hash avec `''`)
- Stimulus controller `lumine-password` : toggle `input.type` password↔text + ARIA-label

```php
PasswordField::make('password')
    ->withConfirmation()
    ->hashOnSave(static fn (string $v): string => password_hash($v, PASSWORD_BCRYPT))
    ->hideOnIndex()
    ->hideOnDetail()
```

### B1-04 — TagsField (saisie de tags libres)
**Priorité: Moyenne**

Saisie multi-valeurs sous forme de chips/pills. Séparateur configurable (virgule par défaut).
- Stockage : `array` (doctrine type `json`) ou `CollectionType` → relations
- Alpine.js : ajout/suppression de tag sans rechargement
- Option `->allowNewTags(false)` : restreint aux valeurs prédéfinies
- Affichage liste : pills inline

```php
TagsField::make('keywords')->separator(',')->allowNewTags()
```

### B1-05 — RangeField (slider numérique)
**Priorité: Basse**

`<input type="range">` avec affichage valeur courante.
- `->min()`, `->max()`, `->step()`
- Affichage liste : valeur simple ou barre de progression optionnelle

```php
RangeField::make('priority')->min(1)->max(10)->step(1)
```

### B1-06 — SlugField (slug auto-généré) ✅ LIVRÉ (commit 3c6324e, feat/b1-06-d1-05-slug-field)

Champ text avec génération automatique de slug depuis un autre champ.
- `->generatedFrom('name')` : écoute l'événement `input` Stimulus sur le champ source
- Verrouillé si non vide, bouton "Régénérer" pour forcer (readOnly, pas disabled)
- Slugification JS via `normalize('NFD') + /\p{M}/gu`

```php
SlugField::make('slug')->generatedFrom('name')
```

### B1-07 — KeyValueField (paires clé-valeur)
**Priorité: Basse**

Éditeur de tableau associatif. Stocké en JSON.
- Ajouter/supprimer des lignes (Alpine.js, même approche que CollectionField)
- `->keyLabel()` / `->valueLabel()` pour personnaliser les en-têtes

```php
KeyValueField::make('metadata')
    ->keyLabel('Attribut')
    ->valueLabel('Valeur')
    ->hideOnIndex()
```

---

## B2 — Colonnes de liste indépendantes (Column types)

> Actuellement le même objet Field sert pour formulaire ET liste. Filament sépare
> Table Columns et Form Fields. On peut atteindre la même richesse sans refactorer :
> ajouter des _modificateurs de rendu_ sur les champs existants.

### B2-01 — Rendu Badge sur champ (BadgeColumn behavior) ✅
**Priorité: Haute — LIVRÉ (PR#1 open, feat/b2-01-badge-column)**

Modificateur `->badge()` sur tous les champs (TextField, ChoiceField, EnumField, BooleanField, NumberField, DateTimeField, MoneyField).
- Map valeur → couleur : `->colors(['draft' => 'gray', 'published' => 'green', 'archived' => 'red'])`
- Ou Closure : `->color(fn($v) => $v > 100 ? 'red' : 'green')`
- `colors()`/`color()` activent badge mode implicitement ; appeler les deux ensemble lève `\LogicException`
- Rendu : `<span class="badge badge-{color}">label</span>`

**Dette technique (à faire avant B2-02 si le pattern se répète) :** refactorer `renderValue()` en `final` dans `AbstractField` + template method `renderRawValue()` pour que le badge wrapping soit impossible à oublier dans un sous-champ.

```php
EnumField::make('status')
    ->badge()
    ->colors([
        ArticleStatus::Draft->value      => 'gray',
        ArticleStatus::Published->value  => 'green',
        ArticleStatus::Archived->value   => 'red',
    ])
```

### B2-02 — Rendu Icône (IconColumn behavior)
**Priorité: Moyenne**

Modificateur `->icon()` sur BooleanField ou ChoiceField.
- Map valeur → icône Heroicon : `->icons([true => 'check-circle', false => 'x-circle'])`
- Couleur optionnelle par valeur
- Filament : `IconColumn::make('is_featured')->boolean()`

```php
BooleanField::make('inStock')
    ->icon()
    ->icons([true => 'check-circle', false => 'x-circle'])
    ->colors([true => 'green', false => 'red'])
```

### B2-03 — ToggleColumn (basculement inline)
**Priorité: Moyenne**

Toggle booléen cliquable directement dans la liste, sans rechargement de page.
- LiveComponent `action()` ou appel AJAX Symfony UX
- CSRF protégé
- Flash toast sur succès/erreur (dépend de B5-01)

```php
BooleanField::make('isActive')->inlineToggle()
```

### B2-04 — LinkColumn (lien externe/interne)
**Priorité: Basse**

Rend la valeur comme un hyperlien `<a href="">`.
- `->url(fn($record) => $record->getWebsiteUrl())`
- `->openInNewTab()` : ajoute `target="_blank" rel="noopener"`

```php
TextField::make('website')
    ->url(fn($r) => $r->getWebsite())
    ->openInNewTab()
```

### B2-05 — Summarizers (agrégats bas de tableau)
**Priorité: Basse**

Ligne de résumé affichée sous le tableau.
- `->sum()`, `->avg()`, `->count()`, `->min()`, `->max()` sur NumberField, MoneyField
- Calculé côté SQL (aggregate dans le QB ou requête séparée)

```php
MoneyField::make('price')->sum()->avg()
NumberField::make('viewCount')->sum()
```

---

## B3 — Layout de formulaire

> Filament propose Sections, Tabs, Wizard, Fieldset, Grid.
> Implémentation : introduire des `LayoutComponent` dans `configureFields()`.

### B3-01 — Section (regroupement avec titre) ✅

Bloc card/box regroupant des champs avec titre optionnel et description.
- `->collapsible()` : accordéon Alpine.js
- `->columns(2)` : grille interne CSS Grid

```php
Section::make('Contenu')
    ->description('Corps principal de l\'article')
    ->collapsible()
    ->columns(2)
    ->fields([
        RichTextField::make('content'),
        ImageField::make('coverImage'),
    ])
```

**Livré** — PR feat/b3-01-section-layout.

**Limitations connues (BACKLOG) :**

#### B3-01-F1 — Section : collapsible/columns ignorés sur la page de détail
**Priorité: Basse**
La page `show` rend les sections comme des blocs plats sans accordéon ni grille multi-colonnes.
À corriger dans un template `_detail_section.html.twig` dédié avec la même logique Alpine.js.

#### B3-01-F2 — FieldCollection : count() vs getIterator() incohérent
**Priorité: Basse**
`count($collection)` retourne le nombre de champs feuilles (depuis `$fieldMap`) tandis que
`foreach ($collection)` itère les items top-level incluant les objets `Section`.
À corriger en alignant les deux sur la même sémantique (soit items, soit feuilles).

### B3-02 — Tabs (onglets de formulaire) ✅
**Priorité: Haute**

Navigation par onglets dans le formulaire create/edit.
- Alpine.js pour la commutation sans rechargement
- Validation : erreurs affichées même sur l'onglet inactif (badge rouge sur l'onglet)
- Persistance de l'onglet actif via `x-model` ou URL hash

```php
Tabs::make()
    ->tab('Général', fields: [
        TextField::make('title'),
        SlugField::make('slug')->generatedFrom('title'),
    ])
    ->tab('SEO', fields: [
        TextField::make('metaTitle'),
        TextareaField::make('metaDescription'),
    ])
    ->tab('Publication', fields: [
        EnumField::make('status'),
        DateTimeField::make('publishedAt'),
    ])
```

### B3-03 — Wizard (formulaire multi-étapes)
**Priorité: Moyenne**

Formulaire découpé en étapes séquentielles avec validation par étape.
- `Step::make('label')` avec champs + règles de validation de l'étape
- Navigation précédent/suivant ; soumission uniquement à la dernière étape
- Indicateur de progression visuel (stepper)
- Pas de rechargement (LiveComponent ou Alpine.js state)

```php
Wizard::make()
    ->step('Informations', fields: [...])
    ->step('Adresse', fields: [...])
    ->step('Confirmation', fields: [...])
```

### B3-04 — Grid (colonnes dans un groupe de champs)
**Priorité: Moyenne**

Modificateur `->columns(n)` disponible sur `configureFields()` directement ou via Section.
- CSS Grid `grid-cols-{n}` Tailwind
- `->columnSpan(2)` sur un champ pour couvrir plusieurs colonnes

```php
// Dans configureFields(), les champs s'étalent sur 2 colonnes
// Certains champs occupent la pleine largeur
TextareaField::make('description')->columnSpan('full')
```

---

## B4 — Filtres (nouvelles stratégies)

### B4-01 — NumberRangeFilter ✅ (PR#20 OPEN)
**Priorité: Haute**

Deux inputs numériques (min/max) pour filtrer une colonne numérique ou monétaire.
- Même pattern que DateRangeFilter
- Applique `BETWEEN` ou `>= / <=` selon les valeurs renseignées
- Auto-swap bornes inversées ; bind `Types::DECIMAL` (string, pas float)

```php
NumberRangeFilter::make('price')->label('Prix (€)')
```

### B4-02 — SelectFilter / EnumFilter ✅ (PR#20 OPEN)
**Priorité: Haute**

Select ou checkboxes multi-sélection pour filtrer par choix multiples.
- `->options()` : tableau statique, Closure (EM injecté) ou BackedEnum class-string
- `->multiple()` : génère `IN (:values)` au lieu de `= :value`
- `->asRelation()` : utilise `IDENTITY()` pour FK
- `->withField()` : découple la clé de registre du chemin DQL (hérité d'AbstractFilter)

```php
SelectFilter::make('status')
    ->options(ArticleStatus::class)
    ->multiple()
```

### B4-03 — Recherche globale (Global Search) ✅
**Priorité: Haute**

Barre de recherche dans la navbar qui interroge tous les resources ayant `->globallySearchable()`.
- Endpoint LiveComponent ou route dédiée `admin_global_search`
- Résultats groupés par resource avec icône et lien vers la fiche
- Champs interrogés : configurable par resource via `configureGlobalSearchFields()`
- Debounce 300ms, min 2 caractères
- Implémenté via `GlobalSearchComponent` (#[AsLiveComponent]) · 7 tests · soft-delete guard · IDOR canShow() guard

```php
// Dans AbstractResource
public function configureGlobalSearchFields(): array
{
    return ['name', 'email']; // colonnes LIKE %term%
}

// Activer
public function isGloballySearchable(): bool { return true; }
```

### B4-04 — Filtre inline (par colonne)
**Priorité: Basse**

Petite icône filtre dans l'en-tête de colonne, ouvre un popover avec le filtre associé.
- Lié au même système de filtres que le panneau latéral
- Alpine.js popover, fermeture au clic extérieur
- Indicateur visuel (icône colorée) si filtre actif sur la colonne

---

## B5 — Actions riches

### B5-01 — Système de notifications Toast
**Priorité: Haute**

Remplacer les flash messages Symfony par un système de toasts non-bloquants.
- Service `AdminNotifier` : `->success()`, `->warning()`, `->error()`, `->info()`
- Rendu Alpine.js : file de toasts avec auto-dismiss (4s) et fermeture manuelle
- Compatible LiveComponent (event Symfony UX `dispatchBrowserEvent`)
- Rétrocompatible : les flash Symfony existants sont convertis automatiquement

```php
// Dans un Resource ou Controller
$this->adminNotifier->success('Article publié avec succès.');
```

### B5-02 — Action Modal avec formulaire
**Priorité: Haute**

Action (row ou bulk) qui ouvre une modale avec un mini-formulaire avant d'exécuter.
- `ModalAction::make('sendEmail')` avec `->form([...fields...])` et `->action(Closure)`
- Validation du formulaire dans la modale (contraintes Symfony)
- Modale rendue via Twig partial + Alpine.js

```php
ModalAction::make('sendReminder')
    ->label('Envoyer rappel')
    ->icon('envelope')
    ->form([
        TextareaField::make('message')->label('Message personnalisé'),
    ])
    ->action(fn($record, $data) => $this->mailer->sendReminder($record, $data['message']))
```

### B5-03 — ImportAction (import CSV/XLSX)
**Priorité: Moyenne**

Action de page "Importer" qui ouvre un formulaire d'upload puis traite le fichier ligne par ligne.
- Mapping colonnes CSV ↔ propriétés entité (config dans Resource)
- Validation par ligne, rapport d'erreurs téléchargeable
- Batch via Messenger (optionnel, dépend du projet)
- Génère route `admin_resource_import`

```php
ImportAction::make()
    ->columns(['name' => 'name', 'price' => 'price'])
    ->chunkSize(500)
```

### B5-04 — DownloadAction / ExportAction par resource
**Priorité: Moyenne**

Bouton "Exporter" en haut de liste avec sélection du format (CSV, XLSX, JSON).
- Sélection des colonnes à exporter (par défaut : champs visibles sur l'index)
- Respecte les filtres actifs (export du résultat courant)
- Dépend du QB courant du LiveComponent

### B5-05 — Actions URL
**Priorité: Basse**

Action qui redirige simplement vers une URL externe ou interne sans traitement serveur.
- `UrlAction::make('preview')->url(fn($r) => '/preview/'.$r->getSlug())->openInNewTab()`

---

## B6 — Relations avancées

### B6-01 — RelationManager (HasMany inline) ✅
**Priorité: Haute**

Onglet ou panneau sur la vue détail/édition affichant les enregistrements liés avec CRUD inline.
- Liste paginée des entités liées
- Actions create/edit/delete directement dans le panneau
- Analogue au `RelationManager` de Filament
- Config dans Resource : `configureRelationManagers(): array`

> Livré — `AbstractRelationManager` (plain class, `new $rmClass()`), 3 routes `/relation/`, controller methods `relationNew/Edit/Delete`, panel server-rendered sur show.html.twig (`#relation-{relationship}`), CSRF token `relation_delete_{relId}`, template `@LumineAdmin/relation/form.html.twig`. Démo : `Comment` → `Article` via `ArticleCommentsRelationManager`.

```php
// ArticleResource
public function configureRelationManagers(): array
{
    return [CommentsRelationManager::class];
}

// CommentsRelationManager extends AbstractRelationManager
class CommentsRelationManager extends AbstractRelationManager
{
    protected string $relationship = 'comments';

    public function configureFields(): array { ... }
    public function configureActions(): ActionCollection { ... }
}
```

### B6-02 — RelationField avec autocomplete AJAX
**Priorité: Haute**

Select avec recherche live (typeahead) pour les relations avec beaucoup d'enregistrements.
- `->searchable()` sur RelationField : remplace le `<select>` par un input avec suggestions
- Endpoint `/admin/_autocomplete/{resource}/{field}` protégé
- Debounce 300ms, min 2 caractères, résultats limités à 20

**Note:** BKL-076 a livré la limite de résultats (setMaxResults) comme prérequis intermédiaire pour les EntityFilter.

```php
RelationField::make('author')
    ->searchable()
    ->searchColumns(['name', 'email'])
```

### B6-03 — BelongsToMany avec champs pivot
**Priorité: Moyenne**

Amélioration de RelationField many-to-many pour gérer les données de la table pivot.
- `->pivotFields([TextField::make('displayOrder')])` : champs éditables sur la relation
- Rendu : tableau inline avec les entités liées + colonnes pivot

---

## B7 — Dashboard enrichi

### B7-01 — TableWidget (tableau dans le dashboard) ✅
**Priorité: Haute — LIVRÉ**

Widget affichant un tableau de données (N derniers enregistrements) dans le dashboard.
- Extend `AbstractTableWidget` → `configureResource()` + `configureLimit()`
- Rendu via le composant `table.html.twig` existant
- Clic sur une ligne → vue détail du resource

```php
class RecentArticlesWidget extends AbstractTableWidget
{
    protected function configureResource(): string { return ArticleResource::class; }
    protected function configureLimit(): int { return 5; }
    public function configureColumns(): array { ... }
}
```

### B7-02 — StatsCard avec données dynamiques et tendance
**Priorité: Haute**

Améliorer StatsCard pour accepter une Closure (calcul réel en BDD) + indicateur de tendance.
- `->value(fn(EntityManagerInterface $em) => $em->getRepository(...)->count([]))` 
- `->trend(+12.5)` : affiche `+12.5 %` en vert ou rouge avec icône flèche
- `->description()` : ligne secondaire sous la valeur
- `->icon()` : icône Heroicon dans la card

```php
StatsCard::make('Utilisateurs actifs')
    ->value(fn($em) => $em->getRepository(User::class)->countActive())
    ->trend(+5.2)
    ->icon('users')
    ->description('Ce mois-ci')
```

### B7-03 — ChartWidget avec données dynamiques
**Priorité: Moyenne**

Charts acceptant une Closure pour les données au lieu d'un tableau statique.
- `->data(fn($em) => [...])` : injection de l'EntityManager
- Cache optionnel : `->cacheFor(300)` (secondes, via Symfony Cache)

---

## B8 — Sécurité & Policies

### B8-01 — Intégration Policy Symfony (Voter)
**Priorité: Moyenne**

Permettre de déléguer les permissions à un Voter Symfony existant.
- `AbstractResource::getPolicy(): ?string` retourne la classe du Voter
- `canCreate/Edit/Delete/Show()` appellent `$security->isGranted('CREATE', $entity)` si policy définie
- Surcharge possible par Resource (logique métier complexe)

### B8-02 — Permission par enregistrement
**Priorité: Moyenne**

Vérifier la permission non plus au niveau du type d'action mais sur l'entité spécifique.
- `canEditRecord(object $record): bool` sur AbstractResource
- `canDeleteRecord(object $record): bool`
- Utilisé par AdminController avant d'afficher les actions par ligne

```php
public function canDeleteRecord(object $record): bool
{
    return $record->getAuthor() === $this->security->getUser()
        || $this->security->isGranted('ROLE_SUPER_ADMIN');
}
```

---

## B9 — UX & Interface

### B9-01 — Tri par drag & drop (Reorder)
**Priorité: Basse**

Permettre de réordonner les lignes par glisser-déposer.
- `->reorderable('sortOrder')` sur AbstractResource : active la colonne de tri
- Persist via AJAX PATCH endpoint dédié
- Entité doit avoir un champ `sortOrder` (integer)

### B9-02 — Édition inline de cellule
**Priorité: Basse**

Clic sur une cellule de la liste → input éditable en place, sauvegarde sans rechargement.
- `->inlineEditable()` sur TextField, NumberField, BooleanField
- LiveComponent action `updateField($field, $value)` ou AJAX

### B9-03 — Groupement de lignes
**Priorité: Basse**

Regrouper les lignes du tableau par valeur d'une colonne.
- `->groupBy('status')` sur AbstractResource
- En-tête de groupe collapsible avec compte

### B9-04 — Vue Kanban (alternative à la liste)
**Priorité: Basse**

Vue alternative en colonnes Kanban pour les resources avec statut.
- `->defaultView('kanban')` sur AbstractResource
- `->kanbanColumn('status')` : colonne de regroupement
- Drag & drop pour changer de colonne → persist AJAX

---

## B10 — Expérience Développeur (DX)

### B10-01 — make:admin:filter
**Priorité: Haute**

Commande Maker pour générer un filtre personnalisé.
```bash
php bin/console make:admin:filter ProductStatusFilter
```
Génère une classe extending `AbstractFilter` avec la méthode `apply()` prête à compléter.

### B10-02 — make:admin:dashboard
**Priorité: Moyenne**

Commande Maker pour générer un dashboard avec widgets préconfigurés.

### B10-03 — make:admin:relation-manager
**Priorité: Moyenne**

Commande Maker pour générer un RelationManager (dépend de B6-01).

### B10-04 — Extension PHPStan
**Priorité: Basse**

Règles PHPStan pour valider la configuration des Resources :
- `configureFields()` doit retourner un tableau non vide
- Les types de champs utilisés doivent être compatibles avec le type Doctrine du mapping
- Avertissement si `requireRole()` sur une action sans garde global

### B10-05 — Profiler Symfony (DataCollector)
**Priorité: Basse**

Panel dans la Symfony Toolbar/Profiler affichant :
- Resources enregistrés (nom, entité, actions)
- Requêtes QB générées par le LiveComponent
- Filtres actifs et leur impact sur la requête

---

## Priorités et dépendances

```
Haute priorité (à faire en premier)
├── B1-01 RichTextField
├── B1-03 PasswordField
├── B2-01 BadgeColumn (modificateur)
├── B3-01 Section
├── B3-02 Tabs
├── B4-01 NumberRangeFilter
├── B4-02 SelectFilter/EnumFilter
├── B4-03 Global Search
├── B5-01 Toast Notifications  ← prérequis de B5-02
├── B5-02 Modal Action         ← prérequis de B5-03
├── B6-01 RelationManager      ← prérequis de B10-03
├── B6-02 RelationField AJAX
├── B7-01 TableWidget
├── B7-02 StatsCard dynamique
└── B10-01 make:admin:filter

Moyenne priorité
├── B1-02 ColorField
├── B1-04 TagsField
├── B1-06 SlugField
├── B2-02 IconColumn
├── B2-03 ToggleColumn
├── B3-03 Wizard
├── B3-04 Grid
├── B4-04 Filtre inline
├── B5-03 ImportAction
├── B5-04 ExportAction améliorée
├── B6-03 Pivot BelongsToMany
├── B7-03 ChartWidget dynamique
├── B8-01 Policy Voter
├── B8-02 Permission par enregistrement
└── B10-02/03 Makers dashboard/relation-manager

Basse priorité
├── B1-05 RangeField
├── B1-07 KeyValueField
├── B2-04 LinkColumn
├── B2-05 Summarizers
├── B5-05 UrlAction
├── B9-01 Reorder drag & drop
├── B9-02 Inline cell edit
├── B9-03 Groupement de lignes
├── B9-04 Vue Kanban
├── B10-04 PHPStan extension
└── B10-05 Profiler DataCollector
```
