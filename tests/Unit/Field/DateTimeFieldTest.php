<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;

final class DateTimeFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(DateTimeType::class, DateTimeField::make('createdAt')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = DateTimeField::make('createdAt')->setLabel('Créé le')->getFormOptions();

        self::assertSame('Créé le', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('single_text', $options['widget']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            DateTimeField::make('createdAt')->renderValue(null),
        );
    }

    public function testRenderValueDateTimeInterface(): void
    {
        $date = new \DateTimeImmutable('2024-06-15 14:30:00');
        $result = DateTimeField::make('createdAt')->renderValue($date);

        self::assertStringContainsString('15/06/2024 14:30', $result);
        self::assertStringContainsString('<span class="text-gray-600', $result);
    }

    public function testRenderValueCustomFormat(): void
    {
        $date = new \DateTimeImmutable('2024-06-15 14:30:00');
        $field = DateTimeField::make('createdAt')->setFormat('Y-m-d');
        $result = $field->renderValue($date);

        self::assertStringContainsString('2024-06-15', $result);
    }

    public function testRenderValueRawString(): void
    {
        $result = DateTimeField::make('createdAt')->renderValue('2024-06-15');

        self::assertSame('2024-06-15', $result);
    }

    public function testRenderValueXssEscapedInRawString(): void
    {
        $result = DateTimeField::make('createdAt')->renderValue('<b>bold</b>');

        self::assertSame('&lt;b&gt;bold&lt;/b&gt;', $result);
    }

    public function testBadgeModeRendersSpan(): void
    {
        $date = new \DateTimeImmutable('2024-06-15 14:30:00');
        $html = DateTimeField::make('createdAt')->badge()->renderValue($date);

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('15/06/2024', $html);
    }

    public function testGetDefaultSortDirectionIsDesc(): void
    {
        self::assertSame('DESC', DateTimeField::make('createdAt')->getDefaultSortDirection());
    }
}
