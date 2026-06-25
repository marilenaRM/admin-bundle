<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\PasswordType;
use Symfony\Component\Form\Test\TypeTestCase;

final class PasswordTypeTest extends TypeTestCase
{
    public function testTransformSetsCurrentHashAndReturnsEmpty(): void
    {
        $form = $this->factory->create(PasswordType::class, 'existing-hash');

        // The transform always returns '' for display (password fields never pre-fill)
        self::assertSame('', $form->getViewData());
    }

    public function testReverseTransformPreservesExistingHashWhenEmpty(): void
    {
        $form = $this->factory->create(PasswordType::class, 'existing-hash');
        $form->submit('');

        self::assertTrue($form->isSynchronized());
        self::assertSame('existing-hash', $form->getData());
    }

    public function testReverseTransformPreservesExistingHashWhenNull(): void
    {
        $form = $this->factory->create(PasswordType::class, 'existing-hash');
        $form->submit(null);

        self::assertTrue($form->isSynchronized());
        self::assertSame('existing-hash', $form->getData());
    }

    public function testReverseTransformReturnsPlainTextWithoutHashCallback(): void
    {
        $form = $this->factory->create(PasswordType::class, null);
        $form->submit('newpassword');

        self::assertTrue($form->isSynchronized());
        self::assertSame('newpassword', $form->getData());
    }

    public function testReverseTransformCallsHashCallbackWhenProvided(): void
    {
        $form = $this->factory->create(PasswordType::class, null, [
            'hash_callback' => static fn (string $plain): string => 'hashed:' . $plain,
        ]);
        $form->submit('secret');

        self::assertTrue($form->isSynchronized());
        self::assertSame('hashed:secret', $form->getData());
    }

    public function testReverseTransformDoesNotCallHashCallbackWhenEmpty(): void
    {
        $called = false;
        $form = $this->factory->create(PasswordType::class, 'existing-hash', [
            'hash_callback' => static function (string $plain) use (&$called): string {
                $called = true;

                return 'hashed:' . $plain;
            },
        ]);
        $form->submit('');

        self::assertFalse($called, 'hash_callback must not be called when submitted value is empty.');
        self::assertSame('existing-hash', $form->getData());
    }

    public function testBlockPrefix(): void
    {
        $form = $this->factory->create(PasswordType::class);
        $view = $form->createView();

        self::assertContains('lumine_password', $view->vars['block_prefixes']);
    }
}
