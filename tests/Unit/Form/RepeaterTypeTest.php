<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\RepeaterType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Test\TypeTestCase;

final class RepeaterTypeTest extends TypeTestCase
{
    public function testDefaultOptionsAreApplied(): void
    {
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
        ]);
        $view = $form->createView();

        self::assertSame([], $view->vars['columns']);
        self::assertFalse($view->vars['allow_reorder']);
        self::assertNull($view->vars['subtotal_field']);
        self::assertFalse($view->vars['show_total']);
    }

    public function testCustomColumnsArePassedToView(): void
    {
        $columns = [['name' => 'title', 'label' => 'Title']];
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
            'columns' => $columns,
        ]);
        $view = $form->createView();

        self::assertSame($columns, $view->vars['columns']);
    }

    public function testAllowReorderOption(): void
    {
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
            'allow_reorder' => true,
        ]);
        $view = $form->createView();

        self::assertTrue($view->vars['allow_reorder']);
    }

    public function testSubtotalFieldOption(): void
    {
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
            'subtotal_field' => 'amount',
        ]);
        $view = $form->createView();

        self::assertSame('amount', $view->vars['subtotal_field']);
    }

    public function testShowTotalOption(): void
    {
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
            'show_total' => true,
        ]);
        $view = $form->createView();

        self::assertTrue($view->vars['show_total']);
    }

    public function testBlockPrefix(): void
    {
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
        ]);
        $view = $form->createView();

        self::assertContains('lumine_repeater', $view->vars['block_prefixes']);
    }

    public function testSubmitEmptyArrayData(): void
    {
        $form = $this->factory->create(RepeaterType::class, null, [
            'entry_type' => TextType::class,
            'allow_add' => true,
        ]);
        $form->submit([]);

        self::assertTrue($form->isSynchronized());
        self::assertSame([], $form->getData());
    }
}
