<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\CopyableFieldInterface;
use Sensiolabs\LumineAdminBundle\Field\IdField;
use Symfony\Bundle\SecurityBundle\Security;

final class IdFieldTest extends TestCase
{
    public function testIsHiddenFromFormByDefault(): void
    {
        self::assertFalse(IdField::make('id')->isShownOnForm());
    }

    public function testIsShownOnIndexByDefault(): void
    {
        self::assertTrue(IdField::make('id')->isShownOnIndex());
    }

    public function testIsShownOnDetailByDefault(): void
    {
        self::assertTrue(IdField::make('id')->isShownOnDetail());
    }

    public function testIsReadOnlyByDefault(): void
    {
        $security = $this->createMock(Security::class);

        self::assertTrue(IdField::make('id')->isReadOnly($security));
    }

    public function testIsCopyableByDefault(): void
    {
        self::assertTrue(IdField::make('id')->isCopyable());
    }

    public function testImplementsCopyableFieldInterface(): void
    {
        self::assertInstanceOf(CopyableFieldInterface::class, IdField::make('id'));
    }

    public function testGetCopyValueReturnsStringifiedValue(): void
    {
        self::assertSame('42', IdField::make('id')->getCopyValue(42));
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        self::assertStringContainsString('—', IdField::make('id')->renderValue(null));
    }

    public function testRenderValueRendersIdentifier(): void
    {
        $html = IdField::make('id')->renderValue(42);

        self::assertStringContainsString('42', $html);
        self::assertStringContainsString('font-mono', $html);
    }

    public function testRenderValueEscapesSpecialCharacters(): void
    {
        $html = IdField::make('id')->renderValue('<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $html);
    }
}
