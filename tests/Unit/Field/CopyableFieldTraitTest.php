<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\EmailField;

final class CopyableFieldTraitTest extends TestCase
{
    public function testDefaultIsNotCopyable(): void
    {
        self::assertFalse(EmailField::make('email')->isCopyable());
    }

    public function testCopyableEnablesFlag(): void
    {
        self::assertTrue(EmailField::make('email')->copyable()->isCopyable());
    }

    public function testGetCopyValueReturnsRawStringByDefault(): void
    {
        $field = EmailField::make('email')->copyable();
        self::assertSame('user@example.com', $field->getCopyValue('user@example.com'));
    }

    public function testGetCopyValueReturnsEmptyStringForNull(): void
    {
        $field = EmailField::make('email')->copyable();
        self::assertSame('', $field->getCopyValue(null));
    }

    public function testWithCopyValueOverridesRawValue(): void
    {
        $field = EmailField::make('email')->withCopyValue('override@test.com');
        self::assertTrue($field->isCopyable());
        self::assertSame('override@test.com', $field->getCopyValue('ignored@test.com'));
    }

    public function testCopyableIsFluentAndReturnsSameInstance(): void
    {
        $field = EmailField::make('email');
        self::assertSame($field, $field->copyable());
    }

    public function testWithCopyValueIsFluentAndReturnsSameInstance(): void
    {
        $field = EmailField::make('email');
        self::assertSame($field, $field->withCopyValue('x@x.com'));
    }
}
