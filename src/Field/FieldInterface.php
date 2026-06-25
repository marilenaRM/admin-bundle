<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bundle\SecurityBundle\Security;

interface FieldInterface extends FieldOrSectionInterface
{
    public function getName(): string;
    public function getLabel(): string;
    public function isSortable(): bool;
    public function isSearchable(): bool;
    public function isShownOnIndex(): bool;
    public function isShownOnForm(): bool;
    public function isShownOnDetail(): bool;
    public function isHidden(Security $security): bool;
    public function isReadOnly(Security $security): bool;
    public function getHelp(): ?string;
    public function getFormType(): string;
    public function getFormOptions(): array;
    public function renderValue(mixed $value): string;
    public function getDefaultSortDirection(): string;
    public function getVisibleWhenSpec(): ?array;
    public function getDisabledWhenSpec(): ?array;
    public function getRequiredWhenSpec(): ?array;
    public function isComputed(): bool;
    public function getComputedWatchFields(): array;
    public function computeValue(array $formValues): mixed;
}
