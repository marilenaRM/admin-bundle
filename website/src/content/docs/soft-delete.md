---
title: Soft Delete
description: Move entities to trash instead of deleting them, with restore support.
---

## Overview

Implement `SoftDeletableInterface` on your entity (or add a nullable `deletedAt` property) to enable soft delete on a resource. No additional configuration is required on the resource itself.

## Implementing soft delete

### Via `SoftDeletableInterface` (recommended)

```php
use Sensiolabs\LumineAdminBundle\SoftDelete\SoftDeletableInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article implements SoftDeletableInterface
{
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $d): static
    {
        $this->deletedAt = $d;
        return $this;
    }
}
```

### Via plain property (auto-detected)

A nullable `deletedAt` property is also detected automatically via reflection. The interface is recommended for type safety, but not required.

---

## Behaviour

| Feature | Description |
|---|---|
| Default filter | `WHERE deletedAt IS NULL` applied automatically on the list QueryBuilder |
| "Show deleted" toggle | Checkbox above the list table — toggles the QB filter via LiveComponent |
| Soft delete | The DELETE action sets `deletedAt` instead of calling `em->remove()` |
| Restore | A **Restore** button replaces the Delete button for deleted rows |
| Bulk delete | `BulkDeleteAction` respects soft delete — sets `deletedAt` instead of removing |

---

## Gedmo SoftDeleteable compatibility

If `gedmo/doctrine-extensions` is installed and the entity uses `@SoftDeleteable`, Gedmo's Doctrine filter adds `WHERE deletedAt IS NULL` at SQL level. The bundle adds its own DQL condition on top, which is harmless (both conditions agree).

When "Show deleted" is toggled on, the bundle's DQL condition is removed but Gedmo's SQL filter may still hide deleted rows. Disable Gedmo's filter in your event subscriber if full visibility of deleted entities is required.
