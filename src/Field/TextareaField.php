<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\TextareaType;

final class TextareaField extends AbstractField
{
    private int $rows = 4;

    public function setRows(int $rows): static
    {
        $this->rows = $rows;

        return $this;
    }

    public function getFormType(): string
    {
        return TextareaType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'empty_data' => '',
            'attr' => ['rows' => $this->rows],
        ]);
    }
}
