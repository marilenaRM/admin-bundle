> **ARCHIVE — Ce fichier est conservé à titre historique.**
> La source de vérité du projet est désormais dans les fichiers racine :
> [`BACKLOG.md`](BACKLOG.md) · [`ROADMAP.md`](ROADMAP.md) · [`DECISIONS.md`](DECISIONS.md) · [`RELEASE_CHECKLIST.md`](RELEASE_CHECKLIST.md)

# LumineAdminBundle — Demo App Backlog (Vitrine Filament-parity)

> Objectif : faire de l'app de démo une vitrine complète de tous les composants du bundle,
> utile comme référence pour tout développeur souhaitant adopter LumineAdminBundle.
> Chaque épic est indépendant. Les resources existantes sont enrichies, de nouvelles créées.

---

## Couverture actuelle des composants

| Composant | Montré dans la démo | Ressource | Lacune |
|---|---|---|---|
| TextField | ✅ | User, Product, Article | — |
| EmailField | ✅ | User | — |
| TextareaField | ✅ | Product, Article | — |
| NumberField | ✅ | Article (viewCount) | Pas de filtre associé |
| MoneyField | ✅ | Product | Pas de summarizer |
| BooleanField | ✅ | User, Product, Article | Pas de toggle inline |
| DateTimeField | ✅ | User, Product, Article | — |
| ChoiceField | ✅ | Article (priority) | Pas de multi-select |
| EnumField | ✅ | Article (status) | Pas de badge coloré |
| RelationField | ✅ | Product (category + tags) | Pas d'autocomplete AJAX |
| CollectionField | ⚠️ | Article (keywords) | Peu visible, non documenté visuellement |
| FileField | ⚠️ | Aucun resource dédié | — |
| ImageField | ⚠️ | Article (coverImage) | Non prominent |
| OneToManyField | ✅ | Category | — |
| Soft Delete | ✅ | Article | — |
| Filtres (4 types) | ⚠️ | Product (4 filtres) + Article (3) | Pas de NumberRange, pas de SelectFilter |
| BulkDeleteAction | ✅ | Product, Article | — |
| BulkAction custom | ❌ | Aucun | — |
| RowAction | ⚠️ | Product | Exemple minimal |
| ModalAction | ❌ | Aucun | — |
| Dashboard dynamique | ❌ | AppDashboard | Données statiques hardcodées |
| BarChart / LineChart | ❌ | AppDashboard | Non configurés |
| Permissions avancées | ⚠️ | LockedProductResource | Pas d'exemple Policy/Voter |
| Wizard / Tabs / Section | ❌ | Aucun | Non implémentés dans le bundle |
| Global Search | ❌ | Aucun | — |

---

## D1 — Enrichir ArticleResource (vitrine des champs riches)

**Objectif** : faire d'ArticleResource la resource de référence montrant le maximum de champs.

### D1-01 — Remplacer TextareaField par RichTextField
Remplacer `TextareaField::make('content')` par `RichTextField::make('content')` avec toolbar standard.
- Affichage liste : extrait 100 caractères texte brut
- Affichage détail : HTML rendu
- Dépend de **B1-01**

### D1-02 — Remplacer CollectionField(keywords) par TagsField
`TagsField::make('keywords')` stocké en JSON. Affichage liste : pills inline.
- Dépend de **B1-04**

### D1-03 — Ajouter EnumField avec badges colorés
Configurer `->badge()->colors([...])` sur `EnumField::make('status')` :
- `Draft` → gris
- `Published` → vert
- `Archived` → rouge
- Dépend de **B2-01**

### D1-04 — Ajouter BulkAction personnalisée : "Publier la sélection"
```php
BulkAction::make('publish')
    ->label('Publier')
    ->icon('check')
    ->action(function (array $ids, EntityManagerInterface $em) {
        foreach ($em->getRepository(Article::class)->findBy(['id' => $ids]) as $article) {
            $article->setStatus(ArticleStatus::Published);
        }
        $em->flush();
    })
```
Illustre `BulkAction` avec Closure (pas uniquement `BulkDeleteAction`).

### D1-05 — Ajouter SelectFilter sur status
```php
SelectFilter::make('status')
    ->options(ArticleStatus::class)
    ->multiple()
```
- Dépend de **B4-02**

