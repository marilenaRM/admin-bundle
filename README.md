# AdminBundle

Panel d'administration moderne pour Symfony 7.x, inspiré de Filament PHP.

CRUD auto-généré · Sidebar fixe · Tailwind CSS · Alpine.js · Doctrine ORM · Sécurité Symfony native · Recherche live (LiveComponents)

---

## Démarrage rapide (Docker)

**Prérequis :** Docker 24+ et Docker Compose v2

```bash
make install
```

L'application est disponible sur **http://localhost:8081**

| Identifiant | Valeur |
|---|---|
| Email | `admin@example.com` |
| Mot de passe | `admin` |

---

## Architecture Docker

```
docker-compose.yml
├── php     PHP 8.3-FPM (port interne 9000)
├── nginx   Nginx 1.27 → http://localhost:8081
└── db      PostgreSQL 16 → localhost:5432
```

Le bundle est monté en volume dans `/srv/` et référencé par l'app de test (`app/`) via un dépôt Composer de type `path` avec symlink.  
Toute modification du code source du bundle est immédiatement visible sans redémarrage.

### Variables d'environnement

Le fichier `.env` à la racine configure Docker Compose :

| Variable | Défaut | Description |
|---|---|---|
| `HTTP_PORT` | `8081` | Port HTTP exposé par Nginx |
| `POSTGRES_PORT` | `5432` | Port PostgreSQL exposé |
| `POSTGRES_USER` | `app` | Utilisateur PostgreSQL |
| `POSTGRES_PASSWORD` | `app` | Mot de passe PostgreSQL |
| `POSTGRES_DB` | `app` | Nom de la base |

Créez `.env.local` pour surcharger sans modifier le fichier versionné.

---

## Commandes Make

```bash
make install         # Installation complète (1ère fois)
make up              # Démarre les conteneurs
make down            # Arrête les conteneurs
make restart         # Redémarre

make fixtures        # Recharge les données de démo
make schema          # Met à jour le schéma après ajout d'entité
make cc              # Vide le cache Symfony

make tailwind        # Compile le CSS Tailwind (une fois)
make tailwind-watch  # Compile en mode watch (développement)

make test            # Lance les tests fonctionnels

make sh              # Shell dans le conteneur PHP
make logs            # Logs en temps réel

make composer CMD="require foo/bar"          # Composer
make php CMD="php bin/console debug:router"  # Commande Symfony
```

---

## Développement local — étapes de build

### Première installation
```bash
make install   # Fait tout : Docker, Composer, BDD, fixtures, CSS Tailwind
```

### Après modification des templates Twig du bundle
Le CSS Tailwind est compilé à partir des classes présentes dans les templates. Toute modification de template nécessite une recompilation :
```bash
make tailwind
```

En développement actif, utiliser le mode watch (dans un terminal dédié) :
```bash
make tailwind-watch
```

### Après modification des services PHP du bundle
Le container DI est mis en cache. Vider le cache après tout changement PHP :
```bash
make cc
```

### La recherche live ne fonctionne pas

La recherche live est propulsée par **Symfony UX LiveComponent** (Stimulus + AJAX). Si elle ne répond pas aux saisies :

1. **Vérifier que le cache est vide** après les modifications de Phase 2 :
   ```bash
   make cc
   ```

2. **Vérifier la console navigateur** — une erreur JavaScript empêche l'initialisation de Stimulus. Cause typique : les assets n'ont pas été compilés ou le cache contient une version stale.

3. **Vérifier que le CSS a été compilé** (le fichier doit exister) :
   ```bash
   make php CMD="ls /srv/app/var/tailwind/"
   # doit afficher : app.built.css
   ```
   Si absent : `make tailwind`

4. **Séquence complète de reset** en cas de blocage :
   ```bash
   make down && make install
   ```

### Flux technique de la recherche live

```
[navigateur] frappe → debounce 300 ms
    → Stimulus live controller (data-model="on(input)|debounce(300)|q")
    → POST /_components/Admin:ResourceList  (AJAX)
    → ResourceListComponent::buildQueryBuilder()  (Doctrine LIKE)
    → HTML morphé → DOM mis à jour sans rechargement
```

---

## Intégration dans votre application Symfony

### 1. Installation

```bash
composer require maruf/admin-bundle
composer require symfony/asset-mapper symfony/asset symfony/ux-live-component
composer require symfonycasts/tailwind-bundle
```

