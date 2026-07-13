<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures;

use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;

/**
 * In-memory {@see ResourceMetadataInterface} for DB-free testing.
 *
 * Field names are supplied directly (e.g. reflected off a stored record by
 * {@see InMemoryDataProvider}) rather than introspected from a mapping layer.
 * Associations are not supported: this fixture only describes plain scalar
 * properties.
 *
 * @internal
 */
final class InMemoryResourceMetadata implements ResourceMetadataInterface
{
    /**
     * @param list<string> $fieldNames
     * @param list<string> $identifierFieldNames
     */
    public function __construct(
        private readonly array $fieldNames = [],
        private readonly array $identifierFieldNames = ['id'],
    ) {
    }

    public function getFieldNames(): array
    {
        return $this->fieldNames;
    }

    public function getIdentifierFieldNames(): array
    {
        return $this->identifierFieldNames;
    }

    public function getAssociationTargetClass(string $field): string
    {
        throw new \InvalidArgumentException(\sprintf('Field "%s" is not a mapped association.', $field));
    }

    public function isAssociation(string $field): bool
    {
        return false;
    }

    public function isNullable(string $field): bool
    {
        return true;
    }
}