### D1-06 — Ajouter Tabs dans le formulaire Article
Organiser les champs en onglets :
- `Contenu` : title, content (rich), coverImage
- `SEO` : slug, metaTitle, metaDescription (si champs ajoutés à l'entité)
- `Publication` : status, publishedAt, featured, priority
- `Métadonnées` : viewCount (readOnly), keywords, deletedAt (readOnly)
- Dépend de **B3-02**

---

## D2 — Enrichir ProductResource (vitrine filtres + actions)

**Objectif** : faire de ProductResource la resource de référence pour les filtres et actions avancées.

### D2-01 — Ajouter NumberRangeFilter sur price
```php
NumberRangeFilter::make('price')->label('Prix (€)')
```
- Dépend de **B4-01**

### D2-02 — Ajouter SelectFilter sur category
```php
SelectFilter::make('category')
    ->options(fn($em) => $em->getRepository(Category::class)->findAll())
    ->multiple()
```
(Complément à l'EntityFilter existant, montrant les deux approches)

### D2-03 — RelationField category avec autocomplete AJAX
Remplacer le select standard par `->searchable()` sur le champ category.
- Illustre la recherche live sur des relations volumineuses
- Dépend de **B6-02**

### D2-04 — Ajouter ModalAction : "Appliquer une remise"
Action de ligne ouvrant une modale avec un champ pourcentage.
```php
ModalAction::make('applyDiscount')
    ->label('Appliquer remise')
    ->form([NumberField::make('percent')->label('% de remise')])
    ->action(fn($record, $data) => $record->applyDiscount($data['percent']))
```
- Dépend de **B5-02**

### D2-05 — BooleanField inStock avec toggle inline
`BooleanField::make('inStock')->inlineToggle()` — clic direct dans la liste.
- Dépend de **B2-03**

### D2-06 — Ajouter Section dans le formulaire Product
```php
Section::make('Tarification')
    ->columns(2)
    ->fields([MoneyField::make('price'), BooleanField::make('inStock')])
Section::make('Classification')
    ->fields([RelationField::make('category'), RelationField::make('tags')])
```
- Dépend de **B3-01**

---

## D3 — Nouvelle resource : OrderResource (vitrine Wizard + relations)

**Objectif** : montrer le formulaire multi-étapes et la gestion de relation HasMany inline.

### D3-01 — Entités Order + OrderItem
```php
// Order : id, customer (ManyToOne User), status (enum), total (computed), createdAt
// OrderItem : id, order (ManyToOne Order), product (ManyToOne Product), quantity, unitPrice
```
Migrations + fixtures de données.

### D3-02 — OrderResource avec Wizard
Formulaire en 3 étapes :
- `Étape 1 — Client` : RelationField(customer) searchable, DateTimeField(expectedAt)
- `Étape 2 — Produits` : RelationManager inline OrderItems (quantity, unitPrice)
- `Étape 3 — Confirmation` : récap lecture seule + EnumField(status)
- Dépend de **B3-03** + **B6-01**

### D3-03 — OrderResource liste avec summarizers
`MoneyField::make('total')->sum()` — affiche le total général en bas du tableau.
- Dépend de **B2-05**

### D3-04 — ModalAction : "Annuler la commande" ✅ (2026-06-08)
Demande une raison (TextareaField) avant d'annuler.
`OrderResource::configureModalActions()` — ModalAction `cancelOrder` avec TextareaField reason, appelle `Order::cancel($reason)`.

### D3-05 — ExportAction sur Orders ✅ (2026-06-08)
Bouton "Exporter CSV" filtré selon les filtres actifs.
`OrderResource::configureActions()` — ExportAction ajouté.

---

## D4 — Nouvelle resource : UserResource enrichie (vitrine sécurité + PasswordField)

**Objectif** : montrer PasswordField, Tabs de formulaire et permissions par enregistrement.

### D4-01 — Ajouter PasswordField sur User
```php
PasswordField::make('password')
    ->withConfirmation()
    ->hashOnSave(fn($v) => password_hash($v, PASSWORD_BCRYPT))
    ->hideOnIndex()
    ->onlyOnDetail() // masqué
```
- Dépend de **B1-03**

### D4-02 — Tabs dans le formulaire User
- `Profil` : name, email
- `Sécurité` : password (avec confirmation), roles
- `Statut` : isActive, createdAt (readOnly)
- Dépend de **B3-02**

### D4-03 — Permission par enregistrement
**Status:** Done (2026-06-06)

Un utilisateur ROLE_ADMIN ne peut pas éditer un autre ROLE_SUPER_ADMIN.

Implementation: `UserResource::canEditRecord blocks ROLE_ADMIN from editing ROLE_SUPER_ADMIN records (instanceof guard, strict in_array, Security injected via #[Required]).`

### D4-04 — ImportAction : importer des utilisateurs CSV
Format CSV : `name,email,roles`
- Validation par ligne, rapport d'erreurs
- Dépend de **B5-03**

---

## D5 — Nouvelle resource : MediaResource (vitrine FileField + ImageField)

**Objectif** : resource dédiée à la gestion de fichiers, montrant FileField et ImageField en détail.

### D5-01 — Entité Media
```php
// Media : id, name, type (enum: Image|Document|Video), filePath, mimeType, fileSize, createdAt
```

### D5-02 — MediaResource avec les deux types de champ
```php
ImageField::make('filePath')
    ->uploadDir('uploads/media/')
    ->maxSize(5 * 1024 * 1024) // 5 Mo
    ->mimeTypes(['image/jpeg', 'image/png', 'image/webp'])

FileField::make('document')
    ->uploadDir('uploads/documents/')
    ->mimeTypes(['application/pdf', 'application/zip'])
```

### D5-03 — Affichage liste avec miniature
Colonne `filePath` → miniature 40×40px pour les images, icône fichier pour les autres types.

### D5-04 — BulkAction : "Supprimer les fichiers physiques"
Illustre une BulkAction avec opération de filesystem (unlink).

---

## D6 — Nouvelle resource : SettingsResource (vitrine KeyValue + Color + Range)

**Objectif** : resource de configuration applicative montrant les champs spéciaux.

### D6-01 — Entité Setting
```php
// Setting : id, key (string, unique), value (json), type (enum: Text|Color|Number|Boolean)
```

### D6-02 — SettingsResource avec champs avancés
```php
ColorField::make('brandColor')
KeyValueField::make('metadata')->hideOnIndex()
RangeField::make('itemsPerPage')->min(5)->max(100)->step(5)
```
- Dépend de **B1-02**, **B1-07**, **B1-05**

### D6-03 — Resource en mode "single record" (pas de liste)
`configureActions()` retourne seulement `EditAction` ; pas de CreateAction ni DeleteAction.
Illustre l'utilisation d'un Resource pour une entité singleton.

---

## D7 — Dashboard avec données réelles

**Objectif** : remplacer les données statiques par de vraies requêtes BDD.

### D7-01 — StatsCards dynamiques
```php
StatsCard::make('Utilisateurs')->value(fn($em) => $em->getRepository(User::class)->count([]))
    ->trend(+5.2)->icon('users')

StatsCard::make('Articles publiés')
    ->value(fn($em) => $em->getRepository(Article::class)
        ->count(['status' => ArticleStatus::Published]))
    ->icon('document-text')

StatsCard::make('Commandes du mois')
    ->value(fn($em) => $em->getRepository(Order::class)->countThisMonth())
    ->trend(-2.1)->icon('shopping-cart')

StatsCard::make('Revenu total')
    ->value(fn($em) => number_format($em->getRepository(Order::class)->sumTotal() / 100, 2).' €')
    ->icon('currency-euro')
```
- Dépend de **B7-02**

### D7-02 — LineChart : articles créés par mois (12 derniers mois)
```php
LineChart::make('Articles par mois')
    ->data(fn($em) => $em->getRepository(Article::class)->countByMonth(12))
    ->labels(['Jan', 'Fév', ..., 'Déc'])
```
- Dépend de **B7-03**

### D7-03 — BarChart : commandes par statut
```php
BarChart::make('Commandes par statut')
    ->data(fn($em) => $em->getRepository(Order::class)->countByStatus())
```

### D7-04 — PieChart : répartition des articles par statut (existant, à rendre dynamique)
Remplacer les valeurs statiques `[15, 9, 4]` par une requête réelle.

### D7-05 — TableWidget : 5 dernières commandes
```php
class RecentOrdersWidget extends AbstractTableWidget
{
    protected function configureResource(): string { return OrderResource::class; }
    protected function configureLimit(): int { return 5; }
    public function configureColumns(): array {
        return [TextField::make('customer'), MoneyField::make('total'), EnumField::make('status')];
    }
}
```
- Dépend de **B7-01** + **D3-01**

---

## D8 — Recherche globale (showcase)

**Objectif** : montrer la recherche cross-resource dans la navbar.

### D8-01 — Activer la recherche globale sur 3 resources
```php
// UserResource
public function isGloballySearchable(): bool { return true; }
public function configureGlobalSearchFields(): array { return ['name', 'email']; }

// ArticleResource
public function isGloballySearchable(): bool { return true; }
public function configureGlobalSearchFields(): array { return ['title', 'content']; }

// ProductResource
public function isGloballySearchable(): bool { return true; }
public function configureGlobalSearchFields(): array { return ['name', 'description']; }
```
- Dépend de **B4-03**

### D8-02 — Résultats avec aperçu
Afficher dans les résultats : icône resource, libellé principal, sous-libellé secondaire.
Ex. : icône user + "Marie Dupont" + "marie@example.com"

---

## D9 — Enrichir la navigation et l'UX

### D9-01 — Badges dynamiques dans la sidebar
Remplacer le badge statique `->badge(3)` de ProductResource par une requête réelle :
```php
->badge(fn($em) => $em->getRepository(Product::class)->count(['inStock' => false]))
->badgeColor('red') // rouge si > 0
```

### D9-02 — NavigationGroup pour les nouvelles resources
```php
NavigationGroup::make('Catalogue', 'shopping-bag')
    // Product, Category, Tag, Media

NavigationGroup::make('Contenu', 'document-text')
    // Article

NavigationGroup::make('Utilisateurs', 'users')
    // User

NavigationGroup::make('Commerce', 'currency-euro')
    // Order

NavigationGroup::make('Configuration', 'cog')
    // Settings
```

### D9-03 — Toasts de confirmation (remplacement flash) ✅ (2026-06-08)
Toutes les actions CRUD déclenchent des toasts (success/error) non bloquants via `lumine_toast_controller.js`.
`flash_messages.html.twig` réécrit (Stimulus), `layout.html.twig` : include avant `</body>`.
  - Implemented: reuses lumine_toast_controller.js from B5-01

---

## D10 — Données de fixtures réalistes

**Objectif** : avoir des données de démo suffisamment riches pour que chaque composant soit visible.

### D10-01 — Fixtures complètes
| Entité | Quantité | Données |
|---|---|---|
| User | 50 | 2 SUPER_ADMIN, 10 ADMIN, 38 USER ; moitié inactifs |
| Category | 8 | Électronique, Vêtements, Livres, Sport, Maison, Alimentation, Beauté, Jouets |
| Tag | 20 | tags variés |
| Product | 200 | répartis dans les catégories, prix variés, 40% hors stock |
| Article | 100 | 40 publiés, 40 brouillons, 20 archivés ; 10 soft-deleted |
| Order | 150 | différents statuts, liés aux users et products |
| OrderItem | 400 | 1–5 lignes par commande |
| Media | 30 | images + PDFs |
| Setting | 10 | clés de configuration variées |

### D10-02 — Commande de reset rapide
```bash
php bin/console doctrine:fixtures:load --no-interaction
```
Toutes les fixtures dans un seul `AppFixtures` avec `Faker` (francophone).

---

## Priorités et ordre de livraison suggéré

### Sprint A — Fond (sans dépendances de nouvelles features bundle)
1. **D10-01/02** Fixtures réalistes
2. **D9-02** Groupes de navigation
3. **D1-03** EnumField badge coloré (B2-01)
4. **D2-05** BooleanField toggle inline (B2-03)
5. **D1-04** BulkAction publier articles
6. **D7-01** StatsCards dynamiques (B7-02)
7. **D7-02/03/04** Charts dynamiques (B7-03)

### Sprint B — Formulaires riches
1. **B3-01** Section + **D2-06** ProductResource sections
2. **B3-02** Tabs + **D1-06** ArticleResource tabs + **D4-02** UserResource tabs
3. **B1-01** RichTextField + **D1-01** Article content
4. **B1-03** PasswordField + **D4-01** UserResource
5. **B1-04** TagsField + **D1-02** Article keywords
6. **B1-06** SlugField (Article ou Product)

### Sprint C — Nouvelles resources
1. **D5-01/02/03/04** MediaResource
2. **D6-01/02/03** SettingsResource
3. **D3-01/02/03** OrderResource + Wizard (B3-03)
4. **D4-03/04** UserResource sécurité + import

### Sprint D — Actions & Filtres avancés
1. **B5-01** Toasts + **D9-03**
2. **B5-02** ModalAction + **D2-04** remise produit + **D3-04** annuler commande
3. **B4-01** NumberRangeFilter + **D2-01**
4. **B4-02** SelectFilter + **D1-05** + **D2-02**
5. **B5-03** ImportAction + **D4-04**
6. **B5-04** ExportAction + **D3-05**

### Sprint E — Relations & Dashboard avancé
1. **B6-01** RelationManager + **D3-02** OrderItems
2. **B6-02** Autocomplete AJAX + **D2-03** category
3. **B7-01** TableWidget + **D7-05** recent orders
4. **D8-01/02** Global Search
5. **D9-01** Badges dynamiques
6. **B8-02** Permission par enregistrement + **D4-03**
