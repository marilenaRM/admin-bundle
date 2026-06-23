<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

interface StackedColumnInterface extends FieldOrSectionInterface
{
    public function getLabel(): string;
    /** @return FieldInterface[] */
    public function getStackedFields(): array;
    public function isShownOnIndex(): bool;
}
