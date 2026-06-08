<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\PasswordField;
use Sensiolabs\LumineAdminBundle\Form\Type\PasswordType;
use Sensiolabs\LumineAdminBundle\Form\Type\RepeatedPasswordType;

final class PasswordFieldTest extends TestCase
{
    public function testMakeReturnsPasswordFieldInstance(): void
    {
        self::assertInstanceOf(PasswordField::class, PasswordField::make('password'));
    }

    public function testGetFormTypeIsLuminePasswordType(): void
    {
        self::assertSame(PasswordType::class, PasswordField::make('password')->getFormType());
    }

    public function testGetFormTypeIsRepeatedPasswordTypeWithConfirmation(): void
    {
        self::assertSame(RepeatedPasswordType::class, PasswordField::make('password')->withConfirmation()->getFormType());
    }

    public function testRenderValueReturnsDashForNull(): void
    {
        self::assertSame('—', PasswordField::make('password')->renderValue(null));
    }

    public function testRenderValueReturnsDashForNonNull(): void
    {
        self::assertSame('—', PasswordField::make('password')->renderValue('$2y$12$hash'));
    }

    public function testRenderDetailValueReturnsBullets(): void
    {
        self::assertSame('••••••', PasswordField::make('password')->renderDetailValue(null));
        self::assertSame('••••••', PasswordField::make('password')->renderDetailValue('$2y$12$hash'));
    }

    public function testDefaultWithConfirmationIsFalse(): void
    {
        self::assertSame(PasswordType::class, PasswordField::make('password')->getFormType());
    }

    public function testWithConfirmationSetsFormType(): void
    {
        self::assertSame(RepeatedPasswordType::class, PasswordField::make('password')->withConfirmation()->getFormType());
    }

    public function testDefaultHashCallbackIsNull(): void
    {
        $options = PasswordField::make('password')->getFormOptions();
        self::assertNull($options['hash_callback']);
    }

    public function testHashOnSaveSetsCallback(): void
    {
        $cb = static fn (string $v): string => 'hashed_' . $v;
        $options = PasswordField::make('password')->hashOnSave($cb)->getFormOptions();
        self::assertSame($cb, $options['hash_callback']);
    }

    public function testWithConfirmationFluentInterface(): void
    {
        $field = PasswordField::make('password');
        self::assertSame($field, $field->withConfirmation());
    }

    public function testHashOnSaveFluentInterface(): void
    {
        $field = PasswordField::make('password');
        self::assertSame($field, $field->hashOnSave(static fn (string $v): string => $v));
    }

    public function testHideOnDetailSetsLayoutTag(): void
    {
        $field = PasswordField::make('password')->hideOnDetail();
        self::assertFalse($field->isShownOnDetail());
    }

    public function testIsShownOnDetailReturnsTrueByDefault(): void
    {
        self::assertTrue(PasswordField::make('password')->isShownOnDetail());
    }

    public function testIsShownOnDetailReturnsFalseAfterHideOnDetail(): void
    {
        $field = PasswordField::make('password')->hideOnDetail();
        self::assertFalse($field->isShownOnDetail());
    }
}