### 2. Configuration

```yaml
# config/packages/admin.yaml
admin:
    title: 'Mon Administration'
    route_prefix: '/admin'      # préfixe configurable
    primary_color: 'indigo'
    dark_mode: false
    security:
        guard_role: 'ROLE_ADMIN'
        login_route: 'app_login'
```

### 3. Routes

```yaml
# config/routes/admin.yaml
_admin:
    resource: '@AdminBundle/config/routes.yaml'
```

### 4. Assets (Tailwind + Alpine.js)

```bash
# Télécharger le binaire Tailwind et compiler le CSS
php bin/console tailwind:build
```

Dans votre `assets/styles/app.css`, ajoutez les sources du bundle :

```css
@import "tailwindcss";

@source "../vendor/maruf/admin-bundle/templates/**/*.twig";
@source "./templates/**/*.twig";
```

### 5. Créer une Resource

```bash
php bin/console make:admin:resource User
```

Ou manuellement :

```php
// src/Admin/UserResource.php
#[AsAdminResource(label: 'Utilisateurs', order: 1)]
final class UserResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return User::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')->setSortable()->setSearchable(),
            EmailField::new('email')->setSortable(),
            BooleanField::new('isActive')->setLabel('Actif'),
            DateTimeField::new('createdAt')->setSortable()->hideInForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
            DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
```

### 6. Autodiscovery (services.yaml)

```yaml
App\Admin\:
    resource: '../src/Admin/'
    autoconfigure: true
    autowire: true
```

---

## Champs disponibles

| Classe | Type Symfony Form | Rendu liste |
|---|---|---|
| `TextField` | `TextType` | Texte brut |
| `EmailField` | `EmailType` | Texte brut |
| `NumberField` | `NumberType` | Nombre formaté (monospace) |
| `DateTimeField` | `DateTimeType` | Date `jj/mm/aaaa HH:mm` |
| `BooleanField` | `CheckboxType` | Badge vert/rouge |
| `RelationField` | `EntityType` | `__toString()` de l'entité liée |

**Modificateurs communs :**

```php
TextField::new('name')
    ->setLabel('Nom')     // libellé personnalisé
    ->setSortable()       // colonne triable en liste
    ->setSearchable()     // inclus dans la recherche fulltext
    ->hideInList()        // masqué en liste, visible en formulaire
    ->hideInForm()        // visible en liste, masqué en formulaire

// Relation ManyToOne
RelationField::forEntity('category', Category::class, 'name')
```

---

## Actions disponibles

```php
ActionCollection::make([
    CreateAction::make(),                              // bouton "Nouveau"
    EditAction::make(),                                // bouton "Modifier"
    DeleteAction::make()->requireRole('ROLE_ADMIN'),   // visible selon le rôle
])
```

---

## Structure du bundle

```
src/
├── AdminBundle.php                   AbstractBundle (configure + loadExtension)
├── Attribute/AsAdminResource.php     Attribut PHP 8.3
├── Controller/AdminController.php    CRUD dynamique (new, edit, delete)
├── Component/ResourceListComponent.php  LiveComponent — liste + recherche live
├── Registry/ResourceRegistry.php    Collecte les services taggés
├── Resource/AbstractResource.php    Classe de base injectable
├── Routing/AdminRouteLoader.php     RouteLoader dynamique (route_prefix configurable)
├── Field/                            TextField, EmailField, NumberField, RelationField…
├── Action/                           CreateAction, EditAction, DeleteAction
├── Twig/AdminExtension.php           Variables globales Twig
└── Maker/MakeAdminResource.php       make:admin:resource

templates/
├── layout.html.twig                  Sidebar + navbar (AssetMapper + importmap)
├── dashboard.html.twig               Stats cards
├── components/
│   └── ResourceList.html.twig        Template du LiveComponent (search live)
└── resource/
    ├── list.html.twig                Embarque le LiveComponent
    ├── new.html.twig                 Formulaire création
    └── edit.html.twig                Formulaire édition + suppression
```

---

## Stack

- PHP 8.3+
- Symfony 7.x
- Doctrine ORM 3.x
- Twig 3.x
- Tailwind CSS v4 (via `symfonycasts/tailwind-bundle` + AssetMapper)
- Alpine.js 3.x via importmap (sidebar mobile, modals, flash dismiss)
- Symfony UX LiveComponent (recherche temps réel avec debounce)
