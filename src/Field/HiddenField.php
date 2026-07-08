<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\HiddenType;

/**
 * A field submitted with the form but never rendered as a visible widget.
 * Always hidden from the index and detail views, regardless of hideOnIndex()/hideOnDetail() calls.
 */
final class HiddenField extends AbstractField
{
    public function getFormType(): string
    {
        return HiddenType::class;
    }

    public function isShownOnIndex(): bool
    {
        return false;
    }

    public function isShownOnDetail(): bool
    {
        return false;
    }
}
