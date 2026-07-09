<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\TimeField;
use Symfony\Component\Form\Extension\Core\Type\TimeType;

final class TimeFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(TimeType::class, TimeField::make('startTime')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = TimeField::make('startTime')->setLabel('Heure de début')->getFormOptions();

        self::assertSame('Heure de début', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('single_text', $options['widget']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            TimeField::make('startTime')->renderValue(null),
        );
    }

    public function testRenderValueDateTimeInterface(): void
    {
        $result = TimeField::make('startTime')->renderValue(new \DateTimeImmutable('2024-06-15 14:30:00'));

        self::assertStringContainsString('14:30', $result);
        self::assertStringContainsString('text-gray-600', $result);
    }

    public function testRenderValueCustomFormat(): void
    {
        $result = TimeField::make('startTime')->withFormat('H:i:s')->renderValue(new \DateTimeImmutable('2024-06-15 14:30:00'));

        self::assertStringContainsString('14:30:00', $result);
    }

    public function testRenderValueRawString(): void
    {
        self::assertSame('14:30', TimeField::make('startTime')->renderValue('14:30'));
    }

    public function testRenderValueXssEscapedInRawString(): void
    {
        $result = TimeField::make('startTime')->renderValue('<script>');

        self::assertStringContainsString('&lt;script&gt;', $result);
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = TimeField::make('startTime')->badge()->renderValue(new \DateTimeImmutable('2024-06-15 14:30:00'));

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('14:30', $html);
    }
}
