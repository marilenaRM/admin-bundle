<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Event\PostSubmitEvent;
use Symfony\Component\Form\Extension\Core\Type\PasswordType as SfPasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RepeatedPasswordType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translator) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $hashCallback = $options['hash_callback'];

        $builder
            ->add('first', SfPasswordType::class, [
                'label' => 'form.password_label',
                'translation_domain' => 'LumineAdminBundle',
                'attr' => ['autocomplete' => 'new-password'],
                'required' => $options['required'],
            ])
            ->add('second', SfPasswordType::class, [
                'label' => 'form.password_confirm_label',
                'translation_domain' => 'LumineAdminBundle',
                'attr' => ['autocomplete' => 'new-password'],
                'required' => $options['required'],
            ]);

        $invalidMessage = $this->translator->trans($options['invalid_message'], [], 'LumineAdminBundle');
        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (PostSubmitEvent $event) use ($invalidMessage): void {
            $form = $event->getForm();
            $first = (string) ($form->get('first')->getData() ?? '');
            $second = (string) ($form->get('second')->getData() ?? '');
            if ($first !== $second) {
                $form->get('second')->addError(new FormError($invalidMessage));
            }
        });

        $currentHash = '';
        $builder->addModelTransformer(new CallbackTransformer(
            static function (mixed $v) use (&$currentHash): array {
                $currentHash = (string) ($v ?? '');
                return ['first' => '', 'second' => ''];
            },
            static function (mixed $v) use ($hashCallback, &$currentHash): string {
                $plain = is_array($v) ? (string) ($v['first'] ?? '') : (string) ($v ?? '');
                if ($plain === '') {
                    return $currentHash;
                }

                return $hashCallback !== null ? ($hashCallback)($plain) : $plain;
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'hash_callback' => null,
            'invalid_message' => 'form.password_mismatch_error',
            'empty_data' => '',
        ]);
        $resolver->setAllowedTypes('hash_callback', ['null', \Closure::class]);
    }
}
