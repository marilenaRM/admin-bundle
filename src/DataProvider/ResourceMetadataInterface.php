<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider;

/**
 * Provides schema introspection for a mapped resource class.
 *
 * This interface abstracts the mapping metadata so the admin bundle
 * can inspect fields, identifiers and associations without depending
 * on Doctrine ORM's ClassMetadata directly.
 */
interface ResourceMetadataInterface
{
    /**
     * Returns the names of all scalar/embedded fields on the resource.
     *
     * @return list<string>
     */
    public function getFieldNames(): array;

    /**
     * Returns the names of the fields that form the identifier (primary key).
     *
     * @return list<string>
     */
    public function getIdentifierFieldNames(): array;

    /**
     * Returns the FQCN of the target entity for the given association field.
     *
     * Callers MUST verify `isAssociation($field) === true` before calling this method.
     *
     * @throws \InvalidArgumentException When $field is not a mapped association.
     */
    public function getAssociationTargetClass(string $field): string;

    /**
     * Returns true when the given field name is a mapped association.
     */
    public function isAssociation(string $field): bool;

    /**
     * Returns true when the given field accepts null values.
     *
     * Only valid for scalar/embedded fields — do NOT call with association names.
     * Check `isAssociation($field)` first when the nature of the field is unknown.
     *
     * @throws \InvalidArgumentException When $field is not a mapped scalar field.
     */
    public function isNullable(string $field): bool;

    /**
     * Returns true when the given field is a scalar text field, searchable
     * via a LIKE/Contains pattern (e.g. Doctrine's `string`/`text` column types).
     *
     * Used to build search allowlists: querying a non-text field (int, bool,
     * datetime, association, ...) with a Contains operator would silently
     * return wrong/empty results rather than a meaningful match.
     *
     * Returns false for associations and for any field name unknown to this
     * metadata — same non-throwing convention as {@see isAssociation()}, since
     * callers use this to filter {@see getFieldNames()} rather than to assert
     * on an already-known field.
     */
    public function isTextSearchable(string $field): bool;
}
