<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\PasswordType as SfPasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class PasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $hashCallback = $options['hash_callback'];
        $currentHash = '';

        $builder->addModelTransformer(new CallbackTransformer(
            static function (mixed $v) use (&$currentHash): string {
                $currentHash = (string) ($v ?? '');
                return '';
            },
            static function (mixed $v) use ($hashCallback, &$currentHash): string {
                if ($v === null || $v === '') {
                    return $currentHash;
                }

                return $hashCallback !== null ? ($hashCallback)((string) $v) : (string) $v;
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'hash_callback' => null,
            'empty_data' => '',
        ]);
        $resolver->setAllowedTypes('hash_callback', ['null', \Closure::class]);
    }

    public function getParent(): string
    {
        return SfPasswordType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'lumine_password';
    }
}
