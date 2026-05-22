<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\EmailType;

final class EmailField extends AbstractField
{
    public function getFormType(): string
    {
        return EmailType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), ['empty_data' => '']);
    }
}
