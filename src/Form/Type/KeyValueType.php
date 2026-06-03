<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;

final class KeyValueType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn (mixed $value): string => is_array($value)
                ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}'
                : '{}',
            static function (mixed $value): array {
                $json = (string) ($value ?? '{}');

                if (trim($json) === '') {
                    return [];
                }

                $decoded = json_decode($json, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new TransformationFailedException(sprintf('Invalid JSON: %s', json_last_error_msg()));
                }

                return is_array($decoded) ? $decoded : [];
            },
        ));
    }

    public function getParent(): string
    {
        return TextareaType::class;
    }
}
