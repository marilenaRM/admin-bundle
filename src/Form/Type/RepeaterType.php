<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RepeaterType extends AbstractType
{
    public function getParent(): string
    {
        return CollectionType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'lumine_repeater';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'columns' => [],
            'allow_reorder' => false,
            'subtotal_field' => null,
            'show_total' => false,
        ]);

        $resolver->setAllowedTypes('columns', 'array');
        $resolver->setAllowedTypes('allow_reorder', 'bool');
        $resolver->setAllowedTypes('subtotal_field', ['null', 'string']);
        $resolver->setAllowedTypes('show_total', 'bool');
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['columns'] = $options['columns'];
        $view->vars['allow_reorder'] = $options['allow_reorder'];
        $view->vars['subtotal_field'] = $options['subtotal_field'];
        $view->vars['show_total'] = $options['show_total'];
    }
}
