<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

interface FieldInterface
{
    public function getName(): string;
    public function getLabel(): string;
    public function isSortable(): bool;
    public function isSearchable(): bool;
    public function isShownOnIndex(): bool;
    public function isShownOnForm(): bool;
    public function getFormType(): string;
    public function getFormOptions(): array;
    public function renderValue(mixed $value): string;
}
