<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\RichTextType;
use Symfony\Component\Form\Test\TypeTestCase;

final class RichTextTypeTest extends TypeTestCase
{
    public function testDefaultOptionsAreApplied(): void
    {
        $form = $this->factory->create(RichTextType::class);
        $view = $form->createView();

        self::assertSame([], $view->vars['toolbar']);
    }

    public function testCustomToolbarIsPassedToView(): void
    {
        $toolbar = ['bold', 'italic', 'link'];
        $form = $this->factory->create(RichTextType::class, null, ['toolbar' => $toolbar]);
        $view = $form->createView();

        self::assertSame($toolbar, $view->vars['toolbar']);
    }

    public function testSubmitStringData(): void
    {
        $form = $this->factory->create(RichTextType::class);
        $form->submit('<p>Hello</p>');

        self::assertTrue($form->isSynchronized());
        self::assertSame('<p>Hello</p>', $form->getData());
    }

    public function testSubmitNullUsesEmptyDataDefault(): void
    {
        $form = $this->factory->create(RichTextType::class);
        $form->submit(null);

        self::assertTrue($form->isSynchronized());
        self::assertSame('', $form->getData());
    }

    public function testSubmitEmptyString(): void
    {
        $form = $this->factory->create(RichTextType::class);
        $form->submit('');

        self::assertTrue($form->isSynchronized());
        self::assertSame('', $form->getData());
    }

    public function testBlockPrefix(): void
    {
        $form = $this->factory->create(RichTextType::class);
        $view = $form->createView();

        self::assertContains('lumine_rich_text', $view->vars['block_prefixes']);
    }
}
