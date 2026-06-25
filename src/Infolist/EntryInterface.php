<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

interface EntryInterface extends InfolistItemInterface
{
    public function getName(): string;

    public function getLabel(): string;

    public function getPlaceholder(): string;

    public function getColumnSpan(): int;

    public function resolveState(object $record, PropertyAccessorInterface $accessor): mixed;

    /** @return array<string, mixed> */
    public function buildRenderedData(object $record, PropertyAccessorInterface $accessor): array;
}
