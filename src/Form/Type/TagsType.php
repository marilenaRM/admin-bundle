<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TagsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $separator = $options['separator'];

        $builder->addModelTransformer(new CallbackTransformer(
            // model (array) → view (JSON string); strips empty strings from Doctrine simple_array artifacts
            static fn (mixed $value): string => is_array($value) && $value !== []
                ? (json_encode(
                    array_values(array_filter($value, static fn (mixed $v): bool => is_string($v) && $v !== '')),
                    \JSON_UNESCAPED_UNICODE,
                ) ?: '[]')
                : '[]',

            // view (JSON string) → model (array); filters tags containing the separator character
            static function (mixed $value) use ($separator): array {
                $json = is_string($value) ? trim($value) : '';

                if ($json === '' || $json === '[]') {
                    return [];
                }

                $decoded = json_decode($json, true);

                if (json_last_error() !== \JSON_ERROR_NONE) {
                    throw new TransformationFailedException(sprintf('Invalid JSON: %s', json_last_error_msg()));
                }

                return array_values(array_filter(
                    array_map(
                        static fn (mixed $t): mixed => is_string($t) ? trim($t) : $t,
                        is_array($decoded) ? $decoded : [],
                    ),
                    static fn (mixed $t): bool => is_string($t) && $t !== ''
                        && ($separator === '' || !str_contains($t, $separator)),
                ));
            },
        ));
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['placeholder'] = $options['placeholder'];
        $view->vars['separator'] = $options['separator'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'empty_data' => '[]',
            'placeholder' => null,
            'separator' => ',',
        ]);
        $resolver->setAllowedTypes('placeholder', ['null', 'string']);
        $resolver->setAllowedTypes('separator', 'string');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'lumine_tags';
    }
}
