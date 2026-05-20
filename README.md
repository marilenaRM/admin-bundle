# AdminBundle

Panel d'administration moderne pour Symfony 7.x, inspiré de Filament PHP.

CRUD auto-généré · Sidebar fixe · Tailwind CSS · Doctrine ORM · Sécurité Symfony native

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
├── nginx   Nginx 1.27 → http://localhost:8080
└── db      PostgreSQL 16 → localhost:5432
```

Le bundle est monté en volume dans `/srv/` et référencé par l'app de test (`app/`) via un dépôt Composer de type `path` avec symlink.  
Toute modification du code source du bundle est immédiatement visible sans redémarrage.

### Variables d'environnement

Le fichier `.env` à la racine configure Docker Compose :

| Variable | Défaut | Description |
|---|---|---|
| `HTTP_PORT` | `8080` | Port HTTP exposé par Nginx |
| `POSTGRES_PORT` | `5432` | Port PostgreSQL exposé |
| `POSTGRES_USER` | `app` | Utilisateur PostgreSQL |
| `POSTGRES_PASSWORD` | `app` | Mot de passe PostgreSQL |
| `POSTGRES_DB` | `app` | Nom de la base |

Créez `.env.local` pour surcharger sans modifier le fichier versionné.

---

## Commandes Make

```bash
make install       # Installation complète (1ère fois)
make up            # Démarre les conteneurs
make down          # Arrête les conteneurs
make restart       # Redémarre

make fixtures      # Recharge les données de démo
make schema-update # Met à jour le schéma après ajout d'entité
make cc            # Vide le cache Symfony

make sh            # Shell dans le conteneur PHP
make logs          # Logs en temps réel

make composer CMD="require foo/bar"          # Composer
make php CMD="php bin/console debug:router"  # Commande Symfony
```

---

## Intégration dans votre application Symfony

### 1. Installation

```bash
composer require maruf/admin-bundle
```

### 2. Configuration

```yaml
# config/packages/admin.yaml
admin:
    title: 'Mon Administration'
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

### 4. Créer une Resource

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

### 5. Autodiscovery (services.yaml)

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

**Modificateurs communs :**

```php
TextField::new('name')
    ->setLabel('Nom')     // libellé personnalisé
    ->setSortable()       // colonne triable en liste
    ->setSearchable()     // inclus dans la recherche fulltext
    ->hideInList()        // masqué en liste, visible en formulaire
    ->hideInForm()        // visible en liste, masqué en formulaire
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
├── AdminBundle.php                  AbstractBundle (configure + loadExtension)
├── Attribute/AsAdminResource.php    Attribut PHP 8.3
├── Controller/AdminController.php   CRUD dynamique
├── Registry/ResourceRegistry.php   Collecte les services taggés
├── Resource/AbstractResource.php   Classe de base injectable
├── Field/                           TextField, EmailField, NumberField…
├── Action/                          CreateAction, EditAction, DeleteAction
├── Twig/AdminExtension.php          Variables globales Twig
└── Maker/MakeAdminResource.php      make:admin:resource

templates/
├── layout.html.twig                 Sidebar + navbar
├── dashboard.html.twig              Stats cards
└── resource/
    ├── list.html.twig               Table + pagination + recherche
    ├── new.html.twig                Formulaire création
    └── edit.html.twig               Formulaire édition + suppression
```

---

## Limitations Phase 1

- `route_prefix` hardcodé à `/admin` (configurable en Phase 2)
- Pas de `RelationField` (ManyToOne/OneToMany)
- Tailwind CSS via CDN — remplacer par AssetMapper + Tailwind CLI en production
- Pas de LiveComponents (recherche full-page, pas AJAX)

---

## Stack

- PHP 8.3+
- Symfony 7.x
- Doctrine ORM 3.x
- Twig 3.x
- Tailwind CSS (CDN Play)
- Alpine.js 3.x (modals, flash dismiss, sidebar mobile)
