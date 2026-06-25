<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\SlugType;
use Symfony\Component\Form\Test\TypeTestCase;

final class SlugTypeTest extends TypeTestCase
{
    public function testDefaultSourceFieldIsEmpty(): void
    {
        $form = $this->factory->create(SlugType::class);
        $view = $form->createView();

        self::assertSame('', $view->vars['source_field']);
    }

    public function testCustomSourceFieldIsPassedToView(): void
    {
        $form = $this->factory->create(SlugType::class, null, ['source_field' => 'title']);
        $view = $form->createView();

        self::assertSame('title', $view->vars['source_field']);
    }

    public function testSubmitStringValue(): void
    {
        $form = $this->factory->create(SlugType::class);
        $form->submit('my-slug');

        self::assertTrue($form->isSynchronized());
        self::assertSame('my-slug', $form->getData());
    }

    public function testSubmitNullReturnsNull(): void
    {
        $form = $this->factory->create(SlugType::class);
        $form->submit(null);

        self::assertTrue($form->isSynchronized());
        self::assertNull($form->getData());
    }

    public function testSubmitEmptyString(): void
    {
        $form = $this->factory->create(SlugType::class);
        $form->submit('');

        self::assertTrue($form->isSynchronized());
        self::assertNull($form->getData());
    }

    public function testBlockPrefix(): void
    {
        $form = $this->factory->create(SlugType::class);
        $view = $form->createView();

        self::assertContains('lumine_slug', $view->vars['block_prefixes']);
    }
}
