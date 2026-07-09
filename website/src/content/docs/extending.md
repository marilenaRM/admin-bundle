---
title: Extending
description: Custom QueryBuilder overrides, custom fields, and extending AbstractResource.
---

## Overriding `findDataCollection()`

Override the default list query to apply permanent conditions (tenant isolation, status pre-filter, etc.):

```php
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

final class ProductResource extends AbstractResource
{
    public function findDataCollection(EntityManagerInterface $em): QueryBuilder
    {
        return $em->getRepository(Product::class)
            ->createQueryBuilder('e')
            ->where('e.inStock = true');   // always filter out-of-stock
    }
}
```

The QueryBuilder must use the alias `e`. Returning a QB (not a `Query`) allows the LiveComponent to layer search, filter, sort, and COUNT on top.

## Overriding `findDataItem()`

Override for composite identifiers or custom eager-loads:

```php
public function findDataItem(EntityManagerInterface $em, int|string $id): ?object
{
    return $em->getRepository(Product::class)
        ->createQueryBuilder('e')
        ->leftJoin('e.category', 'c')->addSelect('c')
        ->where('e.id = :id')->setParameter('id', $id)
        ->getQuery()->getOneOrNullResult();
}
```

---

## Bulk actions

Add business-logic bulk actions via `configureBulkActions()`:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;

public function configureBulkActions(): BulkActionCollection
{
    return BulkActionCollection::make([
        BulkDeleteAction::make()->requireRole('ROLE_ADMIN'),
        BulkAction::make('publish')
            ->validateUsing(fn (array $ids): ?string => $ids === [] ? 'Select at least one article.' : null)
            ->handle(function (array $ids, EntityManagerInterface $em): void {
                foreach ($em->getRepository(Article::class)->findBy(['id' => $ids]) as $article) {
                    $article->setPublished(true);
                }
            })
            ->setLabel('Publish selection')
            ->setIcon('check'),
    ]);
}
```

`validateUsing()`, `before()`, the handler and `after()` run in one Doctrine transaction. Return a string or translatable message from the validator to interrupt safely; thrown exceptions roll back database writes.

---

## Row actions

Add custom per-row buttons linking to any Symfony route:

```php
use Sensiolabs\LumineAdminBundle\Action\Row\RowAction;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;

public function configureActions(): ActionCollection
{
    return ActionCollection::make([
        EditAction::make(),
        RowAction::make('send_email')
            ->setLabel('Send email')
            ->setIcon('mail')
            ->setRoute('app_user_send_email', fn ($entity) => ['id' => $entity->getId()])
            ->requireRole('ROLE_ADMIN'),
    ]);
}
```

---

## Custom field

Create a class that implements `FieldInterface` (or extends `AbstractField`):

```php
use Sensiolabs\LumineAdminBundle\Field\AbstractField;

final class ColorField extends AbstractField
{
    public static function make(string $name): static
    {
        return parent::make($name)->setFormType(ColorType::class);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        return sprintf('<span style="background:%s;padding:2px 8px;border-radius:4px">%s</span>', $value, $value);
    }
}
```

Then use it in any resource:

```php
ColorField::make('primaryColor')->setLabel('Brand color')
```
