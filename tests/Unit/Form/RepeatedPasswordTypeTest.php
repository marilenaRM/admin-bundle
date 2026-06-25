<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Form;

use Sensiolabs\LumineAdminBundle\Form\Type\RepeatedPasswordType;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RepeatedPasswordTypeTest extends TypeTestCase
{
    private TranslatorInterface $translator;

    protected function setUp(): void
    {
        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->translator
            ->method('trans')
            ->willReturnArgument(0);

        parent::setUp();
    }

    protected function getTypes(): array
    {
        return [new RepeatedPasswordType($this->translator)];
    }

    private function createForm(mixed $data = null, array $options = []): \Symfony\Component\Form\FormInterface
    {
        return $this->factory->create(RepeatedPasswordType::class, $data, $options);
    }

    public function testTransformSetsCurrentHashAndReturnsEmptyFields(): void
    {
        $form = $this->createForm('existing-hash');

        self::assertSame(['first' => '', 'second' => ''], $form->getNormData());
    }

    public function testReverseTransformPreservesExistingHashWhenBothEmpty(): void
    {
        $form = $this->createForm('existing-hash');
        $form->submit(['first' => '', 'second' => '']);

        self::assertTrue($form->isSynchronized());
        self::assertSame('existing-hash', $form->getData());
    }

    public function testReverseTransformReturnsPlainTextWithoutHashCallback(): void
    {
        $form = $this->createForm(null);
        $form->submit(['first' => 'secret', 'second' => 'secret']);

        self::assertTrue($form->isSynchronized());
        self::assertTrue($form->isValid());
        self::assertSame('secret', $form->getData());
    }

    public function testReverseTransformCallsHashCallbackWhenProvided(): void
    {
        $form = $this->createForm(null, [
            'hash_callback' => static fn (string $plain): string => 'hashed:' . $plain,
        ]);
        $form->submit(['first' => 'secret', 'second' => 'secret']);

        self::assertTrue($form->isSynchronized());
        self::assertSame('hashed:secret', $form->getData());
    }

    public function testMismatchedPasswordsAddsError(): void
    {
        $form = $this->createForm(null);
        $form->submit(['first' => 'secret', 'second' => 'different']);

        self::assertFalse($form->get('second')->isValid());
        self::assertCount(1, $form->get('second')->getErrors());
    }

    public function testMatchingPasswordsProducesNoError(): void
    {
        $form = $this->createForm(null);
        $form->submit(['first' => 'secret', 'second' => 'secret']);

        self::assertTrue($form->isValid());
        self::assertCount(0, $form->get('second')->getErrors());
    }

    public function testReverseTransformDoesNotCallHashCallbackWhenEmpty(): void
    {
        $called = false;
        $form = $this->createForm('existing-hash', [
            'hash_callback' => static function (string $plain) use (&$called): string {
                $called = true;

                return 'hashed:' . $plain;
            },
        ]);
        $form->submit(['first' => '', 'second' => '']);

        self::assertFalse($called, 'hash_callback must not be called when both fields are empty.');
        self::assertSame('existing-hash', $form->getData());
    }

    public function testFirstAndSecondChildrenExist(): void
    {
        $form = $this->createForm();

        self::assertTrue($form->has('first'));
        self::assertTrue($form->has('second'));
    }
}
