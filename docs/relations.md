# Relation Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

LumineAdminBundle exposes two relation-oriented field APIs and a relation manager workflow:

- `RelationField` for Doctrine associations rendered as Symfony `EntityType` inputs.
- `OneToManyField` for read-only embedded collections on detail pages.
- `AbstractRelationManager` for CRUD screens for related records from a parent detail page.

Relations are UI and CRUD helpers. They do not replace Doctrine mapping, entity invariants, validators or authorization checks in your application.

## `RelationField`

Use `RelationField` for single-valued associations such as many-to-one, and for selectable collection associations such as many-to-many:

```php
use App\Entity\Category;
use App\Entity\Tag;
use Sensiolabs\LumineAdminBundle\Field\RelationField;

RelationField::forEntity('category', Category::class, 'name')
    ->setLabel('Category')
    ->setQueryBuilder(fn ($repo) => $repo->createQueryBuilder('c')->orderBy('c.name', 'ASC'));

RelationField::forEntity('tags', Tag::class, 'name')
    ->setLabel('Tags')
    ->multiple();
```

| Method | Description |
|---|---|
| `RelationField::forEntity(string $name, string $entityClass, string|\Closure $choiceLabel = '__toString')` | Creates a relation field backed by Symfony's `EntityType`. Use this factory instead of `new()`. |
| `setChoiceLabel(string|\Closure $choiceLabel)` | Overrides the label used for form choices. |
| `setQueryBuilder(\Closure $queryBuilder)` | Passes a custom Doctrine query builder callback to `EntityType`. |
| `multiple()` | Enables a multi-select field for collection-valued associations. |
| `expanded()` | Renders expanded choices when `multiple()` is also enabled. |

For many-to-one associations, omit `multiple()` and let the form submit one related entity ID. For many-to-many associations, call `multiple()` so Symfony binds a collection of selected related entities.

Rendered values use the related object's `__toString()` method when available. Collections are rendered as comma-separated labels. `null` and empty collections render as a dash.

### Read-only relation display

Use the normal field visibility modifiers when a relation should be displayed but not edited:

```php
RelationField::forEntity('category', Category::class, 'name')
    ->hideOnForm();
```

This is a UI decision only. Hidden or read-only fields are not an authorization boundary; enforce access through resource permissions, action roles, voters, entity setters or validation.

## `OneToManyField`

Use `OneToManyField` for read-only embedded lists on the detail page:

```php
use Sensiolabs\LumineAdminBundle\Field\OneToManyField;

OneToManyField::make('products')
    ->setLabel('Products')
    ->setColumns(['name', 'price']);
```

`OneToManyField` is never rendered on create/edit forms or list pages. It is intended for inverse-side collections where inline editing would be too ambiguous.

| Method | Description |
|---|---|
| `OneToManyField::make(string $name)` | Creates a read-only collection field. |
| `setColumns(array $columns)` | Renders each item as a table using Symfony PropertyAccess paths. Without columns, the field renders a simple list using `__toString()` where available. |

Missing, `null` or unreadable column values render as a dash. Values are escaped before rendering.

Use a relation manager when users need to create, edit or delete children from the parent record.

## Relation Managers

Relation managers add related-record CRUD tables to a resource detail page. They are registered from the parent resource:

```php
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class ArticleResource extends AbstractResource
{
    public function configureRelationManagers(): array
    {
        return [ArticleCommentsRelationManager::class];
    }
}
```

A manager extends `AbstractRelationManager`:

```php
use App\Entity\Comment;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager;
use Symfony\Component\Security\Core\User\UserInterface;

final class ArticleCommentsRelationManager extends AbstractRelationManager
{
    protected string $relationship = 'comments';

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('author')->hideOnForm(),
            TextareaField::make('content')->setRows(4),
            DateTimeField::make('createdAt')->hideOnForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public function initializeNewEntity(object $entity, object $parentEntity, ?UserInterface $user): void
    {
        if ($entity instanceof Comment && $user !== null) {
            $entity->setAuthor($user->getUserIdentifier());
        }
    }
}
```

| Method | Description |
|---|---|
| `configureFields()` | Fields used by the relation table and create/edit forms. Form-only and list-only visibility rules still apply. |
| `configureActions()` | Enables create, edit and delete actions for the related records. |
| `initializeNewEntity(object $entity, object $parentEntity, ?UserInterface $user)` | Optional hook called after the new child is linked to the parent and before the form is handled. Use it for server-owned values such as the current author. |
| `getRelationship()` | Returns the Doctrine association property on the parent entity. The default returns the protected `$relationship` value. |
| `getLabel()` | Returns the panel label. The default is `ucfirst($relationship)`. |
| `getRelatedEntityClass(EntityManagerInterface $em, object $parentEntity)` | Resolves the child entity class from Doctrine metadata. Override only for advanced mappings. |

The relation manager appears on the parent detail page after the parent fields. The table uses `configureFields()->getListFields()`, so fields hidden on index are not shown in the manager table.

## Relation Routes

Relation manager actions use these generated routes:

| Name | Path | Methods | Purpose |
|---|---|---|---|
| `admin_relation_new` | `/admin/{resourceSlug}/{id}/relation/{relationship}/new` | GET, POST | Create a related record for the parent. |
| `admin_relation_edit` | `/admin/{resourceSlug}/{id}/relation/{relationship}/{relId}/edit` | GET, POST | Edit a related record. |
| `admin_relation_delete` | `/admin/{resourceSlug}/{id}/relation/{relationship}/{relId}/delete` | POST | Delete a related record with CSRF protection. |

Generated relation routes accept any non-slash parent and related identifier segment.

## Association Constraints

Relation managers rely on Doctrine association metadata:

- `$relationship` must be an association property on the parent entity.
- New child records are instantiated from the association target class.
- For one-to-many associations with `mappedBy`, the bundle sets the mapped-by property on the child to the parent before form handling.
- If the parent association value is a Doctrine `Collection`, the new child is added to that collection before the form is submitted.
- `initializeNewEntity()` runs before form handling, after the parent association has been set.
- A relation manager must not expose the mapped-by field in `configureFields()`. The controller throws a `LogicException` to prevent users from changing the parent link on create.

Keep entity add/remove methods and Doctrine cascade/orphan-removal settings consistent with the workflow you expose. The bundle persists new children and removes deleted children, but your mapping still controls database constraints and lifecycle behavior.

## Ownership and Security

All relation routes check `lumine_admin.security.guard_role`. Delete routes also require a valid CSRF token.

Relation managers do not currently provide dedicated per-relation permission hooks. Use the parent resource guard, entity-level invariants, Symfony security voters outside the bundle workflow, or do not register a relation manager for workflows that require finer authorization.

For edit and delete, the controller verifies that the child belongs to the parent when the parent-side Doctrine association exposes `mappedBy` or `inversedBy` metadata. This prevents cross-parent URL tampering for supported Doctrine mappings, but it is not a complete authorization policy.

## Current Limitations

- Relation manager routes accept any non-slash parent and child identifier segment.
- Relation managers are rendered from the parent detail page; they are not embedded LiveComponents.
- Relation manager CRUD is designed for related records, not arbitrary cross-resource workflows.
- There are no relation-specific permission hooks yet.
- Many-to-many relation manager create/edit/delete flows are not a documented stable workflow. Use `RelationField::multiple()` for selecting many-to-many values in the parent form.
