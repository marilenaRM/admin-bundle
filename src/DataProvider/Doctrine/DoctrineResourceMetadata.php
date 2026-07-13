<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Doctrine;

use Doctrine\ORM\Mapping\ClassMetadata;
use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;

/**
 * Doctrine ORM implementation of ResourceMetadataInterface.
 *
 * Delegates all introspection calls to the underlying ClassMetadata,
 * providing an ORM-agnostic façade over Doctrine's mapping layer.
 *
 * @template T of object
 */
final class DoctrineResourceMetadata implements ResourceMetadataInterface
{
    /**
     * @param ClassMetadata<T> $classMetadata
     */
    public function __construct(
        private readonly ClassMetadata $classMetadata,
    ) {
    }

    public function getFieldNames(): array
    {
        return $this->classMetadata->getFieldNames();
    }

    public function getIdentifierFieldNames(): array
    {
        return $this->classMetadata->getIdentifierFieldNames();
    }

    /**
     * @throws \InvalidArgumentException When $field is not a mapped association.
     */
    public function getAssociationTargetClass(string $field): string
    {
        return $this->classMetadata->getAssociationTargetClass($field);
    }

    public function isAssociation(string $field): bool
    {
        return $this->classMetadata->hasAssociation($field);
    }

    /**
     * @throws \InvalidArgumentException When $field is not a mapped scalar field.
     */
    public function isNullable(string $field): bool
    {
        return $this->classMetadata->isNullable($field);
    }

    public function isTextSearchable(string $field): bool
    {
        if ($this->classMetadata->hasAssociation($field) || !\in_array($field, $this->classMetadata->getFieldNames(), true)) {
            return false;
        }

        // Same criterion as AutocompleteController's Doctrine path.
        return \in_array($this->classMetadata->getTypeOfField($field), ['string', 'text'], strict: true);
    }
}
