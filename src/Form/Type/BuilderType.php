<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Sensiolabs\LumineAdminBundle\Field\BuilderBlockDefinition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class BuilderType extends AbstractType
{
    public function getBlockPrefix(): string
    {
        return 'lumine_builder';
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, BuilderBlockDefinition> $definitions */
        $definitions = $options['block_definitions'];

        // Model transformer: JSON string <-> internal nested array
        $builder->addModelTransformer(new CallbackTransformer(
            // transform: entity value (JSON string/null) -> internal array
            static function (mixed $value) use ($definitions): array {
                if ($value === null || $value === '' || $value === '[]') {
                    return [];
                }
                $flat = is_string($value) ? (json_decode($value, true) ?? []) : (array) $value;
                $result = [];
                foreach ($flat as $item) {
                    $type = $item['_type'] ?? null;
                    if ($type === null || !isset($definitions[$type])) {
                        continue; // skip unknown block types
                    }
                    $fields = $item;
                    unset($fields['_type']);
                    $result[] = ['_type' => $type, 'fields' => $fields];
                }
                return $result;
            },
            // reverseTransform: internal nested array -> JSON string
            static function (array $value): string {
                $flat = [];
                foreach ($value as $item) {
                    $type = $item['_type'] ?? null;
                    $fields = $item['fields'] ?? [];
                    if ($type === null) {
                        continue;
                    }
                    $flat[] = array_merge(['_type' => $type], (array) $fields);
                }
                return json_encode($flat, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
            },
        ));

        // PRE_SET_DATA fires with raw model data (JSON string, before transformer runs)
        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            static function (FormEvent $event) use ($definitions): void {
                $raw = $event->getData();
                if ($raw === null || $raw === '' || $raw === '[]') {
                    return;
                }
                $flat = is_string($raw)
                    ? (json_decode($raw, true) ?? [])
                    : (is_array($raw) ? $raw : []);
                $factory = $event->getForm()->getConfig()->getFormFactory();
                foreach ($flat as $i => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $type = $item['_type'] ?? null;
                    if ($type === null || !isset($definitions[$type])) {
                        continue;
                    }
                    self::addItemSubForm($factory, $event->getForm(), (string) $i, $type, $definitions[$type]);
                }
            }
        );

        // PRE_SUBMIT: add child sub-forms from submitted POST data
        // POST data is flat: {0: {_type: 'text', fields: {body: 'Hello'}}}
        $builder->addEventListener(
            FormEvents::PRE_SUBMIT,
            static function (FormEvent $event) use ($definitions): void {
                $data = $event->getData();
                if (!is_array($data)) {
                    return;
                }
                $factory = $event->getForm()->getConfig()->getFormFactory();
                foreach ($data as $i => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $type = $item['_type'] ?? null;
                    if ($type === null || !isset($definitions[$type])) {
                        continue;
                    }
                    if (!$event->getForm()->has((string) $i)) {
                        self::addItemSubForm($factory, $event->getForm(), (string) $i, $type, $definitions[$type]);
                    }
                }
            }
        );
    }

    private static function addItemSubForm(
        FormFactoryInterface $factory,
        FormInterface $parentForm,
        string $index,
        string $typeName,
        BuilderBlockDefinition $definition,
    ): void {
        $itemBuilder = $factory->createNamedBuilder($index, FormType::class, null, [
            'label' => false,
            'auto_initialize' => false,
        ]);
        $itemBuilder->add('_type', HiddenType::class, ['data' => $typeName]);
        $itemBuilder->add('fields', $definition->getFormType(), array_merge(
            $definition->getFormOptions(),
            ['label' => false, 'auto_initialize' => false, 'data_class' => null],
        ));
        $parentForm->add($itemBuilder->getForm());
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /** @var array<string, BuilderBlockDefinition> $definitions */
        $definitions = $options['block_definitions'];

        // Metadata for JS block type picker dropdown
        $meta = [];
        foreach ($definitions as $def) {
            $meta[] = [
                'name' => $def->getName(),
                'label' => $def->getLabel(),
                'icon' => $def->getIcon(),
            ];
        }
        $view->vars['block_definitions_meta'] = $meta;
        $view->vars['allow_reorder'] = $options['allow_reorder'];
        $view->vars['block_definitions'] = $definitions;

        // Build one prototype sub-form per block type (name = '__name__' for JS clone)
        $factory = $form->getConfig()->getFormFactory();
        $prototypes = [];
        foreach ($definitions as $typeName => $def) {
            $protoBuilder = $factory->createNamedBuilder('__name__', FormType::class, null, [
                'label' => false,
                'auto_initialize' => false,
            ]);
            $protoBuilder->add('_type', HiddenType::class, ['data' => $typeName]);
            $protoBuilder->add('fields', $def->getFormType(), array_merge(
                $def->getFormOptions(),
                ['label' => false, 'auto_initialize' => false, 'data_class' => null],
            ));
            $protoForm = $protoBuilder->getForm();
            $prototypes[$typeName] = $protoForm->createView($view);
        }
        $view->vars['prototypes'] = $prototypes;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('block_definitions');
        $resolver->setAllowedTypes('block_definitions', 'array');
        $resolver->setDefault('allow_reorder', false);
        $resolver->setAllowedTypes('allow_reorder', 'bool');
        $resolver->setDefault('data_class', null);
        $resolver->setDefault('mapped', true);
    }
}
