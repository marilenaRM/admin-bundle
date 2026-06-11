<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ModalActions;

use Sensiolabs\LumineAdminBundle\Field\AbstractField;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\NotBlank;

final class RequiredTextField extends AbstractField
{
    public function getFormType(): string
    {
        return TextType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'constraints' => [new NotBlank()],
            'empty_data' => '',
        ]);
    }
}
